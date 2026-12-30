<?php

namespace frontend\controllers;

use common\models\Infografis;
use Yii;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\filters\VerbFilter;
use backend\models\FrontendConfig;
use common\components\DocumentPopularityService;
use common\components\StatistikService;
use common\models\MasterKepuasan;
use common\models\SurveyKepuasan;
use common\components\Agency;
use common\components\BrailleBrf;
use frontend\components\Beranda;
use frontend\models\Berita;
use frontend\models\SurveyKepuasanForm;
use common\models\VisitorStats;
use frontend\models\Dokumen;
use frontend\assets\AppAsset;


class SiteController extends Controller
{
    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'survey-submit' => ['post'],
                ],
            ],
        ];
    }

    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
        ];
    }

    public function actionIndex()
    {
        $berita = Berita::find()
            ->where(['status' => 1])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(3)
            ->all();

        return $this->render('index', [
            'berita' => $berita,
            'totals' => StatistikService::getTotalsByType(),
            'statuses' => StatistikService::getPeraturanByStatus(),
            'perTahun' => StatistikService::peraturanPerTahun(),
            'latest' => Dokumen::find()
                ->where(['is_publish' => 1])
                ->orderBy(['COALESCE(tanggal_penetapan, created_at)' => SORT_DESC, 'id' => SORT_DESC])
                ->limit(6)
                ->all(),
            'popular' => DocumentPopularityService::getPopularDocuments(6),
            'topik' => Beranda::topik(),
            'perubahan' => Beranda::perubahan(),
            'rancangan' => Beranda::rancangan(),
            'infografis' => Infografis::findPublished()->limit(4)->all(),
        ]);
    }


    public function actionSekilasSejarah()
    {
        return $this->renderPage(FrontendConfig::SEJARAH, Yii::t('app', 'Sekilas Sejarah'));
    }

    public function actionDasarHukum()
    {
        return $this->renderPage(FrontendConfig::DASAR_HUKUM, Yii::t('app', 'Dasar Hukum'));
    }

    public function actionProfil()
    {
        return $this->renderPage(FrontendConfig::PROFIL, Yii::t('app', 'Profil'));
    }

    public function actionTugasFungsi()
    {
        return $this->renderPage(FrontendConfig::TUGAS, Yii::t('app', 'Tugas dan Fungsi'));
    }

    public function actionVisi()
    {
        return $this->renderPage(FrontendConfig::VISI, Yii::t('app', 'Visi'));
    }

    public function actionMisi()
    {
        return $this->renderPage(FrontendConfig::MISI, Yii::t('app', 'Misi'));
    }

    public function actionSto()
    {
        return $this->renderPage(FrontendConfig::STRUKTUR_JDIH, Yii::t('app', 'Struktur Organisasi JDIH'), true);
    }

     public function actionStoinstansi()
    {
        return $this->renderPage(FrontendConfig::STRUKTUR_UNIT, Yii::t('app', 'Struktur Biro/Bagian Hukum'), true);
    }

    public function actionSop()
    {
        return $this->renderPage(FrontendConfig::SOP, Yii::t('app', 'Standar Operasional Prosedur'), true);
    }

    public function actionSurvey()
    {
        return $this->survei(new SurveyKepuasanForm());
    }

    private function survei(SurveyKepuasanForm $model): string
    {
        $options = MasterKepuasan::optionList();
        if (empty($options)) {
            $options = [
                1 => 'Satu',
                2 => 'Dua',
                3 => 'Tiga',
                4 => 'Empat',
                5 => 'Lima',
            ];
        }

        return $this->render('survey', [
            'model' => $model,
            'options' => $options,
            'aggregate' => SurveyKepuasan::getAggregateStats(),
        ]);
    }

    public function actionSurveySubmit()
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['site/survey']); // reload or language switch after a refused form
        }
        $model = new SurveyKepuasanForm();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Terima kasih, survei Anda telah tersimpan.'));
        } else {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Survei gagal dikirim.') . ' ' . implode(' ', $model->getFirstErrors()));

            return $this->survei($model); // with what was typed
        }

        return $this->redirect(['site/survey', '#' => 'pesan']);
    }

     public function actionVisitor()
    {
        $today = date('Y-m-d');
        $thisWeek = date('Y-m-d', strtotime('monday this week'));
        $thisMonth = date('Y-m-01');
        $thisYear = date('Y-01-01');

        $todayStat = VisitorStats::find()->where(['stat_type' => VisitorStats::TYPE_DAILY, 'stat_date' => $today, 'document_id' => null])->one();
        $weekStat = VisitorStats::find()->where(['stat_type' => VisitorStats::TYPE_WEEKLY, 'stat_date' => $thisWeek, 'document_id' => null])->one();
        $monthStat = VisitorStats::find()->where(['stat_type' => VisitorStats::TYPE_MONTHLY, 'stat_date' => $thisMonth, 'document_id' => null])->one();
        $yearStat = VisitorStats::find()->where(['stat_type' => VisitorStats::TYPE_YEARLY, 'stat_date' => $thisYear, 'document_id' => null])->one();
        $allTimeStat = VisitorStats::find()->where(['stat_type' => VisitorStats::TYPE_ALL_TIME, 'stat_date' => '1970-01-01', 'document_id' => null])->one();

        $yesterday = date('Y-m-d', strtotime('yesterday'));
        $lastWeekStart = date('Y-m-d', strtotime('monday last week'));
        $lastMonthStart = date('Y-m-01', strtotime('first day of last month'));
        $lastYearStart = date('Y-01-01', strtotime('first day of January last year'));

        $yesterdayStat = VisitorStats::find()->where(['stat_type' => VisitorStats::TYPE_DAILY, 'stat_date' => $yesterday, 'document_id' => null])->one();
        $lastWeekStat = VisitorStats::find()->where(['stat_type' => VisitorStats::TYPE_WEEKLY, 'stat_date' => $lastWeekStart, 'document_id' => null])->one();
        $lastMonthStat = VisitorStats::find()->where(['stat_type' => VisitorStats::TYPE_MONTHLY, 'stat_date' => $lastMonthStart, 'document_id' => null])->one();
        $lastYearStat = VisitorStats::find()->where(['stat_type' => VisitorStats::TYPE_YEARLY, 'stat_date' => $lastYearStart, 'document_id' => null])->one();

        $stats = [
            'today' => [
                'unique' => $todayStat ? (int)$todayStat->unique_visits : 0,
                'total' => $todayStat ? (int)$todayStat->total_visits : 0,
            ],
            'yesterday' => [
                'unique' => $yesterdayStat ? (int)$yesterdayStat->unique_visits : 0,
                'total' => $yesterdayStat ? (int)$yesterdayStat->total_visits : 0,
            ],
            'week' => [
                'unique' => $weekStat ? (int)$weekStat->unique_visits : 0,
                'total' => $weekStat ? (int)$weekStat->total_visits : 0,
            ],
            'lastWeek' => [
                'unique' => $lastWeekStat ? (int)$lastWeekStat->unique_visits : 0,
                'total' => $lastWeekStat ? (int)$lastWeekStat->total_visits : 0,
            ],
            'month' => [
                'unique' => $monthStat ? (int)$monthStat->unique_visits : 0,
                'total' => $monthStat ? (int)$monthStat->total_visits : 0,
            ],
            'lastMonth' => [
                'unique' => $lastMonthStat ? (int)$lastMonthStat->unique_visits : 0,
                'total' => $lastMonthStat ? (int)$lastMonthStat->total_visits : 0,
            ],
            'year' => [
                'unique' => $yearStat ? (int)$yearStat->unique_visits : 0,
                'total' => $yearStat ? (int)$yearStat->total_visits : 0,
            ],
            'lastYear' => [
                'unique' => $lastYearStat ? (int)$lastYearStat->unique_visits : 0,
                'total' => $lastYearStat ? (int)$lastYearStat->total_visits : 0,
            ],
            'allTime' => [
                'unique' => $allTimeStat ? (int)$allTimeStat->unique_visits : 0,
                'total' => $allTimeStat ? (int)$allTimeStat->total_visits : 0,
            ],
        ];

        return $this->render('visitor', ['stats' => $stats]);
    }

    public function actionPengelola()
    {
        return $this->renderPage(FrontendConfig::TIM_PENGELOLA, Yii::t('app', 'Tim Pengelola'));
    }



    public function actionKontak()
    {
        return $this->render('kontak');
    }

    public function actionPrivasi()
    {
        return $this->render('privasi');
    }

    public function actionAksesibilitas()
    {
        return $this->render('aksesibilitas');
    }

    /** Whitelisted profile & contact pages as Indonesian Grade 1 Braille (.brf). */
    public function actionBraille(string $halaman = '')
    {
        $peta = [
            'profil' => [FrontendConfig::PROFIL, 'Profil'],
            'visi' => [FrontendConfig::VISI, 'Visi'],
            'misi' => [FrontendConfig::MISI, 'Misi'],
            'tugas-fungsi' => [FrontendConfig::TUGAS, 'Tugas dan Fungsi'],
            'pengelola' => [FrontendConfig::TIM_PENGELOLA, 'Tim Pengelola'],
            'dasar-hukum' => [FrontendConfig::DASAR_HUKUM, 'Dasar Hukum'],
            'sekilas-sejarah' => [FrontendConfig::SEJARAH, 'Sekilas Sejarah'],
        ];
        if ($halaman === 'kontak') {
            $baris = array_filter([
                FrontendConfig::text(FrontendConfig::UNIT) !== '' ? 'Unit pengelola: ' . FrontendConfig::text(FrontendConfig::UNIT) : null,
                FrontendConfig::text(FrontendConfig::ALAMAT) !== '' ? 'Alamat: ' . FrontendConfig::text(FrontendConfig::ALAMAT) : null,
                FrontendConfig::text(FrontendConfig::TELEPON) !== '' ? 'Telepon: ' . FrontendConfig::text(FrontendConfig::TELEPON) : null,
                FrontendConfig::text(FrontendConfig::FAKS) !== '' ? 'Faks: ' . FrontendConfig::text(FrontendConfig::FAKS) : null,
                FrontendConfig::text(FrontendConfig::EMAIL) !== '' ? 'Email: ' . FrontendConfig::text(FrontendConfig::EMAIL) : null,
            ]);
            if ($baris === []) {
                throw new NotFoundHttpException(Yii::t('app', 'Halaman tidak ditemukan.'));
            }
            $brf = BrailleBrf::susun([Agency::portalName(), 'KONTAK JDIH (BRAILLE)'], implode("\n", $baris));

            return BrailleBrf::kirim($brf, 'kontak-jdih.brf');
        }
        if (!isset($peta[$halaman])) {
            throw new NotFoundHttpException(Yii::t('app', 'Halaman tidak ditemukan.'));
        }
        [$id, $judul] = $peta[$halaman];
        $isi = FrontendConfig::value($id);
        if ($isi === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Halaman tidak ditemukan.'));
        }
        $brf = BrailleBrf::susun([Agency::portalName(), strtoupper($judul) . ' (BRAILLE)'], BrailleBrf::dariHtml($isi));

        return BrailleBrf::kirim($brf, "profil-{$halaman}.brf");
    }

    /** Shown by the service worker when a page cannot be loaded without a connection. */
    public function actionOffline()
    {
        return $this->render('offline');
    }

    /**
     * Service worker at the site root, so that it controls every page. Its cache name changes with
     * the theme files and the script, which makes browsers install the new version.
     */
    public function actionServiceWorker()
    {
        $manager = Yii::$app->assetManager;
        $bundle = $manager->getBundle(AppAsset::class);
        $shell = [Url::to(['/site/offline'])];
        foreach (array_merge($bundle->css, $bundle->js) as $file) {
            $file = (array) $file;
            $shell[] = $manager->getAssetUrl($bundle, $file[0], $file['appendTimestamp'] ?? null);
        }
        // The fonts the stylesheets load, with the version the icon stylesheet asks for
        $icons = file_get_contents(Yii::getAlias($bundle->basePath . '/vendor/bootstrap-icons/bootstrap-icons.css'));
        if (preg_match('~url\("\./(fonts/bootstrap-icons\.woff2[^"]*)"~', $icons, $match)) {
            $shell[] = Url::to($bundle->baseUrl . '/vendor/bootstrap-icons/' . $match[1]);
        }
        $shell[] = Url::to($bundle->baseUrl . '/fonts/inter-latin-wght-normal.woff2');
        $shell[] = Url::to($bundle->baseUrl . '/fonts/bonum-latin-400.woff2');
        $shell[] = Agency::icon('icon-192.png');

        $script = file_get_contents(Yii::getAlias('@frontend/components/service-worker.js'));
        $config = 'var SHELL = ' . Json::encode($shell) . ";\nvar OFFLINE = " . Json::encode($shell[0]) . ";\n";
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'application/javascript; charset=UTF-8');
        // Browsers check for a new version on every visit
        $response->headers->set('Cache-Control', 'no-cache');
        $response->content = "'use strict';\nvar VERSION = " . Json::encode(substr(md5($config . $script), 0, 12)) . ";\n" . $config . $script;

        return $response;
    }

    /** Lets phones and browsers install the portal as an app. */
    public function actionManifest()
    {
        $icon = static fn (string $name, string $size, string $purpose) => [
            'src' => Agency::icon($name), 'sizes' => $size, 'type' => 'image/png', 'purpose' => $purpose,
        ];
        $manifest = [
            'id' => Url::to(['/site/index']),
            'name' => Agency::portalName(),
            'short_name' => 'JDIH',
            'description' => 'Jaringan Dokumentasi dan Informasi Hukum',
            'lang' => 'id',
            'start_url' => Url::to(['/site/index']),
            'scope' => Url::to(['/site/index']),
            'display' => 'minimal-ui', // keeps the back button; the portal is made of pages
            'theme_color' => '#16224a',
            'background_color' => '#fafbfd',
            'icons' => [
                $icon('icon-192.png', '192x192', 'any'),
                $icon('icon-512.png', '512x512', 'any'),
                $icon('icon-maskable-512.png', '512x512', 'maskable'),
            ],
            'categories' => ['government', 'education'],
            // Long-press menu of the installed app
            'shortcuts' => array_map(static fn ($item) => [
                'name' => $item[0], 'url' => Url::to([$item[1]]), 'icons' => [$icon('icon-192.png', '192x192', 'any')],
            ], [['Peraturan', '/dokumen/peraturan'], ['Cari dokumen', '/dokumen/index'], ['Statistik', '/statistik/index']]),
        ];
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'application/manifest+json');
        $response->content = Json::encode($manifest);

        return $response;
    }

    /** A profile page whose text or image is managed in the admin (Profil Instansi). */
    private function renderPage(int $configId, string $title, bool $isImage = false): string
    {
        $content = FrontendConfig::value($configId);

        return $this->render('_page', ['id' => $configId, 'title' => $title, $isImage ? 'image' : 'html' => $content]);
    }
}
