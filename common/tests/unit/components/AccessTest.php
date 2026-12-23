<?php

namespace common\tests\unit\components;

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
            $code = file_get_contents($file);
            // Actions shared through a trait, such as BerkasActions
            preg_match_all('/^\s*use \\\\?backend\\\\components\\\\(\w+Actions);/m', $code, $traits);
            foreach ($traits[1] as $trait) {
                $code .= file_get_contents(Yii::getAlias("@backend/components/$trait.php"));
            }
            preg_match_all('/public function action([A-Z]\w*)\(/', $code, $found);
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
    public function testOperatorDoesAllButAccounts()
    {
        $auth = Yii::$app->authManager;
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $auth->removeAll();
            Access::sync();
            $user = new User(['identityClass' => \common\models\User::class, 'enableSession' => false]);
            $user->setIdentity(new \common\models\User(['id' => 987654]));
            foreach ([
                'operator' => ['/peraturan/update' => true, '/peraturan/delete' => true, '/peraturan/inactive' => true, '/verifikasi/active' => true,
                    '/profil/index' => true, '/log-pustakawan/index' => true, '/akun/index' => true, '/pengguna/index' => false, '/keamanan/index' => false, '/survey-kepuasan/delete' => false],
                'admin' => ['/peraturan/delete' => true, '/pengguna/index' => true, '/keamanan/index' => true, '/peran/index' => false, '/tidak-ada/index' => false],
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
        foreach (['/pengguna/index', '/pengguna/reset-sandi', '/keamanan/matikan', '/survey-kepuasan/delete'] as $route) {
            $this->assertSame(Access::SYSTEM, Access::permissionFor($route), $route);
        }
        foreach (['peraturan', 'monografi', 'artikel', 'putusan', 'dokumen-pembentukan-puu'] as $type) {
            $this->assertSame('dokumen.kelola', Access::permissionFor("/$type/update"));
            $this->assertSame('dokumen.hapus', Access::permissionFor("/$type/delete"));
            $this->assertSame('dokumen.terbitkan', Access::permissionFor("/$type/inactive"));
        }
        $this->assertNull(Access::permissionFor('/peran/index'));
        $this->assertSame([Access::OPERATOR, Access::ADMIN], array_keys(Access::ROLES));
    }

    public function testOnlyAdminGetsTheSystemPermission()
    {
        $auth = Yii::$app->authManager;
        $transaction = Yii::$app->db->beginTransaction();
        try {
            Access::sync();
            $this->assertCount(count(Access::PERMISSIONS), $auth->getPermissionsByRole(Access::ADMIN));
            $operator = $auth->getPermissionsByRole(Access::OPERATOR);
            $this->assertCount(count(Access::PERMISSIONS) - 1, $operator);
            $this->assertArrayNotHasKey(Access::SYSTEM, $operator);

            // A role left from an older installation gets no SYSTEM and is not offered
            $auth->add($auth->createRole('uji peran'));
            Access::setPermissions('uji peran', ['berita.kelola', Access::SYSTEM, 'tidak.ada']);
            $this->assertSame(['berita.kelola'], array_keys($auth->getPermissionsByRole('uji peran')));
            $this->assertSame([Access::OPERATOR, Access::ADMIN], array_keys(Access::roles()));
        } finally {
            $transaction->rollBack();
        }
    }
}
