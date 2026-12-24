<?php

namespace backend\components;

use backend\models\FrontendConfig;
use common\components\Agency;
use common\components\JdihnFeed;
use GdImage;
use Yii;

/**
 * Draws infographics as 1080x1350 PNG (portrait, fits Instagram and WhatsApp) with GD, from data only:
 * one per regulation, and one summary of the portal. Fonts: DejaVu from mPDF, so no download is needed.
 */
class InfografisGenerator
{
    public const LEBAR = 1080;
    public const TINGGI = 1350;

    private const NAVY = [22, 34, 74];
    private const NAVY_2 = [37, 64, 140];
    private const GOLD = [246, 184, 0];
    private const INK = [20, 28, 52];
    private const MUTED = [84, 96, 122];
    private const PAPER = [244, 246, 251];
    private const WHITE = [255, 255, 255];
    private const GREEN = [21, 128, 61];
    private const RED = [185, 28, 28];

    private const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    private GdImage $img;
    private string $font;
    private string $bold;

    public function __construct()
    {
        $fonts = Yii::getAlias('@vendor/mpdf/mpdf/ttfonts/');
        $this->font = $fonts . 'DejaVuSans.ttf';
        $this->bold = $fonts . 'DejaVuSans-Bold.ttf';
    }

    /**
     * @param array $doc document row: id, judul, jenis_peraturan, nomor_peraturan, tahun_terbit, tanggal_penetapan,
     *   tanggal_pengundangan, status, bidang_hukum, pemrakarsa, teu, subjek
     */
    public function puu(array $doc, string $target): void
    {
        $this->canvas();
        $this->header();
        $y = 372;
        $this->badge((string) ($doc['jenis_peraturan'] ?: 'PERATURAN'), 70, $y);
        $y += 86;
        $number = trim(implode(' ', array_filter([
            $doc['nomor_peraturan'] !== null && $doc['nomor_peraturan'] !== '' ? 'Nomor ' . $doc['nomor_peraturan'] : null,
            $doc['tahun_terbit'] ? 'Tahun ' . $doc['tahun_terbit'] : null,
        ])));
        if ($number !== '') {
            $this->text($number, 70, $y, 50, self::NAVY, true);
            $y += 34;
        }
        $y = $this->paragraph(self::tentang((string) $doc['judul']), 70, $y + 36, self::LEBAR - 140, 34, self::INK, true, 5, 1.3);

        // Dates and status always (unknown dates show "-"); the others only when filled in
        $facts = [
            ['Ditetapkan', self::tanggal($doc['tanggal_penetapan'])],
            ['Diundangkan', self::tanggal($doc['tanggal_pengundangan'])],
            ['Status', $doc['status'] ?: '-'],
        ];
        foreach (['Bidang hukum' => $doc['bidang_hukum'] ?? '', 'Pemrakarsa' => ($doc['pemrakarsa'] ?? '') ?: ($doc['teu'] ?? ''), 'Subjek' => self::subjek((string) ($doc['subjek'] ?? ''))] as $label => $value) {
            if (trim((string) $value) !== '') {
                $facts[] = [$label, trim((string) $value)];
            }
        }
        $cardW = (self::LEBAR - 140 - 24) / 2;
        $cardH = 112;
        $bottom = self::TINGGI - 200;
        $cy = $y + 60;
        foreach ($facts as $i => [$label, $value]) {
            $wide = $i === count($facts) - 1 && $i % 2 === 0; // an odd last card takes the whole row
            $x = 70 + ($i % 2) * ($cardW + 24);
            $cy = $y + 60 + intdiv($i, 2) * ($cardH + 18);
            if ($cy + $cardH > $bottom) {
                break;
            }
            $w = $wide ? self::LEBAR - 140 : $cardW;
            $this->card($x, $cy, $w, $cardH);
            $this->text(mb_strtoupper($label), $x + 26, $cy + 38, 16, self::MUTED, true);
            $lower = mb_strtolower($value);
            $color = $label === 'Status' ? (str_contains($lower, 'tidak') || str_contains($lower, 'cabut') ? self::RED : self::GREEN) : self::INK;
            $this->paragraph($value, $x + 26, $cy + 74, (int) $w - 52, 21, $color, true, 2, 1.2);
        }
        if ($cy + $cardH + 120 <= $bottom) {
            $band = max($cy + $cardH + 30, $bottom - 110);
            $this->roundRect(70, $band, self::LEBAR - 70, $band + 90, 22, [225, 233, 250]);
            $this->paragraph('Naskah lengkap, abstrak, dan status peraturan ini dapat dibaca dan diunduh gratis di JDIH.', 100, $band + 38, self::LEBAR - 200, 20, self::NAVY, true, 2, 1.25);
        }
        $this->footer('Baca dan unduh naskah lengkap:', preg_replace('~^https?://~', '', JdihnFeed::domain()) . '/dokumen/view/' . (int) $doc['id']);
        $this->save($target);
    }

