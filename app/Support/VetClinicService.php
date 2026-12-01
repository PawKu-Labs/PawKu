<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Helper bersama untuk katalog dokter klinik, jadwal praktik, ketersediaan slot,
 * dan penulisan database dengan konteks auth.uid() Supabase.
 */
class VetClinicService
{
    public const TZ = 'Asia/Jakarta';

    /** Status booking yang masih mengunci kapasitas slot dan jadwal dokter. */
    public const ACTIVE_BOOKING_STATUSES = ['menunggu', 'dikonfirmasi', 'dilayani'];

    /** Status akhir yang tidak mengunci slot maupun jadwal dokter. */
    public const INACTIVE_BOOKING_STATUSES = ['dibatalkan', 'ditolak', 'kedaluwarsa'];

    /**
     * Daftar dokter hewan yang terverifikasi dan berstatus aktif di suatu klinik PAW_HEALTH.
     */
    public static function activeDoctorsForClinic(string $mitraId): Collection
    {
        $doctors = DB::table('mitra_members as mm')
            ->join('mitras as m', 'm.id', '=', 'mm.mitra_id')
            ->join('profiles as p', 'p.id', '=', 'mm.user_id')
            ->leftJoin('vet_profiles as vp', 'vp.user_id', '=', 'mm.user_id')
            ->where('mm.mitra_id', $mitraId)
            ->where('mm.member_role', 'dokter')
            ->where('mm.is_active', true)
            ->where('mm.membership_status', 'active')
            ->where('m.mitra_type', 'PAW_HEALTH')
            ->where('m.status', 'approved')
            ->where('p.role', 'dokter_hewan')
            ->whereRaw('coalesce(p.is_active, true) = true')
            ->where('p.is_blocked', false)
            ->where(function ($q) {
                $q->where('vp.application_status', 'approved')
                    ->orWhere(function ($q2) {
                        $q2->where('mm.verification_status', 'verified')
                            ->whereRaw("coalesce(vp.application_status, 'none') not in ('suspended', 'rejected')");
                    });
            })
            ->select([
                'mm.id as membership_id',
                'mm.user_id',
                'mm.mitra_id',
                'mm.verification_status',
                'p.full_name',
                'p.username',
                'p.avatar_url',
                'vp.title_name',
                'vp.experience_years',
                'vp.bio',
                'vp.application_status',
                DB::raw('coalesce(nullif(btrim(vp.specialization), \'\'), mm.specialization) as specialization'),
                DB::raw('coalesce(nullif(btrim(vp.str_number), \'\'), mm.str_number) as str_number'),
                DB::raw('coalesce(nullif(btrim(vp.sip_number), \'\'), mm.sip_number) as sip_number'),
            ])
            ->orderByRaw('coalesce(p.full_name, p.username)')
            ->get();

        if ($doctors->isEmpty()) {
            return $doctors;
        }

        $doctorIds = $doctors->pluck('user_id')->all();

        $schedulesByVet = DB::table('vet_schedules')
            ->where('mitra_id', $mitraId)
            ->where('is_active', true)
            ->whereIn('vet_id', $doctorIds)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('vet_id');

        $ratingsByVet = DB::table('reviews as r')
            ->join('bookings as b', 'b.id', '=', 'r.booking_id')
            ->whereIn('b.assigned_doctor_id', $doctorIds)
            ->groupBy('b.assigned_doctor_id')
            ->selectRaw('b.assigned_doctor_id as vet_id, round(avg(r.rating), 1) as avg_rating, count(*) as review_count')
            ->get()
            ->keyBy('vet_id');

        return $doctors->map(function (object $doc) use ($schedulesByVet, $ratingsByVet): object {
            $schedules = ($schedulesByVet->get($doc->user_id) ?? collect())->map(function (object $s): object {
                $s->day_label = MitraDisplay::dayName((int) $s->day_of_week);
                $s->time_label = substr((string) $s->start_time, 0, 5).' – '.substr((string) $s->end_time, 0, 5);

                return $s;
            })->values();

            $rating = $ratingsByVet->get($doc->user_id);
            $baseName = trim((string) ($doc->full_name ?: $doc->username ?: 'Dokter'));
            $title = trim((string) ($doc->title_name ?? ''));

            $doc->display_name = str_starts_with(mb_strtolower($baseName), 'drh.')
                ? $baseName
                : 'drh. '.$baseName;
            $doc->full_display_name = $title !== '' ? $doc->display_name.', '.$title : $doc->display_name;
            $doc->schedules = $schedules;
            $doc->has_schedule = $schedules->isNotEmpty();
            $doc->avg_rating = $rating && $rating->avg_rating !== null ? (float) $rating->avg_rating : null;
            $doc->review_count = (int) ($rating->review_count ?? 0);

            return $doc;
        });
    }

