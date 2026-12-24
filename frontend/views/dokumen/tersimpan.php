<?php

/* @var $this yii\web\View */

$this->title = Yii::t('app', 'Dokumen tersimpan');
$this->registerMetaTag(['name' => 'robots', 'content' => 'noindex'], 'robots');
?>
<div class="container page page--narrow">
    <?= $this->render('/layouts/_page-header', [
        'title' => $this->title,
        'lead' => Yii::t('app', 'Daftar ini hanya ada di browser ini. Tidak ada akun, dan kami tidak menerima isinya.'),
    ]) ?>
    <section class="card" data-tersimpan data-hapus="<?= Yii::t('app', 'Hapus') ?>" data-urungkan="<?= Yii::t('app', 'Kembalikan daftar') ?>" data-kembali="<?= Yii::t('app', 'Daftar dikembalikan') ?>" data-dihapus="<?= Yii::t('app', 'Dihapus dari daftar') ?>">
        <noscript><p><?= Yii::t('app', 'Menyimpan dokumen memerlukan JavaScript. Anda tetap dapat menandai halaman dokumen dengan bookmark browser.') ?></p></noscript>
        <p data-kosong hidden><?= Yii::t('app', 'Belum ada dokumen tersimpan. Buka sebuah dokumen, lalu pilih "Simpan".') ?></p>
        <ul class="tersimpan"></ul>
        <p class="muted" data-ada hidden><?= Yii::t('app', 'Di komputer yang dipakai bersama, orang lain dapat melihat daftar ini. Status peraturan dapat berubah: periksa di halaman dokumennya.') ?></p>
        <button type="button" class="btn btn--small" data-hapus-semua hidden><?= Yii::t('app', 'Hapus semua') ?></button>
    </section>
</div>
