<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Katalog Dokter Hewan untuk pemilik kucing (padanan "Cari Petshop" tapi untuk dokter).
 *
 * PENTING (keamanan): koneksi Laravel melewati RLS, jadi aturan akses ditegakkan di sini:
 *  - hanya dokter berstatus aktif, tidak diblokir, dan TERVERIFIKASI (vet_profiles.approved
 *    atau mitra_members.verified) yang tampil;
 *  - kolom sensitif TIDAK pernah diambil: str_number, sip_number, birth_date,
 *    document_paths, rejection_reason, nomor telepon, email.
 */
class OwnerDokterController extends Controller
{
    /** Ekspresi spesialisasi: prioritas vet_profiles, fallback mitra_members. */
    private const SPEC_SQL = "coalesce(nullif(btrim(v.specialization), ''), "
        .'(select nullif(btrim(m2.specialization), \'\') from mitra_members m2 '
        .'where m2.user_id = p.id and m2.specialization is not null limit 1))';

    /** Dokter punya jadwal praktik aktif di klinik yang sudah approved. */
    private const HAS_SCHEDULE_SQL = 'exists (select 1 from vet_schedules vs join mitras vt on vt.id = vs.mitra_id '
        .'where vs.vet_id = p.id and vs.is_active = true and vt.status = \'approved\')';

    private const DAYS = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
    // ^ ASUMSI: 0 = Minggu. Samakan dengan MitraDisplay::todayIndex() / app Flutter. Kalau 0 = Senin, ubah urutannya.

    public function index(Request $request): View
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $spec = mb_substr(trim((string) $request->query('spesialisasi', '')), 0, 100);
        $klinik = (string) $request->query('klinik', '');
        $klinik = Str::isUuid($klinik) ? $klinik : '';

        try {
            $query = $this->baseQuery()->selectRaw(
                'p.id, coalesce(nullif(btrim(p.full_name), \'\'), p.username) as name, p.avatar_url, '
                .'v.title_name, v.experience_years, v.service_types, '.self::HAS_SCHEDULE_SQL.' as has_schedule, '.self::SPEC_SQL.' as specialization'
            );

            if ($q !== '') {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
                $query->where(function ($w) use ($like) {
                    $w->where('p.full_name', 'ilike', $like)
                        ->orWhere('p.username', 'ilike', $like)
                        ->orWhereRaw(self::SPEC_SQL.' ilike ?', [$like]);
                });
            }

            if ($spec !== '') {
                $query->whereRaw('lower('.self::SPEC_SQL.') = lower(?)', [$spec]);
            }

            if ($klinik !== '') {
                $query->whereExists(fn ($s) => $this->clinicMembership($s)->where('m.mitra_id', $klinik));
            }

            $doctors = $query->orderByRaw('lower(coalesce(nullif(btrim(p.full_name), \'\'), p.username))')
                ->paginate(12)->withQueryString();

            $ids = collect($doctors->items())->pluck('id')->all();
            $clinics = $this->clinicsFor($ids);
            $ratings = $this->ratingsFor($ids);
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Daftar dokter tidak dapat dimuat. Coba lagi.');
        }

        $doctors->through(function ($d) use ($clinics, $ratings) {
            $d->service_types = $this->pgArray($d->service_types);
            $d->clinics = $clinics->get($d->id, collect());
            $d->avg_rating = isset($ratings[$d->id]) ? round((float) $ratings[$d->id]->avg_rating, 1) : null;
            $d->review_count = (int) ($ratings[$d->id]->review_count ?? 0);

            return $d;
        });

