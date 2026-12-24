<?php

use backend\components\Ui;
use backend\models\MasukanPublikSearch;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var MasukanPublikSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 */

$canDelete = Helper::checkRoute('/masukan-publik/hapus');
?>
<p class="doc-meta storage-summary">
    Masukan masyarakat atas rancangan dan naskah yang dikirim dari halaman publik. Nama dan e-mail tidak tampil di portal;
    pakai hanya untuk menanggapi. Rekap masukan dapat menjadi bukti partisipasi publik pada laporan kinerja JDIHN.
</p>
<?= $this->render('/master/_list', [
    'title' => 'Masukan Publik',
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'search' => 'cari',
    'placeholder' => 'Cari isi, nama, atau judul dokumen',
    'filters' => ['status' => ['Semua masukan', MasukanPublikSearch::STATUS]],
    'empty' => 'Belum ada masukan.',
    'contoh' => [
        ['id' => 0, 'id_dokumen' => 0, 'nama' => 'Nama Warga', 'email' => 'warga@contoh.id', 'judul' => 'Rancangan Peraturan Daerah tentang Contoh', 'dibaca' => 0, 'created_at' => date('Y-m-d 09:15:00'),
            'isi' => 'Contoh: mohon Pasal 5 menjelaskan jangka waktu pelayanan agar masyarakat mendapat kepastian.'],
        ['id' => 0, 'id_dokumen' => 0, 'nama' => 'Nama Lembaga', 'email' => null, 'judul' => 'Rancangan Peraturan Daerah tentang Contoh', 'dibaca' => 1, 'created_at' => date('Y-m-d 08:00:00', strtotime('-1 day')),
            'isi' => 'Contoh: kami mendukung rancangan ini dan mengusulkan tambahan sosialisasi di setiap kecamatan.'],
    ],
    'columns' => [
        [
            'label' => 'Masukan',
            'format' => 'raw',
            'contentOptions' => ['class' => 'doc-cell masukan-cell'],
            'value' => static fn (array $row) => Html::tag('p', nl2br(Html::encode($row['isi'])), ['class' => 'masukan-isi'])
                . Html::tag('span', Html::encode($row['nama'] . ($row['email'] ? " · {$row['email']}" : '')), ['class' => 'doc-meta'])
                . Html::tag('span', Html::a(Html::encode($row['judul']), ['/monografi/view', 'id' => $row['id_dokumen']]), ['class' => 'doc-meta']),
        ],
        ['attribute' => 'created_at', 'label' => 'Dikirim', 'contentOptions' => ['class' => 'nowrap'], 'value' => static fn (array $row) => Yii::$app->formatter->asDatetime($row['created_at'], 'php:d-m-Y H:i')],
        [
            'label' => 'Status',
            'format' => 'raw',
            'value' => static fn (array $row) => Ui::state((bool) $row['dibaca'], 'Sudah dibaca', 'Belum dibaca'),
        ],
        [
            'label' => 'Aksi',
            'format' => 'raw',
            'contentOptions' => ['class' => 'row-actions'],
            'value' => static fn (array $row) => Ui::action($row['dibaca'] ? 'fa-eye-slash' : 'fa-check', $row['dibaca'] ? 'Tandai belum dibaca' : 'Tandai sudah dibaca', ['baca', 'id' => $row['id']], ['data-method' => 'post'])
                . ($canDelete ? Ui::delete(['hapus', 'id' => $row['id']], 'Hapus masukan ini? Hapus hanya bila spam.') : ''),
        ],
    ],
]) ?>
