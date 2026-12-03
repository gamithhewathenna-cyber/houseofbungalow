<?php
require_once __DIR__ . '/includes/functions.php';

$page_meta_title       = setting('__PREFIX___heading', '__LABEL__ At House Of Bungalow');
$page_meta_description = setting('__PREFIX___p1');

include __DIR__ . '/includes/header.php';

$__PREFIX___hero_image = asset(setting('__PREFIX___hero_image', 'assets/img/restaurant.jpg'));
$__PREFIX___hero_video = setting('__PREFIX___hero_video');
$__PREFIX___hero_video_mime = ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime'][strtolower(pathinfo($__PREFIX___hero_video, PATHINFO_EXTENSION))] ?? 'video/mp4';

$rest_cats = blocks('__PREFIX___rest_menu_cat');
$rest_items_by_cat = [];
foreach ($rest_cats as $cat) {
    $rest_items_by_cat[$cat['id']] = blocks('__PREFIX___rest_menu_item_' . $cat['id']);
}
$below_cats = blocks('__PREFIX___below_menu_cat');
$below_items_by_cat = [];
foreach ($below_cats as $cat) {
    $below_items_by_cat[$cat['id']] = blocks('__PREFIX___below_menu_item_' . $cat['id']);
}

/** Renders a flat "Name / description" list of menu items (no Type system - just name + description). */
function render___PREFIX___menu_items(array $items): void
{
    if (!$items) {
        ?><p class="cup-dark-dummy">Menu details coming soon.</p><?php
        return;
    }
    foreach ($items as $item) {
        ?>
        <div class="menu-item">
          <div class="menu-item-title"><span><?= e($item['title']) ?></span></div>
          <?php if ($item['body']): ?><div class="menu-item-desc"><?= e($item['body']) ?></div><?php endif; ?>
        </div>
        <?php
    }
}

/** Splits a one-per-line textarea setting into a plain array, dropping blank lines. */
function __PREFIX___lines(string $raw): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));
}
?>

<!-- Hero ------------------------------------------------------------- -->
<?php if (section_visible('__PREFIX___hero')): ?>
<section class="hero"<?php if (!$__PREFIX___hero_video): ?> style="background-image:url('<?= e($__PREFIX___hero_image) ?>');"<?php endif; ?>>
  <?php if ($__PREFIX___hero_video): ?>
    <video class="hero-video" autoplay muted loop playsinline preload="auto">
      <source src="<?= e(asset($__PREFIX___hero_video)) ?>" type="<?= e($__PREFIX___hero_video_mime) ?>">
    </video>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- Top Intro -------------------------------------------------------------- -->
<?php if (section_visible('__PREFIX___intro')): ?>
<section class="page-hero-intro reveal">
  <div class="container">
    <h1><?= e(setting('__PREFIX___heading', '__LABEL__ At House Of Bungalow')) ?></h1>
    <p class="subheading"><?= e(setting('__PREFIX___subheading')) ?></p>
    <p class="lede"><?= e(setting('__PREFIX___lede')) ?></p>
    <p><?= enl(setting('__PREFIX___p1')) ?></p>
    <p><?= enl(setting('__PREFIX___p2')) ?></p>
    <?php if (setting('__PREFIX___p3')): ?><p><?= enl(setting('__PREFIX___p3')) ?></p><?php endif; ?>
    <?php if (setting('__PREFIX___date')): ?><p class="hours-line" style="text-align:center;"><?= e(setting('__PREFIX___date')) ?></p><?php endif; ?>
    <div class="btn-wrap btn-wrap-row">
      <?php if (setting('__PREFIX___btn1_label')): ?><a class="link-underline" href="<?= e(url(setting('__PREFIX___btn1_url','#'))) ?>"><?= e(setting('__PREFIX___btn1_label')) ?></a><?php endif; ?>
      <?php if (setting('__PREFIX___btn2_label')): ?><a class="link-underline" href="<?= e(url(setting('__PREFIX___btn2_url','#'))) ?>"><?= e(setting('__PREFIX___btn2_label')) ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php
