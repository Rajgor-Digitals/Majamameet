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
  <link rel="stylesheet" href="frontend/SajavatSheet/theme.css?v=2">
  <link rel="stylesheet" href="frontend/SajavatSheet/index.css?v=15">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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
        <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle menu" aria-expanded="false">
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>
    </div>

    <!-- Mobile Drawer -->
    <div class="mobile-drawer" id="mobileDrawer">
      <a href="#features"><i class="fa-solid fa-sparkles"></i> Features</a>
      <a href="#usecases"><i class="fa-solid fa-layer-group"></i> Use Cases</a>
      <a href="events/create_event.php"><i class="fa-solid fa-calendar-plus"></i> Create Event</a>
      <a href="events/event_search.php"><i class="fa-solid fa-magnifying-glass"></i> Join Event</a>
      <a href="pages/FAQ.php"><i class="fa-solid fa-circle-question"></i> FAQ</a>
      <a href="pages/contact.php"><i class="fa-solid fa-envelope"></i> Contact Us</a>
      <div class="mobile-drawer-actions">
        <a href="auth/login.php" class="drawer-outline">Log in</a>
        <a href="auth/register.php" class="drawer-cta">Sign up free</a>
      </div>
    </div>
  </header>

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
                    <button type="button" class="float-tag-btn approved" id="demoApproveBtnMobile">Approved</button>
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
                    <button type="button" class="float-tag-btn approved" id="demoApproveBtnMobile">Approved</button>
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
                    <button type="button" class="float-tag-btn approved" id="demoApproveBtnMobile">Approved</button>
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
        <span class="section-eyebrow">Platform Features</span>
        <h2>Everything you need for seamless events</h2>
        <p>Built for college fests, workshops, meetups, and private community gatherings.</p>
      </div>

      <div class="features">
        <div class="feature-card">
          <div class="feature-icon"><i class="fa-solid fa-gift"></i></div>
          <h3>Free Platform</h3>
          <p>Create, manage, and promote your events completely free with zero hidden fees.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon"><i class="fa-solid fa-calendar-plus"></i></div>
          <h3>Create Events</h3>
          <p>Host public or private events with full control over details, capacity, and approvals.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon"><i class="fa-solid fa-key"></i></div>
          <h3>Join with Event Code</h3>
          <p>Find and join events effortlessly using 12-character codes or invite links shared by hosts.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon"><i class="fa-solid fa-ticket"></i></div>
          <h3>Digital QR Ticket</h3>
          <p>Every approved participant receives a responsive digital ticket with a unique QR code.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon"><i class="fa-solid fa-users"></i></div>
          <h3>Manage Participants</h3>
          <p>Review attendee requests in real time, approve or decline, and send instant email updates.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
          <h3>Event History</h3>
          <p>Track all your hosted and joined events cleanly in one organized timeline.</p>
        </div>
        <div class="feature-card feature-card-wide">
          <div class="feature-icon"><i class="fa-solid fa-qrcode"></i></div>
          <div class="feature-wide-body">
            <h3>Instant QR Ticket Validation</h3>
            <p>Scan attendee QR codes right from your browser at the event entrance to verify tickets in real time — fast, secure, and built for smooth check-ins.</p>
          </div>
          <a href="auth/register.php" class="feature-wide-link">Try it free <i class="fa-solid fa-arrow-right"></i></a>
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

    document.querySelectorAll('.feature-card').forEach(card => {
      observer.observe(card);
    });

    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileDrawer = document.getElementById('mobileDrawer');
    if (mobileMenuBtn && mobileDrawer) {
      mobileMenuBtn.addEventListener('click', () => {
        const isOpen = mobileDrawer.classList.toggle('open');
        mobileMenuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        mobileMenuBtn.innerHTML = isOpen
          ? '<i class="fa-solid fa-xmark"></i>'
          : '<i class="fa-solid fa-bars"></i>';
      });
      mobileDrawer.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => {
          mobileDrawer.classList.remove('open');
          mobileMenuBtn.setAttribute('aria-expanded', 'false');
          mobileMenuBtn.innerHTML = '<i class="fa-solid fa-bars"></i>';
        });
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
    const demoApproveBtnMobile = document.getElementById('demoApproveBtnMobile');
    const demoTicketCount = document.getElementById('demoTicketCount');
    let isDemoApproved = true;
    const syncDemoApproval = () => {
      isDemoApproved = !isDemoApproved;
      [demoApproveBtn, demoApproveBtnMobile].forEach(btn => {
        if (!btn) return;
        btn.classList.toggle('approved', isDemoApproved);
        btn.textContent = isDemoApproved ? 'Approved' : 'Pending';
      });
      if (demoTicketCount) {
        demoTicketCount.textContent = isDemoApproved ? '248' : '247';
      }
    };
    if (demoApproveBtn) demoApproveBtn.addEventListener('click', syncDemoApproval);
    if (demoApproveBtnMobile) demoApproveBtnMobile.addEventListener('click', syncDemoApproval);

    // Close mobile drawer when tapping outside header
    document.addEventListener('click', (e) => {
      if (mobileDrawer && mobileDrawer.classList.contains('open') && !e.target.closest('header')) {
        mobileDrawer.classList.remove('open');
        if (mobileMenuBtn) {
          mobileMenuBtn.setAttribute('aria-expanded', 'false');
          mobileMenuBtn.innerHTML = '<i class="fa-solid fa-bars"></i>';
        }
      }
    });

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
  $isLandingPage = true;
  include 'includes/footer.php';
  ?>
