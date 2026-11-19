// =============================================
//   Smart Clean — Skrip umum
//   Toggle sidebar mobile (body.sidebar-open).
//   Aman dipanggil di halaman tanpa sidebar (login, register, landing).
// =============================================
(function () {
    'use strict';

    var hamburger = document.getElementById('sc-hamburger');
    var overlay   = document.getElementById('sc-sidebar-overlay');

    function isOpen() {
        return document.body.classList.contains('sidebar-open');
    }

    function setOpen(open) {
        document.body.classList.toggle('sidebar-open', open);
        if (hamburger) hamburger.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (hamburger) {
        hamburger.addEventListener('click', function () {
            setOpen(!isOpen());
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            setOpen(false);
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen()) setOpen(false);
    });
})();

// =============================================
//   Modal "Batalkan pesanan" (includes/cancel_modal.php)
//   Tombol pemicu: [data-cancel-order="ID"]. Aman jika modal tidak ada.
// =============================================
(function () {
    'use strict';

    var modal = document.getElementById('cancelModal');
    if (!modal) return;

    var idInput   = document.getElementById('cancelOrderId');
    var idLabel   = document.getElementById('cancelModalId');
    var reason    = document.getElementById('cancelReason');
    var counter   = document.getElementById('cancelCount');
    var form      = document.getElementById('cancelForm');
    var submitBtn = document.getElementById('cancelSubmit');
    var lastTrigger = null;
    var downOnBackdrop = false;

    function isOpen() {
        return modal.style.display === 'flex';
    }

    function updateCount() {
        counter.textContent = reason.value.length;
    }

    function openModal(orderId) {
        idInput.value = orderId;
        idLabel.textContent = orderId;
        reason.value = '';
        reason.setCustomValidity('');
        submitBtn.disabled = false;
        updateCount();
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        reason.focus();
    }

    function closeModal() {
        modal.style.display = 'none';
        document.body.style.overflow = '';
        if (lastTrigger && document.body.contains(lastTrigger)) lastTrigger.focus();
    }

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest ? e.target.closest('[data-cancel-order]') : null;
        if (trigger) {
            lastTrigger = trigger;
            openModal(trigger.getAttribute('data-cancel-order'));
            return;
        }
        if (!isOpen()) return;
        if (e.target.closest('[data-cancel-close]')) { closeModal(); return; }
        // Klik di luar kotak (latar gelap), hanya jika tekan & lepas keduanya di latar
        if (e.target === modal && downOnBackdrop) closeModal();
    });

    modal.addEventListener('mousedown', function (e) {
        downOnBackdrop = (e.target === modal);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen()) closeModal();
    });

    reason.addEventListener('input', function () {
        reason.setCustomValidity('');
        updateCount();
    });

    form.addEventListener('submit', function (e) {
        if (reason.value.trim().length < 5) {
            e.preventDefault();
            reason.setCustomValidity('Alasan minimal 5 karakter.');
            reason.reportValidity();
            return;
        }
        submitBtn.disabled = true; // cegah kirim ganda
    });

    // Tombol Back di browser (bfcache): pulihkan keadaan modal
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            submitBtn.disabled = false;
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    });
})();
