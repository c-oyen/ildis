<?php

namespace backend\controllers;

use backend\models\LogPustakawan;
use backend\models\SandiForm;
use backend\web\components\FileHelper;
use common\components\AuthLogger;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\UploadedFile;

/** Everyone's own account. No action takes an id, so nobody reaches another account here. */
class AkunController extends Controller
{
    public function behaviors()
    {
        return ['verbs' => ['class' => VerbFilter::class, 'actions' => ['foto' => ['post']]]];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        $auth = Yii::$app->authManager;

        return $this->render('index', [
            'user' => $user,
            'roles' => $auth->getRolesByUser($user->id),
            'permissions' => $auth->getPermissionsByUser($user->id),
            'activity' => LogPustakawan::find()->where(['created_by' => $user->id])->orderBy(['id' => SORT_DESC])->limit(10)->all(),
        ]);
    }

    public function actionSandi()
    {
        $user = Yii::$app->user->identity;
        $form = new SandiForm();
        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            $user->setPassword($form->baru);
            $user->generateAuthKey(); // ends the sessions on other computers
            $user->temp_password_until = null;
            $user->save(false);
            Yii::$app->user->switchIdentity($user);
            AuthLogger::log('password_changed');
            Yii::$app->session->setFlash('success', 'Kata sandi baru tersimpan. Perangkat lain yang masih masuk dengan akun ini otomatis keluar.');

            return $this->redirect(['index']);
        }

        return $this->render('sandi', ['form' => $form, 'temporary' => $user->temp_password_until !== null]);
    }

    public function actionFoto()
    {
        $user = Yii::$app->user->identity;
        $photo = UploadedFile::getInstanceByName('foto');
        $name = $photo === null ? '' : FileHelper::sanitizeFilename("foto-akun-$user->id." . $photo->extension);
        if ($photo !== null && !str_ends_with($name, '.pdf') && $photo->saveAs(Yii::getAlias('@common/dokumen/') . $name)) {
            $user->picture = $name;
            $user->save(false);
            Yii::$app->session->setFlash('success', 'Foto tersimpan.');
        } else {
            Yii::$app->session->setFlash('error', 'Foto tidak tersimpan. Pilih JPG atau PNG, paling besar 10 MB.');
        }

        return $this->redirect(['index']);
    }
}
