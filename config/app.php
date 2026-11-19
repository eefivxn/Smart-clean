<?php
// Pengaturan aplikasi.
// URL dasar aplikasi (tanpa garis miring di akhir). Dipakai untuk membuat link reset.
define('APP_URL', 'http://localhost/smartclean');

// MODE LOKAL: true  = link reset ditampilkan di layar (XAMPP tidak punya server email).
//             false = link dikirim lewat email (butuh SMTP / mail() yang berfungsi).
// WAJIB false saat aplikasi dipasang di hosting sungguhan.
define('RESET_DEV_MODE', true);

// Masa berlaku link reset (menit)
define('RESET_EXPIRE_MINUTES', 30);

// Alamat pengirim email
define('MAIL_FROM', 'no-reply@shinningclean.com');
