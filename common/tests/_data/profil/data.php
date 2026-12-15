<?php

use backend\models\FrontendConfig as C;

// Example of a profile folder, as kept by a deployment outside this repository
return [
    'text' => [
        C::NAMA => 'JDIH Kabupaten Contoh',
        C::TELEPON => '(0711) 123456',
        C::ALAMAT => 'Jl. Contoh No. 1',
    ],
    'html' => [C::VISI => 'visi.html'],
    'social' => ['Instagram' => 'https://www.instagram.com/jdihcontoh'],
];
