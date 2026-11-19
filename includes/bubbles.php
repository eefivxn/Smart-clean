<?php
// Lapisan gelembung busa sabun (dekoratif). Hanya presentasi.
// Pemakaian: set $bubble_count (opsional; default 22, batas 1–40), lalu include file ini.
$bb_n = isset($bubble_count) ? max(1, min(40, (int)$bubble_count)) : 22;

// Seed tetap -> tata letak gelembung selalu sama di setiap muat ulang
mt_srand(20260101);
$bb_rand = function ($min, $max) {
    return $min + (mt_rand() / mt_getrandmax()) * ($max - $min);
};
?>
<div class="bubbles" aria-hidden="true">
<?php for ($bb_i = 0; $bb_i < $bb_n; $bb_i++):
    $bb_size  = (int)round(14 + pow($bb_rand(0, 1), 1.8) * 106);   // 14–120px, lebih banyak yang kecil
    $bb_x     = round($bb_rand(1, 94), 1);                          // posisi horizontal (%)
    $bb_dur   = round($bb_rand(9, 18), 1);                          // detik
    $bb_delay = round(-$bb_rand(0, 1) * $bb_dur, 1);                // negatif: layar sudah terisi saat dimuat
    $bb_drift = (int)round($bb_rand(10, 40)) * (mt_rand(0, 1) ? 1 : -1); // ayunan horizontal (px)
    $bb_y     = (int)round($bb_rand(0, 92));                        // posisi vertikal (%) hanya untuk reduced-motion
?>
    <span class="bubble" style="--size:<?= $bb_size ?>px;--x:<?= $bb_x ?>%;--dur:<?= $bb_dur ?>s;--delay:<?= $bb_delay ?>s;--drift:<?= $bb_drift ?>px;--y:<?= $bb_y ?>%"></span>
<?php endfor; ?>
</div>
<?php mt_srand(); // kembalikan seed acak agar kode lain tidak ikut terkunci ?>
