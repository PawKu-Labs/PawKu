<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Status pengajuan dokter untuk user yang sedang login, dipakai sidebar agar menu
 * dokter hanya muncul setelah pengajuan disetujui admin PawKu.
 *
 * Hasil di-cache 60 detik per user supaya sidebar tidak melakukan query di setiap halaman.
 * Akun tetap berperan pemilik_kucing; "dokter" hanyalah kemampuan tambahan.
 */
class VetAccess
{
    private const TTL = 60;

    /** draft | pending | approved | rejected | suspended, atau null bila belum pernah mengajukan. */
    public static function status(?string $userId): ?string
    {
        if (!$userId) {
            return null;
        }

        try {
            $status = Cache::remember(
                "vet_status:{$userId}",
                self::TTL,
                fn() => DB::table('vet_profiles')->where('user_id', $userId)->value('application_status') ?? 'none'
            );

            return $status === 'none' ? null : $status;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    public static function isApproved(?string $userId): bool
    {
        return self::status($userId) === 'approved';
    }

    /** True bila dokter sudah aktif di minimal satu klinik PAW_HEALTH yang disetujui. */
    public static function hasClinic(?string $userId): bool
    {
        if (!$userId || !self::isApproved($userId)) {
            return false;
        }

        try {
            return Cache::remember("vet_clinic:{$userId}", self::TTL, fn() => DB::table('mitra_members as mm')
                ->join('mitras as m', 'm.id', '=', 'mm.mitra_id')
                ->where('mm.user_id', $userId)
                ->where('mm.member_role', 'dokter')
                ->where('mm.is_active', true)
                ->where('m.status', 'approved')
                ->where('m.mitra_type', 'PAW_HEALTH')
                ->exists());
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Hapus cache setelah status berubah supaya menu langsung ikut berubah. */
    public static function forget(?string $userId): void
    {
        if ($userId) {
            Cache::forget("vet_status:{$userId}");
            Cache::forget("vet_clinic:{$userId}");
        }
    }
}