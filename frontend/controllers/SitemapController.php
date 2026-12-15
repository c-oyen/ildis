<?php

namespace frontend\controllers;

use backend\models\FrontendConfig;
use common\components\DocumentGroup;
use frontend\models\Berita;
use frontend\models\DocumentType;
use frontend\models\Dokumen;
use Yii;
use yii\web\Controller;
use yii\web\Response;

class SitemapController extends Controller
{
    public function actionIndex()
    {
        $urls = [];

        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/']), 'changefreq' => 'daily', 'priority' => '1.0'];
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/dokumen/index']), 'changefreq' => 'daily', 'priority' => '0.9'];
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/dokumen/peraturan']), 'changefreq' => 'daily', 'priority' => '0.9'];
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/dokumen/monografi']), 'changefreq' => 'daily', 'priority' => '0.9'];
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/dokumen/artikel']), 'changefreq' => 'daily', 'priority' => '0.9'];
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/dokumen/putusan']), 'changefreq' => 'daily', 'priority' => '0.9'];
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/dokumen/legislation-formation']), 'changefreq' => 'weekly', 'priority' => '0.8'];
        foreach (DocumentType::findByGroup(DocumentGroup::LEGISLATION_FORMATION) as $type) {
            $urls[] = [
                'loc' => Yii::$app->urlManager->createAbsoluteUrl(['/dokumen/legislation-formation', 'slug' => $type->slug]),
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];
        }
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/berita/index']), 'changefreq' => 'daily', 'priority' => '0.8'];
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/statistik/index']), 'changefreq' => 'daily', 'priority' => '0.6'];
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/site/kontak']), 'changefreq' => 'monthly', 'priority' => '0.4'];
        foreach ([
            FrontendConfig::PROFIL => '/site/profil',
            FrontendConfig::VISI => '/site/visi',
            FrontendConfig::MISI => '/site/misi',
            FrontendConfig::TUGAS => '/site/tugas-fungsi',
            FrontendConfig::STRUKTUR_JDIH => '/site/sto',
            FrontendConfig::STRUKTUR_UNIT => '/site/stoinstansi',
            FrontendConfig::TIM_PENGELOLA => '/site/pengelola',
            FrontendConfig::SOP => '/site/sop',
            FrontendConfig::DASAR_HUKUM => '/site/dasar-hukum',
            FrontendConfig::SEJARAH => '/site/sekilas-sejarah',
        ] as $id => $route) {
            if (FrontendConfig::value($id) !== null) {
                $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl([$route]), 'changefreq' => 'monthly', 'priority' => '0.3'];
            }
        }
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/site/survey']), 'changefreq' => 'monthly', 'priority' => '0.3'];
        $urls[] = ['loc' => Yii::$app->urlManager->createAbsoluteUrl(['/site/privasi']), 'changefreq' => 'monthly', 'priority' => '0.3'];

        $dokumen = Dokumen::find()
            ->select(['id', 'slug', 'updated_at'])
            ->where(['is_publish' => 1, 'sembunyikan_di_opac' => [null, '']])
            ->orderBy(['id' => SORT_DESC])
            ->asArray()
            ->all();
        foreach ($dokumen as $doc) {
            $urls[] = [
                'loc' => Yii::$app->urlManager->createAbsoluteUrl(['/dokumen/view', 'id' => $doc['id'], 'slug' => $doc['slug'] ?: null]),
                'changefreq' => 'weekly',
                'priority' => '0.7',
                'lastmod' => !empty($doc['updated_at']) ? date('c', strtotime($doc['updated_at'])) : null,
            ];
        }

        $berita = Berita::find()->select(['id', 'updated_at'])->where(['status' => 1])->orderBy(['id' => SORT_DESC])->asArray()->all();
        foreach ($berita as $item) {
            $urls[] = [
                'loc' => Yii::$app->urlManager->createAbsoluteUrl(['/berita/view', 'id' => $item['id']]),
                'changefreq' => 'weekly',
                'priority' => '0.6',
                'lastmod' => !empty($item['updated_at']) ? date('c', strtotime($item['updated_at'])) : null,
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>' . htmlspecialchars($url['loc'], ENT_XML1, 'UTF-8') . '</loc>'
                . (empty($url['lastmod']) ? '' : '<lastmod>' . $url['lastmod'] . '</lastmod>')
                . '<changefreq>' . $url['changefreq'] . '</changefreq><priority>' . $url['priority'] . "</priority></url>\n";
        }

        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'application/xml; charset=utf-8');
        $response->headers->set('Cache-Control', 'public, max-age=3600');
        $response->content = $xml . '</urlset>';

        return $response;
    }
}
