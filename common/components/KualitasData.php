<?php

namespace common\components;

use Yii;
use yii\db\Query;

/**
 * Finds published regulations whose data contradicts itself: a legal status against its relations, dates in an
 * impossible order, a number that differs from the title. Reads only: what is right stands in the signed document, so
 * staff decide. Data that is merely missing (dates, files, abstracts) is in backend\components\KelengkapanReport.
 */
class KualitasData
{
    /** Cause => [what is wrong, what staff do]; the most misleading for visitors first */
    public const SEBAB = [
        'berlaku-padahal-dicabut' => ['Tampil "Berlaku", padahal tercatat dicabut',
            'Baca ketentuan penutup peraturan yang mencabut. Bila dicabut seluruhnya, buka peraturan yang dicabut ini dan tambahkan status "dicabut" dengan peraturan itu. Bila hanya sebagian pasal, biarkan Berlaku dan minta arahan Bagian Hukum.'],
        'catatan-dicabut-keliru' => ['Tertulis "Dicabut dengan" tanpa peraturan yang mencabut (potongan kalimat dari situs lama)',
            'Baca ketentuan penutup PDF. Biasanya peraturan ini yang mencabut, bukan dicabut: hapus catatan itu di tab Status, lalu periksa lagi label keberlakuannya.'],
        'tidak-berlaku-tanpa-dasar' => ['"Tidak Berlaku", tetapi tidak tercatat peraturan yang mencabutnya',
            'Baca dulu catatan di tab Status: kadang nama peraturan pencabutnya sudah tertulis di sana. Cari peraturan yang mencabut dan tambahkan status "dicabut". Bila berakhir karena masa berlakunya habis, tulis alasannya. Bila tidak ada dasarnya, tanyakan ke Bagian Hukum.'],
        'hubungan-mustahil' => ['Diubah atau dicabut oleh peraturan yang lebih dulu ada, atau Perda diubah atau dicabut oleh Perbup',
            'Cocokkan dengan ketentuan penutup PDF. Hapus hubungan yang salah di tab Status, atau perbaiki tanggal penetapan yang salah.'],
        'hubungan-sepihak' => ['Hubungan hanya tercatat di satu dari dua peraturan',
            'Buka peraturan pasangannya dan tambahkan status kebalikannya (mencabut dengan dicabut, mengubah dengan diubah), setelah dicocokkan dengan PDF.'],
        'diundangkan-sebelum-ditetapkan' => ['Tanggal pengundangan lebih awal daripada tanggal penetapan',
            'Cocokkan kedua tanggal dengan halaman tanda tangan PDF. Selisih satu hari biasanya berasal dari pemindahan data situs lama.'],
        'pengundangan-terlalu-jauh' => ['Diundangkan lebih dari setahun setelah ditetapkan',
            'Cocokkan kedua tanggal dengan halaman tanda tangan PDF; mungkin yang terisi tanggal unggah.'],
        'tahun-berbeda' => ['Tahun peraturan berbeda dengan tahun penetapan',
            'Cocokkan tahun dan tanggal penetapan dengan PDF.'],
        'nomor-berbeda' => ['Nomor berbeda dengan nomor di judul, misalnya "1" padahal judulnya Nomor 1A',
            'Isi Nomor persis seperti di PDF, termasuk hurufnya.'],
        'nomor-kosong' => ['Nomor belum diisi',
            'Isi sesuai PDF. Bila nomor di PDF kosong atau tidak terbaca, lihat naskah asli; jangan diperkirakan.'],
        'nomor-kembar' => ['Jenis, nomor, dan tahun sama dengan peraturan lain',
            'Buka semuanya. Bila dokumennya sama, sisakan yang paling lengkap dan batalkan terbit lainnya. Bila berbeda, perbaiki nomor atau tahunnya.'],
        'jenis-ditolak-jdihn' => ['Jenis tidak ada di daftar JDIHN, sehingga JDIHN menolak dokumennya',
            'Jangan diganti dengan jenis yang sekadar mirip. Tanyakan jenis yang tepat ke Pusat JDIHN (BPHN).'],
    ];

