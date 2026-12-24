<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */

// Quick search, opened by site.js. The links below help before anything is typed.
?>
<dialog id="cari-cepat" class="cari" aria-label="<?= Yii::t('app', 'Cari dokumen') ?>" data-url="<?= Url::to(['/dokumen/saran']) ?>"
        data-semua="<?= Yii::t('app', 'Lihat semua hasil') ?>" data-gagal="<?= Yii::t('app', 'Saran tidak dapat dimuat. Tekan Enter untuk mencari.') ?>">
    <div class="cari__isi">
        <form action="<?= Url::to(['/dokumen/index']) ?>" method="get" role="search" class="cari__kotak">
            <i class="bi bi-search" aria-hidden="true"></i>
            <?php // type="text": in a search field Escape only clears the text, here it closes the window ?>
            <input type="text" enterkeyhint="search" name="DokumenSearch[judul]" autocomplete="off" maxlength="100" role="combobox"
                   aria-expanded="false" aria-controls="cari-hasil" aria-autocomplete="list"
                   aria-label="<?= Yii::t('app', 'Judul atau kata kunci') ?>" placeholder="<?= Yii::t('app', 'Contoh: perbup 38 2026') ?>">
            <button type="button" class="tool" data-cari-tutup aria-label="<?= Yii::t('app', 'Tutup') ?>"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </form>
        <p class="cari__info muted" role="status" data-cari-info></p>
        <div id="cari-hasil" class="cari__hasil" role="listbox" aria-label="<?= Yii::t('app', 'Hasil pencarian') ?>" hidden></div>
        <nav class="cari__hasil" aria-label="<?= Yii::t('app', 'Layanan') ?>" data-cari-awal>
            <?php foreach ([
                ['bi-file-earmark-text', Yii::t('app', 'Peraturan'), ['/dokumen/peraturan']],
                ['bi-book', Yii::t('app', 'Monografi Hukum'), ['/dokumen/monografi']],
                ['bi-diagram-3', Yii::t('app', 'Pembentukan Peraturan'), ['/dokumen/legislation-formation']],
                ['bi-chat-square-text', Yii::t('app', 'Partisipasi Publik'), ['/dokumen/partisipasi']],
                ['bi-bar-chart-line', Yii::t('app', 'Statistik'), ['/statistik/index']],
            ] as [$icon, $label, $route]): ?>
                <?= Html::a('<i class="bi ' . $icon . '" aria-hidden="true"></i> ' . $label, $route) ?>
            <?php endforeach; ?>
        </nav>
    </div>
</dialog>
