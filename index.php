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
  <link rel="icon" href="frontend/favicon.svg?v=3" type="image/svg+xml">
  <link rel="apple-touch-icon" href="frontend/MajamaMeet_logo_design.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="frontend/SajavatSheet/theme.css?v=2">
  <link rel="stylesheet" href="frontend/SajavatSheet/index.css?v=21">
  <link rel="stylesheet" href="frontend/SajavatSheet/cookie_consent.css?v=3">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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
    <div class="header-inner">
      <div class="header-left">
        <a href="index.php" class="brand">
          <span>MajamaMeet</span>
        </a>
        <nav class="header-nav" aria-label="Main navigation">
          <div class="nav-dropdown">
            <button type="button" class="nav-drop-btn">Platform <i class="fa-solid fa-chevron-down"></i></button>
            <div class="nav-drop-menu">
              <a href="events/create_event.php"><i class="fa-solid fa-calendar-plus"></i> Create Event</a>
              <a href="events/event_search.php"><i class="fa-solid fa-magnifying-glass"></i> Join Event</a>
              <a href="#features"><i class="fa-solid fa-qrcode"></i> QR Ticketing</a>
              <a href="#features"><i class="fa-solid fa-users"></i> Manage Participants</a>
            </div>
          </div>
          <div class="nav-dropdown">
            <button type="button" class="nav-drop-btn">Use Cases <i class="fa-solid fa-chevron-down"></i></button>
            <div class="nav-drop-menu">
              <a href="#usecases"><i class="fa-solid fa-graduation-cap"></i> College Fests</a>
              <a href="#usecases"><i class="fa-solid fa-laptop-code"></i> Workshops</a>
              <a href="#usecases"><i class="fa-solid fa-handshake"></i> Networking</a>
              <a href="#usecases"><i class="fa-solid fa-lock"></i> Private Events</a>
            </div>
          </div>
          <div class="nav-dropdown">
            <button type="button" class="nav-drop-btn">Why MajamaMeet? <i class="fa-solid fa-chevron-down"></i></button>
            <div class="nav-drop-menu">
              <a href="#features"><i class="fa-solid fa-gift"></i> 100% Free Forever</a>
              <a href="#features"><i class="fa-solid fa-shield-halved"></i> Host Approval Controls</a>
              <a href="#features"><i class="fa-solid fa-clock-rotate-left"></i> Event History</a>
            </div>
          </div>
          <div class="nav-dropdown">
            <button type="button" class="nav-drop-btn">Resources <i class="fa-solid fa-chevron-down"></i></button>
            <div class="nav-drop-menu">
              <a href="pages/FAQ.php"><i class="fa-solid fa-circle-question"></i> FAQ</a>
              <a href="pages/contact.php"><i class="fa-solid fa-envelope"></i> Contact Us</a>
            </div>
          </div>
          <a href="#features" class="nav-plain-link">Features</a>
        </nav>
      </div>
      <div class="nav-links">
        <a href="auth/login.php" class="nav-login"><i class="fa-solid fa-globe"></i> Log in</a>
        <a href="auth/register.php" class="nav-cta">Sign up free</a>
        <a href="events/event_search.php" class="nav-outline">Join event</a>
        <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle menu" aria-expanded="false" aria-controls="mobileDrawer">
          <span class="mm-burger" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
          </span>
        </button>
      </div>
    </div>
  </header>

  <!-- Modern Mobile Navigation Backdrop & Slide-In Sheet -->
  <div class="mobile-backdrop" id="mobileBackdrop" aria-hidden="true"></div>
  <aside class="mobile-drawer" id="mobileDrawer" aria-label="Mobile navigation" aria-hidden="true">
    <div class="drawer-head">
      <a href="index.php" class="drawer-brand">MajamaMeet</a>
      <button type="button" class="drawer-close-btn" id="mobileDrawerClose" aria-label="Close menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <div class="drawer-scroll">
      <div class="drawer-group-label">Explore</div>
      <a href="#features" class="drawer-item" style="--d-idx: 1;">
        <span class="drawer-ico ico-features" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3Z"/></svg>
        </span>
        <span class="drawer-text"><strong>Features</strong><small>QR tickets, approvals &amp; tools</small></span>
        <svg class="drawer-chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
      </a>
      <a href="#usecases" class="drawer-item" style="--d-idx: 2;">
        <span class="drawer-ico ico-usecases" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/></svg>
        </span>
        <span class="drawer-text"><strong>Use Cases</strong><small>Fests, workshops &amp; meetups</small></span>
        <svg class="drawer-chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
      </a>
      <a href="events/create_event.php" class="drawer-item" style="--d-idx: 3;">
        <span class="drawer-ico ico-create" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="3"/><path d="M3 10h18"/><path d="M12 14v4"/><path d="M10 16h4"/></svg>
        </span>
        <span class="drawer-text"><strong>Create Event</strong><small>Launch an event in seconds</small></span>
        <svg class="drawer-chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
      </a>
      <a href="events/event_search.php" class="drawer-item" style="--d-idx: 4;">
        <span class="drawer-ico ico-join" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/></svg>
        </span>
        <span class="drawer-text"><strong>Join Event</strong><small>Enter a 12-char invite code</small></span>
        <svg class="drawer-chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
      </a>

      <div class="drawer-group-label">Resources</div>
      <a href="pages/FAQ.php" class="drawer-item" style="--d-idx: 5;">
        <span class="drawer-ico ico-faq" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
        </span>
        <span class="drawer-text"><strong>FAQ</strong><small>Quick answers &amp; help</small></span>
        <svg class="drawer-chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
      </a>
      <a href="pages/contact.php" class="drawer-item" style="--d-idx: 6;">
        <span class="drawer-ico ico-contact" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="3"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
        </span>
        <span class="drawer-text"><strong>Contact Us</strong><small>Reach the MajamaMeet team</small></span>
        <svg class="drawer-chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
      </a>
    </div>

    <div class="mobile-drawer-actions">
      <a href="auth/register.php" class="drawer-cta">Sign up free</a>
      <a href="auth/login.php" class="drawer-outline">Log in</a>
    </div>
  </aside>

  <main>
    <section class="hero">
      <div class="hero-container">
        <div class="hero-copy">
          <h1>Turn Every Event<br>into a Seamless Experience</h1>
          <p>One smart event platform for all your hosting and ticketing needs. From event creation, attendee approvals, QR tickets, and instant check-ins.</p>
          <div class="hero-actions">
            <a href="auth/register.php" class="cta-button">Sign up free</a>
            <a href="auth/login.php" class="cta-outline-mobile">Log in</a>
          </div>
          <div class="hero-proof">
            <span class="proof-label">Loved by organizers everywhere</span>
            <div class="proof-pill">
              <i class="fa-solid fa-ticket"></i>
              <span>100% Free</span>
              <span class="proof-stars">
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
                <i class="fa-solid fa-star"></i>
              </span>
            </div>
          </div>
        </div>

        <!-- Interactive Brevo-style Product UI Preview -->
        <div class="hero-visual">
          <div class="mockup-window">
            <div class="mockup-topbar">
              <div class="mockup-dots"><span></span><span></span><span></span></div>
              <div class="mockup-mobile-tabs" role="tablist" aria-label="Preview tabs">
                <button type="button" class="m-tab-btn active" data-preview="overview">Dashboard</button>
                <button type="button" class="m-tab-btn" data-preview="create">Create</button>
                <button type="button" class="m-tab-btn" data-preview="ticket">QR Ticket</button>
              </div>
            </div>
            <div class="mockup-body">
              <aside class="mockup-sidebar">
                <button type="button" class="m-nav active" data-preview="overview"><i class="fa-solid fa-house"></i> Dashboard</button>
                <button type="button" class="m-nav" data-preview="create"><i class="fa-solid fa-calendar-plus"></i> Create Event</button>
                <button type="button" class="m-nav" data-preview="ticket"><i class="fa-solid fa-qrcode"></i> QR Ticket</button>
                <div class="m-nav m-nav-static"><i class="fa-solid fa-users"></i> Participants</div>
                <div class="m-nav m-nav-static"><i class="fa-solid fa-clock-rotate-left"></i> History</div>
              </aside>
              <div class="mockup-main">
                <!-- Panel 1: Dashboard Overview -->
                <div class="m-panel active" id="preview-overview">
                  <div class="m-greeting">Hello Host <span class="m-live-dot">Live Preview</span></div>
                  <div class="m-grid">
                    <div class="m-card">
                      <div class="m-card-title">Upcoming Event</div>
                      <div class="m-event-name">Tech Connect 2027</div>
                      <div class="m-event-meta"><i class="fa-regular fa-calendar"></i> 15/01/2027 &bull; 10:00 AM</div>
                      <div class="m-status-row">
                        <span class="m-pill-green">Public</span>
                        <span class="m-code">MM-8492-XK</span>
                      </div>
                    </div>
                    <div class="m-card">
                      <div class="m-card-title">Check-In Overview</div>
                      <div class="m-stat-big"><span id="demoTicketCount">248</span> <span>Tickets Issued</span></div>
                      <div class="m-bars">
                        <span style="height:45%"></span>
                        <span style="height:70%"></span>
                        <span style="height:55%"></span>
                        <span style="height:90%"></span>
                        <span style="height:80%"></span>
                      </div>
                    </div>
                  </div>
                  <!-- Mobile/Tablet Interactive Approval Demo Bar -->
                  <div class="m-mobile-approve">
                    <div class="m-approve-info">
                      <i class="fa-solid fa-user-check"></i>
                      <span>Aarav Patel &bull; Join Request</span>
                    </div>
                    <button type="button" class="float-tag-btn approved demo-approve-btn-mobile">Approved</button>
                  </div>
                </div>

                <!-- Panel 2: Quick Create Preview -->
                <div class="m-panel" id="preview-create">
                  <div class="m-greeting">Create Event Studio</div>
                  <div class="m-card">
                    <div class="m-card-title">Event Setup</div>
                    <div class="m-demo-field"><span>Title</span><strong>Campus Hackathon 2027</strong></div>
                    <div class="m-demo-field"><span>Privacy</span><strong>Private &bull; Host Approval</strong></div>
                    <div class="m-demo-field"><span>Invite Code</span><strong class="m-code">HC-2027-MJ</strong></div>
                  </div>
                  <!-- Mobile/Tablet Interactive Approval Demo Bar -->
                  <div class="m-mobile-approve">
                    <div class="m-approve-info">
                      <i class="fa-solid fa-user-check"></i>
                      <span>Aarav Patel &bull; Join Request</span>
                    </div>
                    <button type="button" class="float-tag-btn approved demo-approve-btn-mobile">Approved</button>
                  </div>
                </div>

                <!-- Panel 3: Digital QR Ticket Preview -->
                <div class="m-panel" id="preview-ticket">
                  <div class="m-greeting">Digital QR Pass</div>
                  <div class="m-card m-ticket-preview">
                    <div class="m-qr-demo"><i class="fa-solid fa-qrcode"></i></div>
                    <div>
                      <div class="m-event-name">Tech Connect 2027</div>
                      <div class="m-event-meta">Attendee: Aarav Patel</div>
                      <span class="m-pill-green"><i class="fa-solid fa-circle-check"></i> Entry Verified</span>
                    </div>
                  </div>
                  <!-- Mobile/Tablet Interactive Approval Demo Bar -->
                  <div class="m-mobile-approve">
                    <div class="m-approve-info">
                      <i class="fa-solid fa-user-check"></i>
                      <span>Aarav Patel &bull; Join Request</span>
                    </div>
                    <button type="button" class="float-tag-btn approved demo-approve-btn-mobile">Approved</button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Interactive Floating Approval Card -->
          <div class="mockup-float-card float-top">
            <div class="float-head"><i class="fa-solid fa-user-check"></i> Participant Requests</div>
            <div class="float-row">
              <span>Aarav Patel</span>
              <button type="button" class="float-tag-btn approved" id="demoApproveBtn" title="Click to toggle approval">Approved</button>
            </div>
            <div class="float-row">
              <span>Priya Shah</span>
              <span class="float-tag">Approved</span>
            </div>
          </div>

          <!-- Floating QR Ticket Card -->
          <div class="mockup-float-card float-bottom">
            <div class="float-qr-box"><i class="fa-solid fa-qrcode"></i></div>
            <div>
              <div class="float-qr-title">Digital QR Ticket</div>
              <div class="float-qr-sub">Verified at Gate 1</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="features-section" id="features">
      <div class="section-head">
        <span class="section-eyebrow">Platform Tour</span>
        <h2>See every MajamaMeet page in action</h2>
        <p>From creating your event to approving guests and scanning QR passes at the gate.</p>
      </div>

      <div class="showcase-list">
        <!-- Showcase 1: Host & Manage Events (Visual Left, Text Right — Brevo Style) -->
        <div class="showcase-row">
          <div class="showcase-visual" aria-hidden="true">
            <div class="sc-canvas">
              <div class="sc-window">
                <div class="sc-win-head">
                  <span class="sc-win-title"><i class="fa-solid fa-list-check"></i> Created Events</span>
                  <span class="sc-win-pills">
                    <span class="sc-pill-btn">Edit Event</span>
                    <span class="sc-pill-btn dark">+ Create</span>
                  </span>
                </div>
                <div class="sc-cols">
                  <div class="sc-mini-col">
                    <span class="sc-col-label">Live <em>2</em></span>
                    <div class="sc-mini-card">
                      <strong>Tech Connect 2027</strong>
                      <span>15 Jan &bull; 248 / 250</span>
                      <div class="sc-tags"><span>Public</span><span>MM-8492</span></div>
                    </div>
                  </div>
                  <div class="sc-mini-col">
                    <span class="sc-col-label">Private <em>1</em></span>
                    <div class="sc-mini-card">
                      <strong>Design Workshop</strong>
                      <span>22 Jan &bull; 42 / 50</span>
                      <div class="sc-tags"><span>Approval</span><span>DW-4019</span></div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="sc-sub-grid">
                <div class="sc-sub-card">
                  <div class="sc-sub-head"><i class="fa-solid fa-sliders"></i> Event Settings</div>
                  <div class="sc-kv"><span>Registration</span><em class="sc-badge green">Open</em></div>
                  <div class="sc-kv"><span>Capacity</span><em class="sc-badge">250 Seats</em></div>
                </div>
                <div class="sc-sub-card">
                  <div class="sc-sub-head"><i class="fa-solid fa-share-nodes"></i> Invite Code</div>
                  <div class="sc-kv"><span>Code</span><em class="sc-badge green">MM-8492-XK</em></div>
                  <div class="sc-kv"><span>Share Link</span><em class="sc-badge">Ready</em></div>
                </div>
              </div>

              <!-- Overlapping Floating Metric Card -->
              <div class="sc-float sc-float-bl">
                <div class="sc-float-top">
                  <span>Registrations</span>
                  <strong>248</strong>
                </div>
                <svg class="sc-spark" viewBox="0 0 120 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M2 32L24 24L44 26L68 14L90 16L118 4" stroke="#00875A" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                  <path d="M2 32L24 24L44 26L68 14L90 16L118 4V36H2V32Z" fill="rgba(0,135,90,0.14)"/>
                </svg>
                <div class="sc-float-foot"><i class="fa-solid fa-arrow-trend-up"></i> 99% seats filled</div>
              </div>
            </div>
          </div>

          <div class="showcase-copy">
            <span class="showcase-eyebrow">HOST &amp; MANAGE</span>
            <h3>Built to launch and scale any event</h3>
            <p>Create public or private events with custom capacity, cover images, and shareable 12-character invite codes. Edit event details anytime while keeping booked seats protected.</p>
            <a href="auth/register.php" class="showcase-link">Create your event free <i class="fa-solid fa-arrow-right"></i></a>
          </div>
        </div>

        <!-- Showcase 2: Participant Approvals (Text Left, Visual Right) -->
        <div class="showcase-row reverse">
          <div class="showcase-visual" aria-hidden="true">
            <div class="sc-canvas sc-canvas-mint">
              <div class="sc-window">
                <div class="sc-win-head">
                  <span class="sc-win-title"><i class="fa-solid fa-users"></i> View Participants</span>
                  <span class="sc-pill-btn green">3 Requests</span>
                </div>
                <div class="sc-people-list">
                  <div class="sc-person-row">
                    <span class="sc-avatar-dot">AP</span>
                    <div class="sc-person-meta">
                      <strong>Aarav Patel</strong>
                      <span>aarav@campus.edu</span>
                    </div>
                    <span class="sc-badge green">Approved</span>
                  </div>
                  <div class="sc-person-row highlight">
                    <span class="sc-avatar-dot">PS</span>
                    <div class="sc-person-meta">
                      <strong>Priya Shah</strong>
                      <span>priya@campus.edu</span>
                    </div>
                    <span class="sc-badge amber">Pending</span>
                  </div>
                  <div class="sc-person-row">
                    <span class="sc-avatar-dot">RM</span>
                    <div class="sc-person-meta">
                      <strong>Rohan Mehta</strong>
                      <span>rohan@campus.edu</span>
                    </div>
                    <span class="sc-badge green">Approved</span>
                  </div>
                </div>
              </div>

              <!-- Overlapping Attendee Action Card -->
              <div class="sc-float sc-float-br">
                <div class="sc-float-user">
                  <span class="sc-avatar-dot lg">PS</span>
                  <div>
                    <strong>Priya Shah</strong>
                    <span>Requested 2m ago</span>
                  </div>
                </div>
                <div class="sc-float-actions">
                  <span class="sc-act-approve"><i class="fa-solid fa-check"></i> Approve</span>
                  <span class="sc-act-decline"><i class="fa-solid fa-xmark"></i> Reject</span>
                </div>
              </div>
            </div>
          </div>

          <div class="showcase-copy">
            <span class="showcase-eyebrow">ATTENDEE CONTROL</span>
            <h3>Approve guests in real time</h3>
            <p>Review attendee requests from your participant dashboard, approve or reject entries with one click, and let MajamaMeet automatically send Brevo confirmation emails.</p>
            <a href="auth/register.php" class="showcase-link">Sign up free <i class="fa-solid fa-arrow-right"></i></a>
          </div>
        </div>

        <!-- Showcase 3: Digital QR Tickets & Gate Scanner (Visual Left, Text Right) -->
        <div class="showcase-row">
          <div class="showcase-visual" aria-hidden="true">
            <div class="sc-canvas">
              <div class="sc-window">
                <div class="sc-win-head">
                  <span class="sc-win-title"><i class="fa-solid fa-ticket"></i> My Tickets</span>
                  <span class="sc-badge green">Active Pass</span>
                </div>
                <div class="sc-ticket-box">
                  <div class="sc-qr-box"><i class="fa-solid fa-qrcode"></i></div>
                  <div class="sc-ticket-info">
                    <strong>Tech Connect 2027</strong>
                    <span>15 Jan 2027 &bull; 10:00 AM</span>
                    <span>Auditorium Hall A</span>
                    <code>TKT-9042-MM</code>
                  </div>
                </div>
              </div>

              <!-- Overlapping Gate Scanner Card -->
              <div class="sc-float sc-float-br">
                <div class="sc-scan-status">
                  <span class="sc-scan-icon"><i class="fa-solid fa-circle-check"></i></span>
                  <div>
                    <strong>Gate Check-In Verified</strong>
                    <span>Scanned at Entrance &bull; Duplicate-proof</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="showcase-copy">
            <span class="showcase-eyebrow">DIGITAL PASSES &amp; SCANNER</span>
            <h3>Instant QR tickets and gate check-in</h3>
            <p>Every approved participant gets a mobile-ready QR pass in My Tickets. Hosts can scan passes directly from any phone or laptop browser—no extra app required.</p>
            <a href="events/event_search.php" class="showcase-link">Explore live events <i class="fa-solid fa-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </section>

    <section class="brevo-stack" id="usecases">
      <div class="usecases-band">
        <h2>MajamaMeet fits every event you host</h2>
        <p>Select an event type below to see how MajamaMeet streamlines registration and check-in.</p>
        <div class="usecase-row" role="tablist" aria-label="Event types">
          <button type="button" class="usecase-pill active" data-usecase="college"><i class="fa-solid fa-graduation-cap"></i> College Fests</button>
          <button type="button" class="usecase-pill" data-usecase="workshop"><i class="fa-solid fa-laptop-code"></i> Workshops</button>
          <button type="button" class="usecase-pill" data-usecase="cultural"><i class="fa-solid fa-music"></i> Cultural Nights</button>
          <button type="button" class="usecase-pill" data-usecase="networking"><i class="fa-solid fa-handshake"></i> Networking</button>
          <button type="button" class="usecase-pill" data-usecase="private"><i class="fa-solid fa-lock"></i> Private Events</button>
        </div>
        <div class="usecase-spotlight" id="usecaseSpotlight">
          <div class="spotlight-copy">
            <h3 id="spotlightTitle">College Fests &amp; Campus Drives</h3>
            <p id="spotlightDesc">Handle hundreds of student registrations with unique 12-character event codes, automated email confirmations, and fast QR gate scanning.</p>
          </div>
          <a href="auth/register.php" class="spotlight-cta">Host this event free <i class="fa-solid fa-arrow-right"></i></a>
        </div>
      </div>

      <div class="cta-band">
        <div class="cta-band-inner">
          <h2>Ready to host with MajamaMeet?</h2>
          <p>Create your event, share your code, and manage attendees &mdash; all from one platform.</p>
          <div class="hero-actions">
            <a href="auth/register.php" class="cta-button">Sign up free</a>
            <a href="auth/login.php" class="cta-outline">Sign in</a>
          </div>
          <span class="hero-note">No credit card required.</span>
        </div>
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

    document.querySelectorAll('.feature-card, .showcase-row').forEach(card => {
      observer.observe(card);
    });

    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileDrawer = document.getElementById('mobileDrawer');
    const mobileBackdrop = document.getElementById('mobileBackdrop');
    const mobileDrawerClose = document.getElementById('mobileDrawerClose');

    const mmPrevPadRight = document.body.style.paddingRight;
    function setMobileMenu(open) {
      if (!mobileDrawer || !mobileMenuBtn) return;
      mobileDrawer.classList.toggle('open', open);
      mobileDrawer.setAttribute('aria-hidden', open ? 'false' : 'true');
      mobileMenuBtn.classList.toggle('is-open', open);
      mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (mobileBackdrop) {
        mobileBackdrop.classList.toggle('open', open);
        mobileBackdrop.setAttribute('aria-hidden', open ? 'false' : 'true');
      }
      if (open) {
        const sbw = window.innerWidth - document.documentElement.clientWidth;
        if (sbw > 0) document.body.style.paddingRight = sbw + 'px';
        document.body.style.overflow = 'hidden';
      } else {
        document.body.style.overflow = '';
        document.body.style.paddingRight = mmPrevPadRight;
      }
    }

    if (mobileMenuBtn && mobileDrawer) {
      mobileMenuBtn.addEventListener('click', () => {
        setMobileMenu(!mobileDrawer.classList.contains('open'));
      });
      if (mobileDrawerClose) {
        mobileDrawerClose.addEventListener('click', () => setMobileMenu(false));
      }
      if (mobileBackdrop) {
        mobileBackdrop.addEventListener('click', () => setMobileMenu(false));
      }
      mobileDrawer.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => setMobileMenu(false));
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && mobileDrawer.classList.contains('open')) {
          setMobileMenu(false);
        }
      });
      window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024 && mobileDrawer.classList.contains('open')) {
          setMobileMenu(false);
        }
      });
    }

    // Interactive Hero Mockup Tabs
    const previewTriggers = document.querySelectorAll('[data-preview]');
    const previewPanels = document.querySelectorAll('.m-panel');
    previewTriggers.forEach(btn => {
      btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-preview');
        previewTriggers.forEach(el => {
          el.classList.toggle('active', el.getAttribute('data-preview') === target);
        });
        previewPanels.forEach(panel => {
          panel.classList.toggle('active', panel.id === 'preview-' + target);
        });
      });
    });

    // Interactive Floating Approval Toggle (synced across desktop & mobile)
    const demoApproveBtn = document.getElementById('demoApproveBtn');
    const demoApproveMobileBtns = document.querySelectorAll('.demo-approve-btn-mobile');
    const demoTicketCount = document.getElementById('demoTicketCount');
    let isDemoApproved = true;
    const syncDemoApproval = () => {
      isDemoApproved = !isDemoApproved;
      [demoApproveBtn, ...demoApproveMobileBtns].forEach(btn => {
        if (!btn) return;
        btn.classList.toggle('approved', isDemoApproved);
        btn.textContent = isDemoApproved ? 'Approved' : 'Pending';
      });
      if (demoTicketCount) {
        demoTicketCount.textContent = isDemoApproved ? '248' : '247';
      }
    };
    if (demoApproveBtn) demoApproveBtn.addEventListener('click', syncDemoApproval);
    demoApproveMobileBtns.forEach(btn => btn.addEventListener('click', syncDemoApproval));

    // Mobile drawer backdrop & Escape handling are wired in setMobileMenu() above

    // Interactive Use-Case Switcher
    const usecaseData = {
      college: {
        title: 'College Fests & Campus Drives',
        desc: 'Handle hundreds of student registrations with unique 12-character event codes, automated email confirmations, and fast QR gate scanning.'
      },
      workshop: {
        title: 'Hands-On Workshops & Seminars',
        desc: 'Cap seat capacity, track attendee lists in real time, and issue instant digital tickets so check-in takes seconds.'
      },
      cultural: {
        title: 'Cultural Nights & Performances',
        desc: 'Eliminate paper passes with mobile-ready QR tickets and instant duplicate-scan protection at the entrance.'
      },
      networking: {
        title: 'Tech Meetups & Networking',
        desc: 'Share a clean invite link or event code, review who is attending, and keep your event timeline organized.'
      },
      private: {
        title: 'Private & Invite-Only Gatherings',
        desc: 'Enable host approval so only verified guests receive QR tickets and automatic Brevo email notifications.'
      }
    };
    const usecasePills = document.querySelectorAll('.usecase-pill[data-usecase]');
    const spotlightTitle = document.getElementById('spotlightTitle');
    const spotlightDesc = document.getElementById('spotlightDesc');
    usecasePills.forEach(pill => {
      pill.addEventListener('click', () => {
        const key = pill.getAttribute('data-usecase');
        const info = usecaseData[key];
        if (!info) return;
        usecasePills.forEach(p => p.classList.remove('active'));
        pill.classList.add('active');
        if (spotlightTitle) spotlightTitle.textContent = info.title;
        if (spotlightDesc) spotlightDesc.textContent = info.desc;
      });
    });
  </script>

  <?php
  include 'includes/cookie_consent.php';
  $isLandingPage = true;
  include 'includes/footer.php';
  ?>