    /** @return array<string, int[]> cause => ids, in the order of SEBAB, without the causes nobody has */
    public static function periksa(): array
    {
        $temuan = self::dariDokumen() + self::dariHubungan();
        foreach ($temuan as $sebab => $ids) {
            $temuan[$sebab] = array_values(array_unique(array_map('intval', $ids)));
            sort($temuan[$sebab]);
        }

        return array_filter(array_replace(array_fill_keys(array_keys(self::SEBAB), []), $temuan));
    }

    /** The number in "Peraturan Bupati Bangka Nomor 27 A Tahun 2018 tentang ...", as "27A"; null when the title has none */
    public static function nomorDiJudul(string $judul): ?string
    {
        $awal = preg_split('/\btentang\b/iu', $judul, 2)[0]; // after "tentang" stands the number of another regulation

        if (preg_match('/^\s*(?:Perubahan|Pencabutan)\b/iu', $awal)) {
            return null; // the title leaves out its own number and starts with the regulation it changes
        }

        return preg_match('/\b(?:Nomor|No)\b[\s.:]*0*(\d+)\s*([A-Z]?)\s+(?:Tahun|Thn)\b/iu', $awal, $m) ? $m[1] . strtoupper($m[2]) : null;
    }

    private static function dariDokumen(): array
    {
        $temuan = $kembar = [];
        $dokumen = (new Query())
            ->select(['id', 'tipe_dokumen', 'judul', 'jenis_peraturan', 'singkatan_jenis', 'nomor_peraturan', 'tahun_terbit', 'tanggal_penetapan', 'tanggal_pengundangan'])
            ->from('document')->where(['is_publish' => 1]);
        foreach ($dokumen->each() as $d) {
            $id = (int) $d['id'];
            if (JdihnFeed::jenisError(['jenis' => (string) $d['jenis_peraturan']]) !== null) {
                $temuan['jenis-ditolak-jdihn'][] = $id;
            }
            if ((int) $d['tipe_dokumen'] !== 1) {
                continue; // only regulations have an official number and legal dates
            }

            $penetapan = $d['tanggal_penetapan'];
            $pengundangan = $d['tanggal_pengundangan'];
            if ($penetapan && $pengundangan) {
                if ($pengundangan < $penetapan) {
                    $temuan['diundangkan-sebelum-ditetapkan'][] = $id;
                } elseif ($pengundangan > date('Y-m-d', strtotime("$penetapan +1 year"))) {
                    $temuan['pengundangan-terlalu-jauh'][] = $id;
                }
            }
            if ($penetapan && substr($penetapan, 0, 4) !== (string) $d['tahun_terbit']) {
                $temuan['tahun-berbeda'][] = $id;
            }

            $nomor = strtoupper(preg_replace('/\s+/', '', (string) $d['nomor_peraturan']));
            $judul = self::nomorDiJudul((string) $d['judul']);
            if (in_array($nomor, ['', '-', '0'], true)) {
                $temuan['nomor-kosong'][] = $id;
            } elseif ($judul !== null && preg_match('/^\d+[A-Z]?$/', $nomor) && ltrim($nomor, '0') !== $judul) {
                $temuan['nomor-berbeda'][] = $id; // numbers with a code, such as 100.3.7/18/2025, are not compared
            }
            // The number in the title keeps "1A" apart from "1"; an English translation has the number of its original
            if (($judul ?? $nomor) !== '' && !in_array($nomor, ['', '-', '0'], true) && $d['singkatan_jenis'] !== 'PERATURAN BERBAHASA INGGRIS') {
                $kembar["{$d['jenis_peraturan']}|" . ($judul ?? ltrim($nomor, '0')) . "|{$d['tahun_terbit']}"][] = $id;
            }
        }
        $temuan['nomor-kembar'] = array_merge([], ...array_values(array_filter($kembar, static fn ($ids) => count($ids) > 1)));

        return $temuan;
    }

