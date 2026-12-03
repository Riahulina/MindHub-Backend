<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Enkripsi isi berkas di disk server (AES-256-GCM, per potongan 1 MB, jadi hemat memori).
 * Format: "MHE1" lalu berulang [panjang(4) | iv(12) | tag(16) | ciphertext].
 * Kunci diturunkan dari APP_KEY (HKDF). GCM juga mendeteksi berkas yang diubah.
 */
class FileCrypt
{
    public const MAGIC = 'MHE1';

    private const CHUNK = 1048576;

    public static function key(): string
    {
        $k = (string) config('app.key');
        if (str_starts_with($k, 'base64:')) {
            $k = base64_decode(substr($k, 7));
        }

        return hash_hkdf('sha256', $k, 32, 'mindhub-file-v1');
    }

    /** @param resource $in @param resource $out */
    public static function encryptStream($in, $out, ?string $key = null): void
    {
        $key ??= self::key();
        fwrite($out, self::MAGIC);
        while (($chunk = stream_get_contents($in, self::CHUNK)) !== false && $chunk !== '') {
            $iv = random_bytes(12);
            $tag = '';
            $ct = openssl_encrypt($chunk, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
            if ($ct === false) {
                throw new RuntimeException('Enkripsi berkas gagal.');
            }
            fwrite($out, pack('N', strlen($ct)).$iv.$tag.$ct);
        }
    }

    /**
     * @param resource $in
     * @param callable(string): void $emit
     */
    public static function decryptStream($in, callable $emit, ?string $key = null): void
    {
        $key ??= self::key();
        if (self::read($in, 4) !== self::MAGIC) {
            throw new RuntimeException('Bukan berkas terenkripsi.');
        }
        while (true) {
            $head = self::read($in, 4);
            if ($head === '') {
                break;
            }
            $len = unpack('N', $head)[1];
            $iv = self::read($in, 12);
            $tag = self::read($in, 16);
            $ct = self::read($in, $len);
            $plain = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
            if ($plain === false) {
                throw new RuntimeException('Berkas rusak atau kunci tidak cocok.');
            }
            $emit($plain);
        }
    }

    /** Baca tepat $n byte (atau kurang bila berkas habis). @param resource $in */
    private static function read($in, int $n): string
    {
        $buf = '';
        while (strlen($buf) < $n && ! feof($in)) {
            $part = fread($in, $n - strlen($buf));
            if ($part === false || $part === '') {
                break;
            }
            $buf .= $part;
        }

        return $buf;
    }

    public static function isEncrypted(string $absPath): bool
    {
        $h = @fopen($absPath, 'rb');
        if (! $h) {
            return false;
        }
        $magic = fread($h, 4);
        fclose($h);

        return $magic === self::MAGIC;
    }

    /** Simpan unggahan dalam keadaan terenkripsi. Mengembalikan path relatif di disk. */
    public static function storeUploaded(UploadedFile $file, string $dir, string $disk = 'local'): string
    {
        $store = Storage::disk($disk);
        $store->makeDirectory($dir);
        $path = trim($dir, '/').'/'.Str::random(40);
        $in = fopen($file->getRealPath(), 'rb');
        $out = fopen($store->path($path), 'wb');
        try {
            self::encryptStream($in, $out);
        } catch (\Throwable $e) {
            fclose($out);
            fclose($in);
            $store->delete($path);
            throw $e;
        }
        fclose($out);
        fclose($in);

        return $path;
    }

    /** Enkripsi berkas lama di tempat. Mengembalikan true bila ada yang diubah. */
    public static function encryptExisting(string $path, string $disk = 'local'): bool
    {
        $store = Storage::disk($disk);
        if (! $store->exists($path)) {
            return false;
        }
        $abs = $store->path($path);
        if (self::isEncrypted($abs)) {
            return false;
        }
        $tmp = $abs.'.enc.tmp';
        $in = fopen($abs, 'rb');
        $out = fopen($tmp, 'wb');
        try {
            self::encryptStream($in, $out);
        } catch (\Throwable $e) {
            fclose($in);
            fclose($out);
            @unlink($tmp);
            throw $e;
        }
        fclose($in);
        fclose($out);
        rename($tmp, $abs);

        return true;
    }

    /** Unduh: didekripsi saat dikirim. Berkas lama (belum terenkripsi) tetap bisa diunduh. */
    public static function download(string $path, string $name, ?string $mime = null, string $disk = 'local'): StreamedResponse
    {
        $abs = Storage::disk($disk)->path($path);
        $headers = ['Content-Type' => $mime ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff'];

        return response()->streamDownload(function () use ($abs) {
            $in = fopen($abs, 'rb');
            try {
                if (self::isEncrypted($abs)) {
                    self::decryptStream($in, function (string $plain) {
                        echo $plain;
                        flush();
                    });
                } else {
                    fpassthru($in);
                }
            } finally {
                fclose($in);
            }
        }, $name, $headers);
    }
}
