<?php
require_once __DIR__ . '/includes/functions.php';

$page_meta_title       = setting('mcup_heading', 'Melbourne Cup At House Of Bungalow');
$page_meta_description = setting('mcup_p1');

include __DIR__ . '/includes/header.php';

$mcup_hero_image = asset(setting('mcup_hero_image', 'assets/img/restaurant.jpg'));
$mcup_hero_video = setting('mcup_hero_video');
$mcup_hero_video_mime = ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime'][strtolower(pathinfo($mcup_hero_video, PATHINFO_EXTENSION))] ?? 'video/mp4';

$rest_cats = blocks('mcup_rest_menu_cat');
$rest_items_by_cat = [];
foreach ($rest_cats as $cat) {
    $rest_items_by_cat[$cat['id']] = blocks('mcup_rest_menu_item_' . $cat['id']);
}
$below_cats = blocks('mcup_below_menu_cat');
$below_items_by_cat = [];
foreach ($below_cats as $cat) {
    $below_items_by_cat[$cat['id']] = blocks('mcup_below_menu_item_' . $cat['id']);
}

/** Renders a flat "Name / description" list of menu items (no Type system - just name + description). */
function render_mcup_menu_items(array $items): void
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
function mcup_lines(string $raw): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));
}
?>

<!-- Hero ------------------------------------------------------------- -->
<?php if (section_visible('mcup_hero')): ?>
<section class="hero"<?php if (!$mcup_hero_video): ?> style="background-image:url('<?= e($mcup_hero_image) ?>');"<?php endif; ?>>
  <?php if ($mcup_hero_video): ?>
    <video class="hero-video" autoplay muted loop playsinline preload="auto">
      <source src="<?= e(asset($mcup_hero_video)) ?>" type="<?= e($mcup_hero_video_mime) ?>">
    </video>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- Top Intro -------------------------------------------------------------- -->
<?php if (section_visible('mcup_intro')): ?>
<section class="page-hero-intro reveal">
  <div class="container">
    <h1><?= e(setting('mcup_heading', 'Melbourne Cup At House Of Bungalow')) ?></h1>
    <p class="subheading"><?= e(setting('mcup_subheading')) ?></p>
    <p class="lede"><?= e(setting('mcup_lede')) ?></p>
    <p><?= enl(setting('mcup_p1')) ?></p>
    <p><?= enl(setting('mcup_p2')) ?></p>
    <?php if (setting('mcup_p3')): ?><p><?= enl(setting('mcup_p3')) ?></p><?php endif; ?>
    <?php if (setting('mcup_date')): ?><p class="hours-line" style="text-align:center;"><?= e(setting('mcup_date')) ?></p><?php endif; ?>
    <div class="btn-wrap btn-wrap-row">
      <?php if (setting('mcup_btn1_label')): ?><a class="link-underline" href="<?= e(url(setting('mcup_btn1_url','#'))) ?>"><?= e(setting('mcup_btn1_label')) ?></a><?php endif; ?>
      <?php if (setting('mcup_btn2_label')): ?><a class="link-underline" href="<?= e(url(setting('mcup_btn2_url','#'))) ?>"><?= e(setting('mcup_btn2_label')) ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php
/**
 * Content sections below the Intro, in their admin-configurable order
 * (admin > Melbourne Cup > Section Order, admins only - Hero and Intro
 * always stay fixed at the top).
 */
