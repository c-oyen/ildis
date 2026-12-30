<?php

namespace common\components;

use backend\components\Penyimpanan;
use backend\web\components\FileHelper;
use Yii;
use yii\db\Exception;
use yii\db\Query;

/**
 * Automatic and staff-uploaded Braille (.brf & PDF Braille) for every published document
 * (Peraturan incl. Keputusan, Dokumen Pembentukan PUU, Monografi, Artikel, Putusan).
 *
 * Console only (php yii braille/isi, cron) reads PDFs via PdfTeks; web requests only do one
 * O(1) indexed lookup via untukDokumen() and never touch poppler or Tesseract.
 */
class BrailleDokumen
{
    /** Days until a PDF that failed to read is tried again (sooner if replaced) */
    public const COBA_LAGI = 7;

    /**
     * One O(1) indexed lookup for public document pages and the admin Berkas tab.
     *
     * @return array{
     *     brf: ?string,
     *     brf_size: ?int,
     *     brf_sumber: ?string,
     *     pdf: ?string,
     *     pdf_size: ?int,
     *     baris: array<string, mixed>
     * }|null
     */
    public static function untukDokumen(int $idDokumen): ?array
    {
        try {
            $baris = (new Query())->from('{{%dokumen_braille}}')->where(['id_dokumen' => $idDokumen])->one();
        } catch (Exception) {
            return null; // migration not yet applied
        }
        if ($baris === false) {
            return null;
        }

        $folder = self::folder();
        $brfStaf = self::adaBerkas($folder, (string) ($baris['berkas_brf'] ?? ''));
        $brfAuto = self::adaBerkas($folder, (string) ($baris['berkas_otomatis'] ?? ''));
        $pdfStaf = self::adaBerkas($folder, (string) ($baris['berkas_pdf'] ?? ''));

        $brf = $brfStaf ?? $brfAuto;
        $brfSumber = $brfStaf !== null
            ? 'petugas'
            : ($brfAuto !== null ? ((string) ($baris['sumber_teks'] ?? '') ?: 'meta') : null);

        return [
            'brf' => $brf,
            'brf_size' => $brf !== null ? (int) filesize($folder . $brf) : null,
            'brf_sumber' => $brfSumber,
            'pdf' => $pdfStaf,
            'pdf_size' => $pdfStaf !== null ? (int) filesize($folder . $pdfStaf) : null,
            'baris' => $baris,
        ];
    }