/**
 * Content sections below the Intro, in their admin-configurable order
 * (admin > __LABEL__ > Section Order, admins only - Hero and Intro
 * always stay fixed at the top).
 */
$__PREFIX___sections = [
    '__PREFIX___rest' => function (): void {
        if (!section_visible('__PREFIX___rest')) return;
        ?>
<section class="split-section reveal">
  <div class="container">
    <div class="split-grid">
      <div class="split-media">
        <img loading="lazy" decoding="async" src="<?= e(asset(setting('__PREFIX___rest_image', 'assets/img/restaurant.jpg'))) ?>" alt="<?= e(setting('__PREFIX___rest_heading')) ?>">
      </div>
      <div class="split-copy">
        <p class="eyebrow"><?= e(setting('__PREFIX___rest_eyebrow', '__LABEL__ At')) ?></p>
        <h2><?= e(setting('__PREFIX___rest_heading', 'The Restaurant')) ?></h2>
        <?php if (setting('__PREFIX___rest_subheading')): ?><p class="hours-line"><?= e(setting('__PREFIX___rest_subheading')) ?></p><?php endif; ?>
        <?php if (setting('__PREFIX___rest_lede')): ?><p><em><?= e(setting('__PREFIX___rest_lede')) ?></em></p><?php endif; ?>
        <p><?= enl(setting('__PREFIX___rest_p1')) ?></p>
        <?php if (setting('__PREFIX___rest_p2')): ?><p><?= enl(setting('__PREFIX___rest_p2')) ?></p><?php endif; ?>
        <?php if (setting('__PREFIX___rest_date')): ?><p class="hours-line"><?= e(setting('__PREFIX___rest_date')) ?></p><?php endif; ?>

        <div class="__PREFIX__-price-box">
          <?php if (setting('__PREFIX___rest_price_eyebrow')): ?><p class="__PREFIX__-price-eyebrow"><?= e(setting('__PREFIX___rest_price_eyebrow')) ?></p><?php endif; ?>
          <?php if (setting('__PREFIX___rest_price')): ?><p class="__PREFIX__-price"><?= e(setting('__PREFIX___rest_price')) ?></p><?php endif; ?>
          <?php if (setting('__PREFIX___rest_price_note')): ?><p class="__PREFIX__-price-note"><?= e(setting('__PREFIX___rest_price_note')) ?></p><?php endif; ?>
        </div>

        <div class="__PREFIX__-jump-links">
          <?php if (setting('__PREFIX___rest_expander1_label')): ?><a class="tag-btn" href="#__PREFIX__-menu">&#8595; <?= e(setting('__PREFIX___rest_expander1_label')) ?></a><?php endif; ?>
          <?php if (setting('__PREFIX___rest_expander2_label')): ?><a class="tag-btn" href="#__PREFIX__-bev">&#8595; <?= e(setting('__PREFIX___rest_expander2_label')) ?></a><?php endif; ?>
        </div>

        <?php if (setting('__PREFIX___rest_btn_label')): ?>
          <div class="btn-wrap">
            <a class="link-underline" href="<?= e(url(setting('__PREFIX___rest_btn_url','#'))) ?>"><?= e(setting('__PREFIX___rest_btn_label')) ?></a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php
        if (setting('__PREFIX___rest_bev_standard_items') || setting('__PREFIX___rest_bev_premium_items')): ?>
<section id="__PREFIX__-bev" class="section reveal">
  <div class="container">
    <?php if (setting('__PREFIX___rest_bev_lede')): ?><p class="eyebrow"><?= e(setting('__PREFIX___rest_bev_lede')) ?></p><?php endif; ?>
    <h2>Beverage Packages</h2>
    <?php if (setting('__PREFIX___rest_bev_intro')): ?><p class="menu-dark-lede"><?= enl(setting('__PREFIX___rest_bev_intro')) ?></p><?php endif; ?>
    <div class="__PREFIX__-bev-grid">
      <div class="__PREFIX__-bev-card">
        <h3><?= e(setting('__PREFIX___rest_bev_standard_heading', 'Standard Package')) ?></h3>
        <p class="__PREFIX__-bev-price"><?= e(setting('__PREFIX___rest_bev_standard_price')) ?></p>
        <ul>
          <?php foreach (__PREFIX___lines(setting('__PREFIX___rest_bev_standard_items')) as $line): ?>
            <li><?= e($line) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="__PREFIX__-bev-card">
        <h3><?= e(setting('__PREFIX___rest_bev_premium_heading', 'Premium Package')) ?></h3>
        <p class="__PREFIX__-bev-price"><?= e(setting('__PREFIX___rest_bev_premium_price')) ?></p>
        <ul>
          <?php foreach (__PREFIX___lines(setting('__PREFIX___rest_bev_premium_items')) as $line): ?>
            <li><?= e($line) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php if (setting('__PREFIX___rest_bev_note1')): ?><p class="menu-note"><?= e(setting('__PREFIX___rest_bev_note1')) ?></p><?php endif; ?>
    <?php if (setting('__PREFIX___rest_bev_note2')): ?><p class="menu-note"><?= enl(setting('__PREFIX___rest_bev_note2')) ?></p><?php endif; ?>
  </div>
</section>
<?php endif;
    },
    '__PREFIX___below' => function (): void {
        if (!section_visible('__PREFIX___below')) return;
        ?>
<section class="split-section reveal">
  <div class="container">
    <div class="split-grid">
      <div class="split-copy">
        <p class="eyebrow"><?= e(setting('__PREFIX___below_eyebrow', '__LABEL__ At')) ?></p>
        <h2><?= e(setting('__PREFIX___below_heading', 'Below')) ?></h2>
        <?php if (setting('__PREFIX___below_subheading')): ?><p class="hours-line"><?= e(setting('__PREFIX___below_subheading')) ?></p><?php endif; ?>
        <?php if (setting('__PREFIX___below_lede')): ?><p><em><?= e(setting('__PREFIX___below_lede')) ?></em></p><?php endif; ?>
        <p><?= enl(setting('__PREFIX___below_p1')) ?></p>
        <?php if (setting('__PREFIX___below_p2')): ?><p><?= enl(setting('__PREFIX___below_p2')) ?></p><?php endif; ?>
        <?php if (setting('__PREFIX___below_date')): ?><p class="hours-line"><?= e(setting('__PREFIX___below_date')) ?></p><?php endif; ?>

        <div class="__PREFIX__-price-box">
          <?php if (setting('__PREFIX___below_price_eyebrow')): ?><p class="__PREFIX__-price-eyebrow"><?= e(setting('__PREFIX___below_price_eyebrow')) ?></p><?php endif; ?>
          <?php if (setting('__PREFIX___below_price')): ?><p class="__PREFIX__-price"><?= e(setting('__PREFIX___below_price')) ?></p><?php endif; ?>
        </div>

        <div class="__PREFIX__-jump-links">
          <?php if (setting('__PREFIX___below_expander1_label')): ?><a class="tag-btn" href="#__PREFIX__-menu">&#8595; <?= e(setting('__PREFIX___below_expander1_label')) ?></a><?php endif; ?>
          <?php if (setting('__PREFIX___below_expander2_label')): ?><a class="tag-btn" href="#__PREFIX__-drinks">&#8595; <?= e(setting('__PREFIX___below_expander2_label')) ?></a><?php endif; ?>
        </div>

        <?php if (setting('__PREFIX___below_btn_label')): ?>
          <div class="btn-wrap">
            <a class="link-underline" href="<?= e(url(setting('__PREFIX___below_btn_url','#'))) ?>"><?= e(setting('__PREFIX___below_btn_label')) ?></a>
          </div>
        <?php endif; ?>
      </div>
      <div class="split-media">
        <img loading="lazy" decoding="async" src="<?= e(asset(setting('__PREFIX___below_image', 'assets/img/below.jpg'))) ?>" alt="<?= e(setting('__PREFIX___below_heading')) ?>">
      </div>
    </div>
  </div>
</section>
<?php
        $drinkGroups = array_filter([
            'Champagne'           => __PREFIX___lines(setting('__PREFIX___below_drinks_champagne_items')),
            'White Wine'          => __PREFIX___lines(setting('__PREFIX___below_drinks_white_items')),
            'Rosé'                => __PREFIX___lines(setting('__PREFIX___below_drinks_rose_items')),
            'Red Wine'            => __PREFIX___lines(setting('__PREFIX___below_drinks_red_items')),
            'Beer'                => __PREFIX___lines(setting('__PREFIX___below_drinks_beer_items')),
            'Signature Cocktails' => __PREFIX___lines(setting('__PREFIX___below_drinks_cocktails_items')),
        ]);
        if ($drinkGroups): ?>
<section id="__PREFIX__-drinks" class="section reveal">
  <div class="container">
    <h2>The Drinks</h2>
    <?php if (setting('__PREFIX___below_drinks_lede')): ?><p class="menu-dark-lede"><?= e(setting('__PREFIX___below_drinks_lede')) ?></p><?php endif; ?>
    <div class="__PREFIX__-drinks-list">
      <?php foreach ($drinkGroups as $label => $lines): ?>
        <div class="__PREFIX__-drinks-group">
          <h4 class="menu-heading"><?= e($label) ?></h4>
          <?php foreach ($lines as $line): ?><p class="menu-line"><?= e($line) ?></p><?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif;
    },
    '__PREFIX___menus' => function () use ($rest_cats, $rest_items_by_cat, $below_cats, $below_items_by_cat): void {
        if (!$rest_cats && !$below_cats) return;
        ?>
<section id="__PREFIX__-menu" class="menu-dark menu-light reveal">
  <div class="container">
    <h2 class="menu-dark-heading"><?= e(setting('__PREFIX___menus_heading', 'The Menu')) ?></h2>

    <div class="menu-dark-tabs">
      <button type="button" class="menu-dark-tab-btn active" data-__PREFIX__-side-tab="rest"><?= e(setting('__PREFIX___menus_rest_label', 'The Table')) ?></button>
      <button type="button" class="menu-dark-tab-btn" data-__PREFIX__-side-tab="below"><?= e(setting('__PREFIX___menus_below_label', 'The Menu')) ?></button>
    </div>

    <div class="menu-dark-panel-wrap">
      <div class="menu-dark-panel active" data-__PREFIX__-side-panel="rest">
        <?php if ($rest_cats): ?>
          <div class="menu-dark-subtabs">
            <?php foreach ($rest_cats as $i => $cat): ?>
              <button type="button" class="menu-dark-subtab-btn<?= $i === 0 ? ' active' : '' ?>"><?= e($cat['title']) ?><?= $cat['subtitle'] ? ' - ' . e($cat['subtitle']) : '' ?></button>
            <?php endforeach; ?>
          </div>
          <div class="menu-dark-subpanel-wrap">
            <?php foreach ($rest_cats as $i => $cat): ?>
              <div class="menu-dark-subpanel<?= $i === 0 ? ' active' : '' ?>">
                <?php render___PREFIX___menu_items($rest_items_by_cat[$cat['id']]); ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="menu-dark-panel" data-__PREFIX__-side-panel="below">
        <?php if ($below_cats): ?>
          <div class="menu-dark-subtabs">
            <?php foreach ($below_cats as $i => $cat): ?>
              <button type="button" class="menu-dark-subtab-btn<?= $i === 0 ? ' active' : '' ?>"><?= e($cat['title']) ?></button>
            <?php endforeach; ?>
          </div>
          <div class="menu-dark-subpanel-wrap">
            <?php foreach ($below_cats as $i => $cat): ?>
              <div class="menu-dark-subpanel<?= $i === 0 ? ' active' : '' ?>">
                <?php render___PREFIX___menu_items($below_items_by_cat[$cat['id']]); ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php
    },
    '__PREFIX___summary' => function (): void {
        if (!section_visible('__PREFIX___summary')) return;
        ?>
<section class="textblock reveal">
  <div class="container">
    <h2><?= e(setting('__PREFIX___summary_heading', 'Two Experiences. One House.')) ?></h2>
    <?php if (setting('__PREFIX___summary_subheading')): ?><p class="hours-line"><?= e(setting('__PREFIX___summary_subheading')) ?></p><?php endif; ?>
    <?php if (setting('__PREFIX___summary_p1')): ?><p><?= enl(setting('__PREFIX___summary_p1')) ?></p><?php endif; ?>
    <?php if (setting('__PREFIX___summary_date')): ?><p class="hours-line"><?= e(setting('__PREFIX___summary_date')) ?></p><?php endif; ?>

    <div class="__PREFIX__-summary-grid">
      <div class="__PREFIX__-summary-col">
        <h3><?= e(setting('__PREFIX___rest_heading', 'The Restaurant')) ?></h3>
        <?php if (setting('__PREFIX___summary_rest_detail1')): ?><p><?= e(setting('__PREFIX___summary_rest_detail1')) ?></p><?php endif; ?>
        <?php if (setting('__PREFIX___summary_rest_detail2')): ?><p><?= e(setting('__PREFIX___summary_rest_detail2')) ?></p><?php endif; ?>
        <?php if (setting('__PREFIX___summary_rest_btn_label')): ?>
          <div class="btn-wrap"><a class="link-underline" href="<?= e(url(setting('__PREFIX___summary_rest_btn_url','#'))) ?>"><?= e(setting('__PREFIX___summary_rest_btn_label')) ?></a></div>
        <?php endif; ?>
      </div>
      <div class="__PREFIX__-summary-col">
        <h3><?= e(setting('__PREFIX___below_heading', 'Below')) ?></h3>
        <?php if (setting('__PREFIX___summary_below_detail1')): ?><p><?= e(setting('__PREFIX___summary_below_detail1')) ?></p><?php endif; ?>
        <?php if (setting('__PREFIX___summary_below_btn_label')): ?>
          <div class="btn-wrap"><a class="link-underline" href="<?= e(url(setting('__PREFIX___summary_below_btn_url','#'))) ?>"><?= e(setting('__PREFIX___summary_below_btn_label')) ?></a></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php
    },
];
foreach (section_order('__PAGEKEY__', array_keys($__PREFIX___sections)) as $__PREFIX___key) {
    $__PREFIX___sections[$__PREFIX___key]();
}
?>

