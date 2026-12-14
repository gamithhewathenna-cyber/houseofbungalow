<?php
require_once __DIR__ . '/includes/functions.php';

$page_meta_title       = setting('__PREFIX___heading', '__LABEL__ At House Of Bungalow');
$page_meta_description = setting('__PREFIX___p1');

include __DIR__ . '/includes/header.php';

$__PREFIX___hero_image = asset(setting('__PREFIX___hero_image', 'assets/img/restaurant.jpg'));
$__PREFIX___hero_image_mobile_raw = setting('__PREFIX___hero_image_mobile');
$__PREFIX___hero_image_mobile = $__PREFIX___hero_image_mobile_raw ? asset($__PREFIX___hero_image_mobile_raw) : '';

$__PREFIX___sitting_cats = blocks('__PREFIX___sitting_cat');
$__PREFIX___sitting_items = [];
$__PREFIX___sitting_addons = [];
foreach ($__PREFIX___sitting_cats as $__cat) {
    $__PREFIX___sitting_items[$__cat['id']] = blocks('__PREFIX___sitting_item_' . $__cat['id']);
    $__PREFIX___sitting_addons[$__cat['id']] = blocks('__PREFIX___sitting_addon_' . $__cat['id']);
}

// Which sitting tab opens by default (admin > __LABEL__ > Sittings &
// Dishes > "Default" column) - falls back to the first sitting if none
// is set, or if the saved default was since deleted.
$__PREFIX___default_cat = (int) setting('__PREFIX___menu_default_cat');
$__PREFIX___default_cat_found = false;
foreach ($__PREFIX___sitting_cats as $__dc) {
    if ((int) $__dc['id'] === $__PREFIX___default_cat) { $__PREFIX___default_cat_found = true; break; }
}

/**
 * Renders one sitting's dish list, using each row's type (set via admin
 * > __LABEL__ > Dishes & Additions > Type column): a page title +
 * subtitle, an uppercase section heading (e.g. "DESSERT"), a plain
 * line, a small footnote, or a normal dish name + description.
 */
function render___PREFIX___sitting_items(array $items): void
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
<?php if (section_visible('__PREFIX___hero')): ?>
<?php if ($__PREFIX___hero_image_mobile): ?>
<section class="hero hero-has-mobile" style="--hero-bg-desktop:url('<?= e($__PREFIX___hero_image) ?>');--hero-bg-mobile:url('<?= e($__PREFIX___hero_image_mobile) ?>');"></section>
<?php else: ?>
<section class="hero" style="background-image:url('<?= e($__PREFIX___hero_image) ?>');"></section>
<?php endif; ?>
<?php endif; ?>

