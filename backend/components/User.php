<?php

namespace backend\components;

use common\components\Access;
use Yii;

/**
 * Answers for a permission name and for a route ("/peraturan/delete"), so the access filter, the menu and the
 * buttons of every page follow the same rules. The rules are in common\components\Access.
 */
class User extends \yii\web\User
{
    /** @var array<int|string, array<string, mixed>> permissions per account, read once per request */
    private array $held = [];

    public function can($permissionName, $params = [], $allowCaching = true)
    {
        if ($this->getIsGuest()) {
            return false;
        }
        $id = $this->getId();
        $held = $this->held[$id] ??= Yii::$app->authManager->getPermissionsByUser($id);
        if (isset($held['/*'])) {
            return true; // superadmin of an installation whose migration has not run yet
        }
        if (str_starts_with($permissionName, '/')) {
            $permissionName = Access::permissionFor($permissionName);
        }

        return $permissionName === '' || ($permissionName !== null && isset($held[$permissionName]));
    }
}
