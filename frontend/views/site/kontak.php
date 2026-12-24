<?php

use backend\models\FrontendConfig;
use yii\helpers\Html;

/* @var $this yii\web\View */

$this->title = Yii::t('app', 'Hubungi Kami');

$telepon = FrontendConfig::text(FrontendConfig::TELEPON);
$email = FrontendConfig::text(FrontendConfig::EMAIL);
$alamat = FrontendConfig::text(FrontendConfig::ALAMAT);
$faks = FrontendConfig::text(FrontendConfig::FAKS);
// "(0718) 440034" => +62718440034; no link when it is not one plain number
$angka = preg_replace('/[\s().-]/', '', $telepon);
$panggil = preg_match('/^(?:0|\+?62)(\d{7,13})$/', $angka, $m) ? "tel:+62$m[1]" : null;

// icon, heading, text, link, name of the link
$cara = array_filter([
    ['bi-telephone', Yii::t('app', 'Telepon'), $telepon, $panggil, Yii::t('app', 'Telepon sekarang')],
    ['bi-envelope', Yii::t('app', 'Email'), $email, filter_var($email, FILTER_VALIDATE_EMAIL) ? "mailto:$email" : null, Yii::t('app', 'Tulis email')],
    ['bi-geo-alt', Yii::t('app', 'Alamat'), $alamat, 'https://www.google.com/maps/search/?' . http_build_query(['api' => 1, 'query' => $alamat]), Yii::t('app', 'Buka di Google Maps')],
    ['bi-printer', Yii::t('app', 'Faks'), $faks, null, null],
], static fn ($c) => $c[2] !== '');
$bantuan = [
    ['bi-search', Yii::t('app', 'Cari dokumen'), Yii::t('app', 'Cari peraturan menurut judul, nomor, tahun, atau topik.'), '/dokumen/index'],
    ['bi-chat-square-text', Yii::t('app', 'Partisipasi Publik'), Yii::t('app', 'Sampaikan masukan atas rancangan peraturan.'), '/dokumen/partisipasi'],
    ['bi-universal-access', Yii::t('app', 'Minta dokumen dalam format lain'), Yii::t('app', 'Teks untuk pembaca layar, huruf besar, suara, atau braille.'), '/site/aksesibilitas'],
    ['bi-emoji-smile', Yii::t('app', 'Survei Kepuasan'), Yii::t('app', 'Penilaian Anda membantu kami memperbaiki layanan JDIH.'), '/site/survey'],
];
?>
<?php $this->beginContent('@frontend/views/site/_tentang.php', ['lead' => FrontendConfig::text(FrontendConfig::UNIT) ?: FrontendConfig::text(FrontendConfig::NAMA)]) ?>
<ul class="cara">
    <?php foreach ($cara as [$ikon, $judul, $teks, $tautan, $aksi]): ?>
        <li class="card">
            <span class="icon-box"><i class="bi <?= $ikon ?>" aria-hidden="true"></i></span>
            <h2><?= $judul ?></h2>
            <p><?= Html::encode($teks) ?></p>
            <?php if ($tautan !== null): ?>
                <?= Html::a($aksi, $tautan, ['class' => 'btn'] + (str_starts_with($tautan, 'https') ? ['target' => '_blank', 'rel' => 'noopener noreferrer'] : [])) ?>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
<section class="card" aria-labelledby="bantuan">
    <h2 id="bantuan"><?= Yii::t('app', 'Mungkin ini yang Anda cari') ?></h2>
    <ul class="bantuan">
        <?php foreach ($bantuan as [$ikon, $judul, $teks, $tujuan]): ?>
            <li><?= Html::a('<i class="bi ' . $ikon . '" aria-hidden="true"></i><span>' . $judul . '<small>' . $teks . '</small></span>', [$tujuan]) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php $this->endContent() ?>
