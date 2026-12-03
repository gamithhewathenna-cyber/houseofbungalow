<?php
require_once __DIR__ . '/functions.php';

if (setting('maintenance_mode', '0') === '1') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['admin'])) {
        http_response_code(503);
        header('Retry-After: 3600');
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(SITE_NAME) ?> - Down for Maintenance</title>
<style>
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;
    background:<?= e(setting('theme_cream', '#F2E8DE')) ?>;color:<?= e(setting('theme_ink', '#545355')) ?>;
    font-family:Georgia,'Times New Roman',serif;text-align:center;padding:24px;}
</style>
</head>
<body>
  <div>
    <h1><?= e(SITE_NAME) ?></h1>
    <p>We're currently making some updates. Please check back shortly.</p>
  </div>
</body>
</html>
        <?php
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-KN72P64W');</script>
<!-- End Google Tag Manager -->
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-VSW4ZYTRGB"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-VSW4ZYTRGB');
</script>
<!-- End Google tag (gtag.js) -->
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '39614423908148518');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=39614423908148518&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
<?php
  // Current page's filename (without .php), used to look up its SEO
  // overrides. CURRENT_PAGE_FILE is set by seo-router.php when a page is
  // reached through a custom SEO slug instead of its default filename.
  $__seo_page_key = basename(defined('CURRENT_PAGE_FILE') ? CURRENT_PAGE_FILE : ($_SERVER['SCRIPT_NAME'] ?? ''), '.php');
  $__seo = seo_meta_for($__seo_page_key);
  $__seo_title = $__seo['seo_title'] !== '' ? $__seo['seo_title'] : ($page_meta_title ?? setting('intro_heading', SITE_NAME));
  $__seo_description = $__seo['seo_description'] !== '' ? $__seo['seo_description'] : ($page_meta_description ?? setting('intro_p1'));
?>
<?php if (setting('seo_visible', '1') !== '1'): ?>
<meta name="robots" content="noindex,nofollow">
<?php endif; ?>
<title><?= e($__seo_title) ?> - <?= e(SITE_NAME) ?></title>
<meta name="description" content="<?= e($__seo_description) ?>">
<?php if ($__seo['seo_keyphrase'] !== ''): ?>
<meta name="keywords" content="<?= e($__seo['seo_keyphrase']) ?>">
<?php endif; ?>
<link rel="canonical" href="<?= e(site_origin() . url($__seo_page_key . '.php')) ?>">
<link rel="icon" type="image/png" href="<?= e(asset('assets/img/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<?php $__fonts_url = 'https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,300;0,400;0,500;0,600;1,200;1,300;1,400;1,500&family=Hanken+Grotesk:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap'; ?>
<link rel="preload" as="style" href="<?= e($__fonts_url) ?>">
<link rel="stylesheet" href="<?= e($__fonts_url) ?>" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="<?= e($__fonts_url) ?>"></noscript>
<style>
<?php readfile(__DIR__ . '/../assets/css/style.css'); ?>
</style>
<style>
:root{
  --cream:<?= e(setting('theme_cream', '#F2E8DE')) ?>;
  --ink:<?= e(setting('theme_ink', '#545355')) ?>;
  --ink-soft:<?= e(setting('theme_ink_soft', '#7d7873')) ?>;
  --ink-mute:<?= e(setting('theme_ink_mute', '#948f8a')) ?>;
  --maroon:<?= e(setting('theme_maroon', '#620E15')) ?>;
  --dark:<?= e(setting('theme_dark', '#0d0b0a')) ?>;
}
</style>
<?php if ($__seo_page_key === 'below'): ?>
<!-- Meta Pixel Code (Below page only) -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '29213263994937695');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=29213263994937695&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code (Below page only) -->
<?php endif; ?>
</head>
<body>
<?php include __DIR__ . '/ticker-bar.php'; ?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-KN72P64W"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->

<header class="site-header" id="siteHeader">
  <div class="container">
    <a class="brand-logo" href="<?= e(url('index.php')) ?>" aria-label="<?= e(SITE_NAME) ?>">
      <img src="<?= e(asset(setting('logo_white', 'assets/img/logo-white.png'))) ?>" alt="<?= e(SITE_NAME) ?>" fetchpriority="high">
    </a>
    <nav class="header-nav">
      <?php if (section_visible('header_vip')): ?>
        <a href="<?= e(url(setting('nav_link_1_url','#'))) ?>"><?= e(setting('nav_link_1_label','VIP')) ?></a>
      <?php endif; ?>
      <a class="js-booking-popup-trigger" href="<?= e(url(setting('nav_link_2_url','#'))) ?>"><?= e(setting('nav_link_2_label','RESERVE')) ?></a>
      <button class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false" aria-controls="mobileMenu">
        <span></span><span></span><span></span>
      </button>
    </nav>
  </div>
