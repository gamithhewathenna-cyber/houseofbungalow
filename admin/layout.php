<?php
require_once __DIR__ . '/auth.php';
require_login();

/**
 * Usage:
 *   $page_title = 'Dashboard';
 *   include 'layout.php';   // opens the shell
 *   ... page content ...
 *   include 'layout_end.php';
 */
$page_title = $page_title ?? 'Admin';
$current    = basename($_SERVER['PHP_SELF']);

$mainNav = [
    ['href' => 'index.php',       'label' => 'Dashboard',          'icon' => 'grid',  'area' => null],
    ['href' => 'homepage.php',    'label' => 'Home Page',          'icon' => 'home',  'area' => 'content'],
    ['href' => 'reserve.php',     'label' => 'Reserve',            'icon' => 'reserve', 'area' => 'content'],
    ['href' => 'restaurant.php',  'label' => 'Restaurant & Menus', 'icon' => 'fork',  'area' => 'content'],
    ['href' => 'restaurantreservations.php', 'label' => 'Restaurant Reservations', 'icon' => 'reserve', 'area' => 'content'],
    ['href' => 'belowreservations.php', 'label' => 'Below Reservations', 'icon' => 'reserve', 'area' => 'content'],
    ['href' => 'cafe.php',        'label' => 'Café',               'icon' => 'cup',   'area' => 'content'],
    ['href' => 'below.php',       'label' => 'Below',              'icon' => 'moon',  'area' => 'content'],
    ['href' => 'whatson.php',     'label' => "What's On",          'icon' => 'ticket', 'area' => 'content'],
    ['href' => 'expresslunch.php', 'label' => 'Express Lunch',    'icon' => 'cup',   'area' => 'content'],
    ['href' => 'happyhour.php',   'label' => 'Happy Hour',         'icon' => 'glass', 'area' => 'content'],
    ['href' => 'brunch.php',      'label' => 'Bottomless Brunch',  'icon' => 'coffee', 'area' => 'content'],
    ['href' => 'dinnerparty.php', 'label' => 'Dinner Party',       'icon' => 'glass', 'area' => 'content'],
    ['href' => 'newyearseve.php', 'label' => "New Year's Eve 2027", 'icon' => 'calendar', 'area' => 'content'],
    ['href' => 'supperclub.php',  'label' => 'Supper Club',        'icon' => 'ticket', 'area' => 'content'],
    ['href' => 'privateevents.php', 'label' => 'Private Events',  'icon' => 'gift',  'area' => 'content'],
    ['href' => 'lineup.php',      'label' => "Week's Line-Up",     'icon' => 'calendar', 'area' => 'content'],
    ['href' => 'popup.php',       'label' => 'Popup Booking',      'icon' => 'popup', 'area' => 'content'],
    ['href' => 'notification.php', 'label' => 'Notification Ticker', 'icon' => 'bell', 'area' => 'content'],
    ['href' => 'faq.php',         'label' => 'FAQ',                'icon' => 'question', 'area' => 'content'],
    ['href' => 'contact.php',     'label' => 'Contact',            'icon' => 'pin',   'area' => 'content'],
    ['href' => 'careers.php',     'label' => 'Join Our Team',      'icon' => 'briefcase', 'area' => 'content'],
    ['href' => 'press.php',       'label' => 'Press & Media',      'icon' => 'pin',   'area' => 'content'],
    ['href' => 'newsletter.php',  'label' => 'Join Our Newsletter', 'icon' => 'mail',  'area' => 'content'],
    ['href' => 'privacy.php',     'label' => 'Privacy & Terms',    'icon' => 'question', 'area' => 'content'],
    ['href' => 'seo.php',         'label' => 'SEO',                'icon' => 'search', 'area' => 'content'],
];
$leadNav = [
    ['href' => 'enquiries.php',   'label' => 'Enquiries',          'icon' => 'inbox', 'area' => 'enquiries'],
    ['href' => 'vip-bottle-enquiries.php', 'label' => 'VIP Enquiries', 'icon' => 'inbox', 'area' => 'enquiries'],
    ['href' => 'career-applications.php', 'label' => 'Applications', 'icon' => 'inbox', 'area' => 'enquiries'],
    ['href' => 'press-enquiries.php', 'label' => 'Press Enquiries', 'icon' => 'inbox', 'area' => 'enquiries'],
    ['href' => 'subscribers.php', 'label' => 'Subscribers',        'icon' => 'mail',  'area' => 'enquiries'],
];
$systemNav = [
    ['href' => 'section.php?s=website', 'label' => 'Website Settings', 'icon' => 'gear', 'area' => 'admin'],
    ['href' => 'pagetemplates.php',     'label' => 'Page Templates',   'icon' => 'grid', 'area' => 'admin'],
    ['href' => 'users.php',             'label' => 'Admin Users',      'icon' => 'users', 'area' => 'admin'],
    ['href' => 'activity.php',          'label' => 'Activity Log',     'icon' => 'calendar', 'area' => 'admin'],
    ['href' => 'account.php',           'label' => 'Account',          'icon' => 'user', 'area' => null],
    ['href' => 'userguide.php',         'label' => 'User Guide',       'icon' => 'question', 'area' => null],
];

