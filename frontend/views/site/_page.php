<?php

use backend\models\FrontendConfig;
use common\components\LazyImage;
use frontend\components\Tentang;
use frontend\components\Terjemahan;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $id int page id in FrontendConfig */
/* @var $title string */
/* @var $html string|null text written in the admin */
/* @var $image string|null file name in common/dokumen */

$this->title = $title;
[$isi, $daftar] = empty($html) ? ['', []] : Tentang::rapikan(Terjemahan::blok($html));
$peraturan = Tentang::peraturan($html ?? null);
$bentuk = [FrontendConfig::VISI => ' prose--visi', FrontendConfig::MISI => ' prose--poin', FrontendConfig::TUGAS => ' prose--poin'][$id] ?? '';
?>
<?php $this->beginContent('@frontend/views/site/_tentang.php', ['lead' => Tentang::halaman()[$id][2] ?? null]) ?>
<?php if (count($daftar) > 1): ?>
    <nav class="daftar-isi" aria-labelledby="daftar-isi">
        <h2 id="daftar-isi"><?= Yii::t('app', 'Di halaman ini') ?></h2>
        <ul>
            <?php foreach ($daftar as $jangkar => $teks): ?>
                <li><a href="#<?= $jangkar ?>"><?= Html::encode($teks) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>
<?php endif; ?>
<article class="card prose<?= $bentuk ?>">
    <?php if (!empty($image)): ?>
        <?php $berkas = Yii::getAlias('@web/common/dokumen/') . rawurlencode($image) ?>
        <?= LazyImage::img($berkas, ['alt' => $title]) ?>
        <p><?= Html::a('<i class="bi bi-arrows-fullscreen" aria-hidden="true"></i> ' . Yii::t('app', 'Lihat ukuran penuh'), Url::to($berkas), ['class' => 'btn']) ?></p>
    <?php elseif ($isi !== ''): ?>
        <?= $isi ?>
    <?php else: ?>
        <p class="empty"><?= Yii::t('app', 'Halaman ini belum diisi.') ?></p>
    <?php endif; ?>
</article>
<?php if (count($peraturan) > 1): ?>
    <section class="card" aria-labelledby="peraturan-disebut">
        <h2 id="peraturan-disebut"><?= Yii::t('app', 'Peraturan yang disebut di halaman ini') ?></h2>
        <ol class="lini">
            <?php foreach ($peraturan as $p): ?>
                <li>
                    <span class="lini__tahun"><?= $p['tahun'] ?></span>
                    <div lang="id">
                        <?php if ($p['dokumen'] !== null): ?>
                            <?= Html::a(Html::encode($p['dokumen']->judul), ['/dokumen/view', 'id' => $p['dokumen']->id, 'slug' => $p['dokumen']->slug ?: null]) ?>
                        <?php else: ?>
                            <?= Html::encode($p['nama']) ?>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>
<?php $this->endContent() ?>
