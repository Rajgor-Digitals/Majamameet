<?php
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$base_url = $scheme . '://' . $host . ($dir === '' ? '' : $dir);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="google-site-verification" content="8ORnAujmg8s6HEFlmd4YtJc65iTtx3sG0let_ySQEEU" />
  <meta name="keywords"
    content="MajamaMeet, Majamamet, Majamameat, Majama Meet, Majama Meet website, MajamaMeet events, free event management, free event management software, best online event management, online event management site, create events online free, student event management system, college event management software, online ticket booking platform, free ticket booking website, event hosting platform, manage participants online, join events online, free ticket generator, online event organizer, virtual event platform free, campus event manager, simple event management tool, easy event planner website, event scheduling online, digital ticketing system, event registration website, host events online, community event management, free RSVP system, online meetup organizer, event planning website for students, free conference manager, seminar organizer online, event booking site, best free event planner">

  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="icon" href="frontend/MajamaMeet_logo_design.png" type="image/x-icon">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="frontend/SajavatSheet/theme.css?v=1">
  <link rel="stylesheet" href="frontend/SajavatSheet/index.css?v=2">

  <!-- Google Site Verification -->
  <meta name="google-site-verification" content="_jEycsfXpvVBwAUD3AbqrzipI4rPHjKhOfrD2I9OWHo" />

  <!-- Edge / Bing Site Verification -->
  <meta name="msvalidate.01" content="A4E14265BD6D6718CBEDB6BAF768EEEF" />

  <!-- Page Title -->
  <title>MajamaMeet - Free Online Event Management Platform</title>

  <!-- Meta Description -->
  <meta name="description"
    content="MajamaMeet is a free online event management platform to create, host, and join events effortlessly. Manage participants, generate tickets, and organize college or community events with ease.">

  <!-- Canonical URL -->
  <link rel="canonical" href="<?php echo htmlspecialchars($base_url); ?>/index.php">

  <!-- OpenGraph for Social Sharing -->
  <meta property="og:title" content="MajamaMeet - Free Online Event Management">
  <meta property="og:description"
    content="Create, host, and join events online with MajamaMeet. Free tickets, QR scanner, student-friendly platform.">
  <meta property="og:image" content="<?php echo htmlspecialchars($base_url); ?>/frontend/MajamaMeet_logo_design.png">
  <meta property="og:url" content="<?php echo htmlspecialchars($base_url); ?>">
  <meta property="og:type" content="website">

  <!-- Schema JSON-LD -->
  <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "MajamaMeet",
  "alternateName": ["Majamamet", "Majamameat", "Majama Meet"],
  "url": "<?php echo htmlspecialchars($base_url); ?>",
  "logo": "<?php echo htmlspecialchars($base_url); ?>/frontend/MajamaMeet_logo_design.png",
  "sameAs": [
    "https://www.instagram.com/majamameet_"
  ]
}
</script>

</head>

<body>

  <header>
    <img src="frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo" />
    <h1>MajamaMeet</h1>
  </header>

  <main>
    <section class="hero">
      <img src="frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Center Logo" />
      <h2>Welcome to MajamaMeet 🎉</h2>
      <p>An all-in-one platform to effortlessly manage events with smart tools and modern technology.</p>
      <a href="auth/login.php" class="cta-button">Get Started</a>
    </section>

    <section class="features" id="features">
      <div class="feature-card">
        <h3>Free Platform</h3>
        <p>We offer a free platform to effortlessly create, manage, and promote your events.</p>
      </div>
      <div class="feature-card">
        <h3>Create Events</h3>
        <p>Host events with full control over details, tickets, and participants.</p>
      </div>
      <div class="feature-card">
        <h3>Join Events</h3>
        <p>Find and join events using codes shared by the event host.</p>
      </div>
      <div class="feature-card">
        <h3>Digital Ticket</h3>
        <p>Upon successfully joining the event, a digital ticket with a responsive QR code will be issued.</p>
      </div>
      <div class="feature-card">
        <h3>View Participants</h3>
        <p>See who joined and manage them in real-time and perform actions on them.</p>
      </div>
      <div class="feature-card">
        <h3>Event History</h3>
        <p>Track all your hosted and joined events in one place.</p>
      </div>
      <div class="feature-card">
        <h3>QR Ticket Validation</h3>
        <p>Scan QR codes at entry to validate tickets instantly and securely.</p>
      </div>
    </section>
  </main>

  <script>
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add("visible");
          observer.unobserve(entry.target);
        }
      });
    }, {
      threshold: 0.1
    });

    document.querySelectorAll('.feature-card').forEach(card => {
      observer.observe(card);
    });
  </script>

  <?php
  $isLandingPage = true;
  include 'includes/footer.php';
  ?>
