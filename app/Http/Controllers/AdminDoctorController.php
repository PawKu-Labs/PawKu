<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Verifikasi dokter per klinik (tabel mitra_members, member_role = dokter).
 * Halaman: resources/views/admin/dokter.blade.php
 */
class AdminDoctorController extends Controller
{
    private const STATUSES = ['pending', 'verified', 'rejected'];

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        if (! in_array($status, self::STATUSES, true)) {
            $status = 'pending';
        }

        // Relasi yang sudah ditolak/dilepas klinik tidak perlu diverifikasi.
        $base = fn () => DB::table('mitra_members as mm')
            ->where('mm.member_role', 'dokter')
            ->where(function ($w) {
                $w->whereNull('mm.membership_status')
                    ->orWhereNotIn('mm.membership_status', ['rejected', 'removed']);
            });

        $counts = $base()
            ->select('mm.verification_status', DB::raw('count(*) as total'))
            ->groupBy('mm.verification_status')
            ->pluck('total', 'verification_status')
            ->all();

        // Hanya ambil kolom profiles yang benar-benar ada, supaya tidak error "column does not exist".
        $has = fn (string $col) => Schema::hasColumn('profiles', $col);
        $select = [
            'mm.id', 'mm.str_number', 'mm.sip_number', 'mm.specialization',
            'mm.verification_status', 'mm.rejection_reason', 'mm.verified_at',
            'mm.is_active', 'mm.created_at',
            'm.name as mitra_name', 'm.status as mitra_status',
            DB::raw('coalesce(vp.full_name, vp.username) as verified_by_name'),
            $has('full_name') ? 'p.full_name' : DB::raw('null as full_name'),
            $has('username') ? 'p.username' : DB::raw('null as username'),
            $has('phone_number') ? 'p.phone_number' : DB::raw('null as phone_number'),
            $has('avatar_url') ? 'p.avatar_url' : DB::raw('null as avatar_url'),
        ];

        $query = $base()
            ->join('mitras as m', 'm.id', '=', 'mm.mitra_id')
            ->leftJoin('profiles as p', 'p.id', '=', 'mm.user_id')
            ->leftJoin('profiles as vp', 'vp.id', '=', 'mm.verified_by')
            ->where('mm.verification_status', $status)
            ->orderByDesc('mm.created_at');

        if ($has('email')) {
            $select[] = 'p.email';
        } elseif (Schema::hasTable('auth.users')) {
            $query->leftJoin('auth.users as u', 'u.id', '=', 'mm.user_id');
            $select[] = 'u.email';
        } else {
            $select[] = DB::raw('null as email');
        }

        $doctors = $query->select($select)->paginate(10)->withQueryString();

        return view('admin.dokter', compact('status', 'counts', 'doctors'));
    }

    public function updateStatus(Request $request, string $member): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', self::STATUSES)],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $row = DB::table('mitra_members')
            ->where('id', strtolower($member))
            ->where('member_role', 'dokter')
            ->first();

        if (! $row) {
            return back()->with('error', 'Data dokter tidak ditemukan.');
        }

        $adminId = (string) $request->session()->get('supabase.user.id');
        $new = $data['status'];

        if ($row->verification_status === $new) {
            return back()->with('error', 'Status dokter sudah ' . $new . '.');
        }

        $update = ['verification_status' => $new, 'updated_at' => now()];

        if ($new === 'verified') {
            if (trim((string) $row->str_number) === '' || trim((string) $row->sip_number) === '') {
                return back()->with('error', 'Nomor STR dan SIP harus diisi sebelum dokter diverifikasi.');
            }
            $update += ['verified_by' => $adminId, 'verified_at' => now(), 'rejection_reason' => null];
        } elseif ($new === 'rejected') {
            $reason = trim((string) ($data['rejection_reason'] ?? $data['reason'] ?? ''));
            if ($reason === '') {
                return back()->with('error', 'Alasan penolakan wajib diisi.');
            }
            $update += ['rejection_reason' => $reason, 'verified_by' => null, 'verified_at' => null];
        } else { // pending: cabut verifikasi / tinjau ulang
            $update += ['rejection_reason' => null, 'verified_by' => null, 'verified_at' => null];
        }

        try {
            DB::transaction(function () use ($adminId, $row, $update) {
                DB::select(
                    "select set_config('request.jwt.claim.sub', ?, true), set_config('request.jwt.claims', ?, true)",
                    [$adminId, json_encode(['sub' => $adminId, 'role' => 'authenticated'])]
                );
                DB::table('mitra_members')->where('id', $row->id)->update($update);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', $this->dbMessage($e, 'Gagal memperbarui status dokter. Coba lagi.'));
        }

        return back()->with('success', [
            'verified' => 'Dokter berhasil diverifikasi.',
            'rejected' => 'Dokter ditolak.',
            'pending' => 'Dokter dikembalikan ke status menunggu verifikasi.',
        ][$new]);
    }

    /** Pesan RAISE EXCEPTION dari database (SQLSTATE P0001) ditampilkan apa adanya. */
    private function dbMessage(\Throwable $e, string $fallback): string
    {
        if (preg_match('/SQLSTATE\[P0001\].*?ERROR:\s*(.+?)(?:\n|\(Connection|$)/s', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $fallback;
    }
}
