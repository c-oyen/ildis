<?php

use backend\models\FrontendConfig;
use yii\helpers\Html;

/* @var $this yii\web\View */

$this->title = Yii::t('app', 'Aksesibilitas');
$lead = Yii::t('app', 'Komitmen kami agar setiap orang, termasuk penyandang disabilitas, dapat menemukan dan memahami informasi hukum di portal ini.');

$email = FrontendConfig::text(FrontendConfig::EMAIL);
$phone = FrontendConfig::text(FrontendConfig::TELEPON);
// Change when the page and the features are checked again
$reviewed = '2026-12-30';

$features = [
    ['bi-universal-access', Yii::t('app', 'Menu aksesibilitas'), Yii::t('app', 'Tombol bergambar orang di kanan atas setiap halaman: perbesar teks, kontras tinggi, mode abu-abu, sorot tautan, huruf mudah dibaca (jarak huruf dan baris lebih lebar, membantu pembaca disleksia), sorot fokus keyboard, hentikan animasi, kursor besar, dan atur ulang. Pilihan Anda disimpan di browser ini.')],
    ['bi-file-earmark-text', Yii::t('app', 'Berkas Braille siap unduh (.brf dan PDF Braille)'), Yii::t('app', 'Semua dokumen hukum terbit (Peraturan, Dokumen Pembentukan PUU, Monografi, Artikel, Putusan), Berita, Infografis, Statistik, dan halaman Profil JDIH menyediakan berkas Braille (.brf) berstandar Pedoman Braille Indonesia untuk layar dan pencetak Braille, serta PDF Braille bila tersedia.')],
    ['bi-volume-up', Yii::t('app', 'Peraturan dengan suara'), Yii::t('app', 'Tombol "Dengarkan" di halaman setiap dokumen membacakan judul dan rinciannya, dan "Bacakan halaman" di menu aksesibilitas membacakan isi halaman mana pun. Suara berasal dari perangkat Anda; bahasa Indonesia dipakai bila tersedia.')],
    ['bi-person-video3', Yii::t('app', 'Pembaca layar'), Yii::t('app', 'Halaman disusun dengan judul berurutan, landmark, label pada setiap kolom formulir, nama pada setiap tombol ikon, keterangan tabel, dan penanda bahasa, sehingga dapat dibaca pembaca layar seperti NVDA, JAWS, TalkBack, atau VoiceOver.')],
    ['bi-keyboard', Yii::t('app', 'Navigasi dengan keyboard'), Yii::t('app', 'Semua menu dan tombol dapat dipakai dengan Tab, Enter, dan Spasi. Tautan "Langsung ke isi" melewati menu, fokus selalu terlihat, dan Esc menutup menu yang terbuka.')],
    ['bi-zoom-in', Yii::t('app', 'Teks dan tampilan yang dapat diubah'), Yii::t('app', 'Halaman dapat diperbesar hingga 400% dan tetap terbaca dari layar 320 piksel tanpa menggeser ke samping. Warna teks memenuhi rasio kontras minimal 4,5:1.') . ' ' . Yii::t('app', 'Tersedia tema terang dan gelap.') . ' ' . Yii::t('app', 'Kontras tinggi mengikuti tema: hitam di atas putih, atau putih di atas hitam.')],
    ['bi-sliders', Yii::t('app', 'Mengikuti pengaturan perangkat'), Yii::t('app', 'Bila perangkat Anda meminta mengurangi gerakan atau transparansi, portal mematuhinya.')],
    ['bi-phone', Yii::t('app', 'Aplikasi di ponsel'), Yii::t('app', 'Portal dapat dipasang di layar utama ponsel atau komputer (Progressive Web App) dan menampilkan halaman pemberitahuan saat koneksi terputus.')],
    ['bi-translate', Yii::t('app', 'Tiga bahasa antarmuka'), Yii::t('app', 'Menu dan petunjuk tersedia dalam bahasa Indonesia, Inggris, dan Mandarin.')],
];
$limits = [
    Yii::t('app', 'Sebagian berkas PDF lama adalah hasil pindaian tanpa lapisan teks, sehingga belum dapat dibaca pembaca layar. Kami dapat menyiapkan versi teksnya atas permintaan.'),
    Yii::t('app', 'Video bahasa isyarat (BISINDO atau SIBI) belum tersedia.'),
    Yii::t('app', 'Sebagian berkas Braille (.brf) otomatis berasal dari pembacaan pindaian (OCR) atau ringkasan metadata (untuk PDF di atas 300 halaman/tidak terbaca) sehingga dapat mengandung kekeliruan ketik; teks resmi tetap salinan PDF, dan Anda dapat meminta salinan terverifikasi melalui kontak kami.'),
    Yii::t('app', 'Kualitas suara pada fitur bacakan bergantung pada suara yang terpasang di perangkat Anda.'),
    Yii::t('app', 'Pratinjau PDF di dalam halaman tidak tampil di sebagian ponsel; gunakan tombol unduh.'),
    Yii::t('app', 'Teks resmi dokumen hukum tersedia dalam bahasa Indonesia.'),
];
?>
<?php $this->beginContent('@frontend/views/site/_tentang.php', ['lead' => $lead]) ?>

    <article class="card prose">
        <h2><?= Yii::t('app', 'Standar yang kami tuju') ?></h2>
        <p><?= Yii::t('app', 'Portal ini dirancang mengikuti Pedoman Aksesibilitas Konten Web (WCAG) 2.2 tingkat AA dari W3C, sejalan dengan Undang-Undang Nomor 8 Tahun 2016 tentang Penyandang Disabilitas.') ?></p>
        <p><?= Yii::t('app', 'Status: sebagian memenuhi. Kami memeriksa sendiri setiap perubahan, tetapi portal belum diaudit oleh pihak luar, dan sebagian dokumen lama belum memenuhi standar ini (lihat keterbatasan di bawah).') ?></p>

        <h2><?= Yii::t('app', 'Fitur yang tersedia') ?></h2>
        <ul class="feature-list">
            <?php foreach ($features as [$icon, $name, $text]): ?>
                <li>
                    <span class="icon-box"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                    <div><h3><?= $name ?></h3><p><?= Html::encode($text) ?></p></div>
                </li>
            <?php endforeach; ?>
        </ul>

        <h2><?= Yii::t('app', 'Keterbatasan yang kami ketahui') ?></h2>
        <ul>
            <?php foreach ($limits as $text): ?>
                <li><?= Html::encode($text) ?></li>
            <?php endforeach; ?>
        </ul>

        <h2><?= Yii::t('app', 'Minta dokumen dalam format lain') ?></h2>
        <p><?= Yii::t('app', 'Bila Anda tidak dapat membaca sebuah dokumen, kami akan berupaya menyiapkannya dalam format yang Anda butuhkan, misalnya teks yang dapat dibaca pembaca layar, cetakan huruf besar, rekaman suara, atau braille (bekerja sama dengan pihak yang memiliki fasilitas cetak braille). Sebutkan judul dokumen dan format yang Anda perlukan.') ?></p>
        <?php if ($email || $phone): ?>
            <dl class="facts facts--single">
                <?php if ($email): ?>
                    <div><dt><?= Yii::t('app', 'Email') ?></dt><dd><?= filter_var($email, FILTER_VALIDATE_EMAIL) ? Html::mailto(Html::encode($email), $email . '?subject=' . rawurlencode(Yii::t('app', 'Permintaan dokumen dalam format lain'))) : Html::encode($email) ?></dd></div>
                <?php endif; ?>
                <?php if ($phone): ?>
                    <div><dt><?= Yii::t('app', 'Telepon') ?></dt><dd><?= Html::encode($phone) ?></dd></div>
                <?php endif; ?>
            </dl>
        <?php endif; ?>
        <p><?= Yii::t('app', 'Hambatan lain saat memakai portal ini juga dapat Anda laporkan melalui kontak yang sama.') ?></p>
        <div class="actions">
            <?= Html::a('<i class="bi bi-envelope" aria-hidden="true"></i> ' . Yii::t('app', 'Hubungi Kami'), ['/site/kontak'], ['class' => 'btn btn--primary']) ?>
        </div>

        <p class="muted"><?= Yii::t('app', 'Terakhir ditinjau: {date}', ['date' => Yii::$app->formatter->asDate($reviewed, 'long')]) ?></p>
    </article>
<?php $this->endContent() ?>