    /**
     * Metadata lines for Page 1 of an auto-generated .brf file. Legal dates are never guessed.
     *
     * @param array<string, mixed> $doc
     * @param string[] $subjek
     * @return string[]
     */
    public static function headerDokumen(array $doc, array $subjek, string $sumberTeks): array
    {
        $tipe = (int) ($doc['tipe_dokumen'] ?? 0);
        $jenis = trim((string) ($doc['jenis_peraturan'] ?? ''));
        if ($jenis === '') {
            $jenis = match ($tipe) {
                1 => 'Peraturan',
                2 => 'Monografi Hukum / Pembentukan PUU',
                3 => 'Artikel Hukum',
                4 => 'Putusan Pengadilan',
                default => 'Dokumen Hukum',
            };
        }

        $tanggal = static function ($nilai): string {
            $nilai = trim((string) $nilai);
            if ($nilai === '' || $nilai === '-' || str_starts_with($nilai, '0000-00-00')) {
                return '-';
            }

            return DateHelper::formatIndonesian(substr($nilai, 0, 10));
        };

        $baris = array_filter([
            Agency::portalName(),
            'BERKAS BRAILLE DOKUMEN HUKUM',
            '',
            'Jenis: ' . $jenis,
            trim((string) ($doc['nomor_peraturan'] ?? '')) !== '' ? 'Nomor: ' . trim((string) $doc['nomor_peraturan']) : null,
            trim((string) ($doc['tahun_terbit'] ?? '')) !== '' && (string) $doc['tahun_terbit'] !== '0' ? 'Tahun: ' . trim((string) $doc['tahun_terbit']) : null,
            'Judul: ' . html_entity_decode(trim((string) ($doc['judul'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        ], static fn ($v) => $v !== null);

        if ($tipe === 1) {
            if (trim((string) ($doc['status'] ?? '')) !== '') {
                $baris[] = 'Status: ' . trim((string) $doc['status']);
            }
            $baris[] = 'Tanggal penetapan: ' . $tanggal($doc['tanggal_penetapan'] ?? null);
            $baris[] = 'Tanggal pengundangan: ' . $tanggal($doc['tanggal_pengundangan'] ?? null);
        } elseif ($tipe === 4 && trim((string) ($doc['tanggal_dibacakan'] ?? '')) !== '') {
            $baris[] = 'Tanggal dibacakan: ' . $tanggal($doc['tanggal_dibacakan']);
        } elseif (trim((string) ($doc['tanggal_penetapan'] ?? '')) !== '') {
            $baris[] = 'Tanggal: ' . $tanggal($doc['tanggal_penetapan']);
        }

        if (trim((string) ($doc['sumber'] ?? ''), " \t\n\r-") !== '') {
            $baris[] = 'Sumber: ' . trim((string) $doc['sumber']);
        }
        $subjekBersih = array_values(array_unique(array_filter(array_map('trim', $subjek))));
        if ($subjekBersih !== []) {
            $baris[] = 'Subjek: ' . implode(', ', $subjekBersih);
        }

        $baris[] = '';
        $baris[] = match ($sumberTeks) {
            'pdf' => 'Catatan: Berkas .brf dibuat otomatis dari teks PDF dokumen. Teks resmi yang berlaku tetap salinan PDF berbahasa Indonesia.',
            'ocr' => 'Catatan: Berkas .brf dibuat otomatis dari pembacaan pindaian (OCR) sehingga dapat mengandung kekeliruan ketik. Teks resmi tetap salinan PDF berbahasa Indonesia.',
            default => 'Catatan: Ringkasan metadata dokumen dalam Braille (isi PDF belum tersedia dalam bentuk teks Braille). Teks resmi tetap salinan PDF berbahasa Indonesia.',
        };

        return $baris;
    }

    /**
     * Fingerprint of mutable metadata shown on Page 1 of the .brf file.
     *
     * @param array<string, mixed> $doc
     * @param string[] $subjek
     */
    public static function sidikMeta(array $doc, array $subjek): string
    {
        $subjek = array_values(array_unique(array_filter(array_map('trim', $subjek))));
        sort($subjek);

        return sha1(json_encode([
            Agency::portalName(),
            (int) ($doc['tipe_dokumen'] ?? 0),
            (string) ($doc['jenis_peraturan'] ?? ''),
            (string) ($doc['nomor_peraturan'] ?? ''),
            (string) ($doc['tahun_terbit'] ?? ''),
            (string) ($doc['judul'] ?? ''),
            (string) ($doc['status'] ?? ''),
            (string) ($doc['tanggal_penetapan'] ?? ''),
            (string) ($doc['tanggal_pengundangan'] ?? ''),
            (string) ($doc['tanggal_dibacakan'] ?? ''),
            (string) ($doc['sumber'] ?? ''),
            $subjek,
        ], JSON_UNESCAPED_UNICODE) ?: '');
    }

    /**
     * Published documents needing a metadata-only header refresh (zero PDF/OCR work).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function antreHeader(): array
    {
        $semua = self::dokumenTerbit();
        $ada = self::indeksBraille();
        $pdfUtama = self::pdfUtamaPerDokumen();
        $subjek = self::subjekPerDokumen();
        $folder = self::folder();

        $antre = [];
        foreach ($semua as $id => $doc) {
            $row = $ada[$id] ?? null;
            if ($row === null || $row['berkas_otomatis'] === '' || $row['galat'] !== null) {
                continue;
            }
            if (!is_file($folder . basename((string) $row['berkas_otomatis']))) {
                continue;
            }
            $sumber = self::sidikSumber($pdfUtama[$id] ?? null);
            if ($row['sumber'] !== $sumber) {
                continue; // needs full rebuild, not header-only
            }
            $sidik = self::sidikMeta($doc, $subjek[$id] ?? []);
            if ($row['sidik_meta'] !== $sidik) {
                $doc['_subjek'] = $subjek[$id] ?? [];
                $doc['_pdf'] = $pdfUtama[$id] ?? null;
                $antre[] = $doc;
            }
        }

        return $antre;
    }

    /**
     * Published documents (all 5 types: Peraturan, Pembentukan PUU, Monografi, Artikel, Putusan)
     * that are missing an auto .brf, have a replaced PDF, or whose previous error is older than COBA_LAGI days.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function antre(): array
    {
        $semua = self::dokumenTerbit();
        $ada = self::indeksBraille();
        $pdfUtama = self::pdfUtamaPerDokumen();
        $subjek = self::subjekPerDokumen();
        $folder = self::folder();
        $batasCoba = time() - self::COBA_LAGI * 86400;

        $antre = [];
        foreach ($semua as $id => $doc) {
            $sumber = self::sidikSumber($pdfUtama[$id] ?? null);
            $row = $ada[$id] ?? null;
            $perlu = false;

            if ($row === null || $row['berkas_otomatis'] === '' || !is_file($folder . basename((string) $row['berkas_otomatis']))) {
                $perlu = true;
            } elseif ($row['sumber'] !== $sumber) {
                $perlu = true;
            } elseif ($row['galat'] !== null && strtotime((string) ($row['dibuat_pada'] ?? '1970-01-01')) <= $batasCoba) {
                $perlu = true;
            } elseif ($row['sidik_meta'] !== self::sidikMeta($doc, $subjek[$id] ?? [])) {
                $perlu = true;
            }

            if ($perlu) {
                $doc['_subjek'] = $subjek[$id] ?? [];
                $doc['_pdf'] = $pdfUtama[$id] ?? null;
                $antre[] = $doc;
            }
        }

        return $antre;
    }

    /**
     * Generates or refreshes the auto .brf for one published document.
     *
     * @param array<string, mixed> $doc row from document (may include preloaded _subjek and _pdf)
     * @param callable(string): array{halaman: array<int, string>, ocr: int}|null $pembacaPdf override for tests
     * @return string|null PDF error message if PDF reading failed (metadata-only .brf was still written), else null
     */
    public static function proses(array $doc, ?callable $pembacaPdf = null): ?string
    {
        $id = (int) $doc['id'];
        $folder = self::folder();
        $subjek = is_array($doc['_subjek'] ?? null)
            ? $doc['_subjek']
            : (new Query())->select('subyek')->from('{{%data_subyek}}')->where(['id_dokumen' => $id])->column();
        $pdfNama = array_key_exists('_pdf', $doc) ? $doc['_pdf'] : self::cariPdfUtama($id);
        $sumber = self::sidikSumber($pdfNama);
        $sidikMeta = self::sidikMeta($doc, $subjek);
        $lama = (new Query())->from('{{%dokumen_braille}}')->where(['id_dokumen' => $id])->one() ?: null;

        // Fast path: PDF unchanged and file exists on disk -> rewrite only Page 1 header without re-OCR
        if (
            $lama !== null
            && $lama['sumber'] === $sumber
            && $lama['galat'] === null
            && $lama['berkas_otomatis'] !== ''
            && is_file($folder . basename((string) $lama['berkas_otomatis']))
        ) {
            if ($lama['sidik_meta'] === $sidikMeta) {
                return null;
            }
            $berkas = basename((string) $lama['berkas_otomatis']);
            $kontenLama = (string) file_get_contents($folder . $berkas);
            $sumberTeks = (string) ($lama['sumber_teks'] ?: 'meta');
            $kontenBaru = BrailleBrf::gantiHeader($kontenLama, self::headerDokumen($doc, $subjek, $sumberTeks));
            self::tulisAtomik($folder . $berkas, $kontenBaru);
            Yii::$app->db->createCommand()->update('{{%dokumen_braille}}', [
                'sidik_meta' => $sidikMeta,
                'dibuat_pada' => date('Y-m-d H:i:s'),
            ], ['id_dokumen' => $id])->execute();

            return null;
        }

        // Full build path
        $isi = '';
        $sumberTeks = 'meta';
        $galat = null;
        if ($pdfNama !== null && is_file($folder . $pdfNama)) {
            try {
                $baca = $pembacaPdf !== null ? $pembacaPdf($folder . $pdfNama) : PdfTeks::baca($folder . $pdfNama);
                $halaman = [];
                foreach (($baca['halaman'] ?? []) as $teks) {
                    $bersih = self::rapikanHalaman((string) $teks);
                    if ($bersih !== '') {
                        $halaman[] = $bersih;
                    }
                }
                if ($halaman !== []) {
                    $isi = implode("\n\n", $halaman);
                    $sumberTeks = ((int) ($baca['ocr'] ?? 0)) > 0 ? 'ocr' : 'pdf';
                } else {
                    $galat = 'PDF tidak memiliki teks yang dapat dibaca.';
                }
            } catch (\Throwable $e) {
                $galat = mb_substr($e->getMessage(), 0, 255);
            }
        }

        $konten = BrailleBrf::susun(self::headerDokumen($doc, $subjek, $sumberTeks), $isi);
        $berkasLama = $lama ? basename((string) $lama['berkas_otomatis']) : '';
        if ($berkasLama !== '' && str_ends_with(strtolower($berkasLama), '.brf')) {
            $nama = $berkasLama;
        } else {
            $target = "braille-{$id}.brf";
            $nama = is_file($folder . $target) ? FileHelper::sanitizeFilename($target, ['brf']) : $target;
        }

        self::tulisAtomik($folder . $nama, $konten);
        $sekarang = date('Y-m-d H:i:s');
        Yii::$app->db->createCommand()->upsert('{{%dokumen_braille}}', [
            'id_dokumen' => $id,
            'sumber' => $sumber,
            'sidik_meta' => $sidikMeta,
            'berkas_otomatis' => $nama,
            'sumber_teks' => $sumberTeks,
            'galat' => $galat,
            'berkas_brf' => '',
            'berkas_pdf' => '',
            'dibuat_pada' => $sekarang,
        ], [
            'sumber' => $sumber,
            'sidik_meta' => $sidikMeta,
            'berkas_otomatis' => $nama,
            'sumber_teks' => $sumberTeks,
            'galat' => $galat,
            'dibuat_pada' => $sekarang,
        ])->execute();

        if ($berkasLama !== '' && $berkasLama !== $nama && Penyimpanan::dipakaiDi($berkasLama) === []) {
            @unlink($folder . $berkasLama);
        }

        return $galat;
    }

    /**
     * Removes auto-generated .brf files for unpublished or deleted documents.
     * Staff-uploaded files (berkas_brf, berkas_pdf) are preserved in case a document is re-published.
     */
    public static function bersihkan(): int
    {
        $rows = (new Query())
            ->select(['b.id', 'b.id_dokumen', 'b.berkas_otomatis', 'b.berkas_brf', 'b.berkas_pdf'])
            ->from(['b' => '{{%dokumen_braille}}'])
            ->leftJoin(['d' => '{{%document}}'], 'd.id = b.id_dokumen')
            ->where(['<>', 'b.berkas_otomatis', ''])
            ->andWhere(['or', ['d.id' => null], ['<>', 'd.is_publish', 1]])
            ->all();

        $dihapus = 0;
        $folder = self::folder();
        foreach ($rows as $row) {
            $nama = basename((string) $row['berkas_otomatis']);
            if ($row['berkas_brf'] === '' && $row['berkas_pdf'] === '') {
                Yii::$app->db->createCommand()->delete('{{%dokumen_braille}}', ['id' => $row['id']])->execute();
            } else {
                Yii::$app->db->createCommand()->update('{{%dokumen_braille}}', [
                    'sumber' => '',
                    'sidik_meta' => '',
                    'berkas_otomatis' => '',
                    'sumber_teks' => '',
                    'galat' => null,
                ], ['id' => $row['id']])->execute();
            }
            if ($nama !== '' && Penyimpanan::dipakaiDi($nama) === []) {
                @unlink($folder . $nama);
            }
            $dihapus++;
        }

        return $dihapus;
    }

    /**
     * Summary for `php yii braille/status`, covering all 5 published document categories.
     *
     * @return array<string, mixed>
     */
    public static function status(): array
    {
        $terbit = self::dokumenTerbit();
        $ada = self::indeksBraille();
        $folder = self::folder();

        $puuNames = (new Query())->select('name')->from('{{%document_type}}')
            ->where(['document_group_label' => DocumentGroup::LEGISLATION_FORMATION])->column();
        $puuMap = array_flip($puuNames);

        $perTipe = ['peraturan' => 0, 'pembentukan_puu' => 0, 'monografi' => 0, 'artikel' => 0, 'putusan' => 0];
        $hitung = ['pdf' => 0, 'ocr' => 0, 'meta' => 0, 'petugas_brf' => 0, 'petugas_pdf' => 0];
        $galat = [];

        foreach ($terbit as $id => $doc) {
            $tipe = (int) $doc['tipe_dokumen'];
            $kunci = match (true) {
                $tipe === 1 => 'peraturan',
                $tipe === 2 && isset($puuMap[(string) $doc['jenis_peraturan']]) => 'pembentukan_puu',
                $tipe === 2 => 'monografi',
                $tipe === 3 => 'artikel',
                $tipe === 4 => 'putusan',
                default => 'monografi',
            };
            $perTipe[$kunci]++;

            $row = $ada[$id] ?? null;
            if ($row === null) {
                continue;
            }
            if (self::adaBerkas($folder, (string) $row['berkas_brf']) !== null) {
                $hitung['petugas_brf']++;
            }
            if (self::adaBerkas($folder, (string) $row['berkas_pdf']) !== null) {
                $hitung['petugas_pdf']++;
            }
            if (self::adaBerkas($folder, (string) $row['berkas_otomatis']) !== null) {
                $sumberTeks = (string) ($row['sumber_teks'] ?: 'meta');
                if (isset($hitung[$sumberTeks])) {
                    $hitung[$sumberTeks]++;
                }
            }
            if (!empty($row['galat'])) {
                $pesan = (string) $row['galat'];
                $galat[$pesan] = ($galat[$pesan] ?? 0) + 1;
            }
        }
        arsort($galat);

        return [
            'total' => count($terbit),
            'per_tipe' => $perTipe,
            'siap' => $hitung['pdf'] + $hitung['ocr'] + $hitung['meta'],
            'rincian' => $hitung,
            'antre' => count(self::antre()),
            'galat' => $galat,
        ];
    }

    /** Preserves paragraph breaks and legal headings while joining mid-sentence soft hyphenations. */
    private static function rapikanHalaman(string $teks): string
    {
        $teks = str_replace(["\r\n", "\r"], "\n", mb_scrub($teks, 'UTF-8'));
        $teks = preg_replace('/([\p{L}])-\n([\p{L}])/u', '$1$2', $teks) ?? $teks;
        $baris = array_map(static fn (string $l) => trim(preg_replace('/[ \t]+/u', ' ', $l) ?? ''), explode("\n", $teks));
        $teks = implode("\n", $baris);
        $teks = preg_replace("/\n{3,}/", "\n\n", $teks) ?? $teks;

        return trim($teks);
    }

    private static function sidikSumber(?string $pdfNama): string
    {
        if ($pdfNama === null || $pdfNama === '') {
            return 'none';
        }
        $path = self::folder() . basename($pdfNama);
        if (!is_file($path)) {
            return 'none';
        }

        return sha1(basename($pdfNama)) . ':' . (int) filemtime($path) . ':' . (int) filesize($path);
    }

    private static function cariPdfUtama(int $idDokumen): ?string
    {
        $folder = self::folder();
        $berkas = (new Query())->select('dokumen_lampiran')->from('{{%data_lampiran}}')
            ->where(['id_dokumen' => $idDokumen])->andWhere(['<>', 'dokumen_lampiran', ''])
            ->orderBy(['urutan' => SORT_ASC, 'id' => SORT_ASC])->column();
        foreach ($berkas as $nama) {
            $nama = basename((string) $nama);
            if (strtolower(pathinfo($nama, PATHINFO_EXTENSION)) === 'pdf' && is_file($folder . $nama)) {
                return $nama;
            }
        }

        return null;
    }

    /** @return array<int, array<string, mixed>> */
    private static function dokumenTerbit(): array
    {
        return (new Query())
            ->select([
                'id', 'tipe_dokumen', 'jenis_peraturan', 'nomor_peraturan', 'tahun_terbit',
                'judul', 'status', 'tanggal_penetapan', 'tanggal_pengundangan', 'tanggal_dibacakan', 'sumber',
            ])
            ->from('{{%document}}')
            ->where(['is_publish' => 1])
            ->orderBy(['id' => SORT_DESC])
            ->indexBy('id')
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private static function indeksBraille(): array
    {
        return (new Query())->from('{{%dokumen_braille}}')->indexBy('id_dokumen')->all();
    }

    /** @return array<int, string> id_dokumen => first PDF filename on disk */
    private static function pdfUtamaPerDokumen(): array
    {
        $folder = self::folder();
        $rows = (new Query())->select(['id_dokumen', 'dokumen_lampiran'])->from('{{%data_lampiran}}')
            ->where(['<>', 'dokumen_lampiran', ''])
            ->orderBy(['id_dokumen' => SORT_ASC, 'urutan' => SORT_ASC, 'id' => SORT_ASC])->all();
        $hasil = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_dokumen'];
            if (isset($hasil[$id])) {
                continue;
            }
            $nama = basename((string) $row['dokumen_lampiran']);
            if (strtolower(pathinfo($nama, PATHINFO_EXTENSION)) === 'pdf' && is_file($folder . $nama)) {
                $hasil[$id] = $nama;
            }
        }

        return $hasil;
    }

    /** @return array<int, string[]> */
    private static function subjekPerDokumen(): array
    {
        $rows = (new Query())->select(['id_dokumen', 'subyek'])->from('{{%data_subyek}}')
            ->where(['<>', 'subyek', ''])->all();
        $hasil = [];
        foreach ($rows as $row) {
            $hasil[(int) $row['id_dokumen']][] = (string) $row['subyek'];
        }

        return $hasil;
    }

    private static function adaBerkas(string $folder, string $nama): ?string
    {
        $nama = basename(trim($nama));

        return $nama !== '' && is_file($folder . $nama) ? $nama : null;
    }

    private static function folder(): string
    {
        return Yii::getAlias('@common/dokumen/');
    }

    private static function tulisAtomik(string $tujuan, string $konten): void
    {
        $dir = dirname($tujuan);
        $tmp = tempnam($dir, 'brf-');
        if ($tmp === false) {
            throw new \RuntimeException('Berkas sementara Braille tidak dapat dibuat.');
        }
        try {
            if (file_put_contents($tmp, $konten) === false) {
                throw new \RuntimeException('Berkas Braille gagal ditulis.');
            }
            @chmod($tmp, 0644);
            if (!rename($tmp, $tujuan)) {
                throw new \RuntimeException('Berkas Braille gagal dipindahkan.');
            }
        } catch (\Throwable $e) {
            @unlink($tmp);
            throw $e;
        }
    }
}
