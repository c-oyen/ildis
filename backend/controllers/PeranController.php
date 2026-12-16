<?php

namespace backend\controllers;

use backend\models\PeranForm;
use common\components\Access;
use common\components\AuthLogger;
use common\components\LogService;
use Yii;
use yii\filters\VerbFilter;
use yii\rbac\Role;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/** Roles and their permissions. The role superadmin always has every permission and cannot be changed. */
class PeranController extends Controller
{
    public function behaviors()
    {
        return ['verbs' => ['class' => VerbFilter::class, 'actions' => ['hapus' => ['post']]]];
    }

    public function actionIndex()
    {
        $auth = Yii::$app->authManager;
        $roles = [];
        foreach (Access::roles() as $name => $role) {
            $roles[$name] = [
                'role' => $role,
                'users' => count($auth->getUserIdsByRole($name)),
                'permissions' => $auth->getPermissionsByRole($name),
            ];
        }

        return $this->render('index', ['roles' => $roles]);
    }

    public function actionTambah()
    {
        return $this->edit(null);
    }

    public function actionUbah($nama)
    {
        return $this->edit($this->findRole($nama));
    }

    public function actionHapus($nama)
    {
        $role = $this->findRole($nama);
        $auth = Yii::$app->authManager;
        if (isset(Access::ROLES[$nama])) {
            Yii::$app->session->setFlash('error', 'Peran bawaan tidak dapat dihapus.');
        } elseif ($auth->getUserIdsByRole($nama)) {
            Yii::$app->session->setFlash('error', 'Peran ini masih dipakai. Pindahkan dahulu penggunanya ke peran lain.');
        } else {
            $auth->remove($role);
            AuthLogger::log('role_deleted', ['role' => $nama]);
            LogService::log(null, 'Peran', "Hapus peran $nama");
            Yii::$app->session->setFlash('success', 'Peran dihapus.');
        }

        return $this->redirect(['index']);
    }

    private function edit(?Role $role)
    {
        $form = new PeranForm($role);
        $before = $form->izin;
        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            $auth = Yii::$app->authManager;
            Yii::$app->db->transaction(static function () use ($auth, $role, $form) {
                $item = $role ?? $auth->createRole($form->nama);
                $item->description = $form->keterangan;
                $role === null ? $auth->add($item) : $auth->update($role->name, $item);
                Access::setPermissions($form->nama, $form->izin);
            });
            AuthLogger::log($role === null ? 'role_created' : 'role_permissions_changed', ['role' => $form->nama, 'from' => $before, 'to' => $form->izin]);
            LogService::log(null, 'Peran', ($role === null ? 'Tambah' : 'Ubah') . " peran $form->nama");
            Yii::$app->session->setFlash('success', 'Peran tersimpan. Perubahan berlaku langsung.');

            return $this->redirect(['index']);
        }

        return $this->render('form', ['form' => $form, 'role' => $role]);
    }

    private function findRole(string $name): Role
    {
        $role = $name === Access::SUPERADMIN ? null : Yii::$app->authManager->getRole($name);
        if ($role === null) {
            throw new NotFoundHttpException('Peran tidak ditemukan atau tidak dapat diubah.');
        }

        return $role;
    }
}
