<?php
// Pengaturan koneksi. Bawaan Laragon: MySQL di 127.0.0.1, user root, tanpa password.
return [
    'driver'  => getenv('SED_DRIVER') ?: 'mysql',      // 'mysql' (Laragon) atau 'sqlite' (hanya untuk uji)
    'host'    => '127.0.0.1',
    'port'    => 3306,
    'dbname'  => 'sed_awp',
    'user'    => 'root',
    'pass'    => '',
    'sqlite'  => getenv('SED_SQLITE') ?: __DIR__ . '/sed_awp.sqlite',
    'timezone'=> 'Asia/Makassar',
];
