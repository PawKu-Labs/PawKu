<?php

namespace App\Http\Controllers;

use App\Support\MitraDisplay;
use App\Support\VetClinicService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Riwayat Booking milik pemilik kucing.
 *
 * PENTING (keamanan): koneksi Laravel memakai role "postgres" yang MELEWATI RLS,
 * jadi setiap query WAJIB memfilter bookings.owner_id = user yang login.
 */
class OwnerBookingController extends Controller
{
    /** Status akhir: booking sudah tidak aktif (dipakai juga untuk hitung "Booking Mendatang"). */
    public const FINAL_STATUSES = ['selesai', 'dibatalkan', 'ditolak', 'kedaluwarsa'];

    /** Label & warna badge. Status di luar daftar ini tetap tampil (label otomatis). */
    private const STATUS_META = [
        'selesai'     => ['Selesai', 'ok'],
        'dibatalkan'  => ['Dibatalkan', 'muted'],
        'ditolak'     => ['Ditolak', 'err'],
        'kedaluwarsa' => ['Kedaluwarsa', 'muted'],
    ];

    public function index(Request $request): View
    {
        $userId = $this->userId($request);

        $status = trim((string) $request->query('status', ''));
        $catId = trim((string) $request->query('cat_id', ''));
        if ($catId !== '' && ! Str::isUuid($catId)) {
            $catId = '';
        }

        try {
            $bookings = DB::table('bookings as b')
                ->leftJoin('cats as c', 'c.id', '=', 'b.cat_id')
                ->leftJoin('mitras as m', 'm.id', '=', 'b.mitra_id')
                ->leftJoin('profiles as dr', 'dr.id', '=', 'b.assigned_doctor_id')
                ->leftJoin('vet_profiles as vp', 'vp.user_id', '=', 'b.assigned_doctor_id')
                ->leftJoin('mitra_members as mm', function ($j) {
                    $j->on('mm.mitra_id', '=', 'b.mitra_id')
                        ->on('mm.user_id', '=', 'b.assigned_doctor_id')
                        ->where('mm.member_role', 'dokter');
                })
                ->where('b.owner_id', $userId)
                ->when($status !== '', fn ($q) => $q->where('b.status', $status))
                ->when($catId !== '', fn ($q) => $q->where('b.cat_id', $catId))
                ->select([
                    'b.id', 'b.status', 'b.notes', 'b.admin_comment', 'b.queue_number',
                    'b.service_name', 'b.service_price',
                    'b.slot_date', 'b.slot_start_time', 'b.slot_end_time',
                    'b.check_in_at', 'b.check_out_at', 'b.created_at',
                    'b.assigned_doctor_id',
                    'c.name as cat_name', 'c.photo_url as cat_photo',
                    'm.name as mitra_name', 'm.mitra_type',
                    'dr.full_name as doctor_name', 'dr.username as doctor_username', 'dr.avatar_url as doctor_avatar',
                    'vp.title_name as doctor_title',
                    DB::raw("coalesce(nullif(btrim(vp.specialization), ''), mm.specialization) as doctor_specialization"),
                ])
                ->orderByRaw('b.slot_date desc nulls last, b.slot_start_time desc nulls last, b.created_at desc')
                ->paginate(10)
                ->withQueryString();

            $cats = DB::table('cats')
                ->where('owner_id', $userId)
                ->orderBy('name')
                ->get(['id', 'name']);

            // Opsi filter diambil dari status yang benar-benar ada di data user ini.
            $statuses = DB::table('bookings')
                ->where('owner_id', $userId)
                ->whereNotNull('status')
                ->distinct()
                ->orderBy('status')
                ->pluck('status')
                ->map(fn ($s) => [
                    'value' => $s,
                    'label' => self::STATUS_META[$s][0] ?? Str::headline($s),
                ]);
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Riwayat booking tidak dapat dimuat. Coba lagi.');
        }

        $bookings->getCollection()->transform(function ($b) {
            [$label, $tone] = self::STATUS_META[$b->status]
                ?? [Str::headline((string) ($b->status ?: 'Tidak diketahui')), 'info'];

            $b->status_label = $label;
            $b->status_tone = $tone;
            $b->date_label = $b->slot_date
                ? Carbon::parse($b->slot_date)->locale('id')->translatedFormat('l, d F Y')
                : null;
            $b->time_label = $b->slot_start_time
                ? substr($b->slot_start_time, 0, 5).($b->slot_end_time ? ' – '.substr($b->slot_end_time, 0, 5) : '')
                : null;
            $b->created_label = $b->created_at
                ? Carbon::parse($b->created_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i')
                : null;
            $b->check_in_label = $b->check_in_at
                ? Carbon::parse($b->check_in_at)->timezone('Asia/Jakarta')->format('H:i')
                : null;
            $b->check_out_label = $b->check_out_at
                ? Carbon::parse($b->check_out_at)->timezone('Asia/Jakarta')->format('H:i')
                : null;
            $b->price_label = $b->service_price !== null
                ? 'Rp '.number_format((float) $b->service_price, 0, ',', '.')
                : null;
            $b->doctor_display = null;
            if (! empty($b->assigned_doctor_id)) {
                $baseDoc = trim((string) ($b->doctor_name ?: $b->doctor_username ?: 'Dokter'));
                $docPrefix = str_starts_with(mb_strtolower($baseDoc), 'drh.') ? $baseDoc : 'drh. '.$baseDoc;
                $docTitle = trim((string) ($b->doctor_title ?? ''));
                $b->doctor_display = $docTitle !== '' ? $docPrefix.', '.$docTitle : $docPrefix;
            }

            return $b;
        });

        return view('owner.bookings.index', [
            'bookings' => $bookings,
            'cats' => $cats,
            'statuses' => $statuses,
            'filtered' => $status !== '' || $catId !== '',
            'status' => $status,
            'catId' => $catId,
        ]);
    }

    /** Halaman buat booking konsultasi klinik dengan pemilihan dokter & jadwal. */
    public function create(Request $request, string $mitra): View
    {
        abort_unless(Str::isUuid($mitra), 404);
        $userId = $this->userId($request);

        try {
            $clinic = DB::table('mitras')
                ->where('id', strtolower($mitra))
                ->where('status', 'approved')
                ->where('mitra_type', 'PAW_HEALTH')
                ->select('id', 'name', 'address', 'logo_url', 'photo_url', 'mitra_type')
                ->first();
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Data klinik tidak dapat dimuat. Coba lagi.');
        }

        abort_if(! $clinic, 404, 'Klinik tidak ditemukan atau belum tersedia.');

        $clinic = MitraDisplay::prepare($clinic);

        $services = DB::table('mitra_services')
            ->where('mitra_id', $clinic->id)
            ->where('is_active', true)
            ->orderBy('price')
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'duration_minutes']);

