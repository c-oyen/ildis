<?php

namespace console\controllers;

use backend\components\Penyimpanan;
use backend\web\components\FileHelper;
use common\components\HtmlSanitizer;
use common\components\LibreTranslate;
use common\components\Glosarium;
use common\components\TerjemahDokumen;
use common\components\TerjemahanMesin;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Query;
use yii\helpers\Console;

/**
 * Machine translation of portal data by the portal's own LibreTranslate (LIBRETRANSLATE_URL in .env).
 * Run as nginx from cron, never by php-fpm:
 *   runuser -u nginx -- php yii terjemah/isi      texts that are new or changed
 *   runuser -u nginx -- php yii terjemah/berkas   optional: English copy of each document's first PDF
 *   runuser -u nginx -- php yii terjemah/cek      is the server reachable, which languages, how much is done
 *   runuser -u nginx -- php yii terjemah/dokumen  documents staff queued for a reviewed translation (cron, every few minutes)
 */
class TerjemahController extends Controller
{
    /** @var LibreTranslate|null set by tests */
    public ?LibreTranslate $klien = null;

    /**
     * Translates texts whose Indonesian wording has no translation yet.
     *
     * @param int $batas most texts per run
     * @param int $waktu stop starting new requests after this many seconds
     */
    public function actionIsi(int $batas = 500, int $waktu = 1500): int
    {
        $klien = $this->klien ?? LibreTranslate::dariEnv();
        if ($klien === null) {
            Console::output('[terjemah] LIBRETRANSLATE_URL kosong: terjemahan mesin mati.');

            return ExitCode::OK;
        }
        $kunci = $this->kunci();
        if ($kunci === null) {
            Console::output('[terjemah] proses lain masih berjalan.');

            return ExitCode::OK;
        }

        $selesai = $gagal = 0;
        $akhir = time() + $waktu;
        $sumber = TerjemahanMesin::sumber();
        foreach (TerjemahanMesin::BAHASA as $bahasa => $kode) {
            foreach (TerjemahanMesin::kelompok(TerjemahanMesin::belum($sumber, $bahasa)) as [$format, $teks]) {
                if ($selesai >= $batas || time() >= $akhir) {
                    break 2;
                }
                $kirim = array_map(static fn ($t) => TerjemahanMesin::siapkan($format === 'html' ? HtmlSanitizer::purify($t) : $t, $format), $teks);
                try {
                    $hasil = $klien->terjemahkan($kirim, $kode, $format, Glosarium::daftar($bahasa));
                } catch (\RuntimeException $e) {
                    if ($e->getCode() === 400 || $e instanceof \UnexpectedValueException) {
                        // This request only (a text LibreTranslate refuses); it is tried again next run
                        $gagal += count($teks);
                        Yii::warning("[terjemah] $bahasa: " . $e->getMessage(), 'terjemah');
                        continue;
                    }
                    Console::error('[terjemah] ' . $e->getMessage());
                    Yii::error('[terjemah] ' . $e->getMessage(), 'terjemah');

                    return ExitCode::UNAVAILABLE;
                }
                foreach ($teks as $i => $asli) {
                    TerjemahanMesin::simpan($asli, $format, $bahasa, $hasil[$i]);
                }
                $selesai += count($teks);
            }
        }
        flock($kunci, LOCK_UN);
        Console::output("[terjemah] $selesai teks diterjemahkan" . ($gagal ? ", $gagal ditolak LibreTranslate" : '') . '.');

        return ExitCode::OK;
    }

    /**
     * Documents staff queued at /administrasi/terjemahan: reads each PDF (OCR for scans), splits it into segments,
     * fills them from the memory of approved translations, else LibreTranslate, and checks each for the reviewer.
     *
     * @param int $batas most documents per run
     * @param int $waktu stop starting new documents after this many seconds
     */
    public function actionDokumen(int $batas = 3, int $waktu = 1500): int
    {
        $klien = $this->klien ?? LibreTranslate::dariEnv();
        if ($klien === null) {
            Console::output('[terjemah] LIBRETRANSLATE_URL kosong: terjemahan mesin mati.');

            return ExitCode::OK;
        }
        $kunci = $this->kunci('terjemah-dokumen');
        if ($kunci === null) {
            Console::output('[terjemah] dokumen lain masih dikerjakan.');

            return ExitCode::OK;
        }
        $done = TerjemahDokumen::proses($klien, $batas, time() + $waktu, static fn (string $baris) => Console::output('[terjemah] ' . $baris));
        flock($kunci, LOCK_UN);
        if ($done > 0) {
            Console::output("[terjemah] $done dokumen siap ditinjau.");
        }

        return ExitCode::OK;
    }

