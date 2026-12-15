<?php

namespace backend\controllers;

use common\components\AuthLogger;
use common\components\LoginLink;
use common\models\User;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/** The e-mail step at sign-in: allowed domains, mail addresses of accounts, on and off. */
class KeamananController extends Controller
{
    public function behaviors()
    {
        return ['verbs' => ['class' => VerbFilter::class, 'actions' => [
            'domain' => ['post'], 'email' => ['post'], 'kirim-kode' => ['post'], 'aktifkan' => ['post'], 'matikan' => ['post'],
        ]]];
    }

    public function actionIndex()
    {
        return $this->render('index', [
            'users' => User::find()->where(['status' => User::STATUS_ACTIVE])->orderBy('username')->all(),
            'me' => Yii::$app->user->identity,
            'waiting' => LoginLink::pendingUser('aktifkan') !== null,
        ]);
    }

    public function actionDomain()
    {
        $problem = LoginLink::saveDomains((string) Yii::$app->request->post('domains'));
        if ($problem === null && LoginLink::enabled() && LoginLink::emailProblem(Yii::$app->user->identity->email) !== null) {
            $problem = 'Domain tersimpan, tetapi email Anda sendiri kini tidak diizinkan. Tambahkan domain Anda atau ganti email Anda sebelum keluar.';
        }

        return $this->done('login_domains_changed', $problem, 'Daftar domain tersimpan.', ['domains' => LoginLink::domains()]);
    }

    public function actionEmail($id)
    {
        $user = User::findOne(['id' => $id, 'status' => User::STATUS_ACTIVE]);
        if ($user === null) {
            throw new NotFoundHttpException('Pengguna tidak ditemukan.');
        }
        $old = $user->email;
        $user->email = trim((string) Yii::$app->request->post('email'));
        $problem = LoginLink::emailProblem($user->email);
        if ($problem === null && User::find()->where(['email' => $user->email])->andWhere(['<>', 'id', $user->id])->exists()) {
            $problem = 'Email ini sudah dipakai akun lain.';
        }
        if ($problem === null) {
            $user->save(false, ['email', 'updated_at']);
        }

        return $this->done('email_changed', $problem, "Email $user->username tersimpan.", ['account' => $user->username, 'from' => $old, 'to' => $user->email]);
    }

    public function actionKirimKode()
    {
        $user = Yii::$app->user->identity;
        $problem = LoginLink::domains() ? LoginLink::send($user, 'aktifkan') : 'Isi dahulu daftar domain email yang diizinkan.';

        return $this->done('login_link_test', $problem, "Kode dikirim ke $user->email. Ketik kode itu di bawah untuk mengaktifkan.");
    }

    public function actionAktifkan()
    {
        $ok = LoginLink::redeem((string) Yii::$app->request->post('code'), 'aktifkan') !== null;
        if ($ok) {
            LoginLink::setEnabled(true);
        }

        return $this->done('login_link_on', $ok ? null : 'Kode salah atau sudah kedaluwarsa.', 'Login dengan tautan email aktif untuk semua akun.');
    }

    public function actionMatikan()
    {
        // An unattended, signed-in computer is not enough to weaken the sign-in
        $ok = Yii::$app->user->identity->validatePassword((string) Yii::$app->request->post('password'));
        if ($ok) {
            LoginLink::setEnabled(false);
        }

        return $this->done('login_link_off', $ok ? null : 'Kata sandi salah.', 'Login dengan tautan email dimatikan.');
    }

    private function done(string $event, ?string $problem, string $success, array $context = [])
    {
        AuthLogger::log($event, $context + ['problem' => $problem]);
        Yii::$app->session->setFlash($problem === null ? 'success' : 'error', \yii\helpers\Html::encode($problem ?? $success));

        return $this->redirect(['index']);
    }
}
