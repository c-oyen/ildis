<?php

namespace common\components;

use yii\base\InvalidConfigException;

/**
 * Client of the portal's own LibreTranslate server (LIBRETRANSLATE_URL in .env, e.g. http://127.0.0.1:5000).
 * Used only from the console: php-fpm never opens network connections. Texts and the API key are never logged.
 */
class LibreTranslate
{
    public const MESIN = 'LibreTranslate';
    /** Largest answer accepted (a translated PDF), in bytes */
    public const MAKS_JAWABAN = 60 * 1024 * 1024;

    /** @var callable(string $method, string $url, mixed $body, string[] $headers, int $timeout): array{0: int, 1: string} */
    private $kirim;
    /** Seconds before the first retry; doubles each time */
    public int $jeda = 2;
    public int $ulang = 3;

    public function __construct(public readonly string $url, private readonly string $kunci = '', ?callable $kirim = null)
    {
        $this->kirim = $kirim ?? [self::class, 'curl'];
    }

    /** null when LIBRETRANSLATE_URL is empty: machine translation is off */
    public static function dariEnv(): ?self
    {
        $url = rtrim(trim((string) getenv('LIBRETRANSLATE_URL')), '/');
        if ($url === '') {
            return null;
        }
        if (!preg_match('~^https?://[^/\s]+~i', $url)) {
            throw new InvalidConfigException('LIBRETRANSLATE_URL harus berupa alamat http:// atau https://.');
        }

        return new self($url, trim((string) getenv('LIBRETRANSLATE_API_KEY')));
    }

    /**
     * Translates Indonesian texts in one request.
     *
     * @param string[] $teks
     * @param string $format text or html
     * @param array<string, string> $glosarium Indonesian term => translation
     * @return string[] in the same order
     */
    public function terjemahkan(array $teks, string $target, string $format = 'text', array $glosarium = []): array
    {
        $teks = array_map('mb_scrub', array_values($teks));
        $badan = ['q' => $teks, 'source' => 'id', 'target' => $target, 'format' => $format] + ($glosarium ? ['glossary' => $glosarium] : []) + $this->kunciApi();
        $jawaban = $this->json($this->minta('POST', '/translate', json_encode($badan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ['Content-Type: application/json'], 300));
        $hasil = $jawaban['translatedText'] ?? null;
        if (!is_array($hasil) || !array_is_list($hasil) || count($hasil) !== count($teks)) {
            throw new \UnexpectedValueException('Jawaban LibreTranslate tidak memuat terjemahan untuk setiap teks.');
        }
        foreach ($hasil as $i => $terjemahan) {
            // A model that loops produces endless text; such an answer is refused, not stored
            if (!is_string($terjemahan) || mb_strlen($terjemahan) > 4 * mb_strlen($teks[$i]) + 500) {
                throw new \UnexpectedValueException('Jawaban LibreTranslate tidak wajar (bukan teks atau terlalu panjang).');
            }
        }

        return $hasil;
    }

    /** Bytes of a machine-translated copy of an Indonesian file (LibreTranslate 1.7+ with argos-translate-files 1.4+ for PDF) */
    public function terjemahkanBerkas(string $path, string $target, array $glosarium = []): string
    {
        $badan = ['file' => new \CURLFile($path, 'application/pdf', basename($path)), 'source' => 'id', 'target' => $target]
            + ($glosarium ? ['glossary' => json_encode($glosarium, JSON_UNESCAPED_UNICODE)] : []) + $this->kunciApi();
        $jawaban = $this->json($this->minta('POST', '/translate_file', $badan, [], 1800));
        // Only the file name is taken from the answer, so it cannot send the console to another address
        if (!preg_match('~/download_file/([\w.-]+)$~', (string) parse_url((string) ($jawaban['translatedFileUrl'] ?? ''), PHP_URL_PATH), $m)) {
            throw new \UnexpectedValueException('Jawaban LibreTranslate tidak memuat alamat berkas terjemahan.');
        }

        return $this->minta('GET', '/download_file/' . rawurlencode($m[1]), null, [], 600);
    }

    /** @return array<int, array{code: string, targets: string[]}> */
    public function bahasa(): array
    {
        $jawaban = $this->json($this->minta('GET', '/languages', null, [], 30));

        return array_values(array_filter($jawaban, static fn ($item) => is_array($item) && is_string($item['code'] ?? null)));
    }

    private function kunciApi(): array
    {
        return $this->kunci === '' ? [] : ['api_key' => $this->kunci];
    }

    /** Retries what may pass (no connection, 429, 5xx) with growing pauses; refuses the rest at once */
    private function minta(string $metode, string $jalur, mixed $badan, array $header, int $waktu): string
    {
        for ($coba = 0; ; $coba++) {
            [$status, $isi] = ($this->kirim)($metode, $this->url . $jalur, $badan, $header, $waktu);
            if ($status >= 200 && $status < 300) {
                return $isi;
            }
            if (($status !== 0 && $status !== 429 && $status < 500) || $coba >= $this->ulang) {
                throw new \RuntimeException(sprintf('LibreTranslate %s gagal: %s%s', $jalur, $status === 0 ? 'tidak terhubung' : "HTTP $status", self::alasan($status, $isi)), $status);
            }
            if ($this->jeda > 0) {
                sleep($this->jeda * 2 ** $coba);
            }
        }
    }

    /** The server's short reason, never the text sent */
    private static function alasan(int $status, string $isi): string
    {
        $pesan = $status === 0 ? $isi : (json_decode($isi, true)['error'] ?? '');

        return is_string($pesan) && $pesan !== '' ? ' (' . mb_substr(strip_tags($pesan), 0, 160) . ')' : '';
    }

    private function json(string $isi): array
    {
        try {
            $data = json_decode($isi, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \UnexpectedValueException('Jawaban LibreTranslate bukan JSON.');
        }
        if (!is_array($data)) {
            throw new \UnexpectedValueException('Jawaban LibreTranslate bukan JSON.');
        }

        return $data;
    }

    /** @return array{0: int, 1: string} HTTP status (0 when no answer) and body (or the connection error) */
    public static function curl(string $metode, string $url, mixed $badan, array $header, int $waktu): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $metode,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $header,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => $waktu,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_MAXFILESIZE_LARGE => self::MAKS_JAWABAN,
        ]);
        if ($badan !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $badan);
        }
        $isi = curl_exec($ch);

        return $isi === false ? [0, curl_error($ch)] : [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (string) $isi];
    }
}