<script>
(function () {
  var tabs = document.querySelectorAll('[data-__PREFIX__-side-tab]');
  var panels = document.querySelectorAll('[data-__PREFIX__-side-panel]');
  if (!tabs.length) return;
  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      tabs.forEach(function (b) { b.classList.remove('active'); });
      panels.forEach(function (p) { p.classList.remove('active'); });
      btn.classList.add('active');
      var panel = document.querySelector('[data-__PREFIX__-side-panel="' + btn.dataset.__PREFIX__SideTab + '"]');
      if (panel) panel.classList.add('active');
    });
  });
})();
</script>

<script>
(function () {
  // Category sub-tabs within each side (one per section heading) - each
  // row's buttons map 1:1 by position to the panels in the sub-panel-wrap
  // right after it.
  document.querySelectorAll('.menu-dark-subtabs').forEach(function (row) {
    var buttons = Array.prototype.slice.call(row.querySelectorAll('.menu-dark-subtab-btn'));
    var panelWrap = row.nextElementSibling;
    if (!panelWrap) return;
    var panels = Array.prototype.slice.call(panelWrap.querySelectorAll('.menu-dark-subpanel'));
    buttons.forEach(function (btn, i) {
      btn.addEventListener('click', function () {
        buttons.forEach(function (b) { b.classList.remove('active'); });
        panels.forEach(function (p) { p.classList.remove('active'); });
        btn.classList.add('active');
        if (panels[i]) panels[i].classList.add('active');
      });
    });
  });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
