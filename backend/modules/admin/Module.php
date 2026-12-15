<?php

namespace backend\modules\admin;

use mdm\admin\Module as BaseAdminModule;

class Module extends BaseAdminModule
{
    public $controllerNamespace = 'backend\modules\admin\controllers';

    // /admin has no page of its own
    public $defaultRoute = 'user';
}