        return view('owner.dokter.index', [
            'doctors' => $doctors,
            'q' => $q,
            'spec' => $spec,
            'klinik' => $klinik,
            'specOptions' => $this->specOptions(),
            'klinikOptions' => $this->klinikOptions(),
        ]);
    }

    public function show(string $dokter): View
    {
        abort_unless(Str::isUuid($dokter), 404);

        try {
            $doctor = $this->baseQuery()
                ->where('p.id', $dokter)
                ->selectRaw(
                    'p.id, coalesce(nullif(btrim(p.full_name), \'\'), p.username) as name, p.avatar_url, '
                    .'v.title_name, v.gender, v.university, v.graduation_year, v.experience_years, v.bio, '
                    .'v.languages, v.service_types, '.self::SPEC_SQL.' as specialization'
                )
                ->first();
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Data dokter tidak dapat dimuat. Coba lagi.');
        }

        abort_if(! $doctor, 404);

        $doctor->languages = $this->pgArray($doctor->languages);
        $doctor->service_types = $this->pgArray($doctor->service_types);

        $clinics = $this->safe(fn () => $this->clinicsFor([$doctor->id])->get($doctor->id, collect()), collect());

        $schedules = $this->safe(fn () => DB::table('vet_schedules as s')
            ->join('mitras as t', 't.id', '=', 's.mitra_id')
            ->where('s.vet_id', $doctor->id)
            ->where('s.is_active', true)
            ->where('t.status', 'approved')
            ->orderBy('s.day_of_week')->orderBy('s.start_time')
            ->get(['s.day_of_week', 's.start_time', 's.end_time', 't.id as mitra_id', 't.name as mitra_name'])
            ->map(function ($r) {
                $r->day = self::DAYS[(int) $r->day_of_week] ?? '-';
                $r->start = substr((string) $r->start_time, 0, 5);
                $r->end = substr((string) $r->end_time, 0, 5);

                return $r;
            }), collect());

        // Layanan yang ditawarkan klinik tempat dokter praktik, dikelompokkan per klinik.
        $services = $this->safe(fn () => DB::table('mitra_services')
            ->whereIn('mitra_id', $clinics->pluck('id')->all())
            ->where('is_active', true)
            ->orderBy('price')
            ->get(['id', 'mitra_id', 'name', 'price', 'duration_minutes'])
            ->groupBy('mitra_id'), collect());

        $rating = $this->safe(fn () => $this->ratingsFor([$doctor->id])->get($doctor->id), null);

        return view('owner.dokter.show', [
            'doctor' => $doctor,
            'clinics' => $clinics,
            'schedules' => $schedules,
            'services' => $services,
            'avg' => $rating ? round((float) $rating->avg_rating, 1) : null,
            'reviewCount' => (int) ($rating->review_count ?? 0),
        ]);
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    /** Dokter yang boleh tampil ke publik/owner. */
    private function baseQuery()
    {
        return DB::table('profiles as p')
            ->leftJoin('vet_profiles as v', 'v.user_id', '=', 'p.id')
            ->where('p.role', 'dokter_hewan')
            ->where('p.is_active', true)
            ->where('p.is_blocked', false)
            ->where(function ($w) {
                $w->where('v.application_status', 'approved')
                    ->orWhereExists(fn ($s) => $this->clinicMembership($s)->where('m.verification_status', 'verified'));
            });
    }

    /** Subquery keanggotaan dokter aktif di sebuah klinik (terhubung ke p.id). */
    private function clinicMembership($s)
    {
        return $s->select(DB::raw(1))->from('mitra_members as m')
            ->whereColumn('m.user_id', 'p.id')
            ->where('m.member_role', 'dokter')
            ->where('m.membership_status', 'active')
            ->where('m.is_active', true);
    }

    /** Klinik (mitra approved) tempat tiap dokter praktik, dikelompokkan per user_id. */
    private function clinicsFor(array $ids)
    {
        if (! $ids) {
            return collect();
        }

        return DB::table('mitra_members as m')
            ->join('mitras as t', 't.id', '=', 'm.mitra_id')
            ->whereIn('m.user_id', $ids)
            ->where('m.member_role', 'dokter')
            ->where('m.membership_status', 'active')
            ->where('m.is_active', true)
            ->where('t.status', 'approved')
            ->orderBy('t.name')
            ->get(['m.user_id', 't.id', 't.name', 't.address', 't.logo_url', 't.latitude', 't.longitude'])
            ->groupBy('user_id');
    }

    /** Rating dokter = rata-rata review dari booking yang ditangani (bookings.assigned_doctor_id). */
    private function ratingsFor(array $ids)
    {
        if (! $ids) {
            return collect();
        }

        return DB::table('bookings as b')
            ->join('reviews as r', 'r.booking_id', '=', 'b.id')
            ->whereIn('b.assigned_doctor_id', $ids)
            ->groupBy('b.assigned_doctor_id')
            ->selectRaw('b.assigned_doctor_id, avg(r.rating) as avg_rating, count(*) as review_count')
            ->get()
            ->keyBy('assigned_doctor_id');
    }

    private function specOptions(): array
    {
        return $this->safe(fn () => $this->baseQuery()
            ->selectRaw('distinct '.self::SPEC_SQL.' as s')
            ->get()->pluck('s')->filter()->sort()->values()->all(), []);
    }

    private function klinikOptions()
    {
        return $this->safe(fn () => DB::table('mitras as t')
            ->where('t.status', 'approved')
            ->whereExists(fn ($s) => $s->select(DB::raw(1))->from('mitra_members as m')
                ->whereColumn('m.mitra_id', 't.id')
                ->where('m.member_role', 'dokter')->where('m.membership_status', 'active')->where('m.is_active', true))
            ->orderBy('t.name')
            ->get(['t.id', 't.name']), collect());
    }

    /** Postgres text[] dari PDO datang sebagai string "{a,b}". */
    private function pgArray(mixed $v): array
    {
        if (is_array($v)) {
            return $v;
        }
        $v = trim((string) $v, '{}');

        return $v === '' ? [] : array_map(fn ($x) => trim($x, '"'), str_getcsv($v));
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
}