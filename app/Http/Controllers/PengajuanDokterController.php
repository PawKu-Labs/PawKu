<?php

namespace App\Http\Controllers;

use App\Services\SupabaseVetDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pengajuan praktik dokter hewan (tabel vet_profiles).
 *
 * Alur: draft -> pending (dikirim) -> approved / rejected (diputuskan admin PAWKU).
 * Penulisan ke database dibungkus writeAsUser() agar auth.uid() terbaca trigger dan
 * fungsi submit_vet_application() (pola yang sama dengan DokterController).
 *
 * Session keys yang digunakan:
 *  - supabase.user.id / supabase.access_token / supabase.expires_at
 *  - supabase.profile.role  (disegarkan saat pengajuan sudah disetujui)
 */
class PengajuanDokterController extends Controller
{
    private const MAX_DOCS = 5;

    private const GENDERS = ['laki-laki' => 'Laki-laki', 'perempuan' => 'Perempuan'];

    private const LANGUAGES = ['Indonesia', 'Inggris', 'Mandarin', 'Jawa', 'Sunda'];

    private const SERVICES = [
        'Pemeriksaan umum',
        'Vaksinasi',
        'Bedah',
        'Perawatan gigi',
        'Dermatologi',
        'Pemeriksaan laboratorium',
        'Konsultasi nutrisi',
        'Kesehatan reproduksi',
        'Perawatan darurat',
    ];

    public function __construct(private SupabaseVetDocumentService $docs)
    {
    }

    // ---------------------------------------------------------------
    // Status pengajuan
    // ---------------------------------------------------------------

    public function index(Request $request): View
    {
        $userId = $this->userId($request);
        $vp = $this->loadProfile($userId);

        $this->syncRole($request, $userId, $vp);

        return view('owner.dokter.status', [
            'vp' => $vp,
            'docCount' => $vp ? count($this->parsePgArray($vp->document_paths ?? null)) : 0,
            'hasClinic' => $this->hasClinic($userId),
        ]);
    }

    // ---------------------------------------------------------------
    // Form pengajuan (buat / perbaiki / ubah data)
    // ---------------------------------------------------------------

    public function form(Request $request): View|RedirectResponse
    {
        $userId = $this->userId($request);
        $vp = $this->loadProfile($userId);
        $status = $vp->application_status ?? 'draft';

        if ($status === 'pending') {
            return redirect()->route('pengajuan_dokter.index')
                ->with('info', 'Pengajuan sedang ditinjau admin dan tidak bisa diubah sementara.');
        }
        if ($status === 'suspended') {
            return redirect()->route('pengajuan_dokter.index');
        }

        $owner = null;
        try {
            $owner = DB::table('profiles')->where('id', $userId)->first();
        } catch (\Throwable $e) {
            report($e);
        }

        $docs = collect($this->parsePgArray($vp->document_paths ?? null))
            ->map(fn($p) => ['path' => $p, 'name' => SupabaseVetDocumentService::displayName($p)])
            ->all();

        return view('owner.dokter.form', [
            'vp' => $vp,
            'owner' => $owner,
            'genders' => self::GENDERS,
            'languages' => self::LANGUAGES,
            'services' => self::SERVICES,
            'selLanguages' => $this->parsePgArray($vp->languages ?? null),
            'selServices' => $this->parsePgArray($vp->service_types ?? null),
            'docs' => $docs,
            'maxDocs' => self::MAX_DOCS,
        ]);
    }

    // ---------------------------------------------------------------
    // Simpan draf / kirim pengajuan / simpan perubahan (setelah disetujui)
    // ---------------------------------------------------------------