    /**
     * @param array{tahun: int, total: int, tipe: array<string, int>, jenis: array<string, int>, status: array<string, int>, pengunjung: int} $data
     */
    public function ringkasan(array $data, string $target): void
    {
        $this->canvas();
        $this->header();
        $y = 360;
        $this->text('Dalam Angka', 70, $y - 16, 30, self::MUTED, true);
        $this->text('Tahun ' . $data['tahun'], 70, $y + 64, 54, self::NAVY, true);

        $tiles = [['Dokumen hukum', $data['total']]];
        foreach ($data['tipe'] as $label => $count) {
            $tiles[] = [$label, $count];
        }
        $tiles = array_slice($tiles, 0, 4);
        $tileW = (self::LEBAR - 140 - 3 * 18) / 4;
        foreach ($tiles as $i => [$label, $count]) {
            $x = 70 + $i * ($tileW + 18);
            $this->card($x, 480, $tileW, 160, $i === 0 ? self::NAVY : self::WHITE);
            $this->text(number_format($count, 0, ',', '.'), $x + 20, 550, 42, $i === 0 ? self::GOLD : self::NAVY, true);
            $this->paragraph($label, $x + 20, 590, (int) $tileW - 30, 17, $i === 0 ? self::WHITE : self::MUTED, true, 2, 1.05);
        }

        $this->text('Peraturan tahun ' . $data['tahun'] . ' per jenis', 70, 712, 26, self::INK, true);
        $y = $this->bars($data['jenis'], 70, 742, self::LEBAR - 140, self::NAVY_2, 5);
        $this->text('Status keberlakuan seluruh peraturan', 70, $y + 50, 26, self::INK, true);
        $y = $this->bars($data['status'], 70, $y + 80, self::LEBAR - 140, self::GREEN, 3);
        if ($data['pengunjung'] > 0 && $y < self::TINGGI - 230) {
            $this->text('Pengunjung situs: ' . number_format($data['pengunjung'], 0, ',', '.'), 70, $y + 36, 24, self::NAVY, true);
        }

        $this->footer('Statistik lengkap dan data terbuka:', self::shortUrl(['statistik/index']));
        $this->save($target);
    }

    /** "Peraturan Bupati ... tentang X" -> "Tentang X"; the type and number are already on the picture */
    public static function tentang(string $judul): string
    {
        $judul = trim(preg_replace('/\s+/', ' ', $judul));
        $pos = mb_stripos($judul, ' tentang ');

        return $pos === false ? $judul : 'Tentang ' . mb_substr($judul, $pos + 9);
    }

    /** "RENCANA-PEMBANGUNAN-DAERAH, PAJAK" -> "Rencana Pembangunan Daerah, Pajak" (subjects are often stored as slugs) */
    public static function subjek(string $subjek): string
    {
        // Only hyphens that join words: "2025-2029" stays
        return ucwords(mb_strtolower(trim(preg_replace('/(?<=\pL)[-_]|[-_](?=\pL)/u', ' ', $subjek))));
    }

