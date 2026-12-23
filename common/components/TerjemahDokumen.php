<?php

namespace common\components;

use backend\components\Berkas;
use backend\components\KinerjaReport;
use backend\models\DokumenJdih;
use common\models\TerjemahanDokumen;
use common\models\TerjemahanSegmen;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Yii;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\Html;

/**
 * Reviewed translation of a document's text, for staff to send to Ditjen PP Kemenkum as a draft ("konsep
 * terjemahan", e-Report V4) and to publish as an unofficial translation.
 *
 * 1. Staff queue a PDF of the document (antrekan). 2. The console (php yii terjemah/dokumen, cron) reads it with
 * poppler or OCR, splits it into segments, fills each from the memory of approved translations, else LibreTranslate
 * with the glossary, and checks every segment (PeriksaTerjemahan). 3. Staff correct and approve (simpan); an
 * approved segment enters the memory and fills the same text everywhere. 4. A fully approved translation can be
 * published; the draft PDF can be downloaded at any time.
 */
class TerjemahDokumen
{
    public const BAHASA = ['en' => 'Inggris', 'zh-CN' => 'Mandarin'];
    /** A job left in "proses" this long was interrupted and is taken again */
    private const MACET = 7200;

    public static function hash(string $sumber): string
    {
        return hash('sha256', mb_strtolower(trim(preg_replace('/\s+/u', ' ', $sumber) ?? '')));
    }

    /**
     * @return string|null why it was refused
     */
    public static function antrekan(int $idDokumen, string $bahasa, string $sumber, ?string $oleh): ?string
    {
        if (!isset(self::BAHASA[$bahasa])) {
            return 'Bahasa tidak dikenal.';
        }
        $pdfs = array_map('basename', Berkas::pathPdf($idDokumen));
        if (!in_array($sumber, $pdfs, true)) {
            return 'Pilih salah satu PDF dokumen ini.';
        }
        $job = TerjemahanDokumen::findOne(['id_dokumen' => $idDokumen, 'bahasa' => $bahasa]);
        if ($job !== null && $job->status === 'proses' && strtotime((string) $job->updated_at) > time() - self::MACET) {
            return 'Terjemahan ini sedang dikerjakan server. Tunggu sampai selesai.';
        }
        $now = date('Y-m-d H:i:s');
        $job ??= new TerjemahanDokumen(['id_dokumen' => $idDokumen, 'bahasa' => $bahasa, 'created_at' => $now]);
        if (!$job->isNewRecord) {
            TerjemahanSegmen::deleteAll(['id_terjemahan' => $job->id]);
        }
        $job->setAttributes(['sumber' => $sumber, 'status' => 'antri', 'galat' => null, 'metode' => null, 'jumlah' => 0, 'disetujui' => 0, 'terbit' => 0, 'updated_at' => $now], false);
        $job->_created_by = $oleh;
        $job->save(false);

        return null;
    }

    /**
     * Console: works through queued jobs.
     *
     * @param callable(string): void $catat progress lines
     * @return int jobs finished
     */
    public static function proses(LibreTranslate $klien, int $batas, int $akhir, callable $catat): int
    {
        $jobs = TerjemahanDokumen::find()
            ->where(['status' => 'antri'])
            ->orWhere(['and', ['status' => 'proses'], ['<', 'updated_at', date('Y-m-d H:i:s', time() - self::MACET)]])
            ->orderBy(['updated_at' => SORT_ASC, 'id' => SORT_ASC])->limit($batas)->all();
        $done = 0;
        foreach ($jobs as $job) {
            if (time() >= $akhir) {
                break;
            }
            $job->status = 'proses';
            $job->updated_at = date('Y-m-d H:i:s');
            $job->save(false);
            try {
                self::kerjakan($job, $klien, $catat);
                $done++;
            } catch (\Throwable $e) {
                Yii::warning("[terjemah-dokumen] #{$job->id}: " . $e->getMessage(), 'terjemah');
                $pesan = $e instanceof \RuntimeException ? $e->getMessage() : 'Terjadi kesalahan saat menerjemahkan.';
                $job->setAttributes(['status' => 'galat', 'galat' => mb_substr($pesan, 0, 500), 'updated_at' => date('Y-m-d H:i:s')], false);
                $job->save(false);
                $catat("#{$job->id} gagal: $pesan");
            }
        }

        return $done;
    }