// Pages created from a template (admin > Page Templates) - up to 2, each
// with its own page_key.php + admin/page_key.php. Appended to the main
// content nav here so they show up without hand-editing this file.
try {
    $customPages = db()->query('SELECT page_key, label FROM custom_pages ORDER BY created_at ASC')->fetchAll();
    foreach ($customPages as $cp) {
        $mainNav[] = ['href' => $cp['page_key'] . '.php', 'label' => $cp['label'], 'icon' => 'calendar', 'area' => 'content'];
    }
} catch (Throwable $e) {
    // custom_pages table may not exist yet (migration not run) - skip quietly.
}
$mainNav = array_values(array_filter($mainNav, fn($item) => $item['area'] === null || admin_can($item['area'])));
$leadNav = array_values(array_filter($leadNav, fn($item) => $item['area'] === null || admin_can($item['area'])));
$systemNav = array_values(array_filter($systemNav, fn($item) => $item['area'] === null || admin_can($item['area'])));

// Show/Hide toggle shown next to each main page's sidebar link - admins
// only, not Content Editors. Skipped for the homepage, which can't be
// hidden, and for nav items that aren't a real public page (e.g. SEO,
// Week's Line-Up, Popup Booking).
$pageVisibility = [];
if (admin_can('admin')) {
    try {
        $rows = db()->query("SELECT id, page_key, page_visible FROM seo_meta WHERE page_key != 'index'")->fetchAll();
        foreach ($rows as $r) {
            $pageVisibility[$r['page_key']] = ['id' => (int) $r['id'], 'visible' => (int) $r['page_visible'] === 1];
        }
    } catch (Throwable $e) {
        // seo_meta.page_visible may not exist yet (migration not run) - skip quietly.
    }
}

// Unread-lead counts, shown as a badge on each Lead Management nav item
// (and a total next to the section label).
$leadTableMap = [
    'enquiries.php'                => 'enquiries',
    'vip-bottle-enquiries.php'     => 'vip_bottle_enquiries',
    'career-applications.php'      => 'career_applications',
    'press-enquiries.php'          => 'press_enquiries',
    'subscribers.php'              => 'subscribers',
];
$leadUnreadTotal = 0;
try {
    foreach ($leadNav as &$item) {
        $table = $leadTableMap[$item['href']] ?? null;
        if ($table === null) {
            continue;
        }
        $count = (int) db()->query("SELECT COUNT(*) FROM `$table` WHERE is_read = 0")->fetchColumn();
        if ($count > 0) {
            $item['badge'] = $count;
            $leadUnreadTotal += $count;
        }
    }
    unset($item);
} catch (Throwable $e) {
    // is_read column may not exist yet (migration not run) - skip badges quietly.
}

function nav_icon(string $key): void
{
    $icons = [
        'grid'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'home'  => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.5V20h13V9.5"/><path d="M9.5 20v-6h5v6"/>',
        'mail'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M4 6.5l8 6.5 8-6.5"/>',
        'gear'  => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
        'users' => '<circle cx="8.5" cy="8" r="3"/><path d="M2.5 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M14.5 20c.3-2.6 2.2-4.6 4.7-4.9"/>',
        'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-4.4 3.6-8 8-8s8 3.6 8 8"/>',
        'fork'  => '<path d="M6 2v8a2 2 0 0 0 4 0V2M8 2v20M18 2c-2 1.5-2 4-2 6 0 2.5 1 3 2 3.5V22"/>',
        'moon'  => '<path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a7 7 0 0 0 10.5 10.5Z"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'ticket' => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V8Z"/><path d="M13 6v2M13 11v2M13 16v2"/>',
        'coffee' => '<path d="M4 9h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9Z"/><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M7 2c0 1.2-1 1.3-1 2.5S7 6.3 7 7.5M11 2c0 1.2-1 1.3-1 2.5S11 6.3 11 7.5"/>',
        'glass' => '<path d="M5 3h14l-2.2 9.2a4.8 4.8 0 0 1-9.6 0L5 3Z"/><path d="M12 15v6M8 21h8"/>',
        'gift'  => '<rect x="3" y="9" width="18" height="4" rx="1"/><rect x="4" y="13" width="16" height="8" rx="1"/><path d="M12 9v12M12 9C9.5 9 8 7.5 8 6a2.5 2.5 0 0 1 4-2c1 1.2 1 3 0 5ZM12 9c2.5 0 4-1.5 4-3a2.5 2.5 0 0 0-4-2c-1 1.2-1 3 0 5Z"/>',
        'cup'   => '<path d="M5 9h11v6a5 5 0 0 1-5 5H9a4 4 0 0 1-4-4V9Z"/><path d="M16 10h1.5a2.5 2.5 0 0 1 0 5H16"/><path d="M9 3c0 1-1.2 1-1.2 2S9 6.5 9 7.5M13 3c0 1-1.2 1-1.2 2S13 6.5 13 7.5"/>',
        'popup' => '<rect x="3" y="4" width="18" height="14" rx="2"/><path d="M3 8h18"/><path d="M9.5 13.5l2 2 3-3.5"/>',
        'question' => '<circle cx="12" cy="12" r="9"/><path d="M9.2 9.3a2.8 2.8 0 0 1 5.4.9c0 1.8-2.6 2-2.6 3.8"/><circle cx="12" cy="17" r=".2" fill="currentColor"/>',
        'reserve' => '<rect x="3" y="10" width="18" height="10" rx="2"/><path d="M7 10V7a5 5 0 0 1 10 0v3"/><path d="M9 14h.01M12 14h.01M15 14h.01"/>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M2 13h20"/>',
        'inbox' => '<path d="M3 13h5l1.5 3h5L16 13h5"/><path d="M5.5 6h13L21 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-6L5.5 6Z"/>',
        'pin'   => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 12 2a7 7 0 0 1 7 7.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'bell'  => '<path d="M6 10a6 6 0 1 1 12 0c0 4 1.5 5.5 1.5 5.5H4.5S6 14 6 10Z"/><path d="M10 19a2 2 0 0 0 4 0"/>',
    ];
    echo '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . ($icons[$key] ?? '') . '</svg>';
}

