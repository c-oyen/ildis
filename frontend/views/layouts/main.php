<?php

use backend\models\FrontendConfig;
use common\components\GambarKecil;
use common\components\LazyImage;
use common\components\SecurityHeaders;
use frontend\assets\AppAsset;
use common\components\Agency;
use frontend\components\Language;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */
/* @var $content string */

AppAsset::register($this);

$brandTitle = Agency::portalName();

$siteName = Yii::t('app', 'Jaringan Dokumentasi dan Informasi Hukum');
$description = Yii::t('app', 'Peraturan, monografi, artikel, dan putusan hukum daerah.');
if (empty($this->metaTags['description'])) {
    $this->registerMetaTag(['name' => 'description', 'content' => $description], 'description');
}

// Documents and news exist in one language: they set their own canonical address and have no translations.
// An error page has no address at all. Indonesian is the address without ?lang.
$isError = Yii::$app->errorHandler->exception !== null;
$translated = !$isError && !isset($this->params['canonical']);
$address = static fn (?string $code) => Url::current(['lang' => $code === 'id' ? null : $code], true);
$activeLang = Yii::$app->request->get('lang');
$canonical = $this->params['canonical'] ?? $address(is_string($activeLang) && isset(Language::ALL[$activeLang]) ? $activeLang : null);

$locales = ['id' => 'id_ID', 'en' => 'en_US', 'zh-CN' => 'zh_CN'];
if (empty($this->metaTags['og:site_name'])) {
    $this->registerMetaTag(['property' => 'og:site_name', 'content' => $brandTitle], 'og:site_name');
}
if (empty($this->metaTags['og:locale'])) {
    $this->registerMetaTag(['property' => 'og:locale', 'content' => $locales[Yii::$app->language] ?? 'id_ID'], 'og:locale');
}
if (empty($this->metaTags['og:title'])) {
    $this->registerMetaTag(['property' => 'og:title', 'content' => $this->title ?: $brandTitle], 'og:title');
}
if (empty($this->metaTags['og:description'])) {
    $this->registerMetaTag(['property' => 'og:description', 'content' => $description], 'og:description');
}
if (empty($this->metaTags['og:type'])) {
    $this->registerMetaTag(['property' => 'og:type', 'content' => 'website'], 'og:type');
}
if (!$isError && empty($this->metaTags['og:url'])) {
    $this->registerMetaTag(['property' => 'og:url', 'content' => $canonical], 'og:url');
}
if (empty($this->metaTags['og:image'])) {
    $shareImage = Agency::icon('share.jpg', true);
    $this->registerMetaTag(['property' => 'og:image', 'content' => $shareImage], 'og:image');
    $this->registerMetaTag(['property' => 'og:image:width', 'content' => '1200'], 'og:image:width');
    $this->registerMetaTag(['property' => 'og:image:height', 'content' => '630'], 'og:image:height');
    $this->registerMetaTag(['property' => 'og:image:alt', 'content' => $brandTitle], 'og:image:alt');
}
// Title, description and image come from the og: tags
$this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary_large_image'], 'twitter:card');