</header>

<nav class="mobile-menu" id="mobileMenu" aria-hidden="true">
  <div class="mobile-menu-links">
    <a href="<?= e(url('index.php')) ?>">HOME</a>
    <?php if (page_visible('restaurant')): ?><a href="<?= e(url('restaurant.php')) ?>">RESTAURANT &amp; MENUS</a><?php endif; ?>
    <?php if (page_visible('below')): ?><a href="<?= e(url('below.php')) ?>">BELOW</a><?php endif; ?>
    <?php if (page_visible('whatson')): ?><a href="<?= e(url('whatson.php')) ?>">WHAT'S ON</a><?php endif; ?>
    <?php if (page_visible('expresslunch')): ?><a href="<?= e(url('expresslunch.php')) ?>">EXPRESS LUNCH</a><?php endif; ?>
    <?php if (page_visible('brunch')): ?><a href="<?= e(url('brunch.php')) ?>">BOTTOMLESS BRUNCH</a><?php endif; ?>
    <?php if (page_visible('dinnerparty')): ?><a href="<?= e(url('dinnerparty.php')) ?>">DINNER PARTY</a><?php endif; ?>
    <?php if (page_visible('privateevents')): ?><a href="<?= e(url('privateevents.php')) ?>">PRIVATE EVENTS</a><?php endif; ?>
    <?php if (page_visible('cafe')): ?><a href="<?= e(url('cafe.php')) ?>">CAFÉ</a><?php endif; ?>
    <?php if (page_visible('faq')): ?><a href="<?= e(url('faq.php')) ?>">FAQs</a><?php endif; ?>
    <?php
    // Pages created from a template (admin > Page Templates) - shown here
    // automatically, same as every other page, so nothing needs to be
    // hand-edited in this file when one is created.
    try {
        foreach (db()->query('SELECT page_key, label FROM custom_pages ORDER BY created_at ASC')->fetchAll() as $__cp) {
            if (!page_visible($__cp['page_key'])) continue;
            ?><a href="<?= e(url($__cp['page_key'] . '.php')) ?>"><?= e(strtoupper($__cp['label'])) ?></a><?php
        }
    } catch (Throwable $e) {
        // custom_pages table may not exist yet (migration not run) - skip quietly.
    }
    ?>
  </div>
</nav>

<script>
(function () {
  var toggle = document.getElementById('navToggle');
  var menu = document.getElementById('mobileMenu');
  var header = document.getElementById('siteHeader');
  if (!toggle || !menu || !header) return;

  function setMenu(open) {
    menu.classList.toggle('is-open', open);
    header.classList.toggle('menu-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    menu.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (open) {
      window.__hobScrollY = window.scrollY || window.pageYOffset || 0;
      document.body.style.top = (-window.__hobScrollY) + 'px';
      document.body.classList.add('scroll-locked');
    } else {
      document.body.classList.remove('scroll-locked');
      document.body.style.top = '';
      window.scrollTo(0, window.__hobScrollY || 0);
    }
  }

  toggle.addEventListener('click', function () {
    setMenu(!menu.classList.contains('is-open'));
  });

  menu.querySelectorAll('a').forEach(function (link) {
    link.addEventListener('click', function () { setMenu(false); });
  });
})();
</script>

<?php
// Page Show/Hide (admin > Main Pages). A hidden page shows "Page not
// found" to visitors; a logged-in admin can still preview it, with a
// banner reminding them it's hidden.
if (!page_visible($__seo_page_key)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['admin'])) {
        http_response_code(404);
        ?>
        <section class="page-hero-intro reveal">
          <div class="container">
            <h1>Page not found</h1>
            <p class="lede">The page you're looking for doesn't exist or may have moved.</p>
          </div>
        </section>
        <?php
        include __DIR__ . '/footer.php';
        exit;
    }
    ?>
    <div style="background:#620E15;color:#fff;text-align:center;padding:10px 16px;font-family:'Hanken Grotesk',sans-serif;font-size:13px;">
      This page is hidden from visitors (admin &gt; Main Pages). Only you can see it while logged in. <a href="<?= e(rtrim(BASE_URL, '/')) ?>/admin/pages.php" style="color:#fff;text-decoration:underline;">Manage page visibility</a>
    </div>
    <?php
}
?>