<!-- Top Intro -------------------------------------------------------------- -->
<?php if (section_visible('__PREFIX___intro')): ?>
<section class="page-hero-intro reveal">
  <div class="container">
    <h1><?= e(setting('__PREFIX___heading', '__LABEL__ At House Of Bungalow')) ?></h1>
    <p class="subheading"><?= e(setting('__PREFIX___subheading')) ?></p>
    <p class="lede"><?= e(setting('__PREFIX___lede')) ?></p>
    <p><?= enl(setting('__PREFIX___p1')) ?></p>
    <?php if (setting('__PREFIX___p2')): ?><p><?= enl(setting('__PREFIX___p2')) ?></p><?php endif; ?>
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
    '__PREFIX___menu' => function () use ($__PREFIX___sitting_cats, $__PREFIX___sitting_items, $__PREFIX___sitting_addons, $__PREFIX___default_cat, $__PREFIX___default_cat_found): void {
        if (!section_visible('__PREFIX___menu') || !$__PREFIX___sitting_cats) return;
        ?>
<section class="menu-dark menu-light reveal">
  <div class="container">
    <h2 class="menu-dark-heading"><?= e(setting('__PREFIX___menu_heading', 'The Set Menu')) ?></h2>
    <?php if (setting('__PREFIX___menu_lede')): ?><p class="menu-dark-lede"><?= enl(setting('__PREFIX___menu_lede')) ?></p><?php endif; ?>

    <div class="menu-dark-tabs event-sitting-tabs">
      <?php foreach ($__PREFIX___sitting_cats as $i => $cat):
        $__isActiveTab = $__PREFIX___default_cat_found ? ((int) $cat['id'] === $__PREFIX___default_cat) : ($i === 0);
      ?>
        <button type="button" class="menu-dark-tab-btn event-sitting-tab-btn<?= $__isActiveTab ? ' active' : '' ?>" data-sitting-tab="<?= (int) $cat['id'] ?>">
          <span class="event-sitting-tab-label"><?= e($cat['title']) ?></span>
          <?php if ($cat['subtitle']): ?><span class="event-sitting-tab-price">$<?= e($cat['subtitle']) ?> PP</span><?php endif; ?>
        </button>
      <?php endforeach; ?>
    </div>

    <div class="menu-dark-panel-wrap">
      <?php foreach ($__PREFIX___sitting_cats as $i => $cat): $catId = (int) $cat['id'];
        $__isActivePanel = $__PREFIX___default_cat_found ? ($catId === $__PREFIX___default_cat) : ($i === 0);
      ?>
        <div class="menu-dark-panel<?= $__isActivePanel ? ' active' : '' ?>" data-sitting-panel="<?= $catId ?>">
          <?php if ($cat['subtitle']): ?><p class="event-sitting-price">$<?= e($cat['subtitle']) ?> per person</p><?php endif; ?>
          <?php if ($cat['body']): ?><p class="event-sitting-note"><?= e($cat['body']) ?></p><?php endif; ?>

          <hr class="event-sitting-divider">
          <?php render___PREFIX___sitting_items($__PREFIX___sitting_items[$catId]); ?>

          <?php if (!empty($__PREFIX___sitting_addons[$catId])): ?>
            <hr class="event-sitting-divider">
            <h4 class="menu-heading">Optional Additions</h4>
            <div class="event-addon-grid">
              <?php foreach ($__PREFIX___sitting_addons[$catId] as $addon): ?>
                <div class="event-addon">
                  <p class="event-addon-title"><?= e($addon['title']) ?><?php if ($addon['subtitle']): ?> &middot; $<?= e($addon['subtitle']) ?><?php endif; ?></p>
                  <?php if ($addon['body']): ?><p class="event-addon-desc"><?= e($addon['body']) ?></p><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if (setting('__PREFIX___menu_footnote')): ?>
            <hr class="event-sitting-divider">
            <p class="menu-note"><?= e(setting('__PREFIX___menu_footnote')) ?></p>
          <?php endif; ?>

          <div class="btn-wrap">
            <a class="link-underline" href="<?= e(url($cat['link_url'] ?: setting('__PREFIX___menu_btn_url', 'reserve.php'))) ?>"><?= e($cat['link_url2'] ?: ('BOOK ' . strtoupper($cat['title']))) ?></a>
          </div>
          <?php $__catPdf = $cat['image'] ?: setting('__PREFIX___menu_pdf'); ?>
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
    '__PREFIX___feature' => function (): void {
        if (!section_visible('__PREFIX___feature') || !setting('__PREFIX___feature_heading')) return;
        ?>
<section class="split-section reveal">
  <div class="container">
    <div class="split-grid">
      <div class="split-copy">
        <?php if (setting('__PREFIX___feature_eyebrow')): ?><p class="eyebrow"><?= e(setting('__PREFIX___feature_eyebrow')) ?></p><?php endif; ?>
        <h2><?= e(setting('__PREFIX___feature_heading')) ?></h2>
        <?php if (setting('__PREFIX___feature_p1')): ?><p><?= enl(setting('__PREFIX___feature_p1')) ?></p><?php endif; ?>
        <?php if (setting('__PREFIX___feature_p2')): ?><p><?= enl(setting('__PREFIX___feature_p2')) ?></p><?php endif; ?>
        <?php if (setting('__PREFIX___feature_btn_label')): ?>
          <div class="btn-wrap">
            <a class="link-underline" href="<?= e(url(setting('__PREFIX___feature_btn_url', '#'))) ?>"><?= e(setting('__PREFIX___feature_btn_label')) ?></a>
          </div>
        <?php endif; ?>
      </div>
      <div class="split-media">
        <img loading="lazy" decoding="async" src="<?= e(asset(setting('__PREFIX___feature_image', 'assets/img/restaurant.jpg'))) ?>" alt="<?= e(setting('__PREFIX___feature_heading')) ?>">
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
    <h2><?= e(setting('__PREFIX___summary_heading', 'We Look Forward To Welcoming You')) ?></h2>
    <?php if (setting('__PREFIX___summary_subheading')): ?><p class="hours-line"><?= e(setting('__PREFIX___summary_subheading')) ?></p><?php endif; ?>
    <?php if (setting('__PREFIX___summary_p1')): ?><p><?= enl(setting('__PREFIX___summary_p1')) ?></p><?php endif; ?>
    <?php if (setting('__PREFIX___summary_date')): ?><p class="hours-line"><?= e(setting('__PREFIX___summary_date')) ?></p><?php endif; ?>
    <?php if (setting('__PREFIX___summary_btn_label')): ?>
      <div class="btn-wrap">
        <a class="link-underline" href="<?= e(url(setting('__PREFIX___summary_btn_url','#'))) ?>"><?= e(setting('__PREFIX___summary_btn_label')) ?></a>
      </div>
    <?php endif; ?>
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