$logo = FrontendConfig::value(FrontendConfig::LOGO);
$alertIcons = ['success' => 'bi-check-circle', 'error' => 'bi-exclamation-triangle', 'warning' => 'bi-exclamation-triangle'];
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fafbfd">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?> - <?= Html::encode($brandTitle) ?></title>
    <?php if (!$isError): ?>
        <link rel="canonical" href="<?= Html::encode($canonical) ?>">
    <?php endif; ?>
    <?php if ($translated): ?>
        <?php foreach (array_keys(Language::ALL) as $code): ?>
            <link rel="alternate" hreflang="<?= Html::encode($code) ?>" href="<?= Html::encode($address($code)) ?>">
        <?php endforeach; ?>
        <link rel="alternate" hreflang="x-default" href="<?= Html::encode($address(null)) ?>">
    <?php endif; ?>
    <link rel="icon" href="<?= Agency::icon('icon-32.png') ?>" sizes="32x32" type="image/png">
    <link rel="icon" href="<?= Agency::icon('icon-48.png') ?>" sizes="48x48" type="image/png">
    <link rel="icon" href="<?= Agency::icon('icon-192.png') ?>" sizes="192x192" type="image/png">
    <link rel="apple-touch-icon" href="<?= Agency::icon('apple-touch-icon.png') ?>">
    <link rel="alternate" type="application/atom+xml" title="<?= Yii::t('app', 'Peraturan terbaru') ?>" href="<?= Url::to(['/dokumen/atom']) ?>">
    <link rel="manifest" href="<?= Url::to(['/site/manifest']) ?>">
    <meta name="jdih-sw" content="<?= Url::to(['/site/service-worker']) ?>">
    <link rel="preload" href="<?= Url::to('@web/frontend/assets/fonts/inter-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= Url::to('@web/frontend/assets/fonts/bonum-latin-400.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <?php // Display settings the visitor switched on, before the first paint. "js" lets CSS hide what only works with JavaScript; it goes
    // away when site.js could not run to its end (old browser, broken connection), so the menus open without it. "hemat" (data saver,
    // little memory, few cores) leaves out blur and WebGL ?>
    <script nonce="<?= SecurityHeaders::nonce() ?>">(function (c) { c.add('js'); try { c.add.apply(c, JSON.parse(localStorage.getItem('jdih-a11y') || '[]')); } catch (e) {} var t; try { t = localStorage.getItem('jdih-tema'); } catch (e) {} if (t === 'gelap' || (t !== 'terang' && matchMedia('(prefers-color-scheme: dark)').matches)) { c.add('dark'); } var n = navigator; if ((n.connection && n.connection.saveData) || n.deviceMemory <= 2 || n.hardwareConcurrency <= 2) { c.add('hemat'); } document.addEventListener('DOMContentLoaded', function () { if (!window.jdihSiap) { c.remove('js'); } }); })(document.documentElement.classList);</script>
    <?php $this->head() ?>
    <?= $this->render('_google_analytics') ?>
</head>
<body>
<?php $this->beginBody() ?>
<a class="skip-link" href="#main-content"><?= Yii::t('app', 'Langsung ke isi') ?></a>

<header class="site-header">
    <div class="container site-header__row">
        <a class="brand" href="<?= Url::to(['/site/index']) ?>">
            <?php if ($logo): ?>
                <?= LazyImage::img(GambarKecil::url($logo, 96), ['alt' => ''], false) ?>
            <?php endif; ?>
            <span class="brand__nama"><b>JDIH</b> <small><?= Html::encode(trim(substr($brandTitle, 4))) ?></small></span>
            <span class="visually-hidden"><?= Yii::t('app', 'Beranda') ?></span>
        </a>
        <?= $this->render('menu') ?>
        <?= $this->render('_tools') ?>
    </div>
</header>

<main id="main-content" tabindex="-1">
    <?php // Forms come back to #pesan: the browser scrolls to the message and puts the focus there.
    // Avoid opening a PHP session on anonymous GET pages when no session cookie exists yet. ?>
    <?php $flashes = (Yii::$app->session->getIsActive() || isset($_COOKIE[Yii::$app->session->getName()])) ? Yii::$app->session->getAllFlashes() : []; ?>
    <?php if ($flashes): ?><div id="pesan" tabindex="-1"><?php endif; ?>
    <?php foreach ($flashes as $type => $messages): ?>
        <?php foreach ((array) $messages as $message): ?>
            <div class="container alert-wrap">
                <p class="alert alert--<?= Html::encode($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
                    <i class="bi <?= $alertIcons[$type] ?? 'bi-info-circle' ?>" aria-hidden="true"></i>
                    <?= Html::encode($message) ?>
                </p>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
    <?php if ($flashes): ?></div><?php endif; ?>
    <?= $content ?>
</main>

<?= $this->render('footer') ?>
<?= $this->render('_cari') ?>
<?= $this->render('_consent') ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