    /**
     * Cek apakah dokter tertentu aktif dan terverifikasi di klinik PAW_HEALTH.
     */
    public static function isDoctorActiveInClinic(string $doctorId, string $mitraId): bool
    {
        return DB::table('mitra_members as mm')
            ->join('mitras as m', 'm.id', '=', 'mm.mitra_id')
            ->join('profiles as p', 'p.id', '=', 'mm.user_id')
            ->leftJoin('vet_profiles as vp', 'vp.user_id', '=', 'mm.user_id')
            ->where('mm.mitra_id', $mitraId)
            ->where('mm.user_id', $doctorId)
            ->where('mm.member_role', 'dokter')
            ->where('mm.is_active', true)
            ->where('mm.membership_status', 'active')
            ->where('m.mitra_type', 'PAW_HEALTH')
            ->where('m.status', 'approved')
            ->where('p.role', 'dokter_hewan')
            ->whereRaw('coalesce(p.is_active, true) = true')
            ->where('p.is_blocked', false)
            ->where(function ($q) {
                $q->where('vp.application_status', 'approved')
                    ->orWhere(function ($q2) {
                        $q2->where('mm.verification_status', 'verified')
                            ->whereRaw("coalesce(vp.application_status, 'none') not in ('suspended', 'rejected')");
                    });
            })
            ->exists();
    }

    /**
     * Cek apakah dokter memiliki jadwal praktik aktif yang mencakup tanggal & jam slot.
     * Konvensi day_of_week: 0 = Senin .. 6 = Minggu (sesuai isodow - 1 di PostgreSQL).
     */
    public static function doctorCoversSlot(
        string $doctorId,
        string $mitraId,
        string $slotDate,
        string $startTime,
        string $endTime
    ): bool {
        $dow = Carbon::parse($slotDate, self::TZ)->dayOfWeekIso - 1;

        return DB::table('vet_schedules')
            ->where('vet_id', $doctorId)
            ->where('mitra_id', $mitraId)
            ->where('is_active', true)
            ->where('day_of_week', $dow)
            ->where('start_time', '<=', $startTime)
            ->where('end_time', '>=', $endTime)
            ->exists();
    }

    /**
     * Cek apakah dokter sudah memiliki booking aktif yang bentrok pada tanggal & jam tersebut.
     */
    public static function doctorHasConflictingBooking(
        string $doctorId,
        string $slotDate,
        string $startTime,
        string $endTime
    ): bool {
        return DB::table('bookings')
            ->where('assigned_doctor_id', $doctorId)
            ->whereNotIn('status', self::INACTIVE_BOOKING_STATUSES)
            ->where('slot_date', $slotDate)
            ->where('slot_start_time', '<', $endTime)
            ->where('slot_end_time', '>', $startTime)
            ->exists();
    }

