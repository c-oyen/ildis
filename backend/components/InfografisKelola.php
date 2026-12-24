<?php

namespace backend\components;

use backend\models\Diseminasi;
use backend\models\DokumenJdih;
use backend\web\components\FileHelper;
use common\components\Agency;
use common\components\JdihnFeed;
use common\models\Infografis;
use common\models\VisitorStats;
use Yii;
use yii\db\Expression;
use yii\db\Query;

/**
 * Creates, publishes and removes infographics. A published infographic of a regulation is recorded as its
 * dissemination (bentuk Infografis, link to the infographic page), which the JDIHN performance report counts.
 */
class InfografisKelola
{
    /** Infographics made in one request at most; the rest on the next click */
    public const BATCH = 60;

    /**
     * One infographic for each published PUU of the year that has none yet.
     *
     * @return array{0: int, 1: int} made, still missing after this batch
     */
    public static function buatPuu(int $tahun, bool $terbit, int $batas = self::BATCH): array
    {
        $query = self::puuTanpaInfografis($tahun);
        $missing = (int) (clone $query)->count();
        $made = 0;
        foreach ($query->limit($batas)->all() as $doc) {
            $doc['subjek'] = implode(', ', array_slice(array_unique((new Query())->select('subyek')->from('data_subyek')
                ->where(['id_dokumen' => $doc['id']])->andWhere(['<>', 'subyek', ''])->column()), 0, 3));
            $name = FileHelper::sanitizeFilename("infografis-{$doc['id']}.png", ['png']);
            (new InfografisGenerator())->puu($doc, self::folder() . $name);
            $model = new Infografis([
                'id_dokumen' => (int) $doc['id'],
                'judul' => 'Infografis ' . mb_substr((string) $doc['judul'], 0, 240),
                'gambar' => $name,
                'teks' => self::teksPuu($doc),
                'sumber' => Infografis::OTOMATIS,
                'is_publish' => $terbit ? 1 : 0,
                'tanggal' => date('Y-m-d'),
            ]);
            self::kecil($model);
            $model->save(false);
            self::sinkron($model);
            $made++;
        }

        return [$made, $missing - $made];
    }

    /** The summary of the portal for a year: made once, renewed on each call */
    public static function buatRingkasan(int $tahun, bool $terbit): Infografis
    {
        $data = self::angka($tahun);
        $judul = Agency::portalName() . " dalam Angka Tahun $tahun";
        $model = Infografis::findOne(['id_dokumen' => null, 'judul' => $judul, 'sumber' => Infografis::OTOMATIS])
            ?? new Infografis(['judul' => $judul, 'sumber' => Infografis::OTOMATIS, 'is_publish' => $terbit ? 1 : 0, 'tanggal' => date('Y-m-d')]);
        $model->gambar = $model->gambar ?: FileHelper::sanitizeFilename("infografis-ringkasan-$tahun.png", ['png']);
        (new InfografisGenerator())->ringkasan($data, self::folder() . $model->gambar);
        $model->teks = self::teksRingkasan($data);
        self::kecil($model);
        $model->save(false);

        return $model;
    }

    /** Draws a generated infographic again from today's data; uploaded designs are left as they are */
    public static function buatUlang(Infografis $model): bool
    {
        if ($model->sumber !== Infografis::OTOMATIS) {
            return false;
        }
        if ($model->id_dokumen === null) {
            preg_match('/(\d{4})$/', $model->judul, $m);
            self::buatRingkasan((int) ($m[1] ?? date('Y')), (bool) $model->is_publish);

            return true;
        }
        $doc = self::dokumen()->andWhere(['d.id' => $model->id_dokumen])->one();
        if ($doc === null) {
            return false;
        }
        $doc['subjek'] = implode(', ', array_slice(array_unique((new Query())->select('subyek')->from('data_subyek')
            ->where(['id_dokumen' => $doc['id']])->andWhere(['<>', 'subyek', ''])->column()), 0, 3));
        (new InfografisGenerator())->puu($doc, self::folder() . $model->gambar);
        $model->teks = self::teksPuu($doc);
        self::kecil($model);
        $model->save(false);

        return true;
    }

