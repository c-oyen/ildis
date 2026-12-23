<?php

use backend\components\Berkas;
use backend\components\KelengkapanReport;
use backend\models\DokumenJdih;
use yii\helpers\Html;

/**
 * Two read-only previews on every document page: how the portal shows it, and the row the JDIHN feed sends.
 * Built from data the head already loaded; no queries here.
 *
 * @var yii\web\View $this
 * @var yii\db\ActiveRecord $model the document
 * @var array $report KelengkapanReport::ofDocument()
 * @var backend\models\DataLampiran[] $files
 */

$row = $report['row'];
$published = (bool) $model->is_publish;
$type = (int) $model->tipe_dokumen;
$date = static fn (string $value) => $value === '-' ? '-' : Yii::$app->formatter->asDate($value, 'long');
// The facts the public page shows first (frontend/views/dokumen/view.php)
$facts = array_filter([
    'Nomor' => $row['noPeraturan'] ?: '-',
    'Tahun' => $row['tahun_pengundangan'] ?: '-',
    'Tanggal penetapan' => $type === DokumenJdih::TYPE_PERATURAN ? $date($row['tanggal_penetapan']) : null,
    'Tanggal pengundangan' => $type === DokumenJdih::TYPE_PERATURAN ? $date($row['tanggal_pengundangan']) : null,
    'Bidang hukum' => $row['bidangHukum'] ?: '-',
    'Bahasa' => $row['bahasa'] ?: '-',
]);
$subjects = array_filter(array_map('trim', explode(',', $row['subjek'])));
$json = json_encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
?>
<div class="pratinjau-group">
    <details class="pratinjau">
        <summary><i class="fa fa-eye" aria-hidden="true"></i> Pratinjau di portal</summary>
        <div class="pratinjau-isi">
            <p class="pratinjau-catatan">
                <?= $published
                    ? 'Beginilah dokumen ini tampil bagi pengunjung portal (ringkas).'
                    : 'Dokumen ini belum terbit, jadi belum tampil di portal. Setelah diterbitkan, tampilannya kira-kira seperti ini.' ?>
            </p>
            <article class="portal-mini" aria-label="Pratinjau tampilan portal">
                <p class="portal-mini-meta">
                    <span><?= Html::encode($row['jenis'] ?: '-') ?></span>
                    <?php if ($type === DokumenJdih::TYPE_PERATURAN && in_array($row['status'], ['Berlaku', 'Tidak Berlaku'], true)): ?>
                        <span class="portal-mini-status portal-mini-status--<?= $row['status'] === 'Berlaku' ? 'on' : 'off' ?>"><?= Html::encode($row['status']) ?></span>
                    <?php endif; ?>
                </p>
                <h3><?= Html::encode($row['judul']) ?></h3>
                <dl class="portal-mini-facts">
                    <?php foreach ($facts as $label => $value): ?>
                        <div><dt><?= $label ?></dt><dd><?= Html::encode($value) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
                <h4>Unduh berkas</h4>
                <?php if ($files === [] && $row['abstrak'] === ''): ?>
                    <p class="text-muted">Belum ada berkas untuk diunduh.</p>
                <?php else: ?>
                    <ul class="portal-mini-files">
                        <?php foreach ($files as $file): ?>
                            <li><i class="fa <?= Berkas::ikon($file->dokumen_lampiran) ?>" aria-hidden="true"></i> <?= Html::encode($file->judul_lampiran ?: $file->dokumen_lampiran) ?></li>
                        <?php endforeach; ?>
                        <?php if ($row['abstrak'] !== ''): ?>
                            <li><i class="fa fa-file-pdf-o" aria-hidden="true"></i> Abstrak</li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
                <h4>Subjek</h4>
                <?php if ($subjects): ?>
                    <ul class="portal-mini-tags">
                        <?php foreach ($subjects as $subject): ?>
                            <li><?= Html::encode($subject) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">Belum ada subjek.</p>
                <?php endif; ?>
            </article>
            <?php if ($published): ?>
                <p><?= Html::a('<i class="fa fa-external-link" aria-hidden="true"></i> Lihat di portal', '/dokumen/view?id=' . $model->id, ['target' => '_blank', 'rel' => 'noopener']) ?></p>
            <?php endif; ?>
        </div>
    </details>

    <details class="pratinjau">
        <summary><i class="fa fa-code" aria-hidden="true"></i> Pratinjau data JDIHN</summary>
        <div class="pratinjau-isi pratinjau-jdihn">
            <div>
                <p class="pratinjau-catatan">
                    <?= $published
                        ? 'Data persis yang diambil JDIHN dari feed portal untuk dokumen ini.'
                        : 'Dokumen ini belum terbit, jadi belum dikirim ke JDIHN. Setelah diterbitkan, data inilah yang dikirim.' ?>
                    Berkas yang diterima JDIHN: <strong><?= Html::encode($row['fileDownload'] === '-' ? 'tidak ada' : $row['fileDownload']) ?></strong>.
                </p>
                <pre class="pratinjau-json" tabindex="0" aria-label="Data JSON untuk JDIHN"><?= Html::encode($json) ?></pre>
            </div>
            <div>
                <h3 class="pratinjau-judul">Pemeriksaan sebelum dikirim ke JDIHN</h3>
                <?php if ($report['issues']): ?>
                    <ul class="pratinjau-masalah">
                        <?php foreach ($report['issues'] as $issue): ?>
                            <li>
                                <strong><?= Html::encode(KelengkapanReport::ISSUES[$issue]) ?>.</strong>
                                <?= Html::encode(KelengkapanReport::PENJELASAN[$issue]) ?>
                                <?php if ($issue === 'schema'): ?>
                                    <span class="doc-meta">Rinciannya: <?= Html::encode($report['schema']) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="doc-complete-inline"><i class="fa fa-check" aria-hidden="true"></i> Tidak ada masalah. Semua isian yang diperiksa JDIHN sudah terisi dengan benar.</p>
                <?php endif; ?>
            </div>
        </div>
    </details>
</div>