        $doctors = VetClinicService::activeDoctorsForClinic((string) $clinic->id);

        $cats = DB::table('cats')
            ->where('owner_id', $userId)
            ->orderBy('name')
            ->get(['id', 'name', 'breed', 'photo_url']);

        return view('owner.bookings.create', [
            'clinic' => $clinic,
            'services' => $services,
            'doctors' => $doctors,
            'cats' => $cats,
            'selectedDoctorId' => strtolower((string) $request->query('doctor_id', '')),
            'selectedServiceId' => strtolower((string) $request->query('service_id', '')),
        ]);
    }

    /** Endpoint JSON slot waktu tersedia untuk dokter & layanan tertentu. */
    public function slots(Request $request, string $mitra): JsonResponse
    {
        abort_unless(Str::isUuid($mitra), 404);
        $this->userId($request);

        $data = $request->validate([
            'service_id' => ['required', 'uuid'],
            'doctor_id' => ['required', 'uuid'],
        ]);

        $mitraId = strtolower($mitra);
        $serviceId = strtolower($data['service_id']);
        $doctorId = strtolower($data['doctor_id']);

        $clinicValid = DB::table('mitras')
            ->where('id', $mitraId)
            ->where('status', 'approved')
            ->where('mitra_type', 'PAW_HEALTH')
            ->exists();

        if (! $clinicValid) {
            return response()->json(['message' => 'Klinik tidak ditemukan.'], 404);
        }

        $serviceValid = DB::table('mitra_services')
            ->where('id', $serviceId)
            ->where('mitra_id', $mitraId)
            ->where('is_active', true)
            ->exists();

        if (! $serviceValid) {
            return response()->json(['message' => 'Layanan tidak tersedia di klinik ini.'], 422);
        }

        if (! VetClinicService::isDoctorActiveInClinic($doctorId, $mitraId)) {
            return response()->json(['message' => 'Dokter tidak aktif atau belum terverifikasi di klinik ini.'], 422);
        }

        $slots = VetClinicService::availableSlotsForDoctor($mitraId, $serviceId, $doctorId);

        return response()->json([
            'slots' => $slots->values(),
        ]);
    }

    /** Simpan booking konsultasi dengan dokter pilihan owner pet. */
    public function store(Request $request): RedirectResponse
    {
        $userId = $this->userId($request);

        $data = $request->validate([
            'mitra_id' => ['required', 'uuid'],
            'service_id' => ['required', 'uuid'],
            'doctor_id' => ['required', 'uuid'],
            'slot_id' => ['required', 'uuid'],
            'cat_id' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'mitra_id.required' => 'Klinik wajib dipilih.',
            'service_id.required' => 'Layanan konsultasi wajib dipilih.',
            'doctor_id.required' => 'Dokter hewan wajib dipilih.',
            'slot_id.required' => 'Tanggal dan slot waktu wajib dipilih.',
            'cat_id.required' => 'Kucing wajib dipilih.',
        ]);

        $mitraId = strtolower($data['mitra_id']);
        $serviceId = strtolower($data['service_id']);
        $doctorId = strtolower($data['doctor_id']);
        $slotId = strtolower($data['slot_id']);
        $catId = strtolower($data['cat_id']);
        $notes = trim((string) ($data['notes'] ?? '')) ?: null;

        try {
            VetClinicService::writeAsUser($userId, function () use ($userId, $mitraId, $serviceId, $doctorId, $slotId, $catId, $notes) {
                $catOwned = DB::table('cats')
                    ->where('id', $catId)
                    ->where('owner_id', $userId)
                    ->exists();
                if (! $catOwned) {
                    throw new \RuntimeException('Kucing yang dipilih bukan milik akun Anda.');
                }

                $clinicValid = DB::table('mitras')
                    ->where('id', $mitraId)
                    ->where('status', 'approved')
                    ->where('mitra_type', 'PAW_HEALTH')
                    ->exists();
                if (! $clinicValid) {
                    throw new \RuntimeException('Klinik tidak tersedia untuk booking.');
                }

                $service = DB::table('mitra_services')
                    ->where('id', $serviceId)
                    ->where('mitra_id', $mitraId)
                    ->where('is_active', true)
                    ->first(['id', 'name', 'price']);
                if (! $service) {
                    throw new \RuntimeException('Layanan tidak aktif atau tidak ditemukan di klinik ini.');
                }

                if (! VetClinicService::isDoctorActiveInClinic($doctorId, $mitraId)) {
                    throw new \RuntimeException('Dokter yang dipilih tidak aktif atau belum terverifikasi di klinik ini.');
                }

                $slot = DB::table('service_slots')
                    ->where('id', $slotId)
                    ->where('service_id', $serviceId)
                    ->lockForUpdate()
                    ->first();
                if (! $slot || ! $slot->is_active) {
                    throw new \RuntimeException('Slot waktu tidak tersedia.');
                }

                $nowWib = Carbon::now(VetClinicService::TZ);
                if ($slot->date < $nowWib->toDateString()
                    || ($slot->date === $nowWib->toDateString() && (string) $slot->end_time <= $nowWib->format('H:i:s'))) {
                    throw new \RuntimeException('Slot waktu yang dipilih sudah lewat.');
                }

                if (DB::getDriverName() === 'pgsql') {
                    DB::select("select pg_advisory_xact_lock(hashtext('vet_booking:' || ?))", [$doctorId]);
                }

                $used = DB::table('bookings')
                    ->where('slot_id', $slot->id)
                    ->whereNotIn('status', VetClinicService::INACTIVE_BOOKING_STATUSES)
                    ->count();
                $maxCap = max(1, (int) ($slot->max_capacity ?? 1));
                if ($used >= $maxCap) {
                    throw new \RuntimeException('Kuota slot waktu ini sudah penuh.');
                }

                if (! VetClinicService::doctorCoversSlot($doctorId, $mitraId, (string) $slot->date, (string) $slot->start_time, (string) $slot->end_time)) {
                    throw new \RuntimeException('Dokter tidak memiliki jadwal praktik pada slot waktu tersebut.');
                }

                if (VetClinicService::doctorHasConflictingBooking($doctorId, (string) $slot->date, (string) $slot->start_time, (string) $slot->end_time)) {
                    throw new \RuntimeException('Dokter sudah memiliki booking lain pada slot waktu tersebut. Silakan pilih jadwal lain.');
                }

                $catAlreadyBooked = DB::table('bookings')
                    ->where('slot_id', $slot->id)
                    ->where('cat_id', $catId)
                    ->whereNotIn('status', VetClinicService::INACTIVE_BOOKING_STATUSES)
                    ->exists();
                if ($catAlreadyBooked) {
                    throw new \RuntimeException('Kucing ini sudah memiliki booking aktif pada slot yang sama.');
                }

                $nextQueue = (int) DB::table('bookings')
                    ->where('slot_id', $slot->id)
                    ->whereNotIn('status', VetClinicService::INACTIVE_BOOKING_STATUSES)
                    ->max('queue_number') + 1;

                DB::table('bookings')->insert([
                    'id' => Str::uuid()->toString(),
                    'slot_id' => $slot->id,
                    'cat_id' => $catId,
                    'owner_id' => $userId,
                    'mitra_id' => $mitraId,
                    'service_id' => $serviceId,
                    'service_name' => $service->name,
                    'service_price' => $service->price,
                    'slot_date' => $slot->date,
                    'slot_start_time' => $slot->start_time,
                    'slot_end_time' => $slot->end_time,
                    'queue_number' => $nextQueue,
                    'status' => 'menunggu',
                    'assigned_doctor_id' => $doctorId,
                    'notes' => $notes,
                    'created_at' => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', $this->friendlyBookingError($e));
        }

        return redirect()
            ->route('owner.bookings.index')
            ->with('success', 'Booking konsultasi berhasil dikirim! Menunggu konfirmasi dari admin klinik.');
    }

    /** Batalkan booking yang masih menunggu oleh pemilik kucing. */
    public function cancel(Request $request, string $booking): RedirectResponse
    {
        abort_unless(Str::isUuid($booking), 404);
        $userId = $this->userId($request);

        $row = DB::table('bookings')
            ->where('id', strtolower($booking))
            ->where('owner_id', $userId)
            ->first(['id', 'status']);

        abort_if(! $row, 404);

        if ($row->status !== 'menunggu') {
            return back()->with('error', 'Hanya booking yang masih menunggu yang dapat dibatalkan.');
        }

        try {
            VetClinicService::writeAsUser($userId, function () use ($row) {
                DB::table('bookings')
                    ->where('id', $row->id)
                    ->where('status', 'menunggu')
                    ->update(['status' => 'dibatalkan']);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal membatalkan booking. Coba lagi.');
        }

        return back()->with('success', 'Booking berhasil dibatalkan.');
    }

    private function friendlyBookingError(\Throwable $e): string
    {
        $known = [
            'Dokter tidak terdaftar atau belum aktif di klinik ini',
            'Dokter tidak praktik pada jam tersebut',
            'Dokter sudah punya booking di jam tersebut',
            'Kuota jadwal ini sudah penuh',
            'Jadwal ini sudah ditutup',
            'Jadwal ini sudah tidak tersedia',
            'Layanan ini sedang tidak tersedia',
        ];
        foreach ($known as $msg) {
            if (str_contains($e->getMessage(), $msg)) {
                return $msg.'.';
            }
        }

        return 'Gagal menyimpan booking. Periksa kembali pilihan Anda dan coba lagi.';
    }

    private function userId(Request $request): string
    {
        $id = (string) $request->session()->get('supabase.user.id', '');
        abort_if(! Str::isUuid($id), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $id;
    }
}