    public function save(Request $request): RedirectResponse
    {
        $userId = $this->userId($request);
        abort_if(!$userId, 403);

        $vp = $this->loadProfile($userId);
        $status = $vp->application_status ?? 'draft';

        if (!in_array($status, ['draft', 'rejected', 'approved'], true)) {
            return redirect()->route('pengajuan_dokter.index')
                ->with('error', 'Pengajuan sedang ditinjau atau tidak dapat diubah.');
        }

        // Pengajuan yang sudah disetujui tidak dikirim ulang; perubahan legalitas
        // otomatis mengembalikan status ke pending lewat trigger database.
        $submit = $request->input('action') === 'submit' && $status !== 'approved';
        $req = $submit ? 'required' : 'nullable';
        $year = (int) now()->format('Y');

        $data = $request->validate([
            'title_name' => [$req, 'string', 'max:150'],
            'birth_date' => [$req, 'date', 'before:today', 'after:1930-01-01'],
            'gender' => [$req, 'in:' . implode(',', array_keys(self::GENDERS))],
            'str_number' => [$req, 'string', 'max:50'],
            'sip_number' => [$req, 'string', 'max:50'],
            'license_issuer' => ['nullable', 'string', 'max:150'],
            'license_expires_at' => $submit
                ? ['required', 'date', 'after_or_equal:today']
                : ['nullable', 'date'],
            'university' => [$req, 'string', 'max:150'],
            'graduation_year' => [$req, 'integer', 'between:1950,' . $year],
            'specialization' => [$req, 'string', 'max:200'],
            'experience_years' => [$req, 'integer', 'between:0,70'],
            'bio' => [$req, 'string', 'max:1000'],
            'languages' => ['nullable', 'array', 'max:' . count(self::LANGUAGES)],
            'languages.*' => ['string', 'in:' . implode(',', self::LANGUAGES)],
            'service_types' => ['nullable', 'array', 'max:' . count(self::SERVICES)],
            'service_types.*' => ['string', 'in:' . implode(',', self::SERVICES)],
            'documents' => ['nullable', 'array', 'max:' . self::MAX_DOCS],
            'documents.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'keep_documents' => ['nullable', 'array'],
            'keep_documents.*' => ['string', 'max:300'],
        ], [
            'title_name.required' => 'Nama bergelar wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before' => 'Tanggal lahir tidak valid.',
            'gender.required' => 'Pilih jenis kelamin.',
            'str_number.required' => 'Nomor STR wajib diisi.',
            'sip_number.required' => 'Nomor SIP wajib diisi.',
            'license_expires_at.required' => 'Masa berlaku STR/SIP wajib diisi.',
            'license_expires_at.after_or_equal' => 'Masa berlaku STR/SIP sudah habis.',
            'university.required' => 'Universitas wajib diisi.',
            'graduation_year.required' => 'Tahun lulus wajib diisi.',
            'graduation_year.between' => 'Tahun lulus tidak valid.',
            'specialization.required' => 'Spesialisasi wajib diisi.',
            'experience_years.required' => 'Pengalaman (tahun) wajib diisi.',
            'experience_years.between' => 'Pengalaman harus antara 0 sampai 70 tahun.',
            'bio.required' => 'Bio singkat wajib diisi.',
            'bio.max' => 'Bio maksimal 1000 karakter.',
            'documents.max' => 'Maksimal ' . self::MAX_DOCS . ' dokumen.',
            'documents.*.mimes' => 'Dokumen harus berformat JPG, PNG, atau PDF.',
            'documents.*.max' => 'Ukuran tiap dokumen maksimal 5 MB.',
            'documents.*.file' => 'Dokumen tidak valid.',
        ]);

        // ----- Dokumen: yang dipertahankan harus benar-benar milik pengajuan ini -----
        $existing = $this->parsePgArray($vp->document_paths ?? null);
        $keep = array_values(array_intersect((array) $request->input('keep_documents', []), $existing));
        $newFiles = array_values(array_filter((array) $request->file('documents', [])));
        $total = count($keep) + count($newFiles);

        if ($total > self::MAX_DOCS) {
            throw ValidationException::withMessages(['documents' => 'Maksimal ' . self::MAX_DOCS . ' dokumen.']);
        }
        if (($submit || $status === 'approved') && $total < 1) {
            throw ValidationException::withMessages(['documents' => 'Minimal 1 dokumen pengajuan wajib diunggah.']);
        }

        $token = (string) $request->session()->get('supabase.access_token', '');
        $expiresAt = (int) $request->session()->get('supabase.expires_at', 0);
        if ($newFiles && ($token === '' || ($expiresAt && $expiresAt < time()))) {
            return back()->withInput()->with('error', 'Sesi login berakhir. Silakan login ulang lalu coba lagi.');
        }

        // ----- Upload dokumen baru -----
        $uploaded = [];
        try {
            foreach ($newFiles as $file) {
                $uploaded[] = $this->docs->upload($file, $userId, $token);
            }
        } catch (\Throwable $e) {
            report($e);
            $this->cleanup($uploaded, $userId, $token);

            return back()->withInput()->with('error', 'Gagal mengunggah dokumen. Coba lagi.');
        }

        $payload = [
            'title_name' => $this->clean($data['title_name'] ?? null),
            'birth_date' => $data['birth_date'] ?? null,
            'gender' => $data['gender'] ?? null,
            'str_number' => $this->clean($data['str_number'] ?? null),
            'sip_number' => $this->clean($data['sip_number'] ?? null),
            'license_issuer' => $this->clean($data['license_issuer'] ?? null),
            'license_expires_at' => $data['license_expires_at'] ?? null,
            'university' => $this->clean($data['university'] ?? null),
            'graduation_year' => $data['graduation_year'] ?? null,
            'specialization' => $this->clean($data['specialization'] ?? null),
            'experience_years' => $data['experience_years'] ?? null,
            'bio' => $this->clean($data['bio'] ?? null),
            'languages' => $this->toPgArray($data['languages'] ?? []),
            'service_types' => $this->toPgArray($data['service_types'] ?? []),
            'document_paths' => $this->toPgArray([...$keep, ...$uploaded]),
            'updated_at' => now(),
        ];

        try {
            $this->writeAsUser($userId, function () use ($vp, $payload, $userId, $submit) {
                if ($vp) {
                    DB::table('vet_profiles')->where('user_id', $userId)->update($payload);
                } else {
                    DB::table('vet_profiles')->insert($payload + [
                        'id' => (string) Str::uuid(),
                        'user_id' => $userId,
                        'created_at' => now(),
                    ]);
                }

                if ($submit) {
                    DB::select('select public.submit_vet_application()');
                }
            });
        } catch (\Throwable $e) {
            report($e);
            $this->cleanup($uploaded, $userId, $token);

            return back()->withInput()->with('error', $this->dbMessage($e));
        }

        // Dokumen lama yang dibuang pengguna dihapus setelah data tersimpan.
        foreach (array_diff($existing, $keep) as $old) {
            $this->docs->delete($old, $userId, $token);
        }

        $fresh = $this->loadProfile($userId);

        if ($submit) {
            $msg = 'Pengajuan dikirim dan menunggu verifikasi admin PawKu.';
        } elseif ($status === 'approved' && ($fresh->application_status ?? '') === 'pending') {
            $msg = 'Perubahan data legalitas disimpan dan dikirim ulang untuk diverifikasi admin.';
        } else {
            $msg = 'Data disimpan.';
        }

        return redirect()->route('pengajuan_dokter.index')->with('success', $msg);
    }

