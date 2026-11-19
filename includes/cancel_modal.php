<?php
// Modal "Batalkan pesanan" — dipakai bersama oleh user/history.php dan user/dashboard.php.
// Dibuka lewat tombol [data-cancel-order="ID"]; logikanya ada di assets/js/main.js.
require_once __DIR__ . '/auth.php'; // csrfInput()
?>
<div class="modal" id="cancelModal" role="dialog" aria-modal="true" aria-labelledby="cancelModalTitle">
    <div class="modal-box">
        <button type="button" class="modal-close" data-cancel-close aria-label="Tutup">✕</button>
        <h2 id="cancelModalTitle">Batalkan pesanan #<span id="cancelModalId"></span></h2>

        <form method="POST" action="/smartclean/proses/cancel_order_proses.php" id="cancelForm">
            <?= csrfInput() ?>
            <input type="hidden" name="order_id" id="cancelOrderId" value="">

            <div class="form-group">
                <label class="form-label" for="cancelReason">Alasan pembatalan</label>
                <textarea class="form-control" name="cancel_reason" id="cancelReason" rows="4"
                          minlength="5" maxlength="300" required
                          placeholder="Tuliskan alasan Anda membatalkan pesanan ini"></textarea>
                <span class="char-count"><span id="cancelCount">0</span>/300 karakter (minimal 5)</span>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-cancel-close>Kembali</button>
                <button type="submit" class="btn btn-primary" id="cancelSubmit">Ya, batalkan</button>
            </div>
        </form>
    </div>
</div>
