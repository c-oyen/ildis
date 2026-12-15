<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model frontend\models\SurveyKepuasanForm */
/* @var $aggregate array */
/* @var $options array<int, string> */

$this->title = Yii::t('app', 'Survei Kepuasan Masyarakat');
$formatter = Yii::$app->formatter;
$answers = [];
foreach ($options as $value => $label) {
    $answers[Yii::t('app', $label)] = (int) ($aggregate['distribution'][$value] ?? 0);
}
?>
<div class="container page">
    <?= $this->render('/layouts/_page-header', [
        'title' => $this->title,
        'lead' => Yii::t('app', 'Penilaian Anda membantu kami memperbaiki layanan JDIH.'),
    ]) ?>
    <div class="columns">
        <section class="card">
            <?= Html::beginForm(['/site/survey-submit'], 'post') ?>
                <fieldset class="field">
                    <legend><?= Yii::t('app', 'Seberapa puas Anda dengan layanan ini?') ?></legend>
                    <div class="choices">
                        <?php foreach ($options as $value => $label): ?>
                            <label><?= Html::radio('SurveyKepuasanForm[tingkat_kepuasan]', false, ['value' => $value, 'required' => true]) ?> <?= Html::encode(Yii::t('app', $label)) ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <div class="field">
                    <label for="survey-isi"><?= Yii::t('app', 'Masukan atau saran (opsional)') ?></label>
                    <textarea id="survey-isi" name="SurveyKepuasanForm[isi]" rows="5" maxlength="1000" aria-describedby="survey-privacy-note"></textarea>
                    <p class="muted" id="survey-privacy-note">
                        <?= Yii::t('app', 'Alamat IP hanya dipakai untuk membatasi satu pengisian per hari.') ?>
                        <?= Html::a(Yii::t('app', 'Kebijakan Privasi'), ['/site/privasi']) ?>.
                    </p>
                </div>
                <button type="submit" class="btn btn--primary"><?= Yii::t('app', 'Kirim survei') ?></button>
            <?= Html::endForm() ?>
        </section>
        <section class="card">
            <h2><?= Yii::t('app', 'Hasil survei') ?></h2>
            <dl class="facts">
                <div><dt><?= Yii::t('app', 'Responden') ?></dt><dd><?= $formatter->asInteger($aggregate['total'] ?? 0) ?></dd></div>
                <div><dt><?= Yii::t('app', 'Rata-rata') ?></dt><dd><?= $formatter->asDecimal($aggregate['average'] ?? 0, 1) ?> / 5</dd></div>
                <div><dt><?= Yii::t('app', 'Indeks kepuasan') ?></dt><dd><?= $formatter->asDecimal($aggregate['ikmIndex'] ?? 0, 1) ?></dd></div>
            </dl>
            <?= $this->render('/layouts/_bars', ['rows' => $answers]) ?>
        </section>
    </div>
</div>