    // ---------------------------------------------------------------
    // Lihat dokumen sendiri (bucket privat -> signed URL berumur 5 menit)
    // ---------------------------------------------------------------

    public function dokumen(Request $request): RedirectResponse
    {
        $userId = $this->userId($request);
        $path = (string) $request->query('path', '');

        $vp = $this->loadProfile($userId);
        abort_if(!$vp, 404);
        abort_unless(in_array($path, $this->parsePgArray($vp->document_paths ?? null), true), 404);

        $token = (string) $request->session()->get('supabase.access_token', '');
        $url = $this->docs->signedUrl($path, $userId, $token);
        abort_if(!$url, 502, 'Dokumen tidak dapat dibuka. Login ulang lalu coba lagi.');

        return redirect()->away($url);
    }

    // =====================================================================
    //  HELPERS
    // =====================================================================

    private function userId(Request $request): string
    {
        return (string) $request->session()->get('supabase.user.id');
    }

    private function loadProfile(string $userId): ?object
    {
        abort_if(!$userId, 403, 'Silakan login terlebih dahulu.');

        try {
            return $this->retryOnDisconnect(
                fn() => DB::table('vet_profiles')->where('user_id', $userId)->first()
            );
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Data pengajuan tidak dapat dimuat. Coba lagi.');
        }
    }

