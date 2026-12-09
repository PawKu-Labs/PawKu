<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConsultationController extends Controller
{
    private const TZ = 'Asia/Jakarta';
    private const DURATION = 60;          // menit
    private const LEAD_MINUTES = 30;      // minimal booking 30 menit sebelum mulai
    private const PAY_WINDOW = 10;        // menit untuk membayar, slot ditahan selama ini
    private const DEFAULT_FEE = 50000;
    private const ACTIVE = ['menunggu_pembayaran', 'menunggu', 'diterima', 'berlangsung'];

    /**
     * UUID profil user yang login (= auth.users.id = profiles.id).
     * 1) dari session supabase.user.id
     * 2) cadangan: klaim "sub" dari supabase.access_token (token sudah divalidasi
     *    Supabase saat login / refresh di EnsureSupabaseAuthenticated).
     */
    private function userId(): string
    {
        $id = data_get(session('supabase.user'), 'id');

        if (! $id) {
            $jwt = session('supabase.access_token');
            $part = is_string($jwt) ? (explode('.', $jwt)[1] ?? '') : '';
            $payload = $part !== '' ? json_decode(base64_decode(strtr($part, '-_', '+/')), true) : null;
            $id = is_array($payload) ? ($payload['sub'] ?? null) : null;
        }

        abort_unless(is_string($id) && Str::isUuid($id), 401, 'Sesi login tidak valid.');

        return $id;
    }

    // ------------------------------------------------------------------
    // 1. PILIH KUCING + TANGGAL + JAM
    // ------------------------------------------------------------------
    public function create(string $vet)
    {
        $this->sweep();

        $doctor = DB::table('profiles as p')
            ->leftJoin('vet_profiles as v', 'v.user_id', '=', 'p.id')
            ->where('p.id', $vet)
            ->first(['p.id', 'p.full_name as name', 'p.avatar_url', 'v.title_name', 'v.specialization', 'v.consultation_fee']);
        abort_unless($doctor, 404);

        $cats = DB::table('cats')->where('owner_id', $this->userId())->orderBy('name')->get(['id', 'name']);
        $fee = $doctor->consultation_fee ?? self::DEFAULT_FEE;

        return view('owner.konsultasi.create', compact('doctor', 'cats', 'fee'));
    }

    /** JSON: daftar jam yang bisa dipesan untuk 1 tanggal. */
    public function slots(Request $r, string $vet)
    {
        $r->validate(['date' => 'required|date_format:Y-m-d']);
        $this->sweep();

        $date = Carbon::createFromFormat('Y-m-d', $r->date, self::TZ)->startOfDay();
        return response()->json($this->availableSlots($vet, $this->userId(), $date));
    }

    /**
     * Slot = jadwal praktik dokter (vet_schedules) dipotong per 60 menit,
     * dikurangi konsultasi aktif milik dokter ATAU milik pemilik (biar tidak double-booked).
     */
    private function availableSlots(string $vetId, string $ownerId, Carbon $date): array
    {
        // Catatan: dayOfWeek Carbon 0 = Minggu. Sesuaikan jika vet_schedules.day_of_week kamu 0 = Senin.
        $schedules = DB::table('vet_schedules as s')
            ->join('mitras as m', 'm.id', '=', 's.mitra_id')
            ->where('s.vet_id', $vetId)->where('s.is_active', true)
            ->where('s.day_of_week', $date->dayOfWeek)
            ->get(['s.start_time', 's.end_time', 's.mitra_id', 'm.name as mitra_name']);

        $busy = DB::table('consultations')
            ->whereIn('status', self::ACTIVE)
            ->where(fn ($q) => $q->where('vet_id', $vetId)->orWhere('owner_id', $ownerId))
            ->where('scheduled_at', '<', $date->copy()->endOfDay())
            ->where('ends_at', '>', $date)
            ->get(['scheduled_at', 'ends_at'])
            ->map(fn ($b) => [Carbon::parse($b->scheduled_at), Carbon::parse($b->ends_at)]);

        $earliest = now(self::TZ)->addMinutes(self::LEAD_MINUTES);
        $out = [];

        foreach ($schedules as $s) {
            $t = Carbon::parse($date->format('Y-m-d') . ' ' . $s->start_time, self::TZ);
            $end = Carbon::parse($date->format('Y-m-d') . ' ' . $s->end_time, self::TZ);

            while ($t->copy()->addMinutes(self::DURATION)->lte($end)) {
                $slotEnd = $t->copy()->addMinutes(self::DURATION);
                $taken = $busy->contains(fn ($b) => $b[0]->lt($slotEnd) && $b[1]->gt($t));

                if ($t->gte($earliest) && ! $taken) {
                    $out[] = [
                        'iso' => $t->toIso8601String(),
                        'label' => $t->format('H:i') . ' – ' . $slotEnd->format('H:i'),
                        'mitra_id' => $s->mitra_id,
                        'mitra' => $s->mitra_name,
                    ];
                }
                $t->addMinutes(self::DURATION);
            }
        }

        usort($out, fn ($a, $b) => strcmp($a['iso'], $b['iso']));
        return $out;
    }

    // ------------------------------------------------------------------
    // 2. BUAT BOOKING (slot ditahan 10 menit) -> halaman bayar
    // ------------------------------------------------------------------
    public function store(Request $r, string $vet)
    {
        $data = $r->validate([
            'cat_id' => 'required|uuid',
            'scheduled_at' => 'required|date',
            'complaint' => 'nullable|string|max:1000',
        ]);
        $ownerId = $this->userId();
        $this->sweep();

        abort_unless(DB::table('cats')->where('id', $data['cat_id'])->where('owner_id', $ownerId)->exists(), 403);

        $start = Carbon::parse($data['scheduled_at'])->setTimezone(self::TZ);
        $slot = collect($this->availableSlots($vet, $ownerId, $start->copy()->startOfDay()))
            ->first(fn ($s) => Carbon::parse($s['iso'])->equalTo($start));
        if (! $slot) {
            return back()->withInput()->with('error', 'Jam ini sudah tidak tersedia. Pilih jam lain.');
        }

        $fee = DB::table('vet_profiles')->where('user_id', $vet)->value('consultation_fee') ?? self::DEFAULT_FEE;
        $id = (string) Str::uuid();
        $orderId = 'KONS-' . strtoupper(Str::random(10));
        $expires = now()->addMinutes(self::PAY_WINDOW);

        try {
            DB::transaction(function () use ($id, $vet, $ownerId, $data, $slot, $start, $fee, $orderId, $expires) {
                DB::table('consultations')->insert([
                    'id' => $id, 'owner_id' => $ownerId, 'vet_id' => $vet,
                    'mitra_id' => $slot['mitra_id'], 'cat_id' => $data['cat_id'],
                    'scheduled_at' => $start, 'ends_at' => $start->copy()->addMinutes(self::DURATION),
                    'duration_minutes' => self::DURATION, 'complaint' => $data['complaint'] ?? null,
                    'status' => 'menunggu_pembayaran', 'fee' => $fee, 'payment_expires_at' => $expires,
                ]);
                DB::table('consultation_payments')->insert([
                    'consultation_id' => $id, 'order_id' => $orderId, 'amount' => $fee,
                    'qr_string' => "DUMMY-QRIS|{$orderId}|{$fee}", 'expires_at' => $expires,
                ]);
            });
        } catch (QueryException $e) {
            // 23P01 = exclusion_violation: orang lain mengambil jam yang sama sepersekian detik lebih dulu.
            if ($e->getCode() === '23P01') {
                return back()->withInput()->with('error', 'Jam ini baru saja diambil. Pilih jam lain.');
            }
            throw $e;
        }

        return redirect()->route('owner.konsultasi.pay', $id);
    }

    // ------------------------------------------------------------------
    // 3. PEMBAYARAN DUMMY QRIS
    // ------------------------------------------------------------------
    public function pay(string $id)
    {
        $this->sweep();
        $c = $this->findOwned($id);
        $pay = DB::table('consultation_payments')->where('consultation_id', $id)->first();

        if ($c->status !== 'menunggu_pembayaran') {
            return redirect()->route('owner.konsultasi.room', $id);
        }
        return view('owner.konsultasi.pay', compact('c', 'pay'));
    }

    public function status(string $id)
    {
        $this->sweep();
        $c = $this->findOwned($id);
        return response()->json(['status' => $c->status]);
    }

    /** Tombol "Simulasi Bayar". Hanya aktif saat APP_DEBUG=true. Ganti dengan webhook Midtrans nanti. */
    public function simulatePay(string $id)
    {
        abort_unless(config('app.debug'), 403);
        $this->sweep();
        $c = $this->findOwned($id);

        $paid = DB::transaction(function () use ($id, $c) {
            if ($c->status !== 'menunggu_pembayaran') {
                return false; // sudah kedaluwarsa / sudah dibayar
            }
            DB::table('consultation_payments')->where('consultation_id', $id)
                ->update(['status' => 'paid', 'paid_at' => now(), 'updated_at' => now()]);
            DB::table('consultations')->where('id', $id)
                ->update(['status' => 'menunggu', 'payment_expires_at' => null, 'updated_at' => now()]);
            return true;
        });

        return response()->json(['ok' => $paid]);
    }

    // ------------------------------------------------------------------
    // 4. DOKTER TERIMA / TOLAK
    // ------------------------------------------------------------------
    public function accept(string $id)
    {
        $n = DB::table('consultations')->where('id', $id)->where('vet_id', $this->userId())
            ->where('status', 'menunggu')->update(['status' => 'diterima', 'updated_at' => now()]);
        return response()->json(['ok' => $n === 1]);
    }

    public function reject(Request $r, string $id)
    {
        $reason = Str::limit((string) $r->input('reason'), 300, '');
        $ok = DB::transaction(function () use ($id, $reason) {
            $n = DB::table('consultations')->where('id', $id)->where('vet_id', $this->userId())
                ->where('status', 'menunggu')
                ->update(['status' => 'ditolak', 'rejection_reason' => $reason, 'updated_at' => now()]);
            if ($n) {
                $this->refund($id);
            }
            return $n === 1;
        });
        return response()->json(['ok' => $ok]);
    }

    // ------------------------------------------------------------------
    // 5. RUANG KONSULTASI (chat 1 jam, dipakai pemilik & dokter)
    // ------------------------------------------------------------------
    public function room(string $id)
    {
        $this->sweep();
        $c = $this->findParticipant($id);
        $isVet = $c->vet_id === $this->userId();
        return view('owner.konsultasi.room', compact('c', 'isVet'));
    }

    public function messages(Request $r, string $id)
    {
        $this->sweep();
        $c = $this->findParticipant($id);
        $this->startIfDue($c);
        $c = $this->findParticipant($id);

        $msgs = DB::table('consultation_messages')->where('consultation_id', $id)
            ->orderBy('created_at')->get(['id', 'sender_id', 'body', 'created_at']);

        return response()->json([
            'status' => $c->status,
            'now' => now()->toIso8601String(),
            'scheduled_at' => Carbon::parse($c->scheduled_at)->toIso8601String(),
            'ends_at' => Carbon::parse($c->ends_at)->toIso8601String(),
            'me' => $this->userId(),
            'messages' => $msgs,
        ]);
    }

    public function send(Request $r, string $id)
    {
        $body = $r->validate(['body' => 'required|string|max:2000'])['body'];
        $this->sweep();
        $c = $this->findParticipant($id);
        $this->startIfDue($c);

        $live = DB::table('consultations')->where('id', $id)->where('status', 'berlangsung')
            ->where('ends_at', '>', now())->exists();
        abort_unless($live, 422, 'Sesi belum dimulai atau sudah berakhir.');

        DB::table('consultation_messages')->insert([
            'consultation_id' => $id, 'sender_id' => $this->userId(), 'message_type' => 'text', 'body' => $body,
        ]);
        return response()->json(['ok' => true]);
    }

    // ------------------------------------------------------------------
    // HELPER
    // ------------------------------------------------------------------
    private function findOwned(string $id)
    {
        return DB::table('consultations')->where('id', $id)->where('owner_id', $this->userId())->first() ?? abort(404);
    }

    private function findParticipant(string $id)
    {
        $me = $this->userId();
        return DB::table('consultations')->where('id', $id)
            ->where(fn ($q) => $q->where('owner_id', $me)->orWhere('vet_id', $me))->first() ?? abort(404);
    }

    /** Saat jam mulai tiba dan sudah diterima dokter -> berlangsung. */
    private function startIfDue(object $c): void
    {
        if ($c->status === 'diterima' && Carbon::parse($c->scheduled_at)->lte(now())) {
            DB::table('consultations')->where('id', $c->id)->where('status', 'diterima')
                ->update(['status' => 'berlangsung', 'started_at' => now(), 'updated_at' => now()]);
        }
    }

    private function refund(string $consultationId): void
    {
        DB::table('consultation_payments')->where('consultation_id', $consultationId)->where('status', 'paid')
            ->update(['status' => 'refunded', 'refunded_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Pembersih "malas" (jalan tiap request). Nanti pindahkan ke scheduler: `php artisan schedule:run` tiap menit.
     */
    private function sweep(): void
    {
        // a) tidak dibayar dalam 10 menit -> slot dibebaskan
        DB::table('consultations')->where('status', 'menunggu_pembayaran')
            ->where('payment_expires_at', '<', now())
            ->update(['status' => 'kedaluwarsa', 'updated_at' => now()]);
        DB::table('consultation_payments')->where('status', 'pending')->where('expires_at', '<', now())
            ->update(['status' => 'expired', 'updated_at' => now()]);

        // b) sudah bayar tapi dokter tidak merespons sampai jam mulai lewat -> kedaluwarsa + refund
        $ids = DB::table('consultations')->where('status', 'menunggu')->where('scheduled_at', '<', now())->pluck('id');
        foreach ($ids as $cid) {
            DB::table('consultations')->where('id', $cid)->update(['status' => 'kedaluwarsa', 'updated_at' => now()]);
            $this->refund($cid);
        }

        // c) lewat jam selesai -> selesai
        DB::table('consultations')->whereIn('status', ['diterima', 'berlangsung'])->where('ends_at', '<', now())
            ->update(['status' => 'selesai', 'ended_at' => DB::raw('ends_at'), 'updated_at' => now()]);
    }
}