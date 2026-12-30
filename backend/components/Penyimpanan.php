<?php

namespace backend\components;

use Yii;
use yii\db\Expression;
use yii\db\Query;

/**
 * The public file folder (@common/dokumen) as a whole: every file, its size, and where it is used. Files no record
 * uses (removed from a document, replaced, left over) can be deleted here; a file in use cannot.
 */
class Penyimpanan
{
    /** Files that come with the code (git tracks them; the footer and the sample profile use some): never deleted */
    public const BAWAAN = ['2.jpg', 'jdihmarvest.png', 'logo_jdihn.png', 'mobil.jpg', 'sktimpengelola.pdf', 'sop.png', 'sto_kemenkumham.png', 'sto_pusjdihn.png', 'templatemonografi.pdf', 'tes.pdf', 'tes1.pdf', 'tes3.pdf', 'tes4.pdf', 'tesabstrak.pdf', 'ujimateri.pdf'];

    /** Columns that hold one file name: table => [column => what it is] */
    private const NAMES = [
        'data_lampiran' => ['dokumen_lampiran' => 'Berkas dokumen'],
        'terjemahan_berkas' => ['berkas' => 'Terjemahan mesin'],
        'dokumen_braille' => ['berkas_otomatis' => 'Braille otomatis (.brf)', 'berkas_brf' => 'Braille petugas (.brf)', 'berkas_pdf' => 'PDF Braille'],
        'document' => ['abstrak' => 'Abstrak', 'gambar_sampul' => 'Sampul', 'jdihn_gabungan' => 'Gabungan PDF untuk JDIHN'],
        'document_terkait' => ['document_terkait' => 'Dokumen terkait'],
        'dasar_hukum' => ['dokumen' => 'Dasar hukum'],
        'berita' => ['image' => 'Foto berita'],
        'user' => ['picture' => 'Foto pengguna'],
        'makna_logo' => ['image' => 'Profil'],
        'struktur_organisasi' => ['image' => 'Profil'],
        '_new_konfigurasi_frontend' => ['logo' => 'Logo'],
        'infografis' => ['gambar' => 'Infografis', 'gambar_kecil' => 'Infografis (gambar kecil)'],
    ];

    /** Columns of text that may link to files (editor pictures, links): table => [column => what it is] */
    private const TEXTS = [
        'berita' => ['isi' => 'Isi berita'],
        'frontend_config' => ['isi_konfig' => 'Profil instansi'],
        'dasar_hukum' => ['isi' => 'Dasar hukum'],
        'sejarah' => ['isi' => 'Profil'],
        'makna_logo' => ['isi' => 'Profil'],
        'visi_misi' => ['visi_misi' => 'Profil'],
        'data_lampiran' => ['url_lampiran' => 'Tautan berkas'],
    ];

    public static function folder(): string
    {
        return Yii::getAlias('@common/dokumen/');
    }

    /**
     * @return array<int, array{name: string, size: int, time: int, uses: array<int, array{label: string, url: array|null}>}>
     */
    public static function daftar(): array
    {
        $uses = self::pemakaian();
        $files = [];
        foreach (scandir(self::folder()) ?: [] as $name) {
            $path = self::folder() . $name;
            if ($name[0] === '.' || !is_file($path)) {
                continue;
            }
            $files[] = ['name' => $name, 'size' => (int) filesize($path), 'time' => (int) filemtime($path), 'uses' => $uses[$name] ?? []];
        }

        return $files;
    }

    /** @return array<int, array{label: string, url: array|null}> where one file is used; empty when nowhere */
    public static function dipakaiDi(string $name): array
    {
        return self::pemakaian()[$name] ?? [];
    }

    /**
     * Deletes a file no record uses.
     *
     * @return string|null what went wrong
     */
    public static function hapus(string $name): ?string
    {
        $path = self::folder() . $name;
        if ($name !== basename($name) || $name === '' || $name[0] === '.' || !is_file($path)) {
            return 'Berkas tidak ditemukan.';
        }
        if (self::dipakaiDi($name) !== []) {
            return "Berkas \"$name\" masih dipakai, jadi tidak dihapus. Lepas dulu dari tempat yang memakainya.";
        }

        return @unlink($path) ? null : "Berkas \"$name\" gagal dihapus. Hubungi pengelola server.";
    }

    /** @return array<string, array<int, array{label: string, url: array|null}>> file name => where it is used */
    private static function pemakaian(): array
    {
        $db = Yii::$app->db;
        $uses = [];
        $documents = [];
        foreach (self::NAMES as $table => $columns) {
            $schema = $db->getTableSchema($table);
            foreach ($columns as $column => $label) {
                if ($schema === null || $schema->getColumn($column) === null) {
                    continue; // older or newer installations
                }
                $idColumn = $table === 'document' ? 'id' : ($schema->getColumn('id_dokumen') ? 'id_dokumen' : null);
                $query = (new Query())->select(['name' => $column, 'doc' => $idColumn ?? new Expression('NULL')])->from($table)->where(['<>', $column, '']);
                foreach ($query->all() as $row) {
                    $uses[$row['name']][] = ['label' => $label, 'doc' => $row['doc']];
                    $documents[] = $row['doc'];
                }
            }
        }
        foreach (self::TEXTS as $table => $columns) {
            $schema = $db->getTableSchema($table);
            foreach ($columns as $column => $label) {
                if ($schema === null || $schema->getColumn($column) === null) {
                    continue;
                }
                foreach ((new Query())->select($column)->from($table)->where(['like', $column, '.'])->column() as $text) {
                    foreach (self::namaDalam((string) $text) as $name) {
                        $uses[$name][] = ['label' => $label, 'doc' => null];
                    }
                }
            }
        }

        foreach (self::BAWAAN as $name) {
            $uses[$name][] = ['label' => 'Bawaan aplikasi', 'doc' => null];
        }

        // Link each use to its document page where there is one
        $titles = (new Query())->select(['judul', 'tipe_dokumen', 'id'])->from('document')
            ->where(['id' => array_unique(array_filter($documents))])->indexBy('id')->all();
        foreach ($uses as $name => $list) {
            $uses[$name] = array_values(array_unique(array_map(static function (array $use) use ($titles) {
                $doc = $titles[$use['doc']] ?? null;
                $route = $doc ? (KelengkapanReport::ROUTES[(int) $doc['tipe_dokumen']] ?? null) : null;

                return $doc && $route
                    ? ['label' => $use['label'] . ': ' . html_entity_decode((string) $doc['judul'], ENT_QUOTES | ENT_HTML5), 'url' => ["/$route/view", 'id' => (int) $doc['id']]]
                    : ['label' => $use['label'], 'url' => null];
            }, $list), SORT_REGULAR));
        }

        return $uses;
    }

    /** @return string[] file names that a text links to, e.g. src="/common/dokumen/foto%20baru.jpg" */
    public static function namaDalam(string $text): array
    {
        preg_match_all('~[^\s"\'<>/\\\\=?&]+\.[a-z0-9]{2,5}(?=["\'\s<>?#&]|$)~i', $text, $matches);

        return array_values(array_unique(array_map('rawurldecode', $matches[0])));
    }
}
