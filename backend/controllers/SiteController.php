<?php

namespace backend\controllers;

use Yii;
use backend\components\KelengkapanReport;
use backend\models\DokumenJdih;
use mdm\admin\components\Helper;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\components\AuthLogger;
use common\components\LoginLink;
use common\models\LoginForm;

/**
 * Site controller
 */
class SiteController extends Controller
{
    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'rules' => [
                    [
                        'actions' => ['login', 'error', 'cek-email', 'tautan-masuk'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['logout', 'index', 'cari'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index', ['report' => new KelengkapanReport()]);
    }

    /** Finds a document of any type by words of its title. */
    public function actionCari(string $q = '')
    {
        // Only the types this user may open
        $types = array_keys(array_filter(
            KelengkapanReport::ROUTES,
            static fn (string $route) => Helper::checkRoute("/$route/view")
        ));
        $query = DokumenJdih::find()->where(['tipe_dokumen' => $types]);
        $words = preg_split('/\s+/', trim($q), 8, PREG_SPLIT_NO_EMPTY);
        foreach ($words as $word) {
            $query->andWhere(['like', 'judul', $word]);
        }

        return $this->render('cari', [
            'q' => $q,
            'total' => $words ? (int) $query->count() : 0,
            'documents' => $words ? $query->orderBy(['tahun_terbit' => SORT_DESC, 'id' => SORT_DESC])->limit(50)->all() : [],
        ]);
    }



    /**
     * Login action.
     *
     * @return string
     */
    public function actionLogin()
    {
        $this->layout = 'login';
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if (Yii::$app->request->isPost) {
            if ($model->load(Yii::$app->request->post())) {
                $user = $model->authenticate();
                if ($user !== null && LoginLink::enabled() && !LoginLink::isTrusted($user)) {
                    $problem = LoginLink::send($user);
                    if ($problem === null) {
                        return $this->redirect(['cek-email']);
                    }
                    $model->addError('password', $problem);
                } elseif ($user !== null && Yii::$app->user->login($user)) {
                    return $this->goBack();
                }
            } else {
                AuthLogger::log('backend_login_post_load_failed', [
                    'post_keys' => array_keys(Yii::$app->request->post()),
                ]);
            }
        }

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /** Waits for the mail; the code is for staff who read it on their phone. */
    public function actionCekEmail()
    {
        $this->layout = 'login';
        $user = LoginLink::pendingUser();
        if ($user === null) {
            return $this->redirect(['login']);
        }

        $error = null;
        if (Yii::$app->request->isPost) {
            if ($this->finishLogin((string) Yii::$app->request->post('code'))) {
                return $this->goBack();
            }
            $error = LoginLink::pendingUser() === null
                ? 'Terlalu banyak kode salah. Silakan masuk ulang.'
                : 'Kode salah. Periksa lagi email Anda.';
        }

        return $this->render('cek-email', ['email' => LoginLink::maskedEmail($user), 'error' => $error]);
    }

    /**
     * The link in the mail. A webmail page is another site, so the browser withholds our cookies on this first
     * request: it must not touch the session, or it would replace the one that waits for the link.
     */
    public function actionTautanMasuk(string $token)
    {
        $this->layout = 'login';
        $error = null;
        if (Yii::$app->request->isPost) {
            if (!Yii::$app->user->isGuest || $this->finishLogin($token)) {
                return $this->goBack();
            }
            $error = 'Tautan sudah dipakai, sudah lebih dari 10 menit, atau dibuka di browser lain. Bila Anda membaca email di HP, ketik kode 6 angka di komputer Anda.';
        }

        return $this->render('tautan-masuk', ['token' => $token, 'error' => $error]);
    }

    private function finishLogin(string $secret): bool
    {
        $user = LoginLink::redeem($secret);
        if ($user === null || !Yii::$app->user->login($user)) {
            return false;
        }
        if (Yii::$app->request->post('trust')) {
            LoginLink::trust($user);
        }

        return true;
    }

    /**
     * Logout action.
     *
     * @return string
     */
    public function actionLogout()
    {
        
        Yii::$app->user->logout();
        
        return $this->goHome();
    }

}