function nav_link(array $item, string $current, array $pageVisibility = []): void
{
    $base   = strtok($item['href'], '?');
    $active = $current === $base;
    $key    = pathinfo($base, PATHINFO_FILENAME);
    $toggle = $pageVisibility[$key] ?? null;
    ?>
    <div class="nav-item-row">
      <a href="<?= e($item['href']) ?>" class="nav-item<?= $active ? ' active' : '' ?><?= $toggle ? ' has-toggle' : '' ?>">
        <?php nav_icon($item['icon']); ?>
        <span><?= e($item['label']) ?></span>
        <?php if (!empty($item['badge'])): ?><span class="nav-badge"><?= (int) $item['badge'] ?></span><?php endif; ?>
      </a>
      <?php if ($toggle): ?>
        <label class="nav-page-toggle" title="<?= $toggle['visible'] ? 'Visible on site - click to hide' : 'Hidden from site - click to show' ?>">
          <input type="checkbox" data-page-id="<?= $toggle['id'] ?>" <?= $toggle['visible'] ? 'checked' : '' ?>>
          <span class="nav-page-toggle-slider"></span>
        </label>
      <?php endif; ?>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title) ?> - <?= e(SITE_NAME) ?> Admin</title>
<link rel="stylesheet" href="admin.css">
<script src="crop.js" defer></script>
</head>
<body class="admin-body">
<aside class="sidebar">
  <div class="sidebar-brand">House of Bungalow<span>Admin</span></div>
  <nav class="sidebar-nav">
    <?php foreach ($mainNav as $item): nav_link($item, $current, $pageVisibility); endforeach; ?>

    <?php if ($leadNav): ?>
      <div class="nav-section-label">Lead Management<?php if ($leadUnreadTotal > 0): ?><span class="nav-badge nav-badge-total"><?= $leadUnreadTotal ?></span><?php endif; ?></div>
      <?php foreach ($leadNav as $item): nav_link($item, $current); endforeach; ?>
    <?php endif; ?>

    <div class="nav-section-label">System</div>
    <?php foreach ($systemNav as $item): nav_link($item, $current); endforeach; ?>
  </nav>
  <a class="sidebar-logout" href="logout.php">Log out</a>
</aside>
<script>
(function () {
  var csrf = <?= json_encode(csrf_token()) ?>;
  document.querySelectorAll('.nav-page-toggle input').forEach(function (cb) {
    cb.addEventListener('change', function () {
      var id = this.dataset.pageId;
      var visible = this.checked;
      var box = this;
      fetch('ajax-toggle-page.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'csrf=' + encodeURIComponent(csrf) + '&id=' + encodeURIComponent(id) + '&page_visible=' + (visible ? '1' : '0')
      }).then(function (r) { return r.json(); }).then(function (data) {
        if (!data.ok) {
          box.checked = !visible;
          alert(data.error || 'Could not update. Please try again.');
        }
      }).catch(function () {
        box.checked = !visible;
        alert('Could not update. Please try again.');
      });
    });
  });
})();
</script>
<main class="content">
  <div class="topbar">
    <h1><?= e($page_title) ?></h1>
    <div class="topbar-right">
      <a href="userguide.php" target="_blank" class="btn btn-ghost">User Guide</a>
      <a href="../index.php" target="_blank" class="btn btn-ghost">View Site ↗</a>
      <span class="who">
        <?= e(current_admin()['username']) ?>
        <?php foreach (admin_roles() as $r): ?><span class="role-badge"><?= e(role_label($r)) ?></span><?php endforeach; ?>
      </span>
    </div>
  </div>
  <div class="panel">
    <?php if (!empty($_GET['saved'])): ?>
      <div class="alert ok">Changes saved.</div>
    <?php endif; ?>
