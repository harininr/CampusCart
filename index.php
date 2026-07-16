<?php
/**
 * CampusCart – Landing Page (index.php)
 * Public home page – redirects logged in users
 */

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect already-logged-in users
if (is_student_logged_in()) redirect(APP_URL . '/student/dashboard.php');
if (is_admin_logged_in())   redirect(APP_URL . '/admin/index.php');

$pageTitle  = 'CampusCart – Campus Marketplace';
$noNavbar   = true;
$noSidebar  = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>
  <meta name="description" content="CampusCart is an exclusive marketplace for college students to buy, sell, rent and borrow academic items.">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
  <style>
    body { background: var(--color-bg); }

    /* HERO */
    .landing-nav {
      position: fixed; top: 0; left: 0; right: 0; z-index: 100;
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 var(--space-10); height: var(--navbar-height);
      background: rgba(255,255,255,0.85); backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--color-border);
    }
    .landing-logo { display: flex; align-items: center; gap: var(--space-3); font-weight: 900; font-size: var(--font-size-xl); color: var(--color-primary); }
    .landing-logo-icon { width: 36px; height: 36px; background: var(--color-primary); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: white; font-size: 18px; }

    .hero {
      min-height: 100vh;
      background: linear-gradient(135deg, var(--color-dark-green) 0%, var(--color-primary) 50%, var(--color-secondary) 100%);
      display: flex; align-items: center; justify-content: center;
      text-align: center; padding: var(--space-10);
      position: relative; overflow: hidden;
    }
    .hero::before { content:''; position:absolute; width:600px; height:600px; background:rgba(255,255,255,0.03); border-radius:50%; top:-200px; left:-150px; }
    .hero::after  { content:''; position:absolute; width:400px; height:400px; background:rgba(255,255,255,0.04); border-radius:50%; bottom:-100px; right:-100px; }

    .hero-content { position: relative; z-index: 1; max-width: 760px; }
    .hero-badge { display: inline-flex; align-items: center; gap: 8px; background: rgba(74,222,128,0.2); border: 1px solid rgba(74,222,128,0.4); color: var(--color-accent); padding: 6px 18px; border-radius: var(--radius-full); font-size: var(--font-size-sm); font-weight: 700; margin-bottom: var(--space-6); }
    .hero h1 { font-size: 4rem; font-weight: 900; color: white; line-height: 1.1; letter-spacing: -0.03em; margin-bottom: var(--space-6); }
    .hero h1 span { color: var(--color-accent); }
    .hero-desc { font-size: var(--font-size-lg); color: rgba(255,255,255,0.8); margin-bottom: var(--space-10); max-width: 560px; margin-left: auto; margin-right: auto; }
    .hero-cta { display: flex; gap: var(--space-4); justify-content: center; flex-wrap: wrap; margin-bottom: var(--space-12); }
    .hero-stats { display: flex; justify-content: center; gap: var(--space-10); border-top: 1px solid rgba(255,255,255,0.15); padding-top: var(--space-8); }
    .hero-stat { text-align: center; }
    .hero-stat-number { font-size: var(--font-size-3xl); font-weight: 900; color: white; }
    .hero-stat-label  { font-size: var(--font-size-xs); color: rgba(255,255,255,0.6); margin-top: 4px; text-transform: uppercase; letter-spacing: 0.05em; }

    /* FEATURES */
    .features-section { padding: var(--space-16) var(--space-6); background: white; }
    .features-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: var(--space-8); max-width: 1100px; margin: 0 auto; }
    .feature-card { padding: var(--space-6); border-radius: var(--radius-xl); border: 1px solid var(--color-border); transition: all var(--transition-base); }
    .feature-card:hover { border-color: var(--color-accent); transform: translateY(-4px); box-shadow: var(--shadow-green); }
    .feature-icon { width: 56px; height: 56px; background: var(--color-light-green); border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; font-size: 24px; color: var(--color-secondary); margin-bottom: var(--space-4); }
    .feature-title { font-size: var(--font-size-lg); font-weight: 700; margin-bottom: var(--space-2); }
    .feature-desc { font-size: var(--font-size-sm); color: var(--color-muted); line-height: 1.7; }

    /* HOW IT WORKS */
    .how-section { padding: var(--space-16) var(--space-6); background: var(--color-bg); }
    .how-steps { display: flex; justify-content: center; gap: var(--space-8); max-width: 1000px; margin: 0 auto; flex-wrap: wrap; }
    .how-step { text-align: center; max-width: 200px; }
    .how-step-number { width: 52px; height: 52px; background: var(--color-primary); border-radius: var(--radius-full); display: flex; align-items: center; justify-content: center; color: white; font-size: var(--font-size-xl); font-weight: 900; margin: 0 auto var(--space-4); }
    .how-step-title { font-size: var(--font-size-base); font-weight: 700; margin-bottom: var(--space-2); }
    .how-step-desc  { font-size: var(--font-size-sm); color: var(--color-muted); }

    /* CATEGORIES PREVIEW */
    .cats-section { padding: var(--space-16) var(--space-6); background: white; }
    .cats-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: var(--space-4); max-width: 1100px; margin: 0 auto; }

    /* FOOTER */
    .landing-footer { background: var(--color-dark-green); color: rgba(255,255,255,0.7); text-align: center; padding: var(--space-6); font-size: var(--font-size-sm); }
    .landing-footer span { color: var(--color-accent); font-weight: 700; }

    .section-heading { text-align: center; margin-bottom: var(--space-10); }
    .section-heading h2 { font-size: var(--font-size-3xl); font-weight: 900; color: var(--color-primary); margin-bottom: var(--space-3); }
    .section-heading p { font-size: var(--font-size-base); color: var(--color-muted); }

    @media(max-width:768px) {
      .hero h1 { font-size: 2.5rem; }
      .features-grid { grid-template-columns: 1fr; }
      .hero-stats { gap: var(--space-6); }
    }
  </style>
