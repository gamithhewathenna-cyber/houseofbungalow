<?php
require_once __DIR__ . '/includes/functions.php';

$page_meta_title       = setting('ewearsve_heading', 'New Years Eve At House Of Bungalow');
$page_meta_description = setting('ewearsve_p1');

include __DIR__ . '/includes/header.php';

$ewearsve_hero_image = asset(setting('ewearsve_hero_image', 'assets/img/restaurant.jpg'));

$ewearsve_sitting_cats = blocks('ewearsve_sitting_cat');
$ewearsve_sitting_items = [];
$ewearsve_sitting_addons = [];
foreach ($ewearsve_sitting_cats as $__cat) {
    $ewearsve_sitting_items[$__cat['id']] = blocks('ewearsve_sitting_item_' . $__cat['id']);
    $ewearsve_sitting_addons[$__cat['id']] = blocks('ewearsve_sitting_addon_' . $__cat['id']);
}

// Which sitting tab opens by default (admin > New Years Eve > Sittings &
// Dishes > "Default" column) - falls back to the first sitting if none
// is set, or if the saved default was since deleted.
$ewearsve_default_cat = (int) setting('ewearsve_menu_default_cat');
$ewearsve_default_cat_found = false;
foreach ($ewearsve_sitting_cats as $__dc) {
    if ((int) $__dc['id'] === $ewearsve_default_cat) { $ewearsve_default_cat_found = true; break; }
}

/**
 * Renders one sitting's dish list, using each row's type (set via admin
 * > New Years Eve > Dishes & Additions > Type column): a page title +
 * subtitle, an uppercase section heading (e.g. "DESSERT"), a plain
 * line, a small footnote, or a normal dish name + description.
 */
function render_ewearsve_sitting_items(array $items): void
{
    if (!$items) {
        ?><p class="cup-dark-dummy">Menu details coming soon.</p><?php
        return;
    }
    foreach ($items as $item) {
        $itemType = $item['link_url'];
        if ($itemType === 'title') {
            ?><h3 class="menu-page-title"><?= e($item['title']) ?></h3><?php
            if ($item['body']) { ?><p class="menu-page-subtitle"><?= e($item['body']) ?></p><?php }
        } elseif ($itemType === 'heading') {
            ?><h4 class="menu-heading"><?= e($item['title']) ?></h4><?php
        } elseif ($itemType === 'line') {
            if ($item['title']) {
                ?><p class="menu-line menu-line-strong"><?= e($item['title']) ?></p><?php
            }
            if ($item['body'] || $item['subtitle']) {
                ?><p class="menu-line"><?= e($item['body']) ?><?php if ($item['subtitle']): ?> <span class="price">$<?= e($item['subtitle']) ?></span><?php endif; ?></p><?php
            }
        } elseif ($itemType === 'note') {
            ?><p class="menu-note"><?= e($item['body']) ?></p><?php
        } else {
            ?>
            <div class="event-dish">
              <h3 class="event-dish-name"><?= e($item['title']) ?></h3>
              <?php if ($item['body']): ?><p class="event-dish-desc"><?= e($item['body']) ?></p><?php endif; ?>
            </div>
            <?php
        }
    }
}
?>

<!-- Hero ------------------------------------------------------------- -->
<?php if (section_visible('ewearsve_hero')): ?>
<section class="hero" style="background-image:url('<?= e($ewearsve_hero_image) ?>');"></section>
<?php endif; ?>

<!-- Top Intro -------------------------------------------------------------- -->
<?php if (section_visible('ewearsve_intro')): ?>
<section class="page-hero-intro reveal">
  <div class="container">
    <h1><?= e(setting('ewearsve_heading', 'New Years Eve At House Of Bungalow')) ?></h1>
    <p class="subheading"><?= e(setting('ewearsve_subheading')) ?></p>
    <p class="lede"><?= e(setting('ewearsve_lede')) ?></p>
    <p><?= enl(setting('ewearsve_p1')) ?></p>
    <?php if (setting('ewearsve_p2')): ?><p><?= enl(setting('ewearsve_p2')) ?></p><?php endif; ?>
    <?php if (setting('ewearsve_p3')): ?><p><?= enl(setting('ewearsve_p3')) ?></p><?php endif; ?>
    <?php if (setting('ewearsve_date')): ?><p class="hours-line" style="text-align:center;"><?= e(setting('ewearsve_date')) ?></p><?php endif; ?>
    <div class="btn-wrap btn-wrap-row">
      <?php if (setting('ewearsve_btn1_label')): ?><a class="link-underline" href="<?= e(url(setting('ewearsve_btn1_url','#'))) ?>"><?= e(setting('ewearsve_btn1_label')) ?></a><?php endif; ?>
      <?php if (setting('ewearsve_btn2_label')): ?><a class="link-underline" href="<?= e(url(setting('ewearsve_btn2_url','#'))) ?>"><?= e(setting('ewearsve_btn2_label')) ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php
/**
 * Content sections below the Intro, in their admin-configurable order
 * (admin > New Years Eve > Section Order, admins only - Hero and Intro
 * always stay fixed at the top).
 */
