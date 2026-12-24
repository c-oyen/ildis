<?php

use backend\models\FrontendConfig;
use yii\helpers\Html;

/* @var $this yii\web\View */

$this->title = Yii::t('app', 'Kebijakan Privasi');
$description = Yii::t('app', 'Informasi pengelolaan data pribadi, cookie, persetujuan pengunjung, dan hak privasi pada portal JDIH.');
$this->registerMetaTag(['name' => 'description', 'content' => $description], 'description');

$agency = FrontendConfig::text(FrontendConfig::NAMA) ?: Yii::t('app', 'Jaringan Dokumentasi dan Informasi Hukum');
$email = FrontendConfig::text(FrontendConfig::EMAIL);
$address = FrontendConfig::text(FrontendConfig::ALAMAT);
?>
<div class="container page page--narrow">
    <?= $this->render('/layouts/_page-header', ['title' => $this->title, 'lead' => $description]) ?>

    <article class="card prose">
        <h2><?= Yii::t('app', 'Pengelola data dan dasar pemrosesan') ?></h2>
        <p><?= Yii::t('app', 'Portal ini dikelola oleh {agency} untuk menyediakan akses terbuka terhadap dokumentasi dan informasi hukum berdasarkan ketentuan keterbukaan informasi publik, UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, serta standar privasi internasional (termasuk GDPR bagi pengunjung dari wilayah dengan regulasi ketat).', ['agency' => Html::encode($agency)]) ?></p>

        <h2><?= Yii::t('app', 'Kategori cookie dan penyimpanan lokal') ?></h2>
        <table class="policy-table">
            <caption class="visually-hidden"><?= Yii::t('app', 'Kategori cookie dan penyimpanan lokal') ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= Yii::t('app', 'Kategori') ?></th>
                    <th scope="col"><?= Yii::t('app', 'Nama') ?></th>
                    <th scope="col"><?= Yii::t('app', 'Tujuan & dasar') ?></th>
                    <th scope="col"><?= Yii::t('app', 'Masa simpan') ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= Yii::t('app', 'Esensial') ?></td>
                    <td><code>ildis-frontend</code>, <code>_csrf-frontend</code></td>
                    <td><?= Yii::t('app', 'Keamanan formulir (CSRF) dan sesi tampilan pesan status.') ?></td>
                    <td><?= Yii::t('app', 'Selama sesi') ?></td>
                </tr>
                <tr>
                    <td><?= Yii::t('app', 'Esensial') ?></td>
                    <td><code>lang</code>, <code>jdih_consent</code></td>
                    <td><?= Yii::t('app', 'Menyimpan bahasa yang Anda pilih serta status persetujuan cookie.') ?></td>
                    <td><?= Yii::t('app', '180–365 hari') ?></td>
                </tr>
                <tr>
                    <td><?= Yii::t('app', 'Esensial') ?></td>
                    <td><code>jdih-tema</code> (localStorage)</td>
                    <td><?= Yii::t('app', 'Mengingat tema terang atau gelap, hanya setelah Anda memilihnya.') ?></td>
                    <td><?= Yii::t('app', 'Sampai Anda menghapusnya') ?></td>
                </tr>
                <tr>
                    <td><code>jdih-simpan</code> (localStorage)</td>
                    <td><?= Yii::t('app', 'Daftar dokumen yang Anda simpan (judul dan alamatnya). Hanya ada di browser ini dan tidak dikirim kepada kami.') ?></td>
                    <td><?= Yii::t('app', 'Sampai Anda menghapusnya') ?></td>
                </tr>
                <tr>
                    <td><?= Yii::t('app', 'Esensial') ?></td>
                    <td><code>jdih-a11y</code> (localStorage)</td>
                    <td><?= Yii::t('app', 'Mengingat pengaturan tampilan (ukuran teks, kontras, warna, tautan, huruf, fokus, animasi, kursor), hanya setelah Anda mengaktifkannya.') ?></td>
                    <td><?= Yii::t('app', 'Sampai Anda menghapusnya') ?></td>
                </tr>
                <tr>
                    <td><?= Yii::t('app', 'Esensial') ?></td>
                    <td><code>jdih-*</code> (Cache Storage)</td>
                    <td><?= Yii::t('app', 'Menyimpan berkas tampilan situs dan halaman luring agar portal tetap terbuka saat koneksi terputus. Tidak berisi data pribadi, halaman yang Anda buka, atau dokumen yang Anda unduh.') ?></td>
                    <td><?= Yii::t('app', 'Sampai versi situs berikutnya') ?></td>
                </tr>
                <tr>
                    <td><?= Yii::t('app', 'Analitik (opsional)') ?></td>
                    <td><code>__visitor_id</code>, <code>_ga*</code></td>
                    <td><?= Yii::t('app', 'Hanya diaktifkan setelah Anda memberi persetujuan untuk menghitung kunjungan unik dan statistik penggunaan.') ?></td>
                    <td><?= Yii::t('app', 'Hingga 180 hari') ?></td>
                </tr>
            </tbody>
        </table>

        <h2><?= Yii::t('app', 'Hitungan kunjungan tanpa cookie') ?></h2>
        <p><?= Yii::t('app', 'Tanpa persetujuan Anda, kami hanya menghitung kunjungan harian dengan kode yang dibuat dari alamat IP dan jenis browser. Kode berganti setiap hari, sehingga kunjungan pada hari berbeda tidak dapat dihubungkan. Alamat IP tidak disimpan dalam statistik ini, tetapi server mencatatnya dalam log keamanan.') ?></p>

        <h2><?= Yii::t('app', 'Formulir survei dan sinyal privasi browser') ?></h2>
        <p><?= Yii::t('app', 'Saat Anda mengirim Survei Kepuasan Masyarakat, alamat IP dipakai untuk mencegah pengisian berulang pada hari yang sama, lalu dihapus saat survei berikutnya masuk pada hari lain. Situs ini juga menghormati sinyal Global Privacy Control (GPC) browser Anda untuk menolak cookie analitik non-esensial secara bawaan.') ?></p>

        <h2><?= Yii::t('app', 'Masukan atas rancangan peraturan') ?></h2>
        <p><?= Yii::t('app', 'Saat Anda mengirim masukan atas rancangan peraturan, kami menyimpan nama, e-mail bila diisi, dan isi masukan agar tim pembentukan peraturan dapat membaca dan menanggapinya. Data ini tidak ditampilkan di portal. Alamat IP tidak disimpan; kode acak darinya dipakai satu jam untuk membatasi jumlah kiriman.') ?></p>

        <h2><?= Yii::t('app', 'Terjemahan mesin') ?></h2>
        <p><?= Yii::t('app', 'Judul, metadata, berita, dan halaman profil dalam bahasa Inggris dan Mandarin diterjemahkan oleh mesin penerjemah yang berjalan di server portal ini sendiri, sehingga tidak ada teks yang dikirim ke layanan penerjemahan pihak lain.') ?></p>

        <h2><?= Yii::t('app', 'Hak Anda dan penarikan persetujuan') ?></h2>
        <p><?= Yii::t('app', 'Anda berhak mengakses, memperbaiki, atau meminta penghapusan data pribadi yang Anda kirimkan melalui formulir layanan, serta menarik persetujuan cookie kapan saja tanpa memengaruhi akses Anda terhadap dokumen hukum publik.') ?></p>
        <?php if ($email || $address): ?>
            <p>
                <?= Yii::t('app', 'Kontak pengelola privasi:') ?>
                <?= $email ? Html::mailto(Html::encode($email), $email) : '' ?>
                <?= $email && $address ? ' · ' : '' ?>
                <?= Html::encode($address) ?>
            </p>
        <?php endif; ?>

        <div class="actions">
            <button type="button" class="btn btn--primary" data-consent-manage><?= Yii::t('app', 'Pengaturan Cookie') ?></button>
            <?= Html::a(Yii::t('app', 'Hubungi Kami'), ['/site/kontak'], ['class' => 'btn']) ?>
        </div>
    </article>
</div>