</head>
<body>

<!-- Navigation -->
<nav class="landing-nav">
  <div class="landing-logo">
    <div class="landing-logo-icon"><i class="fa-solid fa-cart-shopping"></i></div>
    CampusCart
  </div>
  <div style="display:flex;gap:1rem;align-items:center;">
    <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-ghost">
      <i class="fa-solid fa-right-to-bracket"></i> Login
    </a>
    <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-primary">
      <i class="fa-solid fa-user-plus"></i> Register
    </a>
  </div>
</nav>

<!-- Hero Section -->
<section class="hero">
  <div class="hero-content fade-in">
    <div class="hero-badge">
      <i class="fa-solid fa-graduation-cap"></i>
      Exclusively for College Students
    </div>
    <h1>The Smarter Way to<br><span>Buy, Sell & Share</span><br>on Campus</h1>
    <p class="hero-desc">
      CampusCart connects students to buy, sell, rent, and borrow academic and personal items — all within your campus. Save money. Reduce waste. Help your peers.
    </p>
    <div class="hero-cta">
      <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-secondary btn-lg">
        <i class="fa-solid fa-rocket"></i> Get Started Free
      </a>
      <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-outline-light btn-lg">
        <i class="fa-solid fa-right-to-bracket"></i> Login
      </a>
    </div>
    <div class="hero-stats">
      <div class="hero-stat">
        <div class="hero-stat-number">500+</div>
        <div class="hero-stat-label">Active Listings</div>
      </div>
      <div class="hero-stat">
        <div class="hero-stat-number">19</div>
        <div class="hero-stat-label">Categories</div>
      </div>
      <div class="hero-stat">
        <div class="hero-stat-number">100%</div>
        <div class="hero-stat-label">Students Only</div>
      </div>
      <div class="hero-stat">
        <div class="hero-stat-number">3 Types</div>
        <div class="hero-stat-label">Buy / Rent / Borrow</div>
      </div>
    </div>
  </div>
</section>

