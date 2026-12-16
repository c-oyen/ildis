<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use Yii;
use yii\helpers\Inflector;

class MasterDataTest extends Unit
{
    /** A reference list with a wrong entry would only fail when somebody opens it. */
    public function testEveryReferenceListNamesExistingFields()
    {
        $lists = 0;
        foreach (glob(Yii::getAlias('@backend/controllers/*Controller.php')) as $file) {
            $code = file_get_contents($file);
            if (!str_contains($code, 'components\MasterData;')) {
                continue;
            }
            $class = 'backend\controllers\\' . basename($file, '.php');
            $controller = new $class(Inflector::camel2id(basename($file, 'Controller.php')), Yii::$app);
            $list = $controller->master();
            $this->assertSame(1, preg_match('/\(\$model = (\w+)::findOne/', $code, $found), $class);
            $model = Yii::createObject("backend\\models\\$found[1]");
            foreach (array_merge([$list['name']], $list['columns'], $list['fields']) as $attribute) {
                $this->assertTrue($model->hasAttribute($attribute), "$class: $attribute");
            }
            foreach ($list['fields'] as $attribute) {
                $this->assertTrue($model->isAttributeSafe($attribute), "$class: the form cannot save $attribute");
            }
            $lists++;
        }
        $this->assertSame(11, $lists);
    }
}