    private static function kerjakan(TerjemahanDokumen $job, LibreTranslate $klien, callable $catat): void
    {
        $path = Yii::getAlias('@common/dokumen/') . $job->sumber;
        if (basename($job->sumber) !== $job->sumber || !is_file($path)) {
            throw new \RuntimeException('Berkas PDF sudah tidak ada.');
        }
        $catat("#{$job->id} membaca {$job->sumber}...");
        $baca = PdfTeks::baca($path);

        $rows = [];
        foreach ($baca['halaman'] as $page => $text) {
            foreach (Segmen::pisah($text) as $segmen) {
                $rows[] = ['halaman' => $page, 'sumber' => $segmen, 'hash' => self::hash($segmen)];
            }
        }
        if ($rows === []) {
            throw new \RuntimeException('Tidak ada teks yang terbaca dari PDF ini.');
        }

        // Approved translations first: the same text is translated the same way everywhere
        $memori = (new Query())->select(['hasil', 'sumber_hash'])->from('{{%memori_terjemahan}}')
            ->where(['bahasa' => $job->bahasa, 'sumber_hash' => array_unique(array_column($rows, 'hash'))])->indexBy('sumber_hash')->column();
        $glosarium = Glosarium::daftar($job->bahasa);
        $kode = TerjemahanMesin::BAHASA[$job->bahasa];

        $antre = [];
        foreach ($rows as $i => $row) {
            if (!isset($memori[$row['hash']])) {
                $antre[$row['hash']] ??= [$row['sumber'], 'text'];
            }
        }
        $mesin = [];
        $groups = TerjemahanMesin::kelompok(array_values($antre), 20, 4000);
        foreach ($groups as $n => [, $teks]) {
            $catat("#{$job->id} menerjemahkan bagian " . ($n + 1) . ' dari ' . count($groups) . '...');
            $hasil = $klien->terjemahkan(array_map(static fn ($t) => TerjemahanMesin::siapkan($t, 'text'), $teks), $kode, 'text', $glosarium);
            foreach ($teks as $j => $asli) {
                $mesin[self::hash($asli)] = TerjemahanMesin::bersihkan($hasil[$j], 'text');
            }
        }

        $now = date('Y-m-d H:i:s');
        $insert = [];
        $approved = 0;
        foreach ($rows as $i => $row) {
            $dariMemori = isset($memori[$row['hash']]);
            $hasil = $dariMemori ? $memori[$row['hash']] : ($mesin[$row['hash']] ?? '');
            $approved += $dariMemori ? 1 : 0;
            $insert[] = [
                $job->id, $i + 1, $row['halaman'], $row['sumber'], $row['hash'], $dariMemori ? null : $hasil, $hasil,
                $dariMemori ? 'ditinjau' : 'mesin', $dariMemori ? 1 : 0,
                json_encode(PeriksaTerjemahan::periksa($row['sumber'], $hasil, $job->bahasa, $glosarium), JSON_UNESCAPED_UNICODE), $now,
            ];
        }
        Yii::$app->db->transaction(static function () use ($job, $insert, $approved, $baca, $now) {
            TerjemahanSegmen::deleteAll(['id_terjemahan' => $job->id]);
            foreach (array_chunk($insert, 200) as $chunk) {
                Yii::$app->db->createCommand()->batchInsert(TerjemahanSegmen::tableName(),
                    ['id_terjemahan', 'urutan', 'halaman', 'sumber', 'sumber_hash', 'mesin', 'hasil', 'status', 'dari_memori', 'peringatan', 'updated_at'], $chunk)->execute();
            }
            $job->setAttributes(['status' => 'siap', 'galat' => null, 'metode' => $baca['ocr'] > 0 ? 'ocr' : 'teks', 'jumlah' => count($insert), 'disetujui' => $approved, 'updated_at' => $now], false);
            $job->save(false);
        });
        $catat("#{$job->id} siap: " . count($insert) . ' segmen' . ($baca['ocr'] ? ", {$baca['ocr']} halaman dibaca dengan OCR" : '') . ", $approved dari memori.");
    }

    /**
     * Saves the reviewer's page: corrected texts, and which segments are approved. An approved segment enters the
     * memory and fills unreviewed segments with the same source text in every document of that language.
     *
     * @param array<int|string, string> $hasil segment id => text
     * @param array<int|string> $setuju ids of the approved segments on the page
     * @return array{0: int, 1: int} segments changed here, segments filled elsewhere from the memory
     */
    public static function simpan(TerjemahanDokumen $job, array $hasil, array $setuju, ?string $oleh): array
    {
        $setuju = array_flip(array_map('intval', $setuju));
        $glosarium = Glosarium::daftar($job->bahasa);
        $now = date('Y-m-d H:i:s');
        $changed = $spread = 0;
        $segments = TerjemahanSegmen::find()->where(['id_terjemahan' => $job->id, 'id' => array_map('intval', array_keys($hasil))])->all();

        Yii::$app->db->transaction(static function () use ($segments, $hasil, $setuju, $glosarium, $job, $oleh, $now, &$changed, &$spread) {
            foreach ($segments as $segmen) {
                $text = trim(mb_substr(str_replace("\r", '', (string) $hasil[$segmen->id]), 0, 20000));
                $status = isset($setuju[$segmen->id]) && $text !== '' ? 'ditinjau' : 'mesin';
                if ($text === $segmen->hasil && $status === $segmen->status) {
                    continue;
                }
                $segmen->setAttributes(['hasil' => $text, 'status' => $status, 'dari_memori' => 0, 'updated_at' => $now, '_updated_by' => $oleh,
                    'peringatan' => json_encode(PeriksaTerjemahan::periksa($segmen->sumber, $text, $job->bahasa, $glosarium), JSON_UNESCAPED_UNICODE)], false);
                $segmen->save(false);
                $changed++;
                if ($status !== 'ditinjau') {
                    continue;
                }
                Yii::$app->db->createCommand()->upsert('{{%memori_terjemahan}}',
                    ['sumber_hash' => $segmen->sumber_hash, 'bahasa' => $job->bahasa, 'sumber' => $segmen->sumber, 'hasil' => $text, 'dipakai' => 1, 'updated_at' => $now, '_updated_by' => $oleh],
                    ['hasil' => $text, 'dipakai' => new Expression('dipakai + 1'), 'updated_at' => $now, '_updated_by' => $oleh])->execute();
                $spread += Yii::$app->db->createCommand()->update(TerjemahanSegmen::tableName(),
                    ['hasil' => $text, 'status' => 'ditinjau', 'dari_memori' => 1, 'peringatan' => $segmen->peringatan, 'updated_at' => $now],
                    ['and', ['sumber_hash' => $segmen->sumber_hash, 'status' => 'mesin'], ['<>', 'id', $segmen->id],
                        ['id_terjemahan' => TerjemahanDokumen::find()->select('id')->where(['bahasa' => $job->bahasa])]])->execute();
            }
            self::hitung();
        });

        return [$changed, $spread];
    }

