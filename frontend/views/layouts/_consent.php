<?php

use yii\helpers\Html;

/* @var $this \yii\web\View */

?>
<aside id="consent-banner" class="consent-banner card" aria-label="<?= Yii::t('app', 'Persetujuan cookie dan privasi') ?>" hidden>
    <div class="consent-banner__body">
        <p class="consent-banner__title"><?= Yii::t('app', 'Privasi dan persetujuan cookie') ?></p>
        <p class="consent-banner__text">
            <?= Yii::t('app', 'Situs ini menggunakan cookie esensial untuk keamanan dan bahasa. Dengan persetujuan Anda, kami juga memakai cookie statistik kunjungan.') ?>
            <?= Html::a(Yii::t('app', 'Kebijakan Privasi'), ['/site/privasi']) ?>.
        </p>
    </div>
    <div class="consent-banner__actions actions">
        <button type="button" class="btn btn--small" data-consent-reject><?= Yii::t('app', 'Hanya yang esensial') ?></button>
        <button type="button" class="btn btn--small" data-consent-manage><?= Yii::t('app', 'Atur preferensi') ?></button>
        <button type="button" class="btn btn--small" data-consent-accept><?= Yii::t('app', 'Terima semua') ?></button>
    </div>
</aside>

<dialog id="consent-dialog" class="consent-dialog card" aria-labelledby="consent-dialog-title">
<div class="consent-dialog__body">
    <div class="consent-dialog__head">
        <h2 id="consent-dialog-title"><?= Yii::t('app', 'Pengaturan privasi dan cookie') ?></h2>
        <button type="button" class="consent-dialog__close" data-consent-close aria-label="<?= Yii::t('app', 'Tutup') ?>">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>
    <p class="muted">
        <?= Yii::t('app', 'Pilih cookie yang Anda izinkan. Pilihan ini dapat diubah kapan saja melalui tautan di footer.') ?>
        <?= Html::a(Yii::t('app', 'Kebijakan Privasi'), ['/site/privasi']) ?>.
    </p>
    <form method="dialog" id="consent-form" class="consent-form">
        <div class="consent-option">
            <div class="consent-option__row">
                <input type="checkbox" id="consent-essential" checked disabled>
                <div>
                    <label for="consent-essential"><?= Yii::t('app', 'Cookie esensial (selalu aktif)') ?></label>
                    <p class="muted" id="consent-essential-desc"><?= Yii::t('app', 'Keamanan formulir, bahasa, pengaturan tampilan yang Anda aktifkan, dan pilihan privasi ini.') ?></p>
                </div>
            </div>
        </div>
        <div class="consent-option">
            <div class="consent-option__row">
                <input type="checkbox" id="consent-analytics" name="analytics" aria-describedby="consent-analytics-desc">
                <div>
                    <label for="consent-analytics"><?= Yii::t('app', 'Analitik kunjungan') ?></label>
                    <p class="muted" id="consent-analytics-desc"><?= Yii::t('app', 'Membantu kami mengukur jumlah pengunjung unik dan dokumen terpopuler melalui cookie statistik dan Google Analytics (jika diaktifkan).') ?></p>
                </div>
            </div>
        </div>
        <div class="actions consent-dialog__actions">
            <button type="button" class="btn" data-consent-reject><?= Yii::t('app', 'Hanya yang esensial') ?></button>
            <button type="submit" class="btn" value="save" autofocus><?= Yii::t('app', 'Simpan preferensi') ?></button>
            <button type="button" class="btn" data-consent-accept><?= Yii::t('app', 'Terima semua') ?></button>
        </div>
    </form>
</div>
</dialog>