    public static function terbitkan(Infografis $model, bool $on): void
    {
        $model->is_publish = $on ? 1 : 0;
        $model->save(false);
        self::sinkron($model);
    }

    /** The picture stays on disk until it is deleted at Penyimpanan Berkas */
    public static function hapus(Infografis $model): void
    {
        Diseminasi::deleteAll(['id_dokumen' => $model->id_dokumen, 'url' => self::url($model)]);
        $model->delete();
    }

    /** Keeps the dissemination record of the regulation in step with the infographic */
    public static function sinkron(Infografis $model): void
    {
        if ($model->id_dokumen === null) {
            return;
        }
        $url = self::url($model);
        $row = Diseminasi::findOne(['id_dokumen' => $model->id_dokumen, 'url' => $url]);
        if (!$model->is_publish) {
            $row?->delete();

            return;
        }
        $row ??= new Diseminasi(['id_dokumen' => $model->id_dokumen, 'url' => $url]);
        $row->bentuk = 'Infografis';
        $row->judul = mb_substr($model->judul, 0, 255);
        $row->tanggal = $model->tanggal;
        $row->save(false);
    }

    public static function url(Infografis $model): string
    {
        return JdihnFeed::publicUrls()->createAbsoluteUrl(['infografis/view', 'id' => $model->id]);
    }

    /**
     * Writes the 432x540 WebP thumbnail of the model's picture (about a fifth of the PNG) and stores its name.
     * Keeps the old thumbnail name, so a redrawn picture replaces its own thumbnail.
     */
    public static function kecil(Infografis $model): void
    {
        $path = self::folder() . $model->gambar;
        $info = @getimagesize($path);
        $source = match ($info[2] ?? 0) {
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
        if (!$source instanceof \GdImage || !function_exists('imagewebp')) {
            return;
        }
        $w = 432;
        $h = (int) round(imagesy($source) * $w / max(1, imagesx($source)));
        $thumb = imagecreatetruecolor($w, $h);
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $w, $h, imagesx($source), imagesy($source));
        $name = $model->gambar_kecil ?: FileHelper::sanitizeFilename(pathinfo($model->gambar, PATHINFO_FILENAME) . '-kecil.webp', ['webp']);
        $tmp = self::folder() . $name . '.tmp-' . bin2hex(random_bytes(6));
        if (imagewebp($thumb, $tmp, 80) && rename($tmp, self::folder() . $name)) {
            $model->gambar_kecil = $name;
        }
        @unlink($tmp);
    }

    public static function folder(): string
    {
        return Yii::getAlias('@common/dokumen/');
    }

    /** "Infografis Perbup ... Ditetapkan ..." for screen readers and search engines */
    public static function teksPuu(array $doc): string
    {
        $parts = [
            trim((string) $doc['judul']) . '.',
            'Ditetapkan: ' . InfografisGenerator::tanggal($doc['tanggal_penetapan']) . '.',
            'Diundangkan: ' . InfografisGenerator::tanggal($doc['tanggal_pengundangan']) . '.',
            'Status: ' . ($doc['status'] ?: '-') . '.',
        ];
        foreach (['Bidang hukum' => $doc['bidang_hukum'] ?? '', 'Pemrakarsa' => ($doc['pemrakarsa'] ?? '') ?: ($doc['teu'] ?? ''), 'Subjek' => InfografisGenerator::subjek((string) ($doc['subjek'] ?? ''))] as $label => $value) {
            if (trim((string) $value) !== '') {
                $parts[] = "$label: " . trim((string) $value) . '.';
            }
        }

        return implode(' ', $parts);
    }

