<?php
$base = (realpath(dirname($_SERVER['SCRIPT_FILENAME'])) === realpath(__DIR__ . '/..')) ? '' : '../';
?>
<?php if (empty($isLandingPage)): ?>
</div> <!-- .content -->
</div> <!-- .main -->
<?php endif; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<!-- Footer (Hidden) -->
<footer class="mm-footer" hidden style="display:none !important; background:#1B4D36; color:#E8FAEE; text-align:center; padding:26px 16px; line-height:1.9; border-top:1px solid #2D6A4F; font-family:'Inter', sans-serif; font-size:0.9rem;">
    &copy; <?php echo date("Y"); ?> <strong style="color:#FFFFFF;">MajamaMeet</strong><br>
    <strong style="color:#FFFFFF;">Founder:</strong> Shrikant Rajgor<br>
    Contact us :
    <a href="mailto:majamameet@gmail.com" style="color:#B8FF9E; text-decoration:none; font-weight:600;">
        <i class="fas fa-envelope"></i> majamameet@gmail.com
    </a>
    <br>
    <!-- Instagram -->
    <a href="https://instagram.com/majamaMeet_" target="_blank"
        style="color:#FF9EC4; text-decoration:none; margin-right:12px; font-weight:600;">
        <i class="fab fa-instagram"></i> @MajamaMeet_
    </a>

    <!-- WhatsApp -->
    <a href="https://wa.me/918849051678?text=Hello%20MajamaMeet%2C%20I%20have%20a%20query!" target="_blank"
        style="color:#B8FF9E; text-decoration:none; font-weight:600;">
        <i class="fab fa-whatsapp"></i> (+91) 8849051678
    </a><br>
    <?php echo date("d/m/Y, g:i A"); ?>
</footer>
<!-- Global Modern Toast & Confirm Modal -->
<div class="mm-toast-wrap" id="mmToastWrap" aria-live="polite"></div>

<div class="mm-confirm-backdrop" id="mmConfirmModal" role="dialog" aria-modal="true" aria-labelledby="mmConfirmTitle">
    <div class="mm-confirm-box">
        <div class="mm-confirm-head">
            <span class="mm-confirm-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <h4 id="mmConfirmTitle">Please Confirm</h4>
        </div>
        <p id="mmConfirmMsg">Are you sure you want to continue?</p>
        <div class="mm-confirm-actions">
            <button type="button" class="mm-confirm-btn cancel" id="mmConfirmCancel">Cancel</button>
            <button type="button" class="mm-confirm-btn ok" id="mmConfirmOk">Confirm</button>
        </div>
    </div>
</div>

<!-- Sidebar & Modern Alerts Script -->
<script>
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
        });
    }

    window.mmNotify = function (message, type) {
        const wrap = document.getElementById('mmToastWrap');
        if (!wrap || !message) return;
        const tone = ['success', 'error', 'warning'].includes(type) ? type : 'success';
        const iconMap = {
            success: 'fa-circle-check',
            error: 'fa-circle-exclamation',
            warning: 'fa-triangle-exclamation'
        };
        const toast = document.createElement('div');
        toast.className = 'mm-toast ' + tone;
        toast.innerHTML =
            '<span class="mm-toast-icon"><i class="fa-solid ' + iconMap[tone] + '"></i></span>' +
            '<div class="mm-toast-msg"></div>' +
            '<button type="button" class="mm-toast-close" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>';
        toast.querySelector('.mm-toast-msg').textContent = message;
        const removeToast = () => {
            if (!toast.parentNode || toast.classList.contains('closing')) return;
            toast.classList.add('closing');
            setTimeout(() => { if (toast.parentNode) toast.parentNode.removeChild(toast); }, 220);
        };
        toast.querySelector('.mm-toast-close').addEventListener('click', removeToast);
        wrap.appendChild(toast);
        setTimeout(removeToast, 5000);
    };

    // Smooth internal page transition & bfcache restore
    window.addEventListener('pageshow', function () {
        document.body.classList.remove('mm-page-leaving');
    });

    document.addEventListener('click', function (e) {
        const link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (
            link.target === '_blank' ||
            link.hasAttribute('download') ||
            e.ctrlKey || e.metaKey || e.shiftKey || e.altKey ||
            href === '' ||
            href.startsWith('#') ||
            href.startsWith('mailto:') ||
            href.startsWith('tel:') ||
            href.startsWith('javascript:')
        ) {
            return;
        }
        document.body.classList.add('mm-page-leaving');
    });

    (function () {
        const modal = document.getElementById('mmConfirmModal');
        const msgEl = document.getElementById('mmConfirmMsg');
        const okBtn = document.getElementById('mmConfirmOk');
        const cancelBtn = document.getElementById('mmConfirmCancel');
        let pendingForm = null;

        function closeConfirm() {
            if (modal) modal.classList.remove('open');
            pendingForm = null;
        }

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || !form.getAttribute) return;
            const confirmMsg = form.getAttribute('data-mm-confirm');
            if (!confirmMsg || form.getAttribute('data-mm-confirmed') === '1') return;
            e.preventDefault();
            pendingForm = form;
            if (msgEl) msgEl.textContent = confirmMsg;
            if (modal) modal.classList.add('open');
        });

        if (okBtn) {
            okBtn.addEventListener('click', function () {
                if (!pendingForm) return;
                const f = pendingForm;
                f.setAttribute('data-mm-confirmed', '1');
                closeConfirm();
                f.submit();
            });
        }
        if (cancelBtn) cancelBtn.addEventListener('click', closeConfirm);
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeConfirm();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal.classList.contains('open')) closeConfirm();
            });
        }
    })();

    <?php if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['mm_flash'])):
        $flash = $_SESSION['mm_flash'];
        unset($_SESSION['mm_flash']);
    ?>
    window.addEventListener('DOMContentLoaded', function () {
        window.mmNotify(<?php echo json_encode((string) ($flash['message'] ?? '')); ?>, <?php echo json_encode((string) ($flash['type'] ?? 'success')); ?>);
    });
    <?php endif; ?>
</script>

</body>

</html>