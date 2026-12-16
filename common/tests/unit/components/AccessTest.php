<?php

namespace common\tests\unit\components;

use backend\models\PeranForm;
use backend\components\User;
use Codeception\Test\Unit;
use common\components\Access;
use mdm\admin\components\Helper;
use Yii;
use yii\helpers\Inflector;

class AccessTest extends Unit
{
    /** A new page must be added to Access::PAGES; until then nobody can open it. */
    public function testEveryPageHasAPermission()
    {
        $actions = 0;
        foreach (glob(Yii::getAlias('@backend/controllers/*Controller.php')) as $file) {
            $controller = Inflector::camel2id(basename($file, 'Controller.php'));
            preg_match_all('/public function action([A-Z]\w*)\(/', file_get_contents($file), $found);
            foreach ($found[1] as $action) {
                $route = "/$controller/" . Inflector::camel2id($action);
                $permission = Access::permissionFor($route);
                $this->assertNotNull($permission, "$route has no permission");
                $this->assertTrue($permission === '' || isset(Access::PERMISSIONS[$permission]), "$route: unknown permission $permission");
                $actions++;
            }
        }
        $this->assertGreaterThan(200, $actions);
        $this->assertNull(Access::permissionFor('/halaman-baru/index'));
        $this->assertNull(Access::permissionFor('/peraturan/*'));
        $this->assertNull(Access::permissionFor('/*'));
    }

    /** Asks the way the access filter of every page does. */
    public function testOperatorCannotDeleteOrPublish()
    {
        $auth = Yii::$app->authManager;
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $auth->removeAll();
            Access::sync();
            $user = new User(['identityClass' => \common\models\User::class, 'enableSession' => false]);
            $user->setIdentity(new \common\models\User(['id' => 987654]));
            foreach ([
                'operator' => ['/peraturan/update' => true, '/peraturan/delete' => false, '/peraturan/inactive' => false, '/verifikasi/active' => false, '/pengguna/index' => false, '/akun/index' => true],
                'verifikator' => ['/peraturan/delete' => true, '/verifikasi/active' => true, '/pengguna/index' => false, '/keamanan/index' => false, '/peran/ubah' => false],
                'superadmin' => ['/peraturan/delete' => true, '/pengguna/index' => true, '/tidak-ada/index' => false],
            ] as $role => $routes) {
                Access::setRole(987654, $role);
                foreach ($routes as $route => $allowed) {
                    $fresh = clone $user; // permissions are read once per request
                    $this->assertSame($allowed, Helper::checkRoute($route, [], $fresh), "$role $route");
                }
            }
        } finally {
            $transaction->rollBack();
        }
    }

    public function testSensitivePages()
    {
        foreach (['/pengguna/index', '/pengguna/reset-sandi', '/peran/ubah', '/keamanan/matikan', '/survey-kepuasan/delete'] as $route) {
            $this->assertSame(Access::SYSTEM, Access::permissionFor($route), $route);
        }
        foreach (['peraturan', 'monografi', 'artikel', 'putusan', 'dokumen-pembentukan-puu'] as $type) {
            $this->assertSame('dokumen.kelola', Access::permissionFor("/$type/update"));
            $this->assertSame('dokumen.hapus', Access::permissionFor("/$type/delete"));
            $this->assertSame('dokumen.terbitkan', Access::permissionFor("/$type/inactive"));
        }
        foreach (Access::ROLES as $role => [, $permissions]) {
            $this->assertNotContains(Access::SYSTEM, $permissions, $role);
        }
        $this->assertNotContains('dokumen.terbitkan', Access::ROLES['operator'][1]);
    }

    public function testOnlySuperadminGetsTheSystemPermission()
    {
        $auth = Yii::$app->authManager;
        $transaction = Yii::$app->db->beginTransaction();
        try {
            Access::sync();
            $auth->add($auth->createRole('uji peran'));
            Access::setPermissions('uji peran', ['berita.kelola', Access::SYSTEM, 'tidak.ada']);
            $this->assertSame(['berita.kelola'], array_keys($auth->getPermissionsByRole('uji peran')));
            // What staff chose stays
            Access::sync();
            $this->assertSame(['berita.kelola'], array_keys($auth->getPermissionsByRole('uji peran')));
            $this->assertCount(count(Access::PERMISSIONS), $auth->getPermissionsByRole(Access::SUPERADMIN));

            $form = new PeranForm($auth->getRole('uji peran'));
            $form->izin = ['berita.kelola', Access::SYSTEM];
            $this->assertFalse($form->validate());
            $form->izin = ['berita.kelola'];
            $this->assertTrue($form->validate());
        } finally {
            $transaction->rollBack();
        }
    }
}
