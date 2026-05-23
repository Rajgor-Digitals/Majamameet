</div> <!-- .content -->
</div> <!-- .main -->

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<!-- Footer -->
<footer style="background:#222; color:white; text-align:center; padding:15px; line-height:1.8;">
    &copy; <?php echo date("Y"); ?> MajamaMeet<br>
    <strong>Founder:</strong> Shrikant Rajgor<br>
    Contact us :
    <a href="mailto:majamameet@gmail.com" style="color:#00BFA6;">
        <i class="fas fa-envelope"></i> majamameet@gmail.com
    </a>
    <br>
    <!-- Instagram -->
    <a href="https://instagram.com/majamaMeet_" target="_blank"
        style="color:#E1306C; text-decoration:none; margin-right:10px;">
        <i class="fab fa-instagram"></i> @MajamaMeet_
    </a>

    <!-- WhatsApp -->
    <a href="https://wa.me/918849051678?text=Hello%20MajamaMeet%2C%20I%20have%20a%20query!" target="_blank"
        style="color:#25D366; text-decoration:none;">
        <i class="fab fa-whatsapp"></i> (+91) 8849051678
    </a><br>
    <?php echo date("l, j F , Y, g:i A"); ?>
    <!-- Premium Branding Section -->
    <div style="margin-top: 30px; padding: 25px 0; border-top: 1px solid rgba(255,255,255,0.1); background: linear-gradient(to bottom, rgba(255,255,255,0.02), transparent);">
        <p style="font-family: 'Playfair Display', serif; font-size: 13px; text-transform: uppercase; letter-spacing: 3px; color: #888; margin-bottom: 15px;">
            Developed & Managed by
        </p>
        <a href="https://rajgordigitals.in/" target="_blank" class="premium-branding" style="display: inline-block; text-decoration: none; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); filter: grayscale(100%) opacity(0.7);">
            <img src="RajgorDigitals.jpg" alt="Rajgor Digitals" style="height: 50px; width: auto; display: block; margin: 0 auto; transition: transform 0.4s ease;">
            <div style="margin-top: 12px;">
                <span style="font-family: 'Inter', sans-serif; font-size: 11px; letter-spacing: 2px; color: #666; text-transform: uppercase; transition: color 0.4s ease;">
                    rajgordigitals.in
                </span>
            </div>
        </a>
    </div>

    <style>
        .premium-branding:hover {
            filter: grayscale(0%) opacity(1) !important;
            transform: translateY(-3px);
        }
        .premium-branding:hover img {
            transform: scale(1.05);
        }
        .premium-branding:hover span {
            color: #00BFA6 !important;
        }
    </style>
</footer>
<!-- Sidebar & Dark Mode Script -->
<script>
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const modeSwitch = document.getElementById('modeSwitch');

    toggleBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
    });

    modeSwitch.addEventListener('change', () => {
        document.body.classList.toggle('dark-mode');
    });
</script>

</body>

</html>