    /**
     * Optional, heavy: a machine-translated copy of each published document's first PDF (the one shown first).
     * A PDF without a text layer (a scan) is skipped: LibreTranslate reads no text from pictures.
     *
     * @param string $bahasa portal language: en or zh-CN
     * @param int $batas most files per run
     * @param int $waktu stop starting new files after this many seconds
     */
    public function actionBerkas(string $bahasa = 'en', int $batas = 3, int $waktu = 3000): int
    {
        $kode = TerjemahanMesin::BAHASA[$bahasa] ?? null;
        $klien = $this->klien ?? LibreTranslate::dariEnv();
        if ($kode === null || $klien === null) {
            Console::output($kode === null ? '[terjemah] bahasa harus en atau zh-CN.' : '[terjemah] LIBRETRANSLATE_URL kosong: terjemahan mesin mati.');

            return $kode === null ? ExitCode::USAGE : ExitCode::OK;
        }
        $kunci = $this->kunci();
        if ($kunci === null) {
            Console::output('[terjemah] proses lain masih berjalan.');

            return ExitCode::OK;
        }

        $folder = Penyimpanan::folder();
        $dibuat = 0;
        $akhir = time() + $waktu;
        foreach (self::antreBerkas($bahasa) as $id => [$sumber, $lama]) {
            if ($dibuat >= $batas || time() >= $akhir) {
                break;
            }
            $nama = '';
            if (filesize($folder . $sumber) <= LibreTranslate::MAKS_JAWABAN && self::adaTeks($folder . $sumber)) {
                try {
                    $isi = $klien->terjemahkanBerkas($folder . $sumber, $kode, Glosarium::daftar($bahasa));
                } catch (\RuntimeException $e) {
                    if ($e->getCode() !== 400 && !$e instanceof \UnexpectedValueException) {
                        Console::error('[terjemah] ' . $e->getMessage());

                        return ExitCode::UNAVAILABLE;
                    }
                    $isi = '';
                    Yii::warning("[terjemah] dokumen #$id: " . $e->getMessage(), 'terjemah');
                }
                if (str_starts_with($isi, '%PDF-')) {
                    $nama = FileHelper::sanitizeFilename(mb_substr(pathinfo($sumber, PATHINFO_FILENAME), 0, 150) . "-terjemahan-mesin-$kode.pdf", ['pdf']);
                    if (file_put_contents($folder . $nama, $isi) === false) {
                        Console::error("[terjemah] dokumen #$id: berkas tidak dapat disimpan.");

                        return ExitCode::IOERR;
                    }
                    $dibuat++;
                }
            }
            // An empty name records "tried": the PDF is not sent again until it is replaced
            Yii::$app->db->createCommand()->upsert('{{%terjemahan_berkas}}', [
                'id_dokumen' => $id, 'bahasa' => $bahasa, 'sumber' => $sumber, 'berkas' => $nama,
                'mesin' => LibreTranslate::MESIN, 'created_at' => date('Y-m-d H:i:s'),
            ], ['sumber' => $sumber, 'berkas' => $nama, 'created_at' => date('Y-m-d H:i:s')])->execute();
            if ($lama !== '' && $lama !== $nama && Penyimpanan::dipakaiDi($lama) === []) {
                @unlink($folder . $lama);
            }
        }
        flock($kunci, LOCK_UN);
        Console::output("[terjemah] $dibuat berkas terjemahan dibuat.");

        return ExitCode::OK;
    }

