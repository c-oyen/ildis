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
        if (VisitorCounter::isAutomatedRequest()) {
            return;
        }

        if (self::shouldIncrement('see', $documentId)) {
            Dokumen::updateAll(
                ['hit_see' => new Expression('COALESCE(hit_see, 0) + 1')],
                ['id' => $documentId]
            );
        }

        if (Yii::$app->has('visitorCounter')) {
            if (Yii::$app instanceof \yii\web\Application && Yii::$app->has('response')) {
                $cookieId = null;
                Yii::$app->response->on(\yii\web\Response::EVENT_BEFORE_SEND, static function () use (&$cookieId) {
                    if (Yii::$app->response->statusCode >= 400) {
                        return;
                    }
                    $cookieId = Yii::$app->visitorCounter->getVisitorCookieId();
                });
                Yii::$app->response->on(\yii\web\Response::EVENT_AFTER_SEND, static function () use (&$cookieId, $documentId) {
                    if (Yii::$app->response->statusCode >= 400 || $cookieId === null) {
                        return;
                    }
                    if (function_exists('fastcgi_finish_request')) {
                        @fastcgi_finish_request();
                    }
                    Yii::$app->visitorCounter->trackVisit((string) $documentId, null, $cookieId);
                });
            } else {
                Yii::$app->visitorCounter->trackVisit((string) $documentId);
            }
        }
    }

    public static function recordDownload(int $documentId): void
    {
        if (VisitorCounter::isAutomatedRequest(false)) {
            return;
        }
        if (Yii::$app instanceof \yii\web\Application && self::isPartialRangeHeader((string) Yii::$app->request->headers->get('Range', ''))) {
            return;
        }

        if (self::shouldIncrement('dl', $documentId)) {
            Dokumen::updateAll(
                ['hit_download' => new Expression('COALESCE(hit_download, 0) + 1')],
                ['id' => $documentId]
            );
        }
    }

    /**
     * True for bounded or non-zero byte-range requests (such as 4 KB bot probes "bytes=0-4095" or PDF viewer chunks).
     * Full downloads (empty Range or "bytes=0-") still count normally.
     */
    public static function isPartialRangeHeader(string $range): bool
    {
        $range = strtolower(trim($range));
        if ($range === '' || $range === 'bytes=0-') {
            return false;
        }

        return str_starts_with($range, 'bytes=');
    }

    /** Deduplicates document view/download counter bumps per visitor for 1 hour so refreshes don't inflate counts. */
    private static function shouldIncrement(string $kind, int $documentId): bool
    {
        if (!Yii::$app instanceof \yii\web\Application || !Yii::$app->has('cache')) {
            return true;
        }
        $req = Yii::$app->request;
        $sig = hash('sha256', ($req->userIP ?: '127.0.0.1') . '|' . (string) $req->userAgent);
        $key = "doccnt:{$kind}:{$documentId}:" . substr($sig, 0, 24);
        if (Yii::$app->cache->get($key)) {
            return false;
        }
        Yii::$app->cache->set($key, 1, 3600);

        return true;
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
