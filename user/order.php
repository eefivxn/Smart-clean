<?php
$page_title = 'Buat Pesanan';
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';
include '../includes/header.php';

$services = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name ASC");
$services_list = [];
while ($s = $services->fetch_assoc()) $services_list[] = $s;

$selected_id = intval($_GET['service_id'] ?? 0);

$error = '';
if (isset($_SESSION['order_error'])) { $error = $_SESSION['order_error']; unset($_SESSION['order_error']); }
?>

<div class="dash-header">
    <div>
        <h1>Buat Pesanan</h1>
        <p class="text-muted">Isi formulir di bawah untuk membuat pesanan baru</p>
    </div>
</div>

<div class="form-narrow">

    <?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><span>Detail Pesanan</span></div>
        <div class="card-body">
            <form method="POST" action="/smartclean/proses/order_proses.php">
                <?= csrfInput() ?>

                <div class="form-group">
                    <label class="form-label" for="serviceSelect">Layanan</label>
                    <select name="service_id" class="form-control" id="serviceSelect"
                            required onchange="updatePrice()">
                        <option value="">-- Pilih Layanan --</option>
                        <?php foreach ($services_list as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"
                            data-price="<?= htmlspecialchars((string)$s['price']) ?>"
                            data-duration="<?= (int)$s['duration_days'] ?>"
                            <?= $selected_id === (int)$s['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['name']) ?> — Rp <?= number_format($s['price'], 0, ',', '.') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="quantityInput">Jumlah Sepatu (pasang)</label>
                    <input type="number" name="quantity" class="form-control" id="quantityInput"
                           min="1" max="20" value="1" required onchange="updatePrice()">
                </div>

                <div class="form-group">
                    <label class="form-label" for="orderDate">Tanggal Antar</label>
                    <input type="date" name="order_date" class="form-control" id="orderDate"
                           min="<?= date('Y-m-d') ?>"
                           value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="orderNotes">Catatan (opsional)</label>
                    <textarea name="notes" class="form-control" id="orderNotes"
                        placeholder="Contoh: Sepatu putih, ada noda tinta di bagian kiri..."
                        maxlength="500"></textarea>
                </div>

                <div class="form-group">
                    <span class="form-label">Metode Pembayaran</span>

                    <div class="pay-card-group">

                        <label class="pay-card" for="pm-qris">
                            <input type="radio" name="payment_method" value="qris" id="pm-qris" required>
                            <div class="pay-card-logo">
                                <img src="/smartclean/assets/img/qrisLogo.png" alt="Logo QRIS" onerror="this.style.display='none'; this.nextElementSibling.hidden=false;">
                                <span class="pay-card-logo-fallback" hidden>QRIS</span>
                            </div>
                            <div class="pay-card-info">
                                <span class="pay-card-name">QRIS</span>
                                <span class="pay-card-desc">Bayar otomatis via e-Wallet / m-Banking</span>
                            </div>
                            <div class="pay-card-radio">
                                <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </div>
                        </label>

                        <label class="pay-card" for="pm-cod">
                            <input type="radio" name="payment_method" value="cod" id="pm-cod">
                            <div class="pay-card-logo">
                                <img src="/smartclean/assets/img/codLogo.png" alt="Logo COD" onerror="this.style.display='none'; this.nextElementSibling.hidden=false;">
                                <span class="pay-card-logo-fallback" hidden>COD</span>
                            </div>
                            <div class="pay-card-info">
                                <span class="pay-card-name">COD (Cash on Delivery)</span>
                                <span class="pay-card-desc">Bayar tunai langsung saat laundry diantar</span>
                            </div>
                            <div class="pay-card-radio">
                                <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </div>
                        </label>

                    </div>
                </div>

                <div id="qrisOverlay" style="display:none;">
                    <div class="qris-modal-box">
                        <button type="button" class="qris-x-close" onclick="closeQrisModal()" title="Tutup" aria-label="Tutup">✕</button>

                        <div class="qris-m-title">E-Wallet / QRIS Pembayaran</div>

                        <p class="qris-m-instruct">
                            Silakan pindai/scan kode QRIS di bawah melalui m-Banking atau aplikasi e-Wallet Anda. Pembayaran Anda akan divalidasi secara manual oleh Admin setelah formulir dikirim.
                        </p>

                        <div class="qris-m-img-frame">
                            <img src="/smartclean/assets/img/qris.png" alt="QRIS SmartClean" onerror="this.style.display='none'; document.getElementById('qrisBoxError').style.display='block';">
                            <div id="qrisBoxError" class="qris-m-error" style="display:none;">
                                Gambar barcode tidak ditemukan.<br>Simpan file QRIS Anda di folder:<br><code>assets/img/qris.png</code>
                            </div>
                        </div>

                        <div class="qris-m-reminder-box">
                            <strong>Langkah Selanjutnya:</strong><br>
                            Setelah selesai melakukan scan, klik tombol <strong>"✓ Sudah Scan"</strong> untuk menutup pop-up ini, kemudian klik tombol utama <strong>"Buat Pesanan Sekarang"</strong> di bagian bawah form untuk mengirim pesanan Anda ke Admin.
                        </div>

                        <div class="qris-m-actions">
                            <button type="button" class="btn-qris-cancel" onclick="closeQrisModal()">✕ Kembali</button>
                            <button type="button" class="btn-qris-success" onclick="closeQrisModal()">✓ Sudah Scan</button>
                        </div>
                    </div>
                </div>

                <div id="pricePreview" class="price-preview">
                    <div class="price-preview__row">
                        <span>Harga per Unit:</span>
                        <strong id="pricePerUnit">Rp 0</strong>
                    </div>
                    <div class="price-preview__row">
                        <span>Jumlah:</span>
                        <strong id="previewQty">1 pasang</strong>
                    </div>
                    <div class="price-preview__total">
                        <span>Total Pembayaran:</span>
                        <span id="totalPrice" class="price-preview__total-num">Rp 0</span>
                    </div>
                    <div id="estimasiText" class="price-preview__est"></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">Buat Pesanan Sekarang</button>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
function formatRupiah(n) {
    return 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
function updatePrice() {
    const sel     = document.getElementById('serviceSelect');
    const qty     = parseInt(document.getElementById('quantityInput').value) || 1;
    const opt     = sel.options[sel.selectedIndex];
    const preview = document.getElementById('pricePreview');
    if (sel.value && opt.dataset.price) {
        const price = parseFloat(opt.dataset.price);
        document.getElementById('pricePerUnit').textContent = formatRupiah(price);
        document.getElementById('previewQty').textContent   = qty + ' pasang';
        document.getElementById('totalPrice').textContent   = formatRupiah(price * qty);
        document.getElementById('estimasiText').textContent = 'Estimasi selesai: ' + opt.dataset.duration + ' hari';
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}
window.addEventListener('load', function() { updatePrice(); });

/* Trigger Pembayaran */
document.querySelectorAll('input[name="payment_method"]').forEach(function(r) {
    r.addEventListener('change', function() {
        if (this.value === 'qris') openQrisModal();
    });
});

function openQrisModal() {
    document.getElementById('qrisOverlay').style.setProperty('display', 'flex', 'important');
    document.body.style.overflow = 'hidden';
}
function closeQrisModal() {
    document.getElementById('qrisOverlay').style.setProperty('display', 'none', 'important');
    document.body.style.overflow = '';
}
document.getElementById('qrisOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeQrisModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeQrisModal();
});
</script>

<?php include '../includes/footer.php'; ?>