    /**
     * Ambil daftar slot layanan beserta status ketersediaannya untuk dokter tertentu.
     */
    public static function availableSlotsForDoctor(
        string $mitraId,
        string $serviceId,
        string $doctorId,
        int $daysAhead = 14
    ): Collection {
        $now = Carbon::now(self::TZ);
        $today = $now->toDateString();
        $endDate = $now->copy()->addDays($daysAhead)->toDateString();
        $nowTime = $now->format('H:i:s');

        $slots = DB::table('service_slots')
            ->where('service_id', $serviceId)
            ->where('is_active', true)
            ->whereBetween('date', [$today, $endDate])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get(['id', 'service_id', 'date', 'start_time', 'end_time', 'max_capacity']);

        if ($slots->isEmpty()) {
            return collect();
        }

        $slotIds = $slots->pluck('id')->all();

        $usedBySlot = DB::table('bookings')
            ->whereIn('slot_id', $slotIds)
            ->whereNotIn('status', self::INACTIVE_BOOKING_STATUSES)
            ->groupBy('slot_id')
            ->selectRaw('slot_id, count(*) as used')
            ->pluck('used', 'slot_id');

        $schedulesByDay = DB::table('vet_schedules')
            ->where('vet_id', $doctorId)
            ->where('mitra_id', $mitraId)
            ->where('is_active', true)
            ->get(['day_of_week', 'start_time', 'end_time'])
            ->groupBy('day_of_week');

        $doctorBookingsByDate = DB::table('bookings')
            ->where('assigned_doctor_id', $doctorId)
            ->whereNotIn('status', self::INACTIVE_BOOKING_STATUSES)
            ->whereBetween('slot_date', [$today, $endDate])
            ->get(['slot_date', 'slot_start_time', 'slot_end_time'])
            ->groupBy('slot_date');

        return $slots->map(function (object $slot) use ($today, $nowTime, $usedBySlot, $schedulesByDay, $doctorBookingsByDate): object {
            $maxCap = max(1, (int) ($slot->max_capacity ?? 1));
            $used = (int) ($usedBySlot[$slot->id] ?? 0);
            $remaining = max(0, $maxCap - $used);
            $dow = Carbon::parse($slot->date, self::TZ)->dayOfWeekIso - 1;

            $isPast = $slot->date === $today && (string) $slot->end_time <= $nowTime;
            $covers = ($schedulesByDay->get($dow) ?? collect())->contains(function (object $sch) use ($slot): bool {
                return (string) $sch->start_time <= (string) $slot->start_time
                    && (string) $sch->end_time >= (string) $slot->end_time;
            });
            $clashes = ($doctorBookingsByDate->get($slot->date) ?? collect())->contains(function (object $b) use ($slot): bool {
                return (string) $b->slot_start_time < (string) $slot->end_time
                    && (string) $b->slot_end_time > (string) $slot->start_time;
            });

            $reason = null;
            if ($isPast) {
                $reason = 'Waktu sudah lewat';
            } elseif ($remaining <= 0) {
                $reason = 'Kuota penuh';
            } elseif (! $covers) {
                $reason = 'Di luar jadwal praktik dokter';
            } elseif ($clashes) {
                $reason = 'Dokter sudah dibooking di jam ini';
            }

            $slot->remaining_capacity = $remaining;
            $slot->available = $reason === null;
            $slot->unavailable_reason = $reason;
            $slot->date_label = Carbon::parse($slot->date, self::TZ)->locale('id')->translatedFormat('D, d M Y');
            $slot->time_label = substr((string) $slot->start_time, 0, 5).' – '.substr((string) $slot->end_time, 0, 5);

            return $slot;
        });
    }

    /**
     * Jalankan operasi tulis dalam transaksi dengan identitas user Supabase (auth.uid()).
     */
    public static function writeAsUser(string $userId, callable $write): mixed
    {
        return DB::transaction(function () use ($userId, $write) {
            if (DB::getDriverName() === 'pgsql') {
                DB::select(
                    "select set_config('request.jwt.claim.sub', ?, true), set_config('request.jwt.claims', ?, true)",
                    [$userId, json_encode(['sub' => $userId, 'role' => 'authenticated'])]
                );
            }

            return $write();
        });
    }

