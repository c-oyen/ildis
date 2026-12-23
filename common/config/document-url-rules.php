<?php

use common\urlRules\DocumentViewUrlRule;

/**
 * Shared pretty URL rules for public document routes, also used to build public links from the admin and console.
 *
 * Canonical:  /dokumen/123-judul-slug
 * Also valid: /dokumen/view/123, /dokumen/view?id=123
 */
return [
    ['class' => DocumentViewUrlRule::class],
    'dokumen/view/<id:\d+>' => 'dokumen/view',
    'partisipasi-publik' => 'dokumen/partisipasi',
    'dokumen/<id:\d+>/terjemahan/<bahasa:(en|zh-CN)>' => 'dokumen/terjemahan',
    'dokumen/<id:\d+>/terjemahan/<bahasa:(en|zh-CN)>.pdf' => 'dokumen/terjemahan-pdf',
    'infografis' => 'infografis/index',
    'infografis/<id:\d+>' => 'infografis/view',
    'dokumen-pembentukan-puu/<slug:[\w-]+>' => 'dokumen/legislation-formation',
    'dokumen-pembentukan-puu' => 'dokumen/legislation-formation',
    // Also built from the admin (laporan kinerja)
    'statistik' => 'statistik/index',
    'survey-kepuasan' => 'site/survey',
];
