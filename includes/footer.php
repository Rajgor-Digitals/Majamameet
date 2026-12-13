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
<!-- Sidebar & Dark Mode Script -->
<script>
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const modeSwitch = document.getElementById('modeSwitch');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
        });
    }

    if (modeSwitch) {
        modeSwitch.addEventListener('change', () => {
            document.body.classList.toggle('dark-mode');
        });
    }
</script>

</body>

</html>