    /** Recounts approved segments; a translation that is no longer fully approved leaves the portal */
    public static function hitung(): void
    {
        Yii::$app->db->createCommand('UPDATE {{%terjemahan_dokumen}} t SET disetujui = (SELECT COUNT(*) FROM {{%terjemahan_segmen}} s WHERE s.id_terjemahan = t.id AND s.status = :s)',
            [':s' => 'ditinjau'])->execute();
        TerjemahanDokumen::updateAll(['terbit' => 0], ['and', ['terbit' => 1], new Expression('disetujui < jumlah')]);
    }

    /** @return string|null why it cannot be published */
    public static function terbitkan(TerjemahanDokumen $job, bool $on): ?string
    {
        if ($on && !$job->selesai()) {
            return "Setujui semua segmen dulu ({$job->disetujui} dari {$job->jumlah} disetujui).";
        }
        $job->terbit = $on ? 1 : 0;
        $job->save(false, ['terbit']);

        return null;
    }

    /**
     * Draft translation as PDF: both texts side by side, with the letterhead, marked unofficial.
     */
    public static function pdf(TerjemahanDokumen $job): string
    {
        $doc = DokumenJdih::findOne($job->id_dokumen);
        $segments = TerjemahanSegmen::find()->where(['id_terjemahan' => $job->id])->orderBy('urutan')->all();
        $kop = KinerjaReport::kop();
        $bahasa = self::BAHASA[$job->bahasa];
        $rows = '';
        foreach ($segments as $s) {
            $rows .= '<tr><td>' . nl2br(Html::encode($s->sumber)) . '</td><td lang="' . Html::encode($job->bahasa) . '">'
                . nl2br(Html::encode((string) $s->hasil)) . ($s->status === 'ditinjau' ? '' : ' <span class="belum">[belum ditinjau]</span>') . '</td></tr>';
        }
        $html = '<h1>KONSEP TERJEMAHAN</h1>'
            . '<p class="judul">' . Html::encode((string) $doc?->judul) . '</p>'
            . '<p class="meta">Bahasa Indonesia ke bahasa ' . $bahasa . ' &middot; ' . $job->disetujui . ' dari ' . $job->jumlah . ' segmen ditinjau staf &middot; dibuat ' . date('d-m-Y') . '</p>'
            . '<p class="catatan">Terjemahan tidak resmi, disusun dengan bantuan mesin dan ditinjau ' . Html::encode($kop['unit'] ?: $kop['nama']) . '. Teks yang berlaku adalah teks resmi berbahasa Indonesia.</p>'
            . '<table><thead><tr><th>Bahasa Indonesia (teks resmi)</th><th>Bahasa ' . $bahasa . '</th></tr></thead><tbody>' . $rows . '</tbody></table>';
        $css = 'body{font-family:dejavusans;font-size:9pt}h1{font-size:13pt;text-align:center;margin:0 0 4pt}.judul{text-align:center;font-weight:bold;margin:0 0 4pt}'
            . '.meta,.catatan{text-align:center;font-size:8pt;color:#444;margin:0 0 6pt}table{width:100%;border-collapse:collapse}'
            . 'th,td{border:0.5pt solid #777;padding:4pt;vertical-align:top;width:50%}th{background:#e8e8e8}.belum{color:#b91c1c;font-size:7pt}';

        $tempDir = Yii::getAlias('@runtime/mpdf');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }
        $pdf = new Mpdf(['tempDir' => $tempDir, 'format' => 'A4', 'autoScriptToLang' => true, 'autoLangToFont' => true, 'margin_top' => 14, 'margin_bottom' => 14]);
        $pdf->SetTitle('Konsep Terjemahan ' . (string) $doc?->judul);
        $pdf->SetFooter('Konsep terjemahan tidak resmi||Halaman {PAGENO} dari {nbpg}');
        $pdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);
        $pdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);

        return $pdf->Output('', Destination::STRING_RETURN);
    }
}
