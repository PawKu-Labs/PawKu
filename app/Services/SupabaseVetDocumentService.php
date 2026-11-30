<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Dokumen pengajuan praktik dokter hewan di Supabase Storage (bucket PRIVAT "vet-documents").
 *
 * Seperti SupabaseStorageService (foto kucing), service ini memakai TOKEN USER dari session,
 * bukan service role key, sehingga policy storage "folder pertama = auth.uid()" tetap berlaku.
 * Format path: {user_id}/{timestamp_ms}_{acak}_{nama-file}.{ext}
 *
 * Bucket bersifat privat: file hanya bisa dilihat lewat signed URL berumur pendek.
 */
class SupabaseVetDocumentService
{
    /** Sesuai allowed_mime_types bucket vet-documents. */
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    private string $url;

    private string $key;

    private string $bucket;

    public function __construct()
    {
        $this->url = rtrim((string) config('services.supabase.url'), '/');
        $this->key = (string) config('services.supabase.anon_key');
        $this->bucket = (string) config('services.supabase.vet_bucket', 'vet-documents');
    }

    /**
     * Unggah satu dokumen, kembalikan path di bucket (nilai untuk vet_profiles.document_paths).
     *
     * @throws InvalidArgumentException|RuntimeException
     */
    public function upload(UploadedFile $file, string $userId, string $accessToken): string
    {
        if (! Str::isUuid($userId) || $accessToken === '') {
            throw new InvalidArgumentException('Sesi tidak valid untuk mengunggah dokumen.');
        }

        $mime = (string) $file->getMimeType();
        $ext = self::ALLOWED[$mime] ?? null;
        if (! $ext) {
            throw new InvalidArgumentException('Tipe file tidak didukung (hanya JPG, PNG, atau PDF).');
        }

        $slug = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 40, '');
        $slug = $slug !== '' ? $slug : 'dokumen';
        $stamp = (int) (microtime(true) * 1000);
        $path = "{$userId}/{$stamp}_".Str::lower(Str::random(4))."_{$slug}.{$ext}";

        $res = Http::timeout(30)
            ->withHeaders([
                'apikey' => $this->key,
                'Authorization' => 'Bearer '.$accessToken,
            ])
            ->withBody((string) file_get_contents($file->getRealPath()), $mime)
            ->post("{$this->url}/storage/v1/object/{$this->bucket}/{$path}");

        if ($res->failed()) {
            throw new RuntimeException('Upload dokumen gagal (HTTP '.$res->status().').');
        }

        return $path;
    }

    /**
     * Hapus dokumen. Hanya file di folder milik user yang dihapus.
     * Kegagalan tidak dilempar (hanya dilaporkan) agar proses utama tidak ikut gagal.
     */
    public function delete(?string $path, string $userId, string $accessToken): void
    {
        if (! $this->isOwnPath($path, $userId) || $accessToken === '') {
            return;
        }

        try {
            $res = Http::timeout(15)
                ->withHeaders([
                    'apikey' => $this->key,
                    'Authorization' => 'Bearer '.$accessToken,
                ])
                ->delete("{$this->url}/storage/v1/object/{$this->bucket}/{$path}");

            if ($res->failed()) {
                report(new RuntimeException('Hapus dokumen gagal (HTTP '.$res->status().") untuk {$path}."));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Signed URL untuk melihat dokumen (default berlaku 5 menit). Null bila gagal.
     */
    public function signedUrl(string $path, string $userId, string $accessToken, int $expiresIn = 300): ?string
    {
        if (! $this->isOwnPath($path, $userId) || $accessToken === '') {
            return null;
        }

        try {
            $res = Http::timeout(15)
                ->withHeaders([
                    'apikey' => $this->key,
                    'Authorization' => 'Bearer '.$accessToken,
                ])
                ->post("{$this->url}/storage/v1/object/sign/{$this->bucket}/{$path}", [
                    'expiresIn' => $expiresIn,
                ]);

            $signed = $res->json('signedURL');
            if ($res->failed() || ! $signed) {
                return null;
            }

            $signed = (string) $signed;
            if (str_starts_with($signed, 'http')) {
                return $signed;
            }

            return $this->url
                .(str_starts_with($signed, '/storage/v1') ? '' : '/storage/v1')
                .(str_starts_with($signed, '/') ? $signed : '/'.$signed);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Nama tampilan dari path: buang folder, timestamp, dan kode acak. */
    public static function displayName(string $path): string
    {
        $name = basename($path);

        return preg_replace('/^\d+_[a-z0-9]{4}_/', '', $name) ?: $name;
    }

    private function isOwnPath(?string $path, string $userId): bool
    {
        return $path
            && Str::isUuid($userId)
            && str_starts_with($path, $userId.'/')
            && ! str_contains($path, '..');
    }
}