    private static function dariHubungan(): array
    {
        // `lama` is the regulation that is revoked or amended, `baru` the one that does it, whichever side wrote it down
        $pasangan = "SELECT s.id_dokumen, s.status_peraturan, s.id_dokumen_target,
                IF(s.status_peraturan IN ('mencabut', 'mengubah'), s.id_dokumen_target, s.id_dokumen) lama,
                IF(s.status_peraturan IN ('mencabut', 'mengubah'), s.id_dokumen, s.id_dokumen_target) baru,
                s.status_peraturan IN ('mencabut', 'dicabut') cabut
            FROM data_status s
            WHERE s.status_peraturan IN ('mencabut', 'dicabut', 'mengubah', 'diubah') AND s.id_dokumen_target > ''";
        // A regulation cannot be changed by an older one, nor a Perda by a Perbup (UU 12/2011, Pasal 7 and 8)
        $mustahil = "(b.tanggal_penetapan < l.tanggal_penetapan
            OR (b.jenis_peraturan = 'PERATURAN BUPATI' AND l.jenis_peraturan LIKE 'PERATURAN DAERAH%'))";
        $dua = "FROM ($pasangan) p JOIN document l ON l.id = p.lama AND l.is_publish = 1 JOIN document b ON b.id = p.baru AND b.is_publish = 1";
        $potongan = "s.status_peraturan = 'dicabut' AND IFNULL(s.id_dokumen_target, '') = '' AND s.catatan_status_peraturan LIKE 'dan dinyatakan%'";
        $kolom = static fn (string $sql) => Yii::$app->db->createCommand($sql)->queryColumn();

        return [
            'berlaku-padahal-dicabut' => array_merge(
                $kolom("SELECT l.id $dua WHERE p.cabut AND l.status = 'Berlaku' AND NOT IFNULL($mustahil, 0)"),
                $kolom("SELECT d.id FROM document d JOIN data_status s ON s.id_dokumen = d.id
                    WHERE d.is_publish = 1 AND d.status = 'Berlaku' AND s.status_peraturan = 'dicabut'
                    AND IFNULL(s.id_dokumen_target, '') = '' AND NOT ($potongan)")
            ),
            'catatan-dicabut-keliru' => $kolom("SELECT d.id FROM document d JOIN data_status s ON s.id_dokumen = d.id WHERE d.is_publish = 1 AND $potongan"),
            'tidak-berlaku-tanpa-dasar' => $kolom("SELECT d.id FROM document d WHERE d.is_publish = 1 AND d.tipe_dokumen = 1 AND d.status = 'Tidak Berlaku'
                AND NOT EXISTS (SELECT 1 FROM data_status s WHERE s.id_dokumen = d.id AND s.status_peraturan = 'dicabut' AND NOT IFNULL($potongan, 0))
                AND NOT EXISTS (SELECT 1 FROM data_status s WHERE s.id_dokumen_target = d.id AND s.status_peraturan = 'mencabut')"),
            'hubungan-mustahil' => $kolom("SELECT p.id_dokumen $dua WHERE $mustahil"),
            'hubungan-sepihak' => $kolom("SELECT p.id_dokumen $dua WHERE NOT IFNULL($mustahil, 0) AND NOT EXISTS (
                SELECT 1 FROM data_status t WHERE t.id_dokumen = p.id_dokumen_target AND t.id_dokumen_target = p.id_dokumen
                AND t.status_peraturan = CASE p.status_peraturan WHEN 'mencabut' THEN 'dicabut' WHEN 'dicabut' THEN 'mencabut'
                    WHEN 'mengubah' THEN 'diubah' ELSE 'mengubah' END)"),
        ];
    }
}
