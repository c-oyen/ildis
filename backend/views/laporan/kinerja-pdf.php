<?php

use backend\components\KinerjaReport;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $report KinerjaReport */
/* @var $jenis string puu|lain|metadata|diseminasi|tautan */
/* @var $title string */
/* @var $kop array see KinerjaReport::kop() */

$tahun = $report->tahun;
?>
<table class="kop">
    <tr>
        <?php if ($kop['logo']): ?>
            <td class="kop-logo"><img src="<?= Html::encode($kop['logo']) ?>" alt="" style="height: 20mm; width: auto;"></td>
        <?php endif; ?>
        <td class="kop-text">
            <?php if ($kop['nama'] === '' && $kop['unit'] === ''): ?>
                <div class="kop-name">(KOP INSTANSI)</div>
            <?php else: ?>
                <div class="kop-name"><?= Html::encode($kop['unit'] ?: $kop['nama']) ?></div>
                <?php if ($kop['unit'] !== '' && $kop['nama'] !== ''): ?><div><?= Html::encode($kop['nama']) ?></div><?php endif; ?>
                <?php if ($kop['alamat'] !== ''): ?><div class="kop-address"><?= Html::encode($kop['alamat']) ?></div><?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
</table>

<h1><?= Html::encode(mb_strtoupper($title)) ?><br>TAHUN <?= $tahun ?></h1>

<?= $this->render('_kinerja-tabel', ['report' => $report, 'jenis' => $jenis, 'limit' => null]) ?>

<table class="sign">
    <tr>
        <td></td>
        <td class="sign-box">
            ............................, ...................... <?= $tahun + 1 ?><br>
            <br><br><br><br>
            Tanda tangan dan cap instansi<br><br>
            Nama: ..................................................<br>
            NIP: ...................................................
        </td>
    </tr>
</table>
