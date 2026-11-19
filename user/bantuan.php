<?php
$page_title = 'Bantuan';
require_once '../includes/auth.php';
requireLogin();
include '../includes/header.php';

$faqs = [
    [
        'q' => 'Bagaimana cara pesan layanan?',
        'a' => 'Klik menu <strong>Pesan</strong> di menu samping, pilih layanan yang diinginkan, tentukan jumlah sepatu dan tanggal antar, lalu klik <em>Buat Pesanan</em>. Pesanan Anda akan langsung tercatat dan tim kami segera memprosesnya.',
    ],
    [
        'q' => 'Apakah harga muncul di nota?',
        'a' => 'Ya, total harga dihitung otomatis berdasarkan layanan dan jumlah sepatu. Rincian harga bisa dilihat di halaman <strong>Riwayat</strong> setelah pesanan dibuat.',
    ],
    [
        'q' => 'Bagaimana melihat riwayat transaksi?',
        'a' => 'Buka menu <strong>Riwayat</strong> di menu samping. Semua pesanan — dari yang sedang diproses hingga yang sudah selesai — ditampilkan lengkap beserta status terkini.',
    ],
    [
        'q' => 'Apakah bisa bayar di tempat?',
        'a' => 'Tersedia pilihan <em>COD (Cash on Delivery)</em> saat membuat pesanan. Pembayaran dilakukan saat sepatu diantar atau diambil. Kami juga menerima pembayaran QRIS.',
    ],
    [
        'q' => 'Berapa lama proses pencucian sepatu?',
        'a' => 'Estimasi tergantung layanan: Regular Cleaning 2 hari, Deep Clean 3 hari, Premium Clean 4 hari, Repaint 7 hari. Estimasi tampil otomatis saat memilih layanan di halaman Pesan.',
    ],
    [
        'q' => 'Bagaimana cara membatalkan pesanan?',
        'a' => 'Pesanan berstatus <em>Menunggu</em> dapat Anda batalkan sendiri: buka <strong>Riwayat</strong> atau <strong>Dashboard</strong>, klik tombol <strong>Batalkan</strong> pada pesanan tersebut, lalu tuliskan alasan pembatalan. Jika pesanan sudah <em>Diproses</em>, pembatalan tidak bisa dilakukan sendiri; hubungi admin via tombol <strong>Chat WhatsApp</strong> di halaman ini.',
    ],
];

$error   = '';
$success = '';
if (isset($_SESSION['bantuan_error']))   { $error   = $_SESSION['bantuan_error'];   unset($_SESSION['bantuan_error']); }
if (isset($_SESSION['bantuan_success'])) { $success = $_SESSION['bantuan_success']; unset($_SESSION['bantuan_success']); }

// Isian dipertahankan jika validasi gagal
$val_pesan = '';
if (isset($_SESSION['bantuan_old'])) {
    $val_pesan = (string)$_SESSION['bantuan_old'];
    unset($_SESSION['bantuan_old']);
}
?>

<div class="dash-header">
    <div>
        <h1>Bantuan</h1>
        <p class="text-muted">Pusat bantuan untuk pengguna Smart Clean</p>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="bantuan-layout">

    <!-- KOLOM KIRI: FAQ -->
    <div class="bantuan-faq-col">
        <?php foreach ($faqs as $i => $item): ?>
        <div class="b-faq-item" id="bfaq-<?= (int)$i ?>">
            <button type="button" class="b-faq-btn" onclick="bToggle(<?= (int)$i ?>)" aria-expanded="false">
                <span class="b-faq-question"><?= htmlspecialchars($item['q']) ?></span>
                <span class="b-faq-icon" aria-hidden="true">＋</span>
            </button>
            <div class="b-faq-body" id="bfaq-body-<?= (int)$i ?>">
                <p><?= $item['a'] ?></p>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Card: Kirim Pesan ke Admin -->
        <div class="card" style="margin-top:1.5rem;">
            <div class="card-header"><span>Kirim Pesan ke Admin</span></div>
            <div class="card-body">
                <form method="POST" action="/smartclean/proses/bantuan_proses.php" id="formBantuan">
                    <?= csrfInput() ?>
                    <div class="form-group">
                        <label class="form-label" for="bantuanPesan">Pesan Anda</label>
                        <textarea name="pesan" id="bantuanPesan" class="form-control"
                                  rows="4" required minlength="10" maxlength="500"
                                  placeholder="Tuliskan pertanyaan atau kendala yang Anda alami..."><?= htmlspecialchars($val_pesan) ?></textarea>
                        <p class="form-hint" id="bantuanCounter">
                            <span id="bantuanLen">0</span>/500 karakter (minimal 10)
                        </p>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Kirim Pesan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- KOLOM KANAN: Hubungi Admin -->
    <div class="bantuan-side-col">
        <div class="b-side-card">
            <div class="b-side-head">Hubungi Admin</div>
            <div class="b-side-body">
                <p>Butuh bantuan lebih lanjut? Hubungi admin melalui WhatsApp — kami siap membantu setiap hari.</p>

                <a href="https://wa.me/6288805423424?text=Halo%20Shinning%20Clean%2C%20saya%20butuh%20bantuan."
                   target="_blank" rel="noopener noreferrer"
                   class="b-btn-wa">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                             viewBox="0 0 24 24" fill="#ffffff">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    Chat WhatsApp
                </a>

                <a href="/smartclean/user/dashboard.php" class="b-btn-outline">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>

</div>

<script>
function bToggle(i) {
    var btn  = document.querySelector('#bfaq-' + i + ' .b-faq-btn');
    var body = document.getElementById('bfaq-body-' + i);
    var open = btn.getAttribute('aria-expanded') === 'true';

    // Tutup semua
    document.querySelectorAll('.b-faq-btn').forEach(function(b) {
        b.setAttribute('aria-expanded', 'false');
    });
    document.querySelectorAll('.b-faq-body').forEach(function(b) {
        b.style.maxHeight = null;
    });

    // Buka yang diklik (jika sebelumnya tertutup). Ikon + diputar oleh CSS.
    if (!open) {
        btn.setAttribute('aria-expanded', 'true');
        body.style.maxHeight = body.scrollHeight + 'px';
    }
}
// Buka item pertama otomatis
document.addEventListener('DOMContentLoaded', function () { bToggle(0); });

// Counter karakter untuk textarea pesan bantuan
(function () {
    var ta  = document.getElementById('bantuanPesan');
    var len = document.getElementById('bantuanLen');
    if (!ta || !len) return;
    function update() { len.textContent = ta.value.length; }
    ta.addEventListener('input', update);
    update(); // init saat halaman dimuat (nilai dipertahankan)
})();
</script>

<?php include '../includes/footer.php'; ?>