    /**
     * Katalog dokter terdaftar & terverifikasi oleh admin PawKu (untuk diundang oleh klinik).
     */
    public static function verifiedDoctorsCatalog(?string $search = null, ?string $mitraId = null): Collection
    {
        $q = DB::table('vet_profiles as vp')
            ->join('profiles as p', 'p.id', '=', 'vp.user_id')
            ->where('vp.application_status', 'approved')
            ->where('p.role', 'dokter_hewan')
            ->whereRaw('coalesce(p.is_active, true) = true')
            ->where('p.is_blocked', false);

        if ($mitraId !== null) {
            $q->leftJoin('mitra_members as mm', function ($j) use ($mitraId) {
                $j->on('mm.user_id', '=', 'vp.user_id')
                    ->where('mm.mitra_id', $mitraId)
                    ->where('mm.member_role', 'dokter');
            });
        }

        $search = trim((string) $search);
        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search).'%';
            $q->where(function ($w) use ($like) {
                $w->where('p.full_name', 'ilike', $like)
                    ->orWhere('p.username', 'ilike', $like)
                    ->orWhere('vp.specialization', 'ilike', $like)
                    ->orWhere('vp.str_number', 'ilike', $like)
                    ->orWhere('vp.sip_number', 'ilike', $like);
            });
        }

        $selects = [
            'vp.user_id',
            'vp.title_name',
            'vp.specialization',
            'vp.experience_years',
            'vp.str_number',
            'vp.sip_number',
            'vp.bio',
            'p.full_name',
            'p.username',
            'p.avatar_url',
        ];
        if ($mitraId !== null) {
            $selects[] = 'mm.id as membership_id';
            $selects[] = 'mm.membership_status';
            $selects[] = 'mm.initiated_by';
            $selects[] = 'mm.is_active as member_is_active';
        }

        return $q->select($selects)
            ->orderByRaw('coalesce(p.full_name, p.username)')
            ->limit(30)
            ->get()
            ->map(function (object $d): object {
                $base = trim((string) ($d->full_name ?: $d->username ?: 'Dokter'));
                $prefix = str_starts_with(mb_strtolower($base), 'drh.') ? $base : 'drh. '.$base;
                $title = trim((string) ($d->title_name ?? ''));
                $d->display_name = $title !== '' ? $prefix.', '.$title : $prefix;

                return $d;
            });
    }

    /**
     * Daftar seluruh relasi dokter pada sebuah klinik (aktif, pengajuan masuk, undangan, riwayat).
     */
    public static function clinicDoctorRelations(string $mitraId): Collection
    {
        return DB::table('mitra_members as mm')
            ->join('profiles as p', 'p.id', '=', 'mm.user_id')
            ->leftJoin('vet_profiles as vp', 'vp.user_id', '=', 'mm.user_id')
            ->where('mm.mitra_id', $mitraId)
            ->where('mm.member_role', 'dokter')
            ->select([
                'mm.id',
                'mm.mitra_id',
                'mm.user_id',
                'mm.initiated_by',
                'mm.membership_status',
                'mm.verification_status',
                'mm.is_active',
                'mm.request_message',
                'mm.created_at',
                'mm.responded_at',
                'p.full_name',
                'p.username',
                'p.avatar_url',
                'p.phone_number',
                'vp.title_name',
                'vp.experience_years',
                'vp.application_status',
                DB::raw("coalesce(nullif(btrim(vp.specialization), ''), mm.specialization) as specialization"),
                DB::raw("coalesce(nullif(btrim(vp.str_number), ''), mm.str_number) as str_number"),
                DB::raw("coalesce(nullif(btrim(vp.sip_number), ''), mm.sip_number) as sip_number"),
            ])
            ->orderByDesc('mm.created_at')
            ->get()
            ->map(function (object $d): object {
                $base = trim((string) ($d->full_name ?: $d->username ?: 'Dokter'));
                $prefix = str_starts_with(mb_strtolower($base), 'drh.') ? $base : 'drh. '.$base;
                $title = trim((string) ($d->title_name ?? ''));
                $d->display_name = $title !== '' ? $prefix.', '.$title : $prefix;

                return $d;
            });
    }

    /**
     * Klinik mengundang dokter terverifikasi untuk bergabung.
     */
    public static function inviteDoctorToClinic(
        string $actorId,
        string $mitraId,
        string $doctorId,
        ?string $message = null
    ): void {
        $vet = DB::table('vet_profiles as vp')
            ->join('profiles as p', 'p.id', '=', 'vp.user_id')
            ->where('vp.user_id', $doctorId)
            ->where('vp.application_status', 'approved')
            ->where('p.role', 'dokter_hewan')
            ->whereRaw('coalesce(p.is_active, true) = true')
            ->where('p.is_blocked', false)
            ->select('vp.str_number', 'vp.sip_number', 'vp.specialization')
            ->first();

        if (! $vet) {
            throw new \RuntimeException('Dokter belum terdaftar atau belum terverifikasi oleh admin PawKu.');
        }

        self::writeAsUser($actorId, function () use ($actorId, $mitraId, $doctorId, $message, $vet) {
            $existing = DB::table('mitra_members')
                ->where('mitra_id', $mitraId)
                ->where('user_id', $doctorId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->membership_status === 'active') {
                    throw new \RuntimeException('Dokter ini sudah aktif bergabung di klinik Anda.');
                }
                if ($existing->membership_status === 'invited') {
                    throw new \RuntimeException('Undangan untuk dokter ini masih menunggu respons.');
                }
                if ($existing->membership_status === 'pending') {
                    throw new \RuntimeException('Dokter ini sudah mengajukan diri ke klinik Anda. Silakan terima pengajuannya.');
                }

                // Hapus riwayat rejected/removed lama agar tidak melanggar unique (mitra_id, user_id).
                DB::table('mitra_members')->where('id', $existing->id)->delete();
            }

            DB::table('mitra_members')->insert([
                'id' => Str::uuid()->toString(),
                'mitra_id' => $mitraId,
                'user_id' => $doctorId,
                'member_role' => 'dokter',
                'str_number' => $vet->str_number,
                'sip_number' => $vet->sip_number,
                'specialization' => $vet->specialization,
                'verification_status' => 'pending',
                'invited_by' => $actorId,
                'initiated_by' => 'mitra',
                'membership_status' => 'invited',
                'request_message' => $message ? mb_substr(trim($message), 0, 300) : null,
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Klinik menerima atau menolak pengajuan bergabung dari dokter.
     */
    public static function respondDoctorApplication(
        string $actorId,
        string $mitraId,
        string $memberId,
        string $action
    ): string {
        $row = DB::table('mitra_members')
            ->where('id', $memberId)
            ->where('mitra_id', $mitraId)
            ->where('member_role', 'dokter')
            ->first();

        if (! $row) {
            throw new \RuntimeException('Data pengajuan dokter tidak ditemukan.');
        }

        if ($row->membership_status !== 'pending') {
            throw new \RuntimeException('Pengajuan ini sudah diproses sebelumnya.');
        }

        $newStatus = $action === 'accept' ? 'active' : 'rejected';

        if ($newStatus === 'active') {
            $approved = DB::table('vet_profiles')
                ->where('user_id', $row->user_id)
                ->where('application_status', 'approved')
                ->exists();
            if (! $approved) {
                throw new \RuntimeException('Dokter ini belum terverifikasi di PawKu.');
            }
        }

        self::writeAsUser($actorId, function () use ($row, $newStatus) {
            DB::table('mitra_members')
                ->where('id', $row->id)
                ->where('membership_status', 'pending')
                ->update([
                    'membership_status' => $newStatus,
                    'updated_at' => now(),
                ]);
        });

        return $newStatus;
    }

    /**
     * Klinik mengeluarkan dokter aktif atau membatalkan undangan yang belum direspons.
     */
    public static function removeDoctorFromClinic(
        string $actorId,
        string $mitraId,
        string $memberId
    ): void {
        $row = DB::table('mitra_members')
            ->where('id', $memberId)
            ->where('mitra_id', $mitraId)
            ->where('member_role', 'dokter')
            ->first();

        if (! $row) {
            throw new \RuntimeException('Data relasi dokter tidak ditemukan.');
        }

        if (! in_array($row->membership_status, ['active', 'invited'], true)) {
            throw new \RuntimeException('Hanya relasi aktif atau undangan pending yang dapat dilepas.');
        }

        self::writeAsUser($actorId, function () use ($row) {
            DB::table('mitra_members')
                ->where('id', $row->id)
                ->update([
                    'membership_status' => 'removed',
                    'updated_at' => now(),
                ]);
        });
    }
}