    /**
     * Pooler Supabase kadang memutus koneksi (SSL SYSCALL error: EOF detected).
     * Sambungkan ulang lalu coba sekali lagi sebelum menyerah.
     */
    private function retryOnDisconnect(callable $query): mixed
    {
        try {
            return $query();
        } catch (\Illuminate\Database\QueryException $e) {
            if (!preg_match('/SQLSTATE\[08|SSL SYSCALL|server closed the connection|EOF detected/i', $e->getMessage())) {
                throw $e;
            }

            DB::reconnect();

            return $query();
        }
    }

    /**
     * Setelah disetujui, role di database berubah menjadi dokter_hewan, tetapi session
     * masih membawa role lama. Segarkan session agar middleware role langsung mengenalinya.
     */
    private function syncRole(Request $request, string $userId, ?object $vp): void
    {
        if (!$vp || $vp->application_status !== 'approved') {
            return;
        }

        try {
            $role = DB::table('profiles')->where('id', $userId)->value('role');
            if ($role && $role !== $request->session()->get('supabase.profile.role')) {
                $request->session()->put('supabase.profile.role', $role);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function hasClinic(string $userId): bool
    {
        try {
            return DB::table('mitra_members as mm')
                ->join('mitras as m', 'm.id', '=', 'mm.mitra_id')
                ->where('mm.user_id', $userId)
                ->where('mm.member_role', 'dokter')
                ->where('mm.is_active', true)
                ->where('m.status', 'approved')
                ->where('m.mitra_type', 'PAW_HEALTH')
                ->exists();
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Jalankan penulisan dalam transaksi dengan auth.uid() user login. */
    private function writeAsUser(string $userId, callable $write): mixed
    {
        return DB::transaction(function () use ($userId, $write) {
            DB::select(
                "select set_config('request.jwt.claim.sub', ?, true), set_config('request.jwt.claims', ?, true)",
                [$userId, json_encode(['sub' => $userId, 'role' => 'authenticated'])]
            );

            return $write();
        });
    }

    private function cleanup(array $paths, string $userId, string $token): void
    {
        foreach ($paths as $p) {
            $this->docs->delete($p, $userId, $token);
        }
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** Pesan dari RAISE EXCEPTION milik database (SQLSTATE P0001) ditampilkan apa adanya. */
    private function dbMessage(\Throwable $e): string
    {
        if (preg_match('/SQLSTATE\[P0001\].*?ERROR:\s*(.+?)(?:\n|\(Connection|$)/s', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        $known = [
            'check constraint' => 'Data tidak sesuai format yang diharapkan.',
            'foreign key' => 'Referensi data tidak valid.',
            'unique constraint' => 'Data duplikat ditemukan.',
        ];
        foreach ($known as $pattern => $message) {
            if (str_contains(strtolower($e->getMessage()), $pattern)) {
                return $message;
            }
        }

        return 'Gagal menyimpan pengajuan. Muat ulang halaman lalu coba lagi.';
    }

    /** Array Postgres ({a,b}) atau array PHP -> array PHP. */
    private function parsePgArray(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if (!is_string($value) || $value === '' || $value === '{}') {
            return [];
        }

        return array_values(array_filter(str_getcsv(trim($value, '{}'), ',', '"')));
    }

    private function toPgArray(array $items): string
    {
        return '{' . implode(',', array_map(fn($u) => '"' . addcslashes((string) $u, '"\\') . '"', $items)) . '}';
    }
}