<!-- Features -->
<section class="features-section">
  <div class="section-heading">
    <h2>Everything You Need</h2>
    <p>One platform. Three ways to save money on campus.</p>
  </div>
  <div class="features-grid">
    <div class="feature-card">
      <div class="feature-icon"><i class="fa-solid fa-tags"></i></div>
      <h3 class="feature-title">Buy &amp; Sell</h3>
      <p class="feature-desc">List your old textbooks, electronics, or equipment and earn money. Find what you need from seniors at a fraction of the cost.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
      <h3 class="feature-title">Rent &amp; Borrow</h3>
      <p class="feature-desc">Need a DSLR for just one project? Borrow it from a classmate. Rent out your equipment during breaks and earn passive income.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
      <h3 class="feature-title">Safe &amp; Trusted</h3>
      <p class="feature-desc">Only verified students from your campus can access the marketplace. Ratings and reviews ensure you always know who you're dealing with.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
      <h3 class="feature-title">Smart Search</h3>
      <p class="feature-desc">Find exactly what you need with powerful filters — by category, price, condition, department, listing type, and more.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon"><i class="fa-solid fa-bell"></i></div>
      <h3 class="feature-title">Real-time Notifications</h3>
      <p class="feature-desc">Stay updated with instant notifications for requests, acceptances, returns, and reviews. Never miss a deal.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon"><i class="fa-solid fa-leaf"></i></div>
      <h3 class="feature-title">Eco Friendly</h3>
      <p class="feature-desc">Reduce unnecessary ct by reusing items already on campus. Save money while helping the environment.</p>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="how-section">
  <div class="section-heading">
    <h2>How It Works</h2>
    <p>Start in minutes. No complicated process.</p>
  </div>
  <div class="how-steps">
    <div class="how-step">
      <div class="how-step-number">1</div>
      <div class="how-step-title">Register</div>
      <p class="how-step-desc">Sign up with your college email and verify your student identity.</p>
    </div>
    <div class="how-step">
      <div class="how-step-number">2</div>
      <div class="how-step-title">List Items</div>
      <p class="how-step-desc">Post listings for items you want to sell, rent out, or lend to peers.</p>
    </div>
    <div class="how-step">
      <div class="how-step-number">3</div>
      <div class="how-step-title">Request</div>
      <p class="how-step-desc">Browse the marketplace, find what you need, and send a request.</p>
    </div>
    <div class="how-step">
      <div class="how-step-number">4</div>
      <div class="how-step-title">Connect</div>
      <p class="how-step-desc">Meet at a campus location, complete the transaction, and leave a review.</p>
    </div>
  </div>
</section>

<!-- Categories Preview -->
<section class="cats-section">
  <div class="section-heading">
    <h2>Browse by Category</h2>
    <p>19 categories covering every campus need.</p>
  </div>
  <div class="cats-grid">
    <?php
    $previewCats = [
      ['fa-book','Books'],['fa-calculator','Calculators'],['fa-flask','Lab Coats'],
      ['fa-drafting-compass','Drawing Kits'],['fa-microchip','Arduino'],['fa-server','Raspberry Pi'],
      ['fa-bolt','Electronics'],['fa-keyboard','Computer Acc.'],['fa-laptop','Laptops'],
      ['fa-desktop','Monitors'],['fa-print','Printers'],['fa-camera','DSLR Cameras'],
      ['fa-image','Photography'],['fa-futbol','Sports'],['fa-music','Music'],
      ['fa-pen','Stationery'],['fa-chair','Furniture'],['fa-bed','Hostel Essentials'],
      ['fa-box','Others'],
    ];
    foreach ($previewCats as $cat): ?>
    <div class="category-card" style="padding:var(--space-4); gap:var(--space-2);">
      <div class="category-icon" style="width:44px;height:44px;font-size:18px;">
        <i class="fa-solid <?= $cat[0] ?>"></i>
      </div>
      <div class="category-name"><?= $cat[1] ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- CTA Banner -->
<section style="background: linear-gradient(135deg, var(--color-primary), var(--color-secondary)); padding: var(--space-16) var(--space-6); text-align: center;">
  <h2 style="font-size: var(--font-size-3xl); font-weight: 900; color: white; margin-bottom: var(--space-4);">
    Ready to join your campus marketplace?
  </h2>
  <p style="color: rgba(255,255,255,0.8); margin-bottom: var(--space-8); font-size: var(--font-size-lg);">
    Join thousands of students saving money on campus today.
  </p>
  <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-secondary btn-lg">
    <i class="fa-solid fa-rocket"></i> Register Now – It's Free
  </a>
</section>

<!-- Footer -->
<footer class="landing-footer">
  <p>Built with <span>CampusCart</span> &copy; <?= date('Y') ?> – Campus Marketplace Platform</p>
  <p style="margin-top:0.5rem;">
    <a href="<?= APP_URL ?>/auth/login.php?role=admin" style="color:rgba(255,255,255,0.4);font-size:0.75rem;">Admin Login</a>
  </p>
</footer>

<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
