<?php

namespace frontend\components;

use backend\models\FrontendConfig;
use frontend\models\Dokumen;
use Yii;

/** The "Tentang JDIH" pages: which exist, and what can be drawn from the text staff wrote for them. */
class Tentang
{
    /** @return array<int, array{string, string, string}> page id => label, route, one-line description; only pages that are filled in */
    public static function halaman(): array
    {
        return array_filter([
            FrontendConfig::PROFIL => [Yii::t('app', 'Profil'), '/site/profil', Yii::t('app', 'Siapa yang mengelola portal ini dan bagaimana unitnya terbentuk.')],
            FrontendConfig::VISI => [Yii::t('app', 'Visi'), '/site/visi', Yii::t('app', 'Arah yang ingin dicapai pengelola JDIH.')],
            FrontendConfig::MISI => [Yii::t('app', 'Misi'), '/site/misi', Yii::t('app', 'Langkah untuk mewujudkan visi.')],
            FrontendConfig::TUGAS => [Yii::t('app', 'Tugas dan Fungsi'), '/site/tugas-fungsi', Yii::t('app', 'Tugas unit pengelola dan fungsi yang dijalankannya.')],
            FrontendConfig::STRUKTUR_JDIH => [Yii::t('app', 'Struktur Organisasi JDIH'), '/site/sto', Yii::t('app', 'Susunan tim yang mengelola JDIH.')],
            FrontendConfig::STRUKTUR_UNIT => [Yii::t('app', 'Struktur Biro/Bagian Hukum'), '/site/stoinstansi', Yii::t('app', 'Susunan unit kerja yang menaungi JDIH.')],
            FrontendConfig::TIM_PENGELOLA => [Yii::t('app', 'Tim Pengelola'), '/site/pengelola', Yii::t('app', 'Penetapan dan susunan tim pengelola JDIH.')],
            FrontendConfig::SOP => [Yii::t('app', 'Standar Operasional Prosedur'), '/site/sop', Yii::t('app', 'Prosedur kerja dalam layanan JDIH.')],
            FrontendConfig::DASAR_HUKUM => [Yii::t('app', 'Dasar Hukum'), '/site/dasar-hukum', Yii::t('app', 'Peraturan yang menjadi landasan JDIH.')],
            FrontendConfig::SEJARAH => [Yii::t('app', 'Sekilas Sejarah'), '/site/sekilas-sejarah', Yii::t('app', 'Perjalanan JDIH dari gagasan menjadi jaringan nasional.')],
        ], static fn ($id) => FrontendConfig::value($id) !== null, ARRAY_FILTER_USE_KEY);
    }

    /**
     * Regulations the text names with a number and a year, oldest first, each once.
     *
     * @return array<int, array{nama: string, tahun: int, dokumen: ?Dokumen}> dokumen: the regulation when this portal has it
     */
    public static function peraturan(?string $html): array
    {
        $teks = html_entity_decode(strip_tags(str_replace('<', ' <', (string) $html)), ENT_QUOTES | ENT_HTML5);
        $teks = preg_replace('/[\s\x{00A0}]+/u', ' ', $teks);
        $hasil = [];
        foreach (SebutanPeraturan::cari($teks) as ['jenis' => $jenis, 'nomor' => $nomor, 'tahun' => $tahun]) {
            $kunci = mb_strtolower(str_ireplace('Hak Asasi Manusia', 'HAM', $jenis)) . "|$nomor|$tahun";
            $hasil[$kunci] ??= ['nama' => "$jenis Nomor $nomor Tahun $tahun", 'tahun' => $tahun, 'dokumen' => SebutanPeraturan::dokumen($jenis, $nomor, $tahun)];
        }
        $hasil = array_values($hasil);
        usort($hasil, static fn ($a, $b) => $a['tahun'] <=> $b['tahun']);

        return $hasil;
    }

    /**
     * Staff text made ready for a page of its own: headings start at h2 and get an id, links that lead nowhere become text.
     *
     * @param string $html already sanitised
     * @return array{string, array<string, string>} the HTML, and heading id => text for the table of contents
     */
    public static function rapikan(string $html): array
    {
        $dom = new \DOMDocument();
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="akar">' . $html . '</div>', LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);
        $xpath = new \DOMXPath($dom);

        foreach (iterator_to_array($xpath->query('//a[@href="#" or @href=""]')) as $a) {
            while ($a->firstChild) {
                $a->parentNode->insertBefore($a->firstChild, $a);
            }
            $a->parentNode->removeChild($a);
        }
        $isi = [];
        $teratas = null;
        foreach (iterator_to_array($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6')) as $n => $judul) {
            $teks = trim(preg_replace('/\s+/u', ' ', $judul->textContent));
            if ($teks === '') {
                $judul->parentNode->removeChild($judul);
                continue;
            }
            $teratas ??= $judul->nodeName;
            $baru = $dom->createElement($judul->nodeName <= $teratas ? 'h2' : 'h3');
            while ($judul->firstChild) {
                $baru->appendChild($judul->firstChild);
            }
            $baru->setAttribute('id', "bagian-$n");
            $judul->parentNode->replaceChild($baru, $judul);
            if ($baru->nodeName === 'h2' && $xpath->query('ancestor::details', $baru)->length === 0) {
                $isi["bagian-$n"] = $teks;
            }
        }
        $hasil = '';
        foreach ($xpath->query('//div[@id="akar"]')->item(0)->childNodes as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }

        return [$hasil, $isi];
    }
}
