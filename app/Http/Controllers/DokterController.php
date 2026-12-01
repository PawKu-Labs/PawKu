<?php

namespace App\Http\Controllers;

use App\Support\MitraDisplay;
use App\Support\VetClinicService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Portal Dokter Hewan.
 *
 * Akses: user yang terdaftar sebagai dokter (member_role = 'dokter') di minimal
 * satu klinik PAW_HEALTH yang sudah disetujui.
 *
 * Session keys yang digunakan:
 *  - supabase.user.id           → UUID akun Supabase
 *  - supabase.profile           → baris profil
 *  - dokter.active_clinic       → UUID klinik aktif (dipilih via switch)
 *
 * Penulisan ke database dibungkus writeAsUser() agar auth.uid() terbaca trigger.
 */
class DokterController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    private const PER_PAGE = 20;

    // ─── Dashboard ───────────────────────────────────────────────────

    public function dashboard(Request $request): View|RedirectResponse
    {
        $clinics = $this->clinicsOf($request);
        if ($clinics->isEmpty()) {
            return redirect()
                ->route('dokter.klinik')
                ->with('info', 'Anda belum terhubung dengan klinik aktif. Ajukan bergabung ke klinik atau terima undangan yang masuk.');
        }

        [$membership, $clinic, $clinics] = $this->resolveDoctor($request);

        $now = Carbon::now(self::TZ);
        $today = $now->toDateString();
        $weekEnd = $now->copy()->addDays(6)->toDateString();

        $userId = $this->userId($request);

        // Statistik hari ini
        $stats = $this->safe(function () use ($clinic, $userId, $today) {
            return DB::table('bookings as b')
                ->where('b.mitra_id', $clinic->id)
                ->where('b.assigned_doctor_id', $userId)
                ->selectRaw("
                    count(*) filter (where b.slot_date = ?::date and b.status not in ('ditolak','dibatalkan','kedaluwarsa')) as antrian,
                    count(*) filter (where b.slot_date = ?::date and b.status = 'selesai') as selesai,
                    count(*) filter (where b.assigned_doctor_id = ? and b.status not in ('ditolak','dibatalkan','kedaluwarsa','selesai')) as draft,
                    0 as kontrol
                ", [$today, $today, $userId])
                ->first();
        }, null);

        // Hitung kontrol minggu ini dari medical_records
        $kontrolCount = $this->safe(fn() => DB::table('medical_records')
            ->where('author_id', $userId)
            ->where('mitra_id', $clinic->id)
            ->whereNotNull('next_visit_date')
            ->whereBetween('next_visit_date', [$today, $weekEnd])
            ->count(), 0);

        $statsData = [
            'antrian' => (int) ($stats->antrian ?? 0),
            'selesai' => (int) ($stats->selesai ?? 0),
            'draft' => $this->safe(fn() => DB::table('medical_records')
                ->where('author_id', $userId)
                ->where('mitra_id', $clinic->id)
                ->where('status', 'draft')
                ->count(), 0),
            'kontrol' => $kontrolCount,
        ];

        // Antrian hari ini (booking yang di-assign ke dokter ini)
        $antrian = $this->safe(fn() => DB::table('bookings as b')
            ->leftJoin('cats as c', 'c.id', '=', 'b.cat_id')
            ->leftJoin('profiles as p', 'p.id', '=', 'b.owner_id')
            ->leftJoin('cat_health_conditions as chc', function ($j) {
                $j->on('chc.cat_id', '=', 'c.id')
                    ->where('chc.condition_type', 'alergi')
                    ->where('chc.is_active', true);
            })
            ->where('b.mitra_id', $clinic->id)
            ->where('b.assigned_doctor_id', $userId)
            ->where('b.slot_date', $today)
            ->whereNotIn('b.status', ['ditolak', 'dibatalkan', 'kedaluwarsa'])
            ->select(
                'b.id',
                'b.slot_start_time',
                'b.service_name',
                'b.status',
                'c.id as cat_id',
                'c.name as cat_name',
                'c.breed as cat_breed',
                'p.full_name as owner_name',
                'p.username as owner_username',
            )
            ->selectRaw("string_agg(distinct chc.condition_name, ', ') as alergi_list")
            ->groupBy(
                'b.id',
                'b.slot_start_time',
                'b.service_name',
                'b.status',
                'c.id',
                'c.name',
                'c.breed',
                'p.full_name',
                'p.username',
            )
            ->orderByRaw('b.slot_start_time asc nulls last')
            ->orderBy('b.id')
            ->limit(10)
            ->get(), collect());

        // Draf rekam medis belum final
        $draftList = $this->safe(fn() => DB::table('medical_records as mr')
            ->leftJoin('cats as c', 'c.id', '=', 'mr.cat_id')
            ->where('mr.author_id', $userId)
            ->where('mr.mitra_id', $clinic->id)
            ->where('mr.status', 'draft')
            ->select(
                'mr.id',
                'c.name as cat_name',
                'mr.created_at',
                'mr.chief_complaint',
            )
            ->orderByDesc('mr.created_at')
            ->limit(5)
            ->get(), collect());

        // Jadwal kontrol & vaksin minggu ini
        $kontrol = $this->safe(fn() => DB::table('medical_records as mr')
            ->leftJoin('cats as c', 'c.id', '=', 'mr.cat_id')
            ->where('mr.author_id', $userId)
            ->where('mr.mitra_id', $clinic->id)
            ->whereNotNull('mr.next_visit_date')
            ->whereBetween('mr.next_visit_date', [$today, $weekEnd])
            ->select(
                'c.name as cat_name',
                'mr.next_visit_date',
                'mr.follow_up_advice',
                'mr.diagnosis_primary',
            )
            ->orderBy('mr.next_visit_date')
            ->limit(5)
            ->get(), collect());

        // Session data untuk layout
        $this->syncLayoutSession($request, $clinics, $clinic, $membership);

        return view('dokter.dashboard', [
            'stats' => $statsData,
            'antrian' => $antrian->map(fn($a) => $this->formatAntrianRow($a)),
            'draftList' => $draftList->map(fn($d) => [
                'cat' => $d->cat_name ?? 'Kucing',
                'tanggal' => $this->formatTanggal($d->created_at),
                'keluhan' => $d->chief_complaint ?? '-',
            ]),
            'kontrol' => $kontrol->map(fn($k) => [
                'cat' => $k->cat_name ?? 'Kucing',
                'tanggal' => $this->formatDate($k->next_visit_date),
                'alasan' => $k->follow_up_advice ?: ($k->diagnosis_primary ? 'Kontrol ' . $k->diagnosis_primary : 'Kontrol'),
            ]),
        ]);
    }

    // ─── Pasien & Antrian ────────────────────────────────────────────

    public function pasien(Request $request): View
    {
        [$membership, $clinic, $clinics] = $this->resolveDoctor($request);

        $userId = $this->userId($request);
        $today = Carbon::now(self::TZ)->toDateString();
        $q = trim((string) $request->query('q', ''));

        // Antrian hari ini
        $antrian = $this->safe(fn() => DB::table('bookings as b')
            ->leftJoin('cats as c', 'c.id', '=', 'b.cat_id')
            ->leftJoin('profiles as p', 'p.id', '=', 'b.owner_id')
            ->leftJoin('cat_health_conditions as chc', function ($j) {
                $j->on('chc.cat_id', '=', 'c.id')
                    ->where('chc.condition_type', 'alergi')
                    ->where('chc.is_active', true);
            })
            ->where('b.mitra_id', $clinic->id)
            ->where('b.assigned_doctor_id', $userId)
            ->where('b.slot_date', $today)
            ->whereNotIn('b.status', ['ditolak', 'dibatalkan', 'kedaluwarsa'])
            ->select(
                'b.id',
                'b.slot_start_time',
                'b.service_name',
                'b.status',
                'c.id as cat_id',
                'c.name as cat_name',
                'c.breed as cat_breed',
                'c.birth_date',
                'c.gender',
                'c.is_neutered',
                'p.full_name as owner_name',
                'p.username as owner_username',
            )
            ->selectRaw("string_agg(distinct chc.condition_name, ', ') as alergi_list")
            ->groupBy(
                'b.id',
                'b.slot_start_time',
                'b.service_name',
                'b.status',
                'c.id',
                'c.name',
                'c.breed',
                'c.birth_date',
                'c.gender',
                'c.is_neutered',
                'p.full_name',
                'p.username',
            )
            ->orderByRaw('b.slot_start_time asc nulls last')
            ->orderBy('b.id')
            ->get(), collect());

        // Semua pasien yang pernah diperiksa dokter ini di klinik ini
        $pasienQuery = DB::table('medical_records as mr')
            ->join('cats as c', 'c.id', '=', 'mr.cat_id')
            ->join('profiles as p', 'p.id', '=', 'c.owner_id')
            ->leftJoin('cat_health_conditions as chc', function ($j) {
                $j->on('chc.cat_id', '=', 'c.id')
                    ->where('chc.condition_type', 'kronis')
                    ->where('chc.is_active', true);
            })
            ->where('mr.author_id', $userId)
            ->where('mr.mitra_id', $clinic->id);

        if ($q !== '') {
            $like = '%' . $q . '%';
            $pasienQuery->where(function ($w) use ($like) {
                $w->whereRaw('lower(c.name) like lower(?)', [$like])
                    ->orWhereRaw('lower(p.full_name) like lower(?)', [$like])
                    ->orWhereRaw('lower(p.username) like lower(?)', [$like]);
            });
        }

        $pasien = $this->safe(fn() => $pasienQuery
            ->select(
                'c.id',
                'c.name as nama',
                'c.breed as ras',
                'c.gender',
                'c.birth_date',
                'c.is_neutered',
                'c.weight as berat',
                'p.full_name as owner',
                'p.username as owner_username',
            )
            ->selectRaw("string_agg(distinct chc.condition_name, ', ') as kondisi")
            ->groupBy('c.id', 'c.name', 'c.breed', 'c.gender', 'c.birth_date', 'c.is_neutered', 'c.weight', 'p.full_name', 'p.username')
            ->orderBy('c.name')
            ->get(), collect());

        $this->syncLayoutSession($request, $clinics, $clinic, $membership);

        return view('dokter.index', [
            'antrian' => $antrian->map(fn($a) => $this->formatAntrianRowFull($a)),
            'pasien' => $pasien->map(fn($p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'ras' => $p->ras ?? 'Domestik',
                'jk' => $p->gender === 'betina' ? 'Betina' : 'Jantan',
                'steril' => $p->is_neutered ? 'Sudah' : 'Belum',
                'berat' => $p->berat ? number_format((float) $p->berat, 1, ',', '') : '-',
                'owner' => $p->owner ?? $p->owner_username ?? '-',
                'kondisi' => $p->kondisi ? explode(', ', $p->kondisi) : [],
            ])->values()->toArray(),
            'q' => $q,
        ]);
    }

    public function pasienShow(Request $request, string $id): View
    {
        [$membership, $clinic, $clinics] = $this->resolveDoctor($request);

        $userId = $this->userId($request);

        // Ambil data kucing
        $cat = $this->safe(fn() => DB::table('cats as c')
            ->join('profiles as p', 'p.id', '=', 'c.owner_id')
            ->where('c.id', strtolower($id))
            ->select(
                'c.id',
                'c.name',
                'c.breed',
                'c.birth_date',
                'c.gender',
                'c.is_neutered',
                'c.weight',
                'c.color',
                'c.microchip_id',
                'c.blood_type',
                'c.photo_url',
                'p.full_name as owner_name',
                'p.username as owner_username',
                'c.owner_id',
            )
            ->first(), null);

        abort_if(!$cat, 404, 'Pasien tidak ditemukan.');

        // Verifikasi akses: dokter pernah menangani kucing ini di klinik ini,
        // atau pemilik memberikan akses via medical_record_access
        $hasAccess = $this->safe(function () use ($userId, $clinic, $cat) {
            $handledBefore = DB::table('medical_records')
                ->where('cat_id', $cat->id)
                ->where('mitra_id', $clinic->id)
                ->where('author_id', $userId)
                ->exists();

            if ($handledBefore) {
                return true;
            }

            // Atau booking yang di-assign ke dokter ini
            $assignedBooking = DB::table('bookings')
                ->where('cat_id', $cat->id)
                ->where('mitra_id', $clinic->id)
                ->where('assigned_doctor_id', $userId)
                ->exists();

            if ($assignedBooking) {
                return true;
            }

            // Atau akses diberikan owner
            return DB::table('medical_record_access')
                ->where('cat_id', $cat->id)
                ->where('mitra_id', $clinic->id)
                ->whereNull('revoked_at')
                ->where(function ($w) {
                    $w->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->exists();
        }, false);

        abort_if(!$hasAccess, 403, 'Anda tidak memiliki akses ke riwayat pasien ini.');

        $umur = $this->hitungUmur($cat->birth_date);

        $catData = [
            'id' => $cat->id,
            'nama' => $cat->name,
            'ras' => $cat->breed ?? 'Domestik',
            'umur' => $umur,
            'jk' => $cat->gender === 'betina' ? 'Betina' : 'Jantan',
            'steril' => $cat->is_neutered ? 'Sudah' : 'Belum',
            'berat' => $cat->weight ? number_format((float) $cat->weight, 1, ',', '') : '-',
            'warna' => $cat->color ?? '-',
            'microchip' => $cat->microchip_id ?: '-',
            'golongan' => $cat->blood_type ?: '-',
            'owner' => $cat->owner_name ?? $cat->owner_username ?? '-',
            'alergi' => [],
            'kondisi' => [],
        ];

        // Ambil alergi
        $catData['alergi'] = $this->safe(fn() => DB::table('cat_health_conditions')
            ->where('cat_id', $cat->id)
            ->where('condition_type', 'alergi')
            ->where('is_active', true)
            ->pluck('condition_name')
            ->toArray(), []);

        // Ambil kondisi kronis
        $catData['kondisi'] = $this->safe(fn() => DB::table('cat_health_conditions')
            ->where('cat_id', $cat->id)
            ->where('condition_type', 'kronis')
            ->where('is_active', true)
            ->pluck('condition_name')
            ->toArray(), []);

        // Timeline: rekam medis + catatan owner + vaksin
        $timeline = $this->buildTimeline($cat->id, $clinic->id);

        // Dokumen dari owner (medical_attachments dengan uploader_role = 'owner')
        $attachments = $this->safe(fn() => DB::table('medical_attachments')
            ->where('cat_id', $cat->id)
            ->where('uploader_role', 'owner')
            ->select('id', 'file_name', 'file_type', 'verification_status', 'created_at')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(), collect());

        // Log akses
        $this->safe(function () use ($userId, $cat) {
            DB::table('medical_record_access_logs')->insert([
                'id' => Str::uuid()->toString(),
                'cat_id' => $cat->id,
                'accessor_id' => $userId,
                'action' => 'view',
                'created_at' => now(),
            ]);
        }, null);

        $this->syncLayoutSession($request, $clinics, $clinic, $membership);

        return view('dokter.show', [
            'cat' => $catData,
            'timeline' => $timeline,
            'attachments' => $attachments,
        ]);
    }

    // ─── Pemeriksaan Baru ────────────────────────────────────────────

    /**
     * PERBAIKAN:
     *  - Sumber pasien diperluas: booking aktif (menunggu/dikonfirmasi/dilayani)
     *    mulai kemarin ke depan, bukan hanya booking hari ini.
     *  - Tidak lagi 404 saat daftar kosong; redirect ke halaman pasien dengan pesan.
     *  - Exception query dilaporkan ke log (lihat storage/logs/laravel.log).
     */
    public function pemeriksaanCreate(Request $request): View|RedirectResponse
    {
        [$membership, $clinic, $clinics] = $this->resolveDoctor($request);

        $userId = $this->userId($request);
        $since = Carbon::now(self::TZ)->subDay()->toDateString();
        $selectedCat = strtolower((string) $request->query('cat', ''));
        $bookingId = strtolower((string) $request->query('booking', ''));

        // Kucing yang bisa diperiksa: dari booking aktif + yang pernah ditangani
        $daftarKucing = $this->safe(function () use ($userId, $clinic, $since) {
            // Kucing dari booking aktif yang di-assign ke dokter ini
            $fromBooking = DB::table('bookings as b')
                ->join('cats as c', 'c.id', '=', 'b.cat_id')
                ->join('profiles as p', 'p.id', '=', 'b.owner_id')
                ->where('b.mitra_id', $clinic->id)
                ->where('b.assigned_doctor_id', $userId)
                ->whereIn('b.status', ['menunggu', 'dikonfirmasi', 'dilayani'])
                ->where('b.slot_date', '>=', $since)
                ->select(
                    'c.id',
                    'c.name',
                    'c.breed',
                    'c.birth_date',
                    'c.gender',
                    'c.is_neutered',
                    'c.weight',
                    'c.color',
                    'c.microchip_id',
                    'c.blood_type',
                    'p.full_name as owner',
                    'p.username as owner_username',
                    'b.id as booking_id',
                )
                ->orderBy('b.slot_date')
                ->orderByRaw('b.slot_start_time asc nulls last')
                ->get()
                ->unique('id')
                ->values();

            // Kucing yang pernah ditangani dokter ini
            $fromRecords = DB::table('medical_records as mr')
                ->join('cats as c', 'c.id', '=', 'mr.cat_id')
                ->join('profiles as p', 'p.id', '=', 'c.owner_id')
                ->where('mr.author_id', $userId)
                ->where('mr.mitra_id', $clinic->id)
                ->when($fromBooking->isNotEmpty(), function ($q) use ($fromBooking) {
                    $q->whereNotIn('c.id', $fromBooking->pluck('id')->all());
                })
                ->select(
                    'c.id',
                    'c.name',
                    'c.breed',
                    'c.birth_date',
                    'c.gender',
                    'c.is_neutered',
                    'c.weight',
                    'c.color',
                    'c.microchip_id',
                    'c.blood_type',
                    'p.full_name as owner',
                    'p.username as owner_username',
                )
                ->selectRaw('null::uuid as booking_id')
                ->groupBy(
                    'c.id',
                    'c.name',
                    'c.breed',
                    'c.birth_date',
                    'c.gender',
                    'c.is_neutered',
                    'c.weight',
                    'c.color',
                    'c.microchip_id',
                    'c.blood_type',
                    'p.full_name',
                    'p.username',
                )
                ->get();

            return $fromBooking->concat($fromRecords)->values();
        }, collect());

        // Tidak ada pasien: jangan 404, arahkan dengan pesan yang jelas
        if ($daftarKucing->isEmpty()) {
            return redirect()
                ->route('dokter.pasien')
                ->with('error', 'Belum ada pasien yang bisa diperiksa. Tunggu booking diteruskan admin klinik.');
        }

        // Pilih kucing aktif
        $cat = null;
        if ($selectedCat !== '') {
            $cat = $daftarKucing->first(fn($k) => strtolower((string) $k->id) === $selectedCat);
        }
        if (!$cat && $bookingId !== '') {
            $cat = $daftarKucing->first(fn($k) => strtolower((string) ($k->booking_id ?? '')) === $bookingId);
        }
        if (!$cat) {
            $cat = $daftarKucing->first();
        }

        // Map ke format view
        $kucingMap = [];
        foreach ($daftarKucing as $k) {
            $kucingMap[$k->id] = $this->mapCatToViewFormat($k);
        }

        $catView = $kucingMap[$cat->id] ?? $this->mapCatToViewFormat($cat);

        // Ambil alergi & kondisi kronis
        $catView['alergi'] = $this->safe(fn() => DB::table('cat_health_conditions')
            ->where('cat_id', $cat->id)
            ->where('condition_type', 'alergi')
            ->where('is_active', true)
            ->pluck('condition_name')
            ->toArray(), []);

        $catView['kondisi'] = $this->safe(fn() => DB::table('cat_health_conditions')
            ->where('cat_id', $cat->id)
            ->whereIn('condition_type', ['kronis', 'kondisi_khusus'])
            ->where('is_active', true)
            ->pluck('condition_name')
            ->toArray(), []);

        // Ambil daftar diagnosis dari catalog
        $diagnosisList = $this->safe(fn() => DB::table('diagnosis_catalog')
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name')
            ->toArray(), []);

        // Ambil daftar obat dari catalog
        $drugList = $this->safe(fn() => DB::table('drug_catalog')
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name')
            ->toArray(), []);

        $this->syncLayoutSession($request, $clinics, $clinic, $membership);

        return view('dokter.create', [
            'cat' => $catView,
            'daftarKucing' => $kucingMap,
            'diagnosisList' => $diagnosisList,
            'drugList' => $drugList,
            'bookingId' => $cat->booking_id ?? null,
        ]);
    }

    public function pemeriksaanStore(Request $request): RedirectResponse
    {
        [$membership, $clinic] = $this->resolveDoctor($request);

        // Periksa verifikasi
        if ($membership->verification_status !== 'verified') {
            return back()->with('error', 'Anda belum terverifikasi. Lengkapi data di Profil Praktik.')->withInput();
        }

        $userId = $this->userId($request);
        $isFinal = $request->input('action') === 'final';

        $data = $request->validate([
            'cat_id' => ['required', 'uuid'],
            'booking_id' => ['nullable', 'uuid'],
            'keluhan' => ['required', 'string', 'max:500'],
            'anamnesis' => ['nullable', 'string', 'max:2000'],
            'berat' => ['nullable', 'numeric', 'min:0.01', 'max:50'],
            'suhu' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'denyut_jantung' => ['nullable', 'integer', 'min:20', 'max:400'],
            'laju_napas' => ['nullable', 'integer', 'min:5', 'max:200'],
            'bcs' => ['nullable', 'integer', 'min:1', 'max:9'],
            'mukosa' => ['nullable', 'string', 'max:100'],
            'hidrasi' => ['nullable', 'string', 'max:100'],
            'temuan' => ['nullable', 'string', 'max:3000'],
            'diagnosis_utama' => ['required', 'string', 'max:300'],
            'diagnosis_banding' => ['nullable', 'string', 'max:300'],
            'keparahan' => ['nullable', 'in:ringan,sedang,berat,kritis'],
            'asesmen' => ['nullable', 'string', 'max:3000'],
            'tindakan' => ['nullable', 'string', 'max:300'],
            'kategori_tindakan' => ['nullable', 'string', 'max:100'],
            'catatan_tindakan' => ['nullable', 'string', 'max:3000'],
            'tanggal_kontrol' => ['nullable', 'date', 'after:today'],
            'vaksin_berikutnya' => ['nullable', 'date', 'after:today'],
            'anjuran' => ['nullable', 'string', 'max:3000'],
            'internal_notes' => ['nullable', 'string', 'max:3000'],
            'resep' => ['nullable', 'array', 'max:20'],
            'resep.*.obat' => ['nullable', 'string', 'max:200'],
            'resep.*.dosis' => ['nullable', 'string', 'max:100'],
            'resep.*.rute' => ['nullable', 'string', 'max:50'],
            'resep.*.frekuensi' => ['nullable', 'string', 'max:100'],
            'resep.*.hari' => ['nullable', 'integer', 'min:1', 'max:365'],
        ], [
            'cat_id.required' => 'Pilih pasien terlebih dahulu.',
            'keluhan.required' => 'Keluhan utama wajib diisi.',
            'diagnosis_utama.required' => 'Diagnosis utama wajib diisi.',
            'berat.min' => 'Berat badan harus lebih dari 0.',
            'suhu.min' => 'Suhu minimal 30°C.',
            'suhu.max' => 'Suhu maksimal 45°C.',
        ]);

        // Verifikasi kucing ada
        $catExists = $this->safe(fn() => DB::table('cats')->where('id', strtolower($data['cat_id']))->exists(), false);
        abort_if(!$catExists, 404, 'Data kucing tidak ditemukan.');

        try {
            $this->writeAsUser($request, function () use ($data, $userId, $clinic, $isFinal) {
                $recordId = Str::uuid()->toString();

                // Simpan rekam medis
                DB::table('medical_records')->insert([
                    'id' => $recordId,
                    'cat_id' => strtolower($data['cat_id']),
                    'mitra_id' => $clinic->id,
                    'booking_id' => !empty($data['booking_id']) ? strtolower($data['booking_id']) : null,
                    'author_id' => $userId,
                    'source_type' => 'dokter',
                    'visit_at' => now(),
                    'chief_complaint' => $data['keluhan'],
                    'anamnesis' => $data['anamnesis'] ?? null,
                    'weight_kg' => $data['berat'] ?? null,
                    'temperature_c' => $data['suhu'] ?? null,
                    'heart_rate_bpm' => $data['denyut_jantung'] ?? null,
                    'respiratory_rate' => $data['laju_napas'] ?? null,
                    'body_condition_score' => $data['bcs'] ?? null,
                    'mucous_membrane' => $data['mukosa'] ?? null,
                    'hydration_status' => $data['hidrasi'] ?? null,
                    'physical_exam_notes' => $data['temuan'] ?? null,
                    'diagnosis_primary' => $data['diagnosis_utama'],
                    'diagnosis_differential' => $data['diagnosis_banding'] ?? null,
                    'severity' => $data['keparahan'] ?? null,
                    'plan' => $data['asesmen'] ?? null,
                    'follow_up_advice' => $data['anjuran'] ?? null,
                    'next_visit_date' => $data['tanggal_kontrol'] ?? null,
                    'internal_notes' => $data['internal_notes'] ?? null,
                    'status' => $isFinal ? 'final' : 'draft',
                    'finalized_at' => $isFinal ? now() : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Simpan resep
                if (!empty($data['resep'])) {
                    foreach ($data['resep'] as $rx) {
                        if (empty($rx['obat'])) {
                            continue;
                        }

                        // Cari drug_id dari catalog
                        $drugId = DB::table('drug_catalog')
                            ->whereRaw('lower(name) = lower(?)', [trim($rx['obat'])])
                            ->value('id');

                        DB::table('prescriptions')->insert([
                            'id' => Str::uuid()->toString(),
                            'medical_record_id' => $recordId,
                            'drug_id' => $drugId,
                            'drug_name' => trim($rx['obat']),
                            'dose' => $rx['dosis'] ?? null,
                            'frequency' => $rx['frekuensi'] ?? null,
                            'route' => $rx['rute'] ?? null,
                            'duration_days' => $rx['hari'] ?? null,
                            'created_at' => now(),
                        ]);
                    }
                }

                // Simpan tindakan
                if (!empty($data['tindakan'])) {
                    DB::table('procedures')->insert([
                        'id' => Str::uuid()->toString(),
                        'medical_record_id' => $recordId,
                        'name' => $data['tindakan'],
                        'description' => $data['kategori_tindakan'] ?? null,
                        'notes' => $data['catatan_tindakan'] ?? null,
                        'performed_at' => now(),
                        'created_at' => now(),
                    ]);
                }

                // Update berat kucing jika diisi
                if (!empty($data['berat'])) {
                    DB::table('cats')
                        ->where('id', strtolower($data['cat_id']))
                        ->update(['weight' => $data['berat']]);

                    DB::table('weight_logs')->insert([
                        'id' => Str::uuid()->toString(),
                        'cat_id' => strtolower($data['cat_id']),
                        'weight_kg' => $data['berat'],
                        'recorded_at' => now(),
                    ]);
                }

                // Jika booking_id ada dan status final, update status booking jadi 'selesai'
                if ($isFinal && !empty($data['booking_id'])) {
                    DB::table('bookings')
                        ->where('id', strtolower($data['booking_id']))
                        ->where('assigned_doctor_id', $userId)
                        ->where('status', 'dilayani')
                        ->update([
                            'status' => 'selesai',
                            'completed_at' => now(),
                        ]);
                }

                // Log akses
                DB::table('medical_record_access_logs')->insert([
                    'id' => Str::uuid()->toString(),
                    'medical_record_id' => $recordId,
                    'cat_id' => strtolower($data['cat_id']),
                    'accessor_id' => $userId,
                    'action' => 'create',
                    'created_at' => now(),
                ]);

                return $recordId;
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal menyimpan rekam medis: ' . $this->friendlyDbError($e))->withInput();
        }

        return redirect()
            ->route('dokter.rekam-medis')
            ->with('success', $isFinal ? 'Rekam medis difinalisasi.' : 'Draf rekam medis disimpan.');
    }

    // ─── Rekam Medis Saya ────────────────────────────────────────────

    public function rekamMedis(Request $request): View
    {
        [$membership, $clinic, $clinics] = $this->resolveDoctor($request);

        $userId = $this->userId($request);

        $records = $this->safe(fn() => DB::table('medical_records as mr')
            ->leftJoin('cats as c', 'c.id', '=', 'mr.cat_id')
            ->leftJoin('profiles as p', 'p.id', '=', 'c.owner_id')
            ->where('mr.author_id', $userId)
            ->where('mr.mitra_id', $clinic->id)
            ->select(
                'mr.id',
                'mr.visit_at',
                'c.name as cat_name',
                'p.full_name as owner_name',
                'p.username as owner_username',
                'mr.diagnosis_primary',
                'mr.status',
            )
            ->orderByDesc('mr.visit_at')
            ->simplePaginate(self::PER_PAGE)
            ->withQueryString(), null);

        abort_if($records === null, 503, 'Data rekam medis tidak dapat dimuat.');

        $this->syncLayoutSession($request, $clinics, $clinic, $membership);

        return view('dokter.rekam-medis', [
            'records' => $records->through(fn($r) => [
                'id' => substr($r->id, 0, 8),
                'full_id' => $r->id,
                'tanggal' => $this->formatTanggal($r->visit_at),
                'cat' => $r->cat_name ?? 'Kucing',
                'owner' => $r->owner_name ?? $r->owner_username ?? '-',
                'diagnosis' => $r->diagnosis_primary ?? '-',
                'status' => $r->status,
            ]),
        ]);
    }

    // ─── Profil Praktik ──────────────────────────────────────────────

    public function profil(Request $request): View
    {
        [$membership, $clinic, $clinics] = $this->resolveDoctor($request);

        $userId = $this->userId($request);

        // Semua klinik dokter terdaftar
        $allClinics = $this->safe(fn() => DB::table('mitra_members as mm')
            ->join('mitras as m', 'm.id', '=', 'mm.mitra_id')
            ->where('mm.user_id', $userId)
            ->where('mm.member_role', 'dokter')
            ->select('m.name', 'mm.member_role', 'mm.is_active', 'mm.verification_status')
            ->orderBy('m.name')
            ->get(), collect());

        $this->syncLayoutSession($request, $clinics, $clinic, $membership);

        return view('dokter.profil', [
            'dokter' => [
                'str' => $membership->str_number ?? '',
                'sip' => $membership->sip_number ?? '',
                'spesialisasi' => $membership->specialization ?? '',
                'status' => $membership->verification_status ?? 'pending',
                'rejection_reason' => $membership->rejection_reason ?? null,
            ],
            'klinik' => $allClinics->map(fn($c) => [
                'nama' => $c->name,
                'peran' => ucfirst(str_replace('_', ' ', $c->member_role)),
                'aktif' => (bool) $c->is_active,
            ])->toArray(),
        ]);
    }

    public function profilUpdate(Request $request): RedirectResponse
    {
        [$membership, $clinic] = $this->resolveDoctor($request);

        $data = $request->validate([
            'str' => ['required', 'string', 'max:50'],
            'sip' => ['required', 'string', 'max:50'],
            'spesialisasi' => ['required', 'string', 'max:200'],
        ], [
            'str.required' => 'Nomor STR wajib diisi.',
            'sip.required' => 'Nomor SIP wajib diisi.',
            'spesialisasi.required' => 'Spesialisasi wajib diisi.',
        ]);

        try {
            $this->writeAsUser($request, function () use ($data, $membership) {
                DB::table('mitra_members')
                    ->where('id', $membership->id)
                    ->update([
                        'str_number' => $data['str'],
                        'sip_number' => $data['sip'],
                        'specialization' => $data['spesialisasi'],
                        'verification_status' => 'pending',
                        'updated_at' => now(),
                    ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal menyimpan data praktik. Coba lagi.');
        }

        return back()->with('success', 'Data praktik disimpan dan diajukan untuk verifikasi.');
    }

    // ─── Ganti Klinik Aktif ──────────────────────────────────────────

    public function switchKlinik(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'clinic_id' => ['required', 'uuid'],
        ]);

        $userId = $this->userId($request);

        // Verifikasi user memang terdaftar di klinik ini
        $valid = $this->safe(fn() => DB::table('mitra_members as mm')
            ->join('mitras as m', 'm.id', '=', 'mm.mitra_id')
            ->where('mm.user_id', $userId)
            ->where('mm.member_role', 'dokter')
            ->where('mm.membership_status', 'active')
            ->where('mm.is_active', true)
            ->where('m.id', strtolower($data['clinic_id']))
            ->where('m.status', 'approved')
            ->where('m.mitra_type', 'PAW_HEALTH')
            ->exists(), false);

        if (!$valid) {
            return back()->with('error', 'Klinik tidak ditemukan atau Anda tidak terdaftar.');
        }

        $request->session()->put('dokter.active_clinic', strtolower($data['clinic_id']));

        return back()->with('success', 'Klinik aktif diganti.');
    }

    // ─── Kemitraan Klinik & Jadwal Praktik ───────────────────────────

    public function klinik(Request $request): View
    {
        $userId = $this->ensureDoctorRole($request);
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $vetProfile = $this->safe(fn () => DB::table('vet_profiles')
            ->where('user_id', $userId)
            ->first(), null);

        $relations = $this->safe(fn () => DB::table('mitra_members as mm')
            ->join('mitras as m', 'm.id', '=', 'mm.mitra_id')
            ->where('mm.user_id', $userId)
            ->where('mm.member_role', 'dokter')
            ->select([
                'mm.id',
                'mm.mitra_id',
                'mm.initiated_by',
                'mm.membership_status',
                'mm.verification_status',
                'mm.is_active',
                'mm.request_message',
                'mm.created_at',
                'mm.responded_at',
                'm.name as mitra_name',
                'm.address as mitra_address',
                'm.phone_number as mitra_phone',
                'm.logo_url',
                'm.photo_url',
                'm.description as mitra_description',
            ])
            ->orderByDesc('mm.created_at')
            ->get(), collect());

        $invitations = $relations->filter(fn ($r) => $r->initiated_by === 'mitra' && $r->membership_status === 'invited')->values();
        $applications = $relations->filter(fn ($r) => $r->initiated_by === 'dokter')->values();
        $activeClinics = $relations->filter(fn ($r) => $r->membership_status === 'active' && (bool) $r->is_active)->values();

        $catalogQuery = DB::table('mitras as m')
            ->leftJoin('mitra_members as mm', function ($j) use ($userId) {
                $j->on('mm.mitra_id', '=', 'm.id')
                    ->where('mm.user_id', $userId)
                    ->where('mm.member_role', 'dokter');
            })
            ->where('m.mitra_type', 'PAW_HEALTH')
            ->where('m.status', 'approved');

        if ($q !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
            $catalogQuery->where(function ($w) use ($like) {
                $w->where('m.name', 'ilike', $like)
                    ->orWhere('m.address', 'ilike', $like);
            });
        }

        $catalog = $this->safe(fn () => $catalogQuery
            ->select([
                'm.id',
                'm.name',
                'm.address',
                'm.phone_number',
                'm.logo_url',
                'm.photo_url',
                'm.description',
                'mm.id as membership_id',
                'mm.membership_status',
                'mm.initiated_by',
            ])
            ->orderBy('m.name')
            ->limit(24)
            ->get(), collect());

        $schedules = $this->safe(fn () => DB::table('vet_schedules as vs')
            ->join('mitras as m', 'm.id', '=', 'vs.mitra_id')
            ->where('vs.vet_id', $userId)
            ->where('vs.is_active', true)
            ->select([
                'vs.id',
                'vs.mitra_id',
                'vs.day_of_week',
                'vs.start_time',
                'vs.end_time',
                'm.name as mitra_name',
            ])
            ->orderBy('m.name')
            ->orderBy('vs.day_of_week')
            ->orderBy('vs.start_time')
            ->get()
            ->map(function (object $s): object {
                $s->day_label = MitraDisplay::dayName((int) $s->day_of_week);
                $s->time_label = substr((string) $s->start_time, 0, 5).' – '.substr((string) $s->end_time, 0, 5);

                return $s;
            }), collect());

        // Sinkronkan session klinik aktif jika dokter sudah punya minimal satu klinik aktif
        $clinics = $this->clinicsOf($request);
        if ($clinics->isNotEmpty()) {
            $activeClinicId = strtolower((string) $request->session()->get('dokter.active_clinic', ''));
            $entry = $clinics->first(fn ($c) => strtolower((string) $c->id) === $activeClinicId) ?? $clinics->first();
            $this->syncLayoutSession($request, $clinics, (object) ['id' => $entry->id, 'name' => $entry->name], (object) ['verification_status' => $entry->verification_status]);
        } else {
            $request->session()->put('dokter.clinics', []);
            $request->session()->put('dokter.verification', ($vetProfile->application_status ?? '') === 'approved' ? 'verified' : 'pending');
        }

        return view('dokter.klinik', [
            'vetProfile' => $vetProfile,
            'invitations' => $invitations,
            'applications' => $applications,
            'activeClinics' => $activeClinics,
            'relations' => $relations,
            'catalog' => $catalog,
            'schedules' => $schedules,
            'q' => $q,
        ]);
    }

    public function klinikApply(Request $request): RedirectResponse
    {
        $userId = $this->ensureDoctorRole($request);

        $data = $request->validate([
            'mitra_id' => ['required', 'uuid'],
            'request_message' => ['nullable', 'string', 'max:300'],
        ]);

        $mitraId = strtolower($data['mitra_id']);
        $message = trim((string) ($data['request_message'] ?? '')) ?: null;

        $vetProfile = DB::table('vet_profiles')
            ->where('user_id', $userId)
            ->first(['application_status', 'str_number', 'sip_number', 'specialization']);

        if (! $vetProfile || $vetProfile->application_status !== 'approved') {
            return back()->with('error', 'Profil praktik Anda harus disetujui admin PawKu terlebih dahulu sebelum mengajukan diri ke klinik.');
        }

        $clinicExists = DB::table('mitras')
            ->where('id', $mitraId)
            ->where('mitra_type', 'PAW_HEALTH')
            ->where('status', 'approved')
            ->exists();

        if (! $clinicExists) {
            return back()->with('error', 'Klinik tidak ditemukan atau belum aktif.');
        }

        try {
            VetClinicService::writeAsUser($userId, function () use ($userId, $mitraId, $message, $vetProfile) {
                $existing = DB::table('mitra_members')
                    ->where('mitra_id', $mitraId)
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    if ($existing->membership_status === 'active') {
                        throw new \RuntimeException('Anda sudah bergabung aktif di klinik ini.');
                    }
                    if ($existing->membership_status === 'pending') {
                        throw new \RuntimeException('Anda sudah memiliki pengajuan pending ke klinik ini.');
                    }
                    if ($existing->membership_status === 'invited') {
                        throw new \RuntimeException('Klinik ini sudah mengundang Anda. Silakan terima undangan pada daftar undangan.');
                    }

                    DB::table('mitra_members')->where('id', $existing->id)->delete();
                }

                DB::table('mitra_members')->insert([
                    'id' => Str::uuid()->toString(),
                    'mitra_id' => $mitraId,
                    'user_id' => $userId,
                    'member_role' => 'dokter',
                    'str_number' => $vetProfile->str_number,
                    'sip_number' => $vetProfile->sip_number,
                    'specialization' => $vetProfile->specialization,
                    'verification_status' => 'pending',
                    'invited_by' => $userId,
                    'initiated_by' => 'dokter',
                    'membership_status' => 'pending',
                    'request_message' => $message,
                    'is_active' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', $this->friendlyDbError($e));
        }

        return back()->with('success', 'Pengajuan bergabung berhasil dikirim ke klinik.');
    }

    public function klinikRespond(Request $request, string $member): RedirectResponse
    {
        abort_unless(Str::isUuid($member), 404);
        $userId = $this->ensureDoctorRole($request);

        $data = $request->validate([
            'action' => ['required', 'in:accept,reject'],
        ]);

        $row = DB::table('mitra_members')
            ->where('id', strtolower($member))
            ->where('user_id', $userId)
            ->where('member_role', 'dokter')
            ->first();

        abort_if(! $row, 404);

        if ($row->membership_status !== 'invited') {
            return back()->with('error', 'Undangan ini sudah diproses sebelumnya.');
        }

        $newStatus = $data['action'] === 'accept' ? 'active' : 'rejected';

        if ($newStatus === 'active') {
            $approved = DB::table('vet_profiles')
                ->where('user_id', $userId)
                ->where('application_status', 'approved')
                ->exists();
            if (! $approved) {
                return back()->with('error', 'Profil praktik Anda harus disetujui admin PawKu terlebih dahulu sebelum menerima undangan.');
            }
        }

        try {
            VetClinicService::writeAsUser($userId, function () use ($row, $newStatus) {
                DB::table('mitra_members')
                    ->where('id', $row->id)
                    ->where('membership_status', 'invited')
                    ->update([
                        'membership_status' => $newStatus,
                        'updated_at' => now(),
                    ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', $this->friendlyDbError($e));
        }

        return back()->with('success', $newStatus === 'active'
            ? 'Undangan diterima! Anda sekarang aktif bergabung dengan klinik.'
            : 'Undangan klinik ditolak.');
    }

    public function klinikLeave(Request $request, string $member): RedirectResponse
    {
        abort_unless(Str::isUuid($member), 404);
        $userId = $this->ensureDoctorRole($request);

        $row = DB::table('mitra_members')
            ->where('id', strtolower($member))
            ->where('user_id', $userId)
            ->where('member_role', 'dokter')
            ->first();

        abort_if(! $row, 404);

        if (! in_array($row->membership_status, ['pending', 'active'], true)) {
            return back()->with('error', 'Relasi ini tidak dapat dibatalkan atau dilepas.');
        }

        try {
            VetClinicService::writeAsUser($userId, function () use ($row) {
                DB::table('mitra_members')
                    ->where('id', $row->id)
                    ->update([
                        'membership_status' => 'removed',
                        'updated_at' => now(),
                    ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', $this->friendlyDbError($e));
        }

        return back()->with('success', $row->membership_status === 'pending'
            ? 'Pengajuan bergabung dibatalkan.'
            : 'Anda telah keluar dari klinik tersebut.');
    }

    public function scheduleStore(Request $request): RedirectResponse
    {
        $userId = $this->ensureDoctorRole($request);

        $data = $request->validate([
            'mitra_id' => ['required', 'uuid'],
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ], [
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
        ]);

        $mitraId = strtolower($data['mitra_id']);

        $isActiveMember = DB::table('mitra_members')
            ->where('mitra_id', $mitraId)
            ->where('user_id', $userId)
            ->where('member_role', 'dokter')
            ->where('membership_status', 'active')
            ->where('is_active', true)
            ->exists();

        if (! $isActiveMember) {
            return back()->with('error', 'Anda belum menjadi dokter aktif di klinik tersebut.');
        }

        try {
            VetClinicService::writeAsUser($userId, function () use ($userId, $mitraId, $data) {
                DB::table('vet_schedules')->insert([
                    'id' => Str::uuid()->toString(),
                    'vet_id' => $userId,
                    'mitra_id' => $mitraId,
                    'day_of_week' => (int) $data['day_of_week'],
                    'start_time' => $data['start_time'].':00',
                    'end_time' => $data['end_time'].':00',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', $this->friendlyDbError($e));
        }

        return back()->with('success', 'Jadwal praktik berhasil ditambahkan.');
    }

    public function scheduleDestroy(Request $request, string $schedule): RedirectResponse
    {
        abort_unless(Str::isUuid($schedule), 404);
        $userId = $this->ensureDoctorRole($request);

        $row = DB::table('vet_schedules')
            ->where('id', strtolower($schedule))
            ->where('vet_id', $userId)
            ->first(['id']);

        abort_if(! $row, 404);

        try {
            VetClinicService::writeAsUser($userId, function () use ($row) {
                DB::table('vet_schedules')->where('id', $row->id)->delete();
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal menghapus jadwal praktik.');
        }

        return back()->with('success', 'Jadwal praktik dihapus.');
    }

    // ─── Verifikasi Dokumen Owner ────────────────────────────────────

    public function verifyAttachment(Request $request, string $attachment): RedirectResponse
    {
        [$membership, $clinic] = $this->resolveDoctor($request);

        if ($membership->verification_status !== 'verified') {
            return back()->with('error', 'Hanya dokter terverifikasi yang dapat memverifikasi dokumen.');
        }

        $userId = $this->userId($request);

        try {
            $this->writeAsUser($request, function () use ($attachment, $userId) {
                DB::table('medical_attachments')
                    ->where('id', strtolower($attachment))
                    ->where('verification_status', 'belum')
                    ->update([
                        'verification_status' => 'diverifikasi',
                        'verified_by' => $userId,
                        'verified_at' => now(),
                    ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal memverifikasi dokumen.');
        }

        return back()->with('success', 'Dokumen berhasil diverifikasi.');
    }

    // =====================================================================
    //  HELPERS
    // =====================================================================

    private function userId(Request $request): string
    {
        return (string) $request->session()->get('supabase.user.id');
    }

    private function ensureDoctorRole(Request $request): string
    {
        $userId = $this->userId($request);
        abort_if(! Str::isUuid($userId), 403, 'Silakan login terlebih dahulu.');

        $role = (string) $request->session()->get('supabase.profile.role', '');
        if ($role !== 'dokter_hewan') {
            $hasDoctorMembership = $this->safe(fn () => DB::table('mitra_members')
                ->where('user_id', $userId)
                ->where('member_role', 'dokter')
                ->exists(), false);
            abort_if(! $hasDoctorMembership, 403, 'Halaman ini khusus untuk Dokter Hewan.');
        }

        return $userId;
    }

    /**
     * Klinik PAW_HEALTH (approved) tempat user terdaftar sebagai dokter aktif.
     */
    private function clinicsOf(Request $request): Collection
    {
        $userId = $this->userId($request);
        abort_if(!$userId, 403, 'Silakan login terlebih dahulu.');

        try {
            return DB::table('mitra_members as mm')
                ->join('mitras as m', 'm.id', '=', 'mm.mitra_id')
                ->where('mm.user_id', $userId)
                ->where('mm.member_role', 'dokter')
                ->where('mm.membership_status', 'active')
                ->where('mm.is_active', true)
                ->where('m.status', 'approved')
                ->where('m.mitra_type', 'PAW_HEALTH')
                ->select(
                    'm.id',
                    'm.name',
                    'mm.id as membership_id',
                    'mm.str_number',
                    'mm.sip_number',
                    'mm.specialization',
                    'mm.verification_status',
                    'mm.rejection_reason',
                )
                ->orderBy('m.name')
                ->get();
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Data klinik tidak dapat dimuat. Coba lagi.');
        }
    }

    /**
     * Pastikan user adalah dokter di klinik yang diminta.
     *
     * @return array{0: object, 1: object, 2: Collection}
     */
    private function resolveDoctor(Request $request): array
    {
        $clinics = $this->clinicsOf($request);
        abort_if($clinics->isEmpty(), 403, 'Akun Anda belum terdaftar sebagai dokter di klinik mana pun.');

        $activeClinicId = strtolower((string) $request->session()->get('dokter.active_clinic', ''));

        // Pilih klinik aktif
        $entry = null;
        if ($activeClinicId !== '') {
            $entry = $clinics->first(fn($c) => strtolower((string) $c->id) === $activeClinicId);
        }
        if (!$entry) {
            $entry = $clinics->first();
            $request->session()->put('dokter.active_clinic', $entry->id);
        }

        // Buat objek membership dan clinic terpisah
        $membership = (object) [
            'id' => $entry->membership_id,
            'str_number' => $entry->str_number,
            'sip_number' => $entry->sip_number,
            'specialization' => $entry->specialization,
            'verification_status' => $entry->verification_status,
            'rejection_reason' => $entry->rejection_reason,
        ];

        $clinic = (object) [
            'id' => $entry->id,
            'name' => $entry->name,
        ];

        return [$membership, $clinic, $clinics];
    }

    /**
     * Simpan data ke session agar layout.blade.php bisa membacanya.
     */
    private function syncLayoutSession(Request $request, Collection $clinics, object $clinic, object $membership): void
    {
        $request->session()->put('dokter.clinics', $clinics->map(fn($c) => [
            'id' => $c->id,
            'name' => $c->name,
        ])->toArray());
        $request->session()->put('dokter.active_clinic', $clinic->id);
        $request->session()->put('dokter.verification', $membership->verification_status);
    }

    /**
     * Jalankan penulisan dalam transaksi dengan auth.uid() user login.
     */
    private function writeAsUser(Request $request, callable $write): mixed
    {
        $userId = $this->userId($request);

        return DB::transaction(function () use ($userId, $write) {
            DB::select(
                "select set_config('request.jwt.claim.sub', ?, true), set_config('request.jwt.claims', ?, true)",
                [$userId, json_encode(['sub' => $userId, 'role' => 'authenticated'])]
            );

            return $write();
        });
    }

    private function safe(callable $fn, mixed $fallback): mixed
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            report($e);

            return $fallback;
        }
    }

    private function friendlyDbError(\Throwable $e): string
    {
        $knownMessages = [
            'check constraint' => 'Data tidak sesuai format yang diharapkan.',
            'foreign key' => 'Referensi data tidak valid.',
            'unique constraint' => 'Data duplikat ditemukan.',
            'not-null constraint' => 'Field wajib tidak terisi.',
        ];

        foreach ($knownMessages as $pattern => $message) {
            if (str_contains(strtolower($e->getMessage()), $pattern)) {
                return $message;
            }
        }

        return 'Terjadi kesalahan. Coba lagi.';
    }

    private function hitungUmur(?string $birthDate): string
    {
        if (!$birthDate) {
            return '-';
        }

        try {
            $birth = Carbon::parse($birthDate);
            $now = Carbon::now(self::TZ);
            $years = $birth->diffInYears($now);
            $months = $birth->diffInMonths($now) % 12;

            if ($years > 0) {
                return $years . ' tahun' . ($months > 0 ? ' ' . $months . ' bulan' : '');
            }

            return $months > 0 ? $months . ' bulan' : 'Baru lahir';
        } catch (\Throwable) {
            return '-';
        }
    }

    private function formatTanggal(?string $datetime): string
    {
        if (!$datetime) {
            return '-';
        }

        try {
            return Carbon::parse($datetime)->timezone(self::TZ)->translatedFormat('d M Y, H.i');
        } catch (\Throwable) {
            return $datetime;
        }
    }

    private function formatDate(?string $date): string
    {
        if (!$date) {
            return '-';
        }

        try {
            return Carbon::parse($date)->translatedFormat('d M Y');
        } catch (\Throwable) {
            return $date;
        }
    }

    private function formatTime(?string $time): string
    {
        if (!$time) {
            return '-';
        }

        try {
            return Carbon::parse($time)->format('H.i');
        } catch (\Throwable) {
            return $time;
        }
    }

    private function mapBookingStatus(string $status): string
    {
        return match ($status) {
            'dilayani' => 'Sedang diperiksa',
            'dikonfirmasi' => 'Menunggu',
            'menunggu' => 'Menunggu',
            'selesai' => 'Selesai',
            default => ucfirst($status),
        };
    }

    /**
     * Map antrian row ke format yang kompatibel dengan view dashboard.
     */
    private function formatAntrianRow(object $a): array
    {
        return [
            'jam' => $this->formatTime($a->slot_start_time),
            'cat' => [
                'id' => $a->cat_id,
                'nama' => $a->cat_name ?? 'Kucing',
                'ras' => $a->cat_breed ?? 'Domestik',
                'owner' => $a->owner_name ?? $a->owner_username ?? '-',
                'alergi' => $a->alergi_list ? explode(', ', $a->alergi_list) : [],
                'kondisi' => [],
            ],
            'layanan' => $a->service_name ?? '-',
            'status' => $this->mapBookingStatus($a->status),
            'booking_id' => $a->id,
        ];
    }

    /**
     * Map antrian row ke format lengkap untuk halaman pasien.
     */
    private function formatAntrianRowFull(object $a): array
    {
        $row = $this->formatAntrianRow($a);
        $row['cat']['umur'] = $this->hitungUmur($a->birth_date ?? null);
        $row['cat']['jk'] = ($a->gender ?? 'jantan') === 'betina' ? 'Betina' : 'Jantan';
        $row['cat']['steril'] = ($a->is_neutered ?? false) ? 'Sudah' : 'Belum';

        return $row;
    }

    /**
     * Map cat row ke format view.
     */
    private function mapCatToViewFormat(object $k): array
    {
        return [
            'id' => $k->id,
            'nama' => $k->name,
            'ras' => $k->breed ?? 'Domestik',
            'umur' => $this->hitungUmur($k->birth_date ?? null),
            'jk' => ($k->gender ?? 'jantan') === 'betina' ? 'Betina' : 'Jantan',
            'steril' => ($k->is_neutered ?? false) ? 'Sudah' : 'Belum',
            'berat' => isset($k->weight) && $k->weight ? number_format((float) $k->weight, 1, ',', '') : '-',
            'warna' => $k->color ?? '-',
            'microchip' => $k->microchip_id ?? '-',
            'golongan' => $k->blood_type ?? '-',
            'owner' => $k->owner ?? $k->owner_username ?? '-',
            'alergi' => [],
            'kondisi' => [],
        ];
    }

    /**
     * Bangun timeline kesehatan dari rekam medis, catatan owner, dan vaksin.
     * PERBAIKAN: diurutkan memakai timestamp asli ('sort'), bukan string tanggal terformat.
     */
    private function buildTimeline(string $catId, string $clinicId): array
    {
        $timeline = [];

        // Rekam medis dari semua dokter klinik ini
        $records = $this->safe(fn() => DB::table('medical_records as mr')
            ->leftJoin('profiles as dr', 'dr.id', '=', 'mr.author_id')
            ->leftJoin('mitras as m', 'm.id', '=', 'mr.mitra_id')
            ->where('mr.cat_id', $catId)
            ->select(
                'mr.id',
                'mr.visit_at',
                'mr.chief_complaint',
                'mr.diagnosis_primary',
                'mr.weight_kg',
                'mr.temperature_c',
                'mr.follow_up_advice',
                'mr.status',
                'dr.full_name as doctor_name',
                'm.name as clinic_name',
            )
            ->orderByDesc('mr.visit_at')
            ->limit(20)
            ->get(), collect());

        foreach ($records as $r) {
            $isi = $r->chief_complaint ?? '';
            if ($r->weight_kg) {
                $isi .= ' BB ' . number_format((float) $r->weight_kg, 1) . ' kg.';
            }
            if ($r->temperature_c) {
                $isi .= ' Suhu ' . number_format((float) $r->temperature_c, 1) . ' °C.';
            }
            if ($r->follow_up_advice) {
                $isi .= ' ' . $r->follow_up_advice;
            }

            $timeline[] = [
                'tipe' => 'verified',
                'tanggal' => $this->formatDate($r->visit_at),
                'sort' => $this->sortKey($r->visit_at),
                'judul' => 'Pemeriksaan: ' . ($r->diagnosis_primary ?? 'Pemeriksaan umum'),
                'isi' => trim($isi) ?: 'Pemeriksaan rutin.',
                'sumber' => 'drh. ' . ($r->doctor_name ?? 'Dokter') . ', ' . ($r->clinic_name ?? 'Klinik'),
                'status' => $r->status,
            ];
        }

        // Catatan owner (owner_health_notes)
        $ownerNotes = $this->safe(fn() => DB::table('owner_health_notes as n')
            ->leftJoin('profiles as p', 'p.id', '=', 'n.author_id')
            ->where('n.cat_id', $catId)
            ->select('n.noted_at', 'n.note_type', 'n.content', 'p.full_name as author_name')
            ->orderByDesc('n.noted_at')
            ->limit(10)
            ->get(), collect());

        $noteTypeLabels = [
            'gejala' => 'Gejala',
            'nafsu_makan' => 'Nafsu makan',
            'obat_rumah' => 'Obat rumah',
            'perilaku' => 'Perilaku',
            'lainnya' => 'Catatan',
        ];

        foreach ($ownerNotes as $n) {
            $timeline[] = [
                'tipe' => 'owner',
                'tanggal' => $this->formatDate($n->noted_at),
                'sort' => $this->sortKey($n->noted_at),
                'judul' => $noteTypeLabels[$n->note_type] ?? 'Catatan di rumah',
                'isi' => $n->content,
                'sumber' => 'Dilaporkan owner' . ($n->author_name ? ' (' . $n->author_name . ')' : ''),
                'status' => null,
            ];
        }

        // Vaksin records
        $vaccines = $this->safe(fn() => DB::table('vaccine_records as v')
            ->leftJoin('profiles as dr', 'dr.id', '=', 'v.administered_by')
            ->leftJoin('mitras as m', 'm.id', '=', 'v.mitra_id')
            ->where('v.cat_id', $catId)
            ->select('v.date_given', 'v.vaccine_name', 'v.batch_number', 'v.notes', 'v.source_type', 'v.record_type', 'dr.full_name as doctor_name', 'm.name as clinic_name')
            ->orderByDesc('v.date_given')
            ->limit(10)
            ->get(), collect());

        $recordTypeLabels = [
            'vaksin' => 'Vaksin',
            'obat_cacing' => 'Obat cacing',
            'anti_kutu' => 'Anti kutu',
        ];

        foreach ($vaccines as $v) {
            $isi = $v->vaccine_name;
            if ($v->batch_number) {
                $isi .= ' (Batch: ' . $v->batch_number . ')';
            }
            if ($v->notes) {
                $isi .= '. ' . $v->notes;
            }

            $timeline[] = [
                'tipe' => $v->source_type === 'dokter' ? 'verified' : 'owner',
                'tanggal' => $this->formatDate($v->date_given),
                'sort' => $this->sortKey($v->date_given),
                'judul' => ($recordTypeLabels[$v->record_type] ?? 'Vaksin') . ': ' . $v->vaccine_name,
                'isi' => $isi,
                'sumber' => $v->source_type === 'dokter'
                    ? 'drh. ' . ($v->doctor_name ?? 'Dokter') . ', ' . ($v->clinic_name ?? 'Klinik')
                    : 'Dicatat owner',
                'status' => $v->source_type === 'dokter' ? 'final' : null,
            ];
        }

        // Urutkan terbaru lebih dulu berdasarkan timestamp asli
        usort($timeline, fn($a, $b) => $b['sort'] <=> $a['sort']);

        return $timeline;
    }

    private function sortKey(?string $date): int
    {
        if (!$date) {
            return 0;
        }

        try {
            return Carbon::parse($date)->getTimestamp();
        } catch (\Throwable) {
            return 0;
        }
    }
}