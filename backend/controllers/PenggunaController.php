<?php

namespace backend\controllers;

use backend\components\TemporaryPassword;
use backend\models\LogPustakawan;
use backend\models\PenggunaForm;
use common\components\Access;
use common\components\AuthLogger;
use common\components\LoginThrottleService;
use common\components\LogService;
use common\models\User;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Accounts of the admin panel. They are switched off, never deleted, so the audit trail keeps its names.
 * Nobody can change the role or status of their own account. Only a superadmin gets here, so one always remains.
 */
class PenggunaController extends Controller
{
    public function behaviors()
    {
        return ['verbs' => ['class' => VerbFilter::class, 'actions' => [
            'status' => ['post'], 'reset-sandi' => ['post'], 'buka-kunci' => ['post'],
        ]]];
    }

    public function actionIndex(string $q = '', string $peran = '', string $status = '')
    {
        $auth = Yii::$app->authManager;
        $query = User::find()->orderBy(['status' => SORT_DESC, 'username' => SORT_ASC]);
        if (trim($q) !== '') {
            $query->andWhere(['or', ['like', 'username', trim($q)], ['like', 'email', trim($q)]]);
        }
        if ($peran !== '') {
            $query->andWhere(['id' => $auth->getUserIdsByRole($peran)]);
        }
        if ($status !== '') {
            $query->andWhere(['status' => $status === 'aktif' ? User::STATUS_ACTIVE : User::STATUS_DELETED]);
        }

        // shortcut: no pages, add them when an office has hundreds of accounts
        return $this->render('index', [
            'users' => $query->all(),
            'roles' => array_keys(Access::roles()),
            'q' => $q,
            'peran' => $peran,
            'status' => $status,
        ]);
    }

    public function actionTambah()
    {
        $form = new PenggunaForm();
        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            $user = new User(['username' => $form->username, 'email' => $form->email, 'status' => User::STATUS_ACTIVE]);
            $password = TemporaryPassword::assign($user);
            Yii::$app->db->transaction(static function () use ($user, $form) {
                $user->save(false);
                Access::setRole($user->id, $form->peran);
            });
            $this->log('user_created', 'Tambah pengguna', $user, ['role' => $form->peran]);

            return $this->showPassword($user, $password);
        }

        return $this->render('tambah', ['form' => $form]);
    }

    public function actionView($id)
    {
        $user = $this->findUser($id);
        $form = new PenggunaForm($user);
        $roles = array_keys(Yii::$app->authManager->getRolesByUser($user->id));
        if ($form->load(Yii::$app->request->post())) {
            if ($this->isMe($user)) {
                $form->peran = $roles[0] ?? null;
            }
            if ($form->validate()) {
                $old = $user->email;
                $user->email = $form->email;
                Yii::$app->db->transaction(static function () use ($user, $form, $roles) {
                    $user->save(false);
                    if ($roles !== [$form->peran]) {
                        Access::setRole($user->id, $form->peran);
                    }
                });
                if ($old !== $user->email) {
                    $this->log('email_changed', 'Ubah email pengguna', $user, ['from' => $old, 'to' => $user->email]);
                }
                if ($roles !== [$form->peran]) {
                    $this->log('role_changed', 'Ubah peran pengguna', $user, ['from' => $roles, 'to' => $form->peran]);
                }
                Yii::$app->session->setFlash('success', 'Perubahan tersimpan.');

                return $this->refresh();
            }
        }

        return $this->render('view', [
            'user' => $user,
            'form' => $form,
            'me' => $this->isMe($user),
            'roles' => $roles,
            'password' => $this->takePassword($user),
            'activity' => LogPustakawan::find()->where(['created_by' => $user->id])->orderBy(['id' => SORT_DESC])->limit(10)->all(),
        ]);
    }

    public function actionStatus($id)
    {
        $user = $this->findUser($id);
        if ($this->isMe($user)) {
            return $this->refuse($user, 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $on = $user->status != User::STATUS_ACTIVE;
        $user->status = $on ? User::STATUS_ACTIVE : User::STATUS_DELETED;
        $user->save(false);
        $this->log($on ? 'user_enabled' : 'user_disabled', $on ? 'Aktifkan pengguna' : 'Nonaktifkan pengguna', $user);
        Yii::$app->session->setFlash('success', $on ? 'Akun aktif kembali.' : 'Akun dinonaktifkan. Pengguna langsung keluar dari sistem.');

        return $this->redirect(['view', 'id' => $user->id]);
    }

    public function actionResetSandi($id)
    {
        $user = $this->findUser($id);
        if ($this->isMe($user)) {
            return $this->refuse($user, 'Ganti kata sandi Anda sendiri di Akun Saya.');
        }
        $password = TemporaryPassword::assign($user);
        $user->suspended_until = null;
        $user->save(false);
        LoginThrottleService::clearFailedAttempts($user->username);
        $this->log('password_reset', 'Atur ulang kata sandi', $user);

        return $this->showPassword($user, $password);
    }

    public function actionBukaKunci($id)
    {
        $user = $this->findUser($id);
        $user->suspended_until = null;
        $user->save(false);
        LoginThrottleService::clearFailedAttempts($user->username);
        $this->log('user_unlocked', 'Buka kunci pengguna', $user);
        Yii::$app->session->setFlash('success', 'Akun dapat dipakai masuk lagi.');

        return $this->redirect(['view', 'id' => $user->id]);
    }

    private function findUser($id): User
    {
        $user = User::findOne(['id' => $id]);
        if ($user === null) {
            throw new NotFoundHttpException('Pengguna tidak ditemukan.');
        }

        return $user;
    }

    private function isMe(User $user): bool
    {
        return (int) $user->id === (int) Yii::$app->user->id;
    }

    private function refuse(User $user, string $message)
    {
        Yii::$app->session->setFlash('error', $message);

        return $this->redirect(['view', 'id' => $user->id]);
    }

    /** The password travels once through the session to the next page and is gone after that. */
    private function showPassword(User $user, string $password)
    {
        Yii::$app->session->set('sandi-sementara', [$user->id, $password]);

        return $this->redirect(['view', 'id' => $user->id]);
    }

    private function takePassword(User $user): ?string
    {
        [$id, $password] = Yii::$app->session->get('sandi-sementara') ?? [null, null];
        if ($id !== $user->id) {
            return null;
        }
        Yii::$app->session->remove('sandi-sementara');

        return $password;
    }

    private function log(string $event, string $label, User $user, array $context = []): void
    {
        AuthLogger::log($event, ['account' => $user->username] + $context);
        LogService::log(null, 'Pengguna', "$label $user->username");
    }
}