$mcup_sections = [
    'mcup_rest' => function (): void {
        if (!section_visible('mcup_rest')) return;
        ?>
<section class="split-section reveal">
  <div class="container">
    <div class="split-grid">
      <div class="split-media">
        <img loading="lazy" decoding="async" src="<?= e(asset(setting('mcup_rest_image', 'assets/img/restaurant.jpg'))) ?>" alt="<?= e(setting('mcup_rest_heading')) ?>">
      </div>
      <div class="split-copy">
        <p class="eyebrow"><?= e(setting('mcup_rest_eyebrow', 'Melbourne Cup At')) ?></p>
        <h2><?= e(setting('mcup_rest_heading', 'The Restaurant')) ?></h2>
        <?php if (setting('mcup_rest_subheading')): ?><p class="hours-line"><?= e(setting('mcup_rest_subheading')) ?></p><?php endif; ?>
        <?php if (setting('mcup_rest_lede')): ?><p><em><?= e(setting('mcup_rest_lede')) ?></em></p><?php endif; ?>
        <p><?= enl(setting('mcup_rest_p1')) ?></p>
        <?php if (setting('mcup_rest_p2')): ?><p><?= enl(setting('mcup_rest_p2')) ?></p><?php endif; ?>
        <?php if (setting('mcup_rest_date')): ?><p class="hours-line"><?= e(setting('mcup_rest_date')) ?></p><?php endif; ?>

        <div class="mcup-price-box">
          <?php if (setting('mcup_rest_price_eyebrow')): ?><p class="mcup-price-eyebrow"><?= e(setting('mcup_rest_price_eyebrow')) ?></p><?php endif; ?>
          <?php if (setting('mcup_rest_price')): ?><p class="mcup-price"><?= e(setting('mcup_rest_price')) ?></p><?php endif; ?>
          <?php if (setting('mcup_rest_price_note')): ?><p class="mcup-price-note"><?= e(setting('mcup_rest_price_note')) ?></p><?php endif; ?>
        </div>

        <div class="mcup-jump-links">
          <?php if (setting('mcup_rest_expander1_label')): ?><a class="tag-btn" href="#mcup-menu">&#8595; <?= e(setting('mcup_rest_expander1_label')) ?></a><?php endif; ?>
          <?php if (setting('mcup_rest_expander2_label')): ?><a class="tag-btn" href="#mcup-bev">&#8595; <?= e(setting('mcup_rest_expander2_label')) ?></a><?php endif; ?>
        </div>

        <?php if (setting('mcup_rest_btn_label')): ?>
          <div class="btn-wrap">
            <a class="link-underline" href="<?= e(url(setting('mcup_rest_btn_url','#'))) ?>"><?= e(setting('mcup_rest_btn_label')) ?></a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php
        if (setting('mcup_rest_bev_standard_items') || setting('mcup_rest_bev_premium_items')): ?>
<section id="mcup-bev" class="section reveal">
  <div class="container">
    <?php if (setting('mcup_rest_bev_lede')): ?><p class="eyebrow"><?= e(setting('mcup_rest_bev_lede')) ?></p><?php endif; ?>
    <h2>Beverage Packages</h2>
    <?php if (setting('mcup_rest_bev_intro')): ?><p class="menu-dark-lede"><?= enl(setting('mcup_rest_bev_intro')) ?></p><?php endif; ?>
    <div class="mcup-bev-grid">
      <div class="mcup-bev-card">
        <h3><?= e(setting('mcup_rest_bev_standard_heading', 'Standard Package')) ?></h3>
        <p class="mcup-bev-price"><?= e(setting('mcup_rest_bev_standard_price')) ?></p>
        <ul>
          <?php foreach (mcup_lines(setting('mcup_rest_bev_standard_items')) as $line): ?>
            <li><?= e($line) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="mcup-bev-card">
        <h3><?= e(setting('mcup_rest_bev_premium_heading', 'Premium Package')) ?></h3>
        <p class="mcup-bev-price"><?= e(setting('mcup_rest_bev_premium_price')) ?></p>
        <ul>
          <?php foreach (mcup_lines(setting('mcup_rest_bev_premium_items')) as $line): ?>
            <li><?= e($line) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php if (setting('mcup_rest_bev_note1')): ?><p class="menu-note"><?= e(setting('mcup_rest_bev_note1')) ?></p><?php endif; ?>
    <?php if (setting('mcup_rest_bev_note2')): ?><p class="menu-note"><?= enl(setting('mcup_rest_bev_note2')) ?></p><?php endif; ?>
  </div>
</section>
<?php endif;
    },
    'mcup_below' => function (): void {
        if (!section_visible('mcup_below')) return;
        ?>
<section class="split-section reveal">
  <div class="container">
    <div class="split-grid">
      <div class="split-copy">
        <p class="eyebrow"><?= e(setting('mcup_below_eyebrow', 'Melbourne Cup At')) ?></p>
        <h2><?= e(setting('mcup_below_heading', 'Below')) ?></h2>
        <?php if (setting('mcup_below_subheading')): ?><p class="hours-line"><?= e(setting('mcup_below_subheading')) ?></p><?php endif; ?>
        <?php if (setting('mcup_below_lede')): ?><p><em><?= e(setting('mcup_below_lede')) ?></em></p><?php endif; ?>
        <p><?= enl(setting('mcup_below_p1')) ?></p>
        <?php if (setting('mcup_below_p2')): ?><p><?= enl(setting('mcup_below_p2')) ?></p><?php endif; ?>
        <?php if (setting('mcup_below_date')): ?><p class="hours-line"><?= e(setting('mcup_below_date')) ?></p><?php endif; ?>

        <div class="mcup-price-box">
          <?php if (setting('mcup_below_price_eyebrow')): ?><p class="mcup-price-eyebrow"><?= e(setting('mcup_below_price_eyebrow')) ?></p><?php endif; ?>
          <?php if (setting('mcup_below_price')): ?><p class="mcup-price"><?= e(setting('mcup_below_price')) ?></p><?php endif; ?>
        </div>

        <div class="mcup-jump-links">
          <?php if (setting('mcup_below_expander1_label')): ?><a class="tag-btn" href="#mcup-menu">&#8595; <?= e(setting('mcup_below_expander1_label')) ?></a><?php endif; ?>
          <?php if (setting('mcup_below_expander2_label')): ?><a class="tag-btn" href="#mcup-drinks">&#8595; <?= e(setting('mcup_below_expander2_label')) ?></a><?php endif; ?>
        </div>

        <?php if (setting('mcup_below_btn_label')): ?>
          <div class="btn-wrap">
            <a class="link-underline" href="<?= e(url(setting('mcup_below_btn_url','#'))) ?>"><?= e(setting('mcup_below_btn_label')) ?></a>
          </div>
        <?php endif; ?>
      </div>
      <div class="split-media">
        <img loading="lazy" decoding="async" src="<?= e(asset(setting('mcup_below_image', 'assets/img/below.jpg'))) ?>" alt="<?= e(setting('mcup_below_heading')) ?>">
      </div>
    </div>
  </div>
</section>
<?php
        $drinkGroups = array_filter([
            'Champagne'           => mcup_lines(setting('mcup_below_drinks_champagne_items')),
            'White Wine'          => mcup_lines(setting('mcup_below_drinks_white_items')),
            'Rosé'                => mcup_lines(setting('mcup_below_drinks_rose_items')),
            'Red Wine'            => mcup_lines(setting('mcup_below_drinks_red_items')),
            'Beer'                => mcup_lines(setting('mcup_below_drinks_beer_items')),
            'Signature Cocktails' => mcup_lines(setting('mcup_below_drinks_cocktails_items')),
        ]);
        if ($drinkGroups): ?>
<section id="mcup-drinks" class="section reveal">
  <div class="container">
    <h2>The Drinks</h2>
    <?php if (setting('mcup_below_drinks_lede')): ?><p class="menu-dark-lede"><?= e(setting('mcup_below_drinks_lede')) ?></p><?php endif; ?>
    <div class="mcup-drinks-list">
      <?php foreach ($drinkGroups as $label => $lines): ?>
        <div class="mcup-drinks-group">
          <h4 class="menu-heading"><?= e($label) ?></h4>
          <?php foreach ($lines as $line): ?><p class="menu-line"><?= e($line) ?></p><?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif;
    },
    'mcup_menus' => function () use ($rest_cats, $rest_items_by_cat, $below_cats, $below_items_by_cat): void {
        if (!$rest_cats && !$below_cats) return;
        ?>
<section id="mcup-menu" class="menu-dark menu-light reveal">
  <div class="container">
    <h2 class="menu-dark-heading"><?= e(setting('mcup_menus_heading', 'The Menu')) ?></h2>

    <div class="menu-dark-tabs">
      <button type="button" class="menu-dark-tab-btn active" data-mcup-side-tab="rest"><?= e(setting('mcup_menus_rest_label', 'The Table')) ?></button>
      <button type="button" class="menu-dark-tab-btn" data-mcup-side-tab="below"><?= e(setting('mcup_menus_below_label', 'The Menu')) ?></button>
    </div>

    <div class="menu-dark-panel-wrap">
      <div class="menu-dark-panel active" data-mcup-side-panel="rest">
        <?php if ($rest_cats): ?>
          <div class="menu-dark-subtabs">
            <?php foreach ($rest_cats as $i => $cat): ?>
              <button type="button" class="menu-dark-subtab-btn<?= $i === 0 ? ' active' : '' ?>"><?= e($cat['title']) ?><?= $cat['subtitle'] ? ' - ' . e($cat['subtitle']) : '' ?></button>
            <?php endforeach; ?>
          </div>
          <div class="menu-dark-subpanel-wrap">
            <?php foreach ($rest_cats as $i => $cat): ?>
              <div class="menu-dark-subpanel<?= $i === 0 ? ' active' : '' ?>">
                <?php render_mcup_menu_items($rest_items_by_cat[$cat['id']]); ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="menu-dark-panel" data-mcup-side-panel="below">
        <?php if ($below_cats): ?>
          <div class="menu-dark-subtabs">
            <?php foreach ($below_cats as $i => $cat): ?>
              <button type="button" class="menu-dark-subtab-btn<?= $i === 0 ? ' active' : '' ?>"><?= e($cat['title']) ?></button>
            <?php endforeach; ?>
          </div>
          <div class="menu-dark-subpanel-wrap">
            <?php foreach ($below_cats as $i => $cat): ?>
              <div class="menu-dark-subpanel<?= $i === 0 ? ' active' : '' ?>">
                <?php render_mcup_menu_items($below_items_by_cat[$cat['id']]); ?>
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
    'mcup_summary' => function (): void {
        if (!section_visible('mcup_summary')) return;
        ?>
<section class="textblock reveal">
  <div class="container">
    <h2><?= e(setting('mcup_summary_heading', 'Two Experiences. One House.')) ?></h2>
    <?php if (setting('mcup_summary_subheading')): ?><p class="hours-line"><?= e(setting('mcup_summary_subheading')) ?></p><?php endif; ?>
    <?php if (setting('mcup_summary_p1')): ?><p><?= enl(setting('mcup_summary_p1')) ?></p><?php endif; ?>
    <?php if (setting('mcup_summary_date')): ?><p class="hours-line"><?= e(setting('mcup_summary_date')) ?></p><?php endif; ?>

    <div class="mcup-summary-grid">
      <div class="mcup-summary-col">
        <h3><?= e(setting('mcup_rest_heading', 'The Restaurant')) ?></h3>
        <?php if (setting('mcup_summary_rest_detail1')): ?><p><?= e(setting('mcup_summary_rest_detail1')) ?></p><?php endif; ?>
        <?php if (setting('mcup_summary_rest_detail2')): ?><p><?= e(setting('mcup_summary_rest_detail2')) ?></p><?php endif; ?>
        <?php if (setting('mcup_summary_rest_btn_label')): ?>
          <div class="btn-wrap"><a class="link-underline" href="<?= e(url(setting('mcup_summary_rest_btn_url','#'))) ?>"><?= e(setting('mcup_summary_rest_btn_label')) ?></a></div>
        <?php endif; ?>
      </div>
      <div class="mcup-summary-col">
        <h3><?= e(setting('mcup_below_heading', 'Below')) ?></h3>
        <?php if (setting('mcup_summary_below_detail1')): ?><p><?= e(setting('mcup_summary_below_detail1')) ?></p><?php endif; ?>
        <?php if (setting('mcup_summary_below_btn_label')): ?>
          <div class="btn-wrap"><a class="link-underline" href="<?= e(url(setting('mcup_summary_below_btn_url','#'))) ?>"><?= e(setting('mcup_summary_below_btn_label')) ?></a></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php
    },
];
foreach (section_order('melbournecup', array_keys($mcup_sections)) as $mcup_key) {
    $mcup_sections[$mcup_key]();
}
?>

<script>
(function () {
  var tabs = document.querySelectorAll('[data-mcup-side-tab]');
  var panels = document.querySelectorAll('[data-mcup-side-panel]');
  if (!tabs.length) return;
  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      tabs.forEach(function (b) { b.classList.remove('active'); });
      panels.forEach(function (p) { p.classList.remove('active'); });
      btn.classList.add('active');
      var panel = document.querySelector('[data-mcup-side-panel="' + btn.dataset.mcupSideTab + '"]');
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