    /** Is LibreTranslate reachable, can it translate id -> en and id -> zh, and how many texts are done */
    public function actionCek(): int
    {
        $klien = $this->klien ?? LibreTranslate::dariEnv();
        if ($klien === null) {
            Console::output('LIBRETRANSLATE_URL kosong: terjemahan mesin mati.');

            return ExitCode::OK;
        }
        try {
            $kode = array_column($klien->bahasa(), 'code');
            Console::output('Bahasa di LibreTranslate: ' . implode(', ', $kode));
            foreach (TerjemahanMesin::BAHASA as $bahasa => $tujuan) {
                Console::output("id -> $tujuan: " . $klien->terjemahkan(['Peraturan Daerah Kabupaten Bangka tentang Pajak Daerah'], $tujuan, 'text', Glosarium::daftar($bahasa))[0]);
            }
        } catch (\RuntimeException $e) {
            Console::error($e->getMessage());

            return ExitCode::UNAVAILABLE;
        }
        $sumber = TerjemahanMesin::sumber();
        foreach (array_keys(TerjemahanMesin::BAHASA) as $bahasa) {
            $belum = count(TerjemahanMesin::belum($sumber, $bahasa));
            Console::output(sprintf('%s: %d dari %d teks sudah diterjemahkan.', $bahasa, count($sumber) - $belum, count($sumber)));
        }

        return ExitCode::OK;
    }

    /**
     * Published documents whose first PDF has no translated copy for this language yet, newest first.
     *
     * @return array<int, array{0: string, 1: string}> document id => [its first PDF, the old copy to remove]
     */
    public static function antreBerkas(string $bahasa): array
    {
        $first = [];
        $rows = (new Query())->select(['l.id_dokumen', 'l.dokumen_lampiran'])->from(['l' => '{{%data_lampiran}}'])
            ->innerJoin(['d' => '{{%document}}'], 'd.id = l.id_dokumen')
            ->where(['d.is_publish' => 1])->andWhere(['like', 'l.dokumen_lampiran', '%.pdf', false])
            ->orderBy(['l.id_dokumen' => SORT_DESC, 'l.urutan' => SORT_ASC, 'l.id' => SORT_ASC])->all();
        foreach ($rows as $row) {
            $name = (string) $row['dokumen_lampiran'];
            if (!isset($first[$row['id_dokumen']]) && $name === basename($name) && is_file(Penyimpanan::folder() . $name)) {
                $first[(int) $row['id_dokumen']] = $name;
            }
        }
        $done = (new Query())->select(['id_dokumen', 'sumber', 'berkas'])->from('{{%terjemahan_berkas}}')
            ->where(['bahasa' => $bahasa])->indexBy('id_dokumen')->all();

        $antre = [];
        foreach ($first as $id => $name) {
            $row = $done[$id] ?? null;
            if ($row === null || $row['sumber'] !== $name || ($row['berkas'] !== '' && !is_file(Penyimpanan::folder() . $row['berkas']))) {
                $antre[$id] = [$name, (string) ($row['berkas'] ?? '')];
            }
        }

        return $antre;
    }

    /**
     * shortcut: looks for a font in the raw bytes; a PDF that keeps its fonts in compressed object streams is
     * skipped as if it were a scan. Upgrade to pdftotext (poppler-utils) if many text PDFs are skipped.
     */
    public static function adaTeks(string $path): bool
    {
        $handle = fopen($path, 'rb');
        $sisa = '';
        while ($handle && !feof($handle)) {
            $potong = $sisa . fread($handle, 1 << 20);
            if (str_contains($potong, '/Font')) {
                fclose($handle);

                return true;
            }
            $sisa = substr($potong, -4);
        }
        $handle && fclose($handle);

        return false;
    }

    /** @return resource|null held until the run ends, so cron never runs two at once */
    private function kunci(string $nama = 'terjemah')
    {
        \yii\helpers\FileHelper::createDirectory(Yii::getAlias('@runtime'));
        $handle = fopen(Yii::getAlias("@runtime/$nama.lock"), 'c');

        return flock($handle, LOCK_EX | LOCK_NB) ? $handle : null;
    }
}
