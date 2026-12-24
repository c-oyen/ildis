<?php

namespace common\tests\unit\components;

use backend\components\Ui;
use backend\models\DataStatus;
use Codeception\Test\Unit;
use common\components\HtmlSanitizer;
use Yii;
use yii\widgets\ActiveField;
use yii\widgets\ActiveForm;

/** Parts of the admin that staff with a keyboard or a screen reader depend on. */
class AdminAksesibilitasTest extends Unit
{
    public function testDateFieldIsTheBrowsersOwn(): void
    {
        $model = new DataStatus(['tanggal_perubahan' => '2007-04-19 00:00:00']);
        $html = $this->field($model);
        $this->assertStringContainsString('type="date"', $html);
        $this->assertStringContainsString('value="2007-04-19"', $html);
        $this->assertStringNotContainsString(' required', $html);

        // Unknown stays unknown: nothing is filled in for staff
        $model->tanggal_perubahan = null;
        $this->assertStringContainsString('value=""', $this->field($model));
        $this->assertStringContainsString(' required', $this->field($model, true));
    }

    public function testNoColumnOfTheSharedListsHasAnEmptyHeader(): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(Yii::getAlias('@backend/views'))) as $file) {
            if ($file->getExtension() === 'php') {
                $this->assertDoesNotMatchRegularExpression("/'label' => '',\s*'(?!wrapper)/", file_get_contents($file->getPathname()), $file->getPathname());
            }
        }
    }

    public function testTextOfAPictureSurvivesSaving(): void
    {
        $this->assertStringContainsString('alt="Bupati menandatangani Perda"', HtmlSanitizer::purify('<p><img src="/common/dokumen/a.jpg" alt="Bupati menandatangani Perda"></p>'));
    }

    private function field(DataStatus $model, bool $wajib = false): string
    {
        $form = (new \ReflectionClass(ActiveForm::class))->newInstanceWithoutConstructor();

        return (string) Ui::tanggal(new ActiveField(['form' => $form, 'model' => $model, 'attribute' => 'tanggal_perubahan']), $wajib)->parts['{input}'];
    }
}
