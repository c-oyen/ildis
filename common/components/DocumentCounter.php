<?php

namespace common\components;

use frontend\models\DataLampiran;
use frontend\models\Dokumen;
use Yii;
use yii\db\Expression;
use yii\db\Query;
use yii\web\BadRequestHttpException;

class DocumentCounter
{
    public static function recordView(int $documentId): void
    {
        Dokumen::updateAll(
            ['hit_see' => new Expression('COALESCE(hit_see, 0) + 1')],
            ['id' => $documentId]
        );

        if (Yii::$app->has('visitorCounter')) {
            Yii::$app->visitorCounter->trackVisit((string) $documentId);
        }
    }

    public static function recordDownload(int $documentId): void
    {
        Dokumen::updateAll(
            ['hit_download' => new Expression('COALESCE(hit_download, 0) + 1')],
            ['id' => $documentId]
        );
    }

    /**
     * @return array{views: int, downloads: int}
     */
    public static function getCounts(int $documentId): array
    {
        $model = Dokumen::find()
            ->select(['hit_see', 'hit_download'])
            ->where(['id' => $documentId])
            ->one();

        return [
            'views' => (int) ($model->hit_see ?? 0),
            'downloads' => (int) ($model->hit_download ?? 0),
        ];
    }

    public static function fileBelongsToDocument(int $documentId, string $filename): bool
    {
        $doc = Dokumen::findPublished($documentId);
        if ($doc === null) {
            return false;
        }

        $filename = basename($filename);
        if ($filename === '') {
            return false;
        }

        if (!empty($doc->abstrak) && basename($doc->abstrak) === $filename) {
            return true;
        }

        if (DataLampiran::find()->where(['id_dokumen' => $documentId, 'dokumen_lampiran' => $filename])->exists()) {
            return true;
        }

        // Its machine-translated PDF (php yii terjemah/berkas)
        try {
            if ((new Query())->from('{{%terjemahan_berkas}}')->where(['id_dokumen' => $documentId, 'berkas' => $filename])->exists()) {
                return true;
            }
        } catch (\yii\db\Exception) {
            // Table may not exist yet before migration
        }

        // Its Braille files (auto-generated .brf, staff .brf, or staff Braille PDF)
        try {
            return (new Query())
                ->from('{{%dokumen_braille}}')
                ->where(['id_dokumen' => $documentId])
                ->andWhere(['or',
                    ['berkas_otomatis' => $filename],
                    ['berkas_brf' => $filename],
                    ['berkas_pdf' => $filename],
                ])
                ->exists();
        } catch (\yii\db\Exception) {
            return false;
        }
    }

    public static function assertFileBelongsToDocument(int $documentId, string $filename): void
    {
        if (!self::fileBelongsToDocument($documentId, $filename)) {
            throw new BadRequestHttpException('File tidak terkait dengan dokumen ini.');
        }
    }
}
