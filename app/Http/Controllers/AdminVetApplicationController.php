<?php

namespace App\Http\Controllers;

use App\Services\SupabaseVetDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Persetujuan pengajuan praktik dokter hewan (tabel vet_profiles).
 * Alur: dokter kirim (pending) -> admin PawKu setujui (approved) / tolak (rejected).
 * Halaman: resources/views/admin/pengajuan-dokter.blade.php
 */
class AdminVetApplicationController extends Controller
{
    private const STATUSES = ['pending', 'approved', 'rejected'];

    public function __construct(private SupabaseVetDocumentService $docs)
    {
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        if (! in_array($status, self::STATUSES, true)) {
            $status = 'pending';
        }

        $counts = DB::table('vet_profiles')
            ->select('application_status', DB::raw('count(*) as total'))
            ->groupBy('application_status')
            ->pluck('total', 'application_status')
            ->all();

        $has = fn (string $col) => Schema::hasColumn('profiles', $col);

        $select = [
            'vp.*',
            $has('full_name') ? 'p.full_name' : DB::raw('null as full_name'),
            $has('username') ? 'p.username' : DB::raw('null as username'),
            $has('avatar_url') ? 'p.avatar_url' : DB::raw('null as avatar_url'),
        ];

        $query = DB::table('vet_profiles as vp')
            ->leftJoin('profiles as p', 'p.id', '=', 'vp.user_id')
            ->where('vp.application_status', $status)
            ->orderByDesc('vp.updated_at');

        if ($has('email')) {
            $select[] = 'p.email as account_email';
        } elseif (Schema::hasTable('auth.users')) {
            $query->leftJoin('auth.users as u', 'u.id', '=', 'vp.user_id');
            $select[] = 'u.email as account_email';
        } else {
            $select[] = DB::raw('null as account_email');
        }

        $applications = $query->select($select)->paginate(10)->withQueryString();

        $applications->getCollection()->transform(function ($a) {
            $a->doc_list = array_map(
                fn ($p) => ['path' => $p, 'name' => SupabaseVetDocumentService::displayName($p)],
                $this->parsePgArray($a->document_paths ?? null)
            );
            $a->language_list = $this->parsePgArray($a->languages ?? null);
            $a->service_list = $this->parsePgArray($a->service_types ?? null);

            return $a;
        });

        return view('admin.pengajuan-dokter', compact('status', 'counts', 'applications'));
    }

    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $vp = DB::table('vet_profiles')->where('id', strtolower($id))->first();
        if (! $vp) {
            return back()->with('error', 'Pengajuan tidak ditemukan.');
        }
        if ($vp->application_status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses atau belum dikirim oleh dokter.');
        }

        $adminId = (string) $request->session()->get('supabase.user.id');
        $new = $data['status'];
        $update = ['application_status' => $new, 'updated_at' => now()];

        if ($new === 'approved') {
            $missing = [];
            if (trim((string) $vp->str_number) === '') $missing[] = 'STR';
            if (trim((string) $vp->sip_number) === '') $missing[] = 'SIP';
            if ($missing) {
                return back()->with('error', 'Nomor ' . implode(' dan ', $missing) . ' belum diisi.');
            }
            if (! empty($vp->license_expires_at) && strtotime((string) $vp->license_expires_at) < strtotime('today')) {
                return back()->with('error', 'Masa berlaku STR/SIP sudah habis. Tolak pengajuan dan minta dokter memperbaruinya.');
            }
            if (Schema::hasColumn('vet_profiles', 'rejection_reason')) $update['rejection_reason'] = null;
        } else {
            $reason = trim((string) ($data['rejection_reason'] ?? $data['reason'] ?? ''));
            if ($reason === '') {
                return back()->with('error', 'Alasan penolakan wajib diisi.');
            }
            if (Schema::hasColumn('vet_profiles', 'rejection_reason')) $update['rejection_reason'] = $reason;
        }

        if (Schema::hasColumn('vet_profiles', 'reviewed_by')) $update['reviewed_by'] = $adminId;
        if (Schema::hasColumn('vet_profiles', 'reviewed_at')) $update['reviewed_at'] = now();

        try {
            DB::transaction(function () use ($adminId, $vp, $update) {
                DB::select(
                    "select set_config('request.jwt.claim.sub', ?, true), set_config('request.jwt.claims', ?, true)",
                    [$adminId, json_encode(['sub' => $adminId, 'role' => 'authenticated'])]
                );
                DB::table('vet_profiles')->where('id', $vp->id)->update($update);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', $this->dbMessage($e, 'Gagal memperbarui pengajuan. Coba lagi.'));
        }

        // Trigger database seharusnya sudah mengubah role menjadi dokter_hewan.
        // Cadangan: kalau belum berubah, ubah hanya untuk akun pemilik_kucing.
        if ($new === 'approved') {
            try {
                DB::table('profiles')
                    ->where('id', $vp->user_id)
                    ->where('role', 'pemilik_kucing')
                    ->update(['role' => 'dokter_hewan']);
            } catch (\Throwable $e) {
                report($e);

                return back()->with('success', 'Pengajuan disetujui, tetapi role akun belum berubah otomatis. Periksa trigger database.');
            }
        }

        return back()->with('success', $new === 'approved'
            ? 'Pengajuan disetujui. Dokter kini bisa bergabung ke klinik.'
            : 'Pengajuan ditolak. Dokter dapat memperbaiki data dan mengajukan ulang.');
    }

    /** Buka dokumen pengajuan (bucket privat -> signed URL). */
    public function document(Request $request, string $id): RedirectResponse
    {
        $vp = DB::table('vet_profiles')->where('id', strtolower($id))->first();
        abort_if(! $vp, 404);

        $path = (string) $request->query('path', '');
        abort_unless(in_array($path, $this->parsePgArray($vp->document_paths ?? null), true), 404);

        $token = (string) $request->session()->get('supabase.access_token', '');
        $url = $this->docs->signedUrl($path, (string) $vp->user_id, $token);
        abort_if(! $url, 502, 'Dokumen tidak dapat dibuka. Login ulang lalu coba lagi.');

        return redirect()->away($url);
    }

    private function dbMessage(\Throwable $e, string $fallback): string
    {
        if (preg_match('/SQLSTATE\[P0001\].*?ERROR:\s*(.+?)(?:\n|\(Connection|$)/s', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $fallback;
    }

    /** Array Postgres ({a,b}) atau array PHP -> array PHP. */
    private function parsePgArray(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if (! is_string($value) || $value === '' || $value === '{}') {
            return [];
        }

        return array_values(array_filter(str_getcsv(trim($value, '{}'), ',', '"')));
    }
}