    /** KEPUTUSAN DPRD -> Keputusan DPRD */
    public static function jenis(string $jenis): string
    {
        return str_replace('Dprd', 'DPRD', ucwords(mb_strtolower($jenis)));
    }

    /** 2026-01-02 -> 2 Januari 2026; unknown stays "-" (legal dates are never guessed) */
    public static function tanggal(?string $date): string
    {
        if (!$date || !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $date, $m) || $m[1] === '0000') {
            return '-';
        }

        return (int) $m[3] . ' ' . self::BULAN[(int) $m[2]] . ' ' . $m[1];
    }

    private static function shortUrl(array $route): string
    {
        return preg_replace('~^https?://~', '', JdihnFeed::publicUrls()->createAbsoluteUrl($route));
    }

    private function canvas(): void
    {
        $this->img = imagecreatetruecolor(self::LEBAR, self::TINGGI);
        imagealphablending($this->img, true);
        imagesavealpha($this->img, false);
        imagefill($this->img, 0, 0, $this->color(self::PAPER));
    }

    private function header(): void
    {
        // Vertical gradient from navy to blue
        for ($y = 0; $y < 280; $y++) {
            $t = $y / 280;
            $c = array_map(static fn ($a, $b) => (int) round($a + ($b - $a) * $t), self::NAVY, self::NAVY_2);
            imageline($this->img, 0, $y, self::LEBAR, $y, $this->color($c));
        }
        imagefilledrectangle($this->img, 0, 280, self::LEBAR, 288, $this->color(self::GOLD));

        $x = 70;
        $logo = $this->logo();
        if ($logo) {
            $h = 150;
            $w = (int) round(imagesx($logo) * $h / imagesy($logo));
            imagecopyresampled($this->img, $logo, 70, 64, 0, 0, $w, $h, imagesx($logo), imagesy($logo));
            $x = 70 + $w + 34;
        }
        $this->paragraph(Agency::portalName(), $x, 124, self::LEBAR - $x - 60, 40, self::WHITE, true, 2, 1.2);
        $unit = FrontendConfig::text(FrontendConfig::UNIT);
        if ($unit !== '') {
            $this->paragraph($unit, $x, 214, self::LEBAR - $x - 60, 21, [214, 224, 247], false, 2, 1.3);
        }
    }

    private function footer(string $label, string $url): void
    {
        $top = self::TINGGI - 160;
        imagefilledrectangle($this->img, 0, $top, self::LEBAR, self::TINGGI, $this->color(self::NAVY));
        $this->text($label, 70, $top + 56, 22, [214, 224, 247]);
        $this->paragraph($url, 70, $top + 100, self::LEBAR - 140, 26, self::GOLD, true, 1, 1.2);
        $this->text('Infografis dibuat dari data ' . Agency::portalName() . ' · ' . self::tanggal(date('Y-m-d')), 70, $top + 140, 16, [170, 184, 220]);
    }

    private function badge(string $label, int $x, int $y): void
    {
        $label = mb_strtoupper($label);
        $box = imagettfbbox(20, 0, $this->bold, $label);
        $w = $box[2] - $box[0] + 44;
        $this->roundRect($x, $y - 40, $x + $w, $y + 14, 27, self::GOLD);
        $this->text($label, $x + 22, $y - 4, 20, self::NAVY, true);
    }

    private function card(float $x, float $y, float $w, float $h, array $fill = self::WHITE): void
    {
        $this->roundRect((int) $x + 3, (int) $y + 5, (int) ($x + $w) + 3, (int) ($y + $h) + 5, 22, [222, 227, 238]);
        $this->roundRect((int) $x, (int) $y, (int) ($x + $w), (int) ($y + $h), 22, $fill);
    }

    /** @param array<string, int> $rows label => value, drawn as labelled horizontal bars; returns the y below them */
    private function bars(array $rows, int $x, int $y, int $width, array $color, int $max): int
    {
        arsort($rows);
        $rows = array_slice($rows, 0, $max, true);
        $top = max($rows ?: [1]);
        if ($rows === []) {
            $this->text('Belum ada data.', $x, $y + 40, 20, self::MUTED);

            return $y + 60;
        }
        foreach ($rows as $label => $value) {
            $y += 30;
            $this->text(mb_strimwidth(self::jenis((string) $label), 0, 48, '…'), $x, $y, 19, self::INK);
            $y += 14;
            $barW = (int) max(6, round(($width - 120) * $value / max(1, $top)));
            $this->roundRect($x, $y, $x + $width - 120, $y + 22, 11, [226, 231, 242]);
            $this->roundRect($x, $y, $x + $barW, $y + 22, 11, $color);
            $this->text(number_format($value, 0, ',', '.'), $x + $width - 100, $y + 19, 20, self::INK, true);
            $y += 34;
        }

        return $y;
    }

    /** Wrapped text; returns the y of the last line */
    private function paragraph(string $text, int $x, int $y, int $width, int $size, array $color, bool $bold, int $maxLines, float $leading): int
    {
        $font = $bold ? $this->bold : $this->font;
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text)) as $word) {
            $try = $line === '' ? $word : "$line $word";
            $box = imagettfbbox($size, 0, $font, $try);
            if ($line !== '' && $box[2] - $box[0] > $width) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        $lines[] = $line;
        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $last = $lines[$maxLines - 1];
            while ($last !== '' && imagettfbbox($size, 0, $font, $last . "…")[2] > $width) {
                $last = mb_substr($last, 0, -1);
            }
            $lines[$maxLines - 1] = rtrim($last) . '…';
        }
        foreach ($lines as $i => $text) {
            $this->text($text, $x, (int) round($y + $i * $size * $leading * 1.25), $size, $color, $bold);
        }

        return (int) round($y + (count($lines) - 1) * $size * $leading * 1.25);
    }

    private function text(string $text, int $x, int $y, int $size, array $color, bool $bold = false): void
    {
        imagettftext($this->img, $size, 0, $x, $y, $this->color($color), $bold ? $this->bold : $this->font, $text);
    }

    private function roundRect(int $x1, int $y1, int $x2, int $y2, int $r, array $color): void
    {
        $c = $this->color($color);
        $r = min($r, intdiv($x2 - $x1, 2), intdiv($y2 - $y1, 2));
        imagefilledrectangle($this->img, $x1 + $r, $y1, $x2 - $r, $y2, $c);
        imagefilledrectangle($this->img, $x1, $y1 + $r, $x2, $y2 - $r, $c);
        foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
            imagefilledellipse($this->img, $cx, $cy, 2 * $r, 2 * $r, $c);
        }
    }

    private function color(array $rgb): int
    {
        return imagecolorallocate($this->img, ...$rgb);
    }

    /** The emblem from Profil Instansi, else the portal icon; null when neither can be read */
    private function logo(): ?GdImage
    {
        $name = FrontendConfig::value(FrontendConfig::LOGO);
        $candidates = array_filter([
            $name && basename($name) === $name ? Yii::getAlias('@common/dokumen/') . $name : null,
            Yii::getAlias('@frontend/assets/img/situs/icon-512.png'),
            Yii::getAlias('@frontend/assets/img/ikon/icon-512.png'),
        ]);
        foreach ($candidates as $path) {
            if (!is_file($path) || filesize($path) > 5 * 1024 * 1024) {
                continue;
            }
            $image = match (@getimagesize($path)[2] ?? 0) {
                IMAGETYPE_PNG => @imagecreatefrompng($path),
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_WEBP => @imagecreatefromwebp($path),
                default => false,
            };
            if ($image instanceof GdImage) {
                return $image;
            }
        }

        return null;
    }

    /** Through a temporary file, so the portal never serves half a picture */
    private function save(string $target): void
    {
        $tmp = $target . '.tmp-' . bin2hex(random_bytes(6)) . '.png';
        try {
            if (!imagepng($this->img, $tmp, 6) || !rename($tmp, $target)) {
                throw new \RuntimeException('Infografis tidak dapat disimpan.');
            }
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }
}