$ewearsve_sections = [
    'ewearsve_menu' => function () use ($ewearsve_sitting_cats, $ewearsve_sitting_items, $ewearsve_sitting_addons, $ewearsve_default_cat, $ewearsve_default_cat_found): void {
        if (!section_visible('ewearsve_menu') || !$ewearsve_sitting_cats) return;
        ?>
<section class="menu-dark menu-light reveal">
  <div class="container">
    <h2 class="menu-dark-heading"><?= e(setting('ewearsve_menu_heading', 'The Set Menu')) ?></h2>
    <?php if (setting('ewearsve_menu_lede')): ?><p class="menu-dark-lede"><?= enl(setting('ewearsve_menu_lede')) ?></p><?php endif; ?>

    <div class="menu-dark-tabs event-sitting-tabs">
      <?php foreach ($ewearsve_sitting_cats as $i => $cat):
        $__isActiveTab = $ewearsve_default_cat_found ? ((int) $cat['id'] === $ewearsve_default_cat) : ($i === 0);
      ?>
        <button type="button" class="menu-dark-tab-btn event-sitting-tab-btn<?= $__isActiveTab ? ' active' : '' ?>" data-sitting-tab="<?= (int) $cat['id'] ?>">
          <span class="event-sitting-tab-label"><?= e($cat['title']) ?></span>
          <?php if ($cat['subtitle']): ?><span class="event-sitting-tab-price">$<?= e($cat['subtitle']) ?> PP</span><?php endif; ?>
        </button>
      <?php endforeach; ?>
    </div>

    <div class="menu-dark-panel-wrap">
      <?php foreach ($ewearsve_sitting_cats as $i => $cat): $catId = (int) $cat['id'];
        $__isActivePanel = $ewearsve_default_cat_found ? ($catId === $ewearsve_default_cat) : ($i === 0);
      ?>
        <div class="menu-dark-panel<?= $__isActivePanel ? ' active' : '' ?>" data-sitting-panel="<?= $catId ?>">
          <?php if ($cat['subtitle']): ?><p class="event-sitting-price">$<?= e($cat['subtitle']) ?> per person</p><?php endif; ?>
          <?php if ($cat['body']): ?><p class="event-sitting-note"><?= e($cat['body']) ?></p><?php endif; ?>

          <hr class="event-sitting-divider">
          <?php render_ewearsve_sitting_items($ewearsve_sitting_items[$catId]); ?>

          <?php if (!empty($ewearsve_sitting_addons[$catId])): ?>
            <hr class="event-sitting-divider">
            <h4 class="menu-heading">Optional Additions</h4>
            <div class="event-addon-grid">
              <?php foreach ($ewearsve_sitting_addons[$catId] as $addon): ?>
                <div class="event-addon">
                  <p class="event-addon-title"><?= e($addon['title']) ?><?php if ($addon['subtitle']): ?> &middot; $<?= e($addon['subtitle']) ?><?php endif; ?></p>
                  <?php if ($addon['body']): ?><p class="event-addon-desc"><?= e($addon['body']) ?></p><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if (setting('ewearsve_menu_footnote')): ?>
            <hr class="event-sitting-divider">
            <p class="menu-note"><?= e(setting('ewearsve_menu_footnote')) ?></p>
          <?php endif; ?>

          <div class="btn-wrap">
            <a class="link-underline" href="<?= e(url($cat['link_url'] ?: setting('ewearsve_menu_btn_url', 'reserve.php'))) ?>"><?= e($cat['link_url2'] ?: ('BOOK ' . strtoupper($cat['title']))) ?></a>
          </div>
          <?php $__catPdf = $cat['image'] ?: setting('ewearsve_menu_pdf'); ?>
          <?php if ($__catPdf): ?>
            <div class="btn-wrap">
              <a class="link-underline" href="<?= e(asset($__catPdf)) ?>" target="_blank" rel="noopener" download>DOWNLOAD MENU</a>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
    },
    'ewearsve_summary' => function (): void {
        if (!section_visible('ewearsve_summary')) return;
        ?>
<section class="textblock reveal">
  <div class="container">
    <h2><?= e(setting('ewearsve_summary_heading', 'We Look Forward To Welcoming You')) ?></h2>
    <?php if (setting('ewearsve_summary_subheading')): ?><p class="hours-line"><?= e(setting('ewearsve_summary_subheading')) ?></p><?php endif; ?>
    <?php if (setting('ewearsve_summary_p1')): ?><p><?= enl(setting('ewearsve_summary_p1')) ?></p><?php endif; ?>
    <?php if (setting('ewearsve_summary_date')): ?><p class="hours-line"><?= e(setting('ewearsve_summary_date')) ?></p><?php endif; ?>
    <?php if (setting('ewearsve_summary_btn_label')): ?>
      <div class="btn-wrap">
        <a class="link-underline" href="<?= e(url(setting('ewearsve_summary_btn_url','#'))) ?>"><?= e(setting('ewearsve_summary_btn_label')) ?></a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
    },
];
foreach (section_order('ewearsve', array_keys($ewearsve_sections)) as $ewearsve_key) {
    $ewearsve_sections[$ewearsve_key]();
}
?>

<script>
(function () {
  // Sitting tabs - each button's panel is matched by the sitting's own
  // database id, so this keeps working no matter how many sittings there are.
  var tabs = document.querySelectorAll('.event-sitting-tab-btn');
  var panels = document.querySelectorAll('[data-sitting-panel]');
  if (!tabs.length) return;
  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      tabs.forEach(function (b) { b.classList.remove('active'); });
      panels.forEach(function (p) { p.classList.remove('active'); });
      btn.classList.add('active');
      var panel = document.querySelector('[data-sitting-panel="' + btn.dataset.sittingTab + '"]');
      if (panel) panel.classList.add('active');
    });
  });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