    private static function teksRingkasan(array $data): string
    {
        $list = static fn (array $rows) => implode(', ', array_map(static fn ($k, $v) => InfografisGenerator::jenis((string) $k) . " $v", array_keys($rows), $rows)) ?: '-';

        return sprintf(
            '%s dalam angka tahun %d. Dokumen hukum terpublikasi: %d (%s). Peraturan tahun %d per jenis: %s. Status keberlakuan peraturan: %s. Pengunjung situs: %d.',
            Agency::portalName(), $data['tahun'], $data['total'], $list($data['tipe']), $data['tahun'], $list($data['jenis']), $list($data['status']), $data['pengunjung']
        );
    }

    /** @return array{tahun: int, total: int, tipe: array<string, int>, jenis: array<string, int>, status: array<string, int>, pengunjung: int} */
    public static function angka(int $tahun): array
    {
        $labels = [1 => 'Peraturan', 2 => 'Monografi', 3 => 'Artikel', 4 => 'Putusan'];
        $tipe = [];
        foreach (DokumenJdih::find()->select(['tipe_dokumen', 'n' => 'COUNT(*)'])->where(['is_publish' => 1])->groupBy('tipe_dokumen')->asArray()->all() as $row) {
            if (isset($labels[(int) $row['tipe_dokumen']])) {
                $tipe[$labels[(int) $row['tipe_dokumen']]] = (int) $row['n'];
            }
        }
        $year = new Expression('COALESCE(YEAR(tanggal_penetapan), tahun_terbit)');
        $jenis = DokumenJdih::find()->select(['n' => 'COUNT(*)', 'jenis_peraturan'])
            ->where(['is_publish' => 1, 'tipe_dokumen' => DokumenJdih::TYPE_PERATURAN])->andWhere(['=', $year, (string) $tahun])
            ->andWhere(['or', ['singkatan_jenis' => null], ['not', ['singkatan_jenis' => KinerjaReport::TERJEMAHAN]]])
            ->groupBy('jenis_peraturan')->indexBy('jenis_peraturan')->column();
        $status = DokumenJdih::find()->select(['n' => 'COUNT(*)', 'status'])
            ->where(['is_publish' => 1, 'tipe_dokumen' => DokumenJdih::TYPE_PERATURAN])->andWhere(['not', ['status' => [null, '']]])
            ->groupBy('status')->indexBy('status')->column();
        $visits = VisitorStats::find()->select('total_visits')->where(['stat_type' => VisitorStats::TYPE_ALL_TIME, 'document_id' => null])->scalar();

        return [
            'tahun' => $tahun,
            'total' => array_sum($tipe),
            'tipe' => $tipe,
            'jenis' => array_map('intval', $jenis),
            'status' => array_map('intval', $status),
            'pengunjung' => (int) $visits,
        ];
    }

    private static function puuTanpaInfografis(int $tahun): Query
    {
        return self::dokumen()
            ->andWhere(['d.tipe_dokumen' => DokumenJdih::TYPE_PERATURAN, 'd.jenis_peraturan' => KinerjaReport::PUU_JENIS])
            ->andWhere(['=', new Expression('COALESCE(YEAR(d.tanggal_penetapan), d.tahun_terbit)'), (string) $tahun])
            ->andWhere(['or', ['d.singkatan_jenis' => null], ['not', ['d.singkatan_jenis' => KinerjaReport::TERJEMAHAN]]])
            ->andWhere(['not exists', (new Query())->from(Infografis::tableName() . ' i')->where('i.id_dokumen = d.id')])
            ->orderBy(['d.jenis_peraturan' => SORT_ASC, new Expression('CAST(d.nomor_peraturan AS UNSIGNED)'), 'd.id' => SORT_ASC]);
    }

    private static function dokumen(): Query
    {
        return (new Query())->from(DokumenJdih::tableName() . ' d')->where(['d.is_publish' => 1])->select([
            'd.id', 'd.judul', 'd.jenis_peraturan', 'd.nomor_peraturan', 'd.tahun_terbit', 'd.tanggal_penetapan', 'd.tanggal_pengundangan',
            'd.status', 'd.bidang_hukum', 'd.pemrakarsa', 'd.teu',
        ]);
    }
}
