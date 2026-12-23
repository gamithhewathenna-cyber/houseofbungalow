<?php
require_once __DIR__ . '/includes/functions.php';

$page_meta_title       = setting('supper_title', 'Supper Club');
$page_meta_description = setting('supper_lede');

include __DIR__ . '/includes/header.php';

$eraCards = blocks('supper_era_card');
?>

<!-- Top header image, then the Intro content below it ------------------ -->
<?php if (section_visible('supper_hero') && setting('supper_hero_image')): ?>
<section class="hero" style="background-image:url('<?= e(asset(setting('supper_hero_image'))) ?>');"></section>
<?php endif; ?>

<?php if (section_visible('supper_intro')): ?>
<section class="page-hero-intro reveal">
  <div class="container">
    <?php if (setting('supper_eyebrow')): ?><p class="supper-eyebrow"><?= e(setting('supper_eyebrow', 'House of Bungalow')) ?></p><?php endif; ?>
    <h1 class="supper-title"><?= e(setting('supper_title', 'Supper Club')) ?></h1>
    <p class="subheading">
      <?= e(setting('supper_subheading_l1', 'New year, new people.')) ?><br>
      <?= e(setting('supper_subheading_l2', 'Find your tribe through the songs you love.')) ?>
    </p>
    <p class="lede"><?= enl(setting('supper_lede', 'Pick your era, take a seat and meet nine strangers who already know all the words.')) ?></p>
    <?php if (setting('supper_intro_btn_label')): ?>
      <div class="btn-wrap">
        <a class="link-underline" href="<?= e(url(setting('supper_intro_btn_url', '#'))) ?>"><?= e(setting('supper_intro_btn_label')) ?></a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php
/**
 * Content sections below the Intro, in their admin-configurable order
 * (admin > Supper Club > Section Order, admins only - the Intro always
 * stays fixed at the top).
 */
$supper_sections = [
    'supper_about' => function (): void {
        if (!section_visible('supper_about')) return;
        ?>
<section class="section supper-about reveal">
  <div class="container">
    <?php if (setting('supper_about_p1')): ?><p class="supper-about-p"><?= enl(setting('supper_about_p1')) ?></p><?php endif; ?>

    <?php if (setting('supper_quote_text')): ?>
      <div class="supper-postcard">
        <?php if (setting('supper_quote_label')): ?><p class="supper-postcard-label"><?= e(setting('supper_quote_label', "From the DJ's deck")) ?></p><?php endif; ?>
        <p class="supper-postcard-quote"><?= enl(setting('supper_quote_text')) ?></p>
        <span class="supper-postcard-rule"></span>
      </div>
    <?php endif; ?>

    <?php if (setting('supper_about_p2')): ?><p class="supper-about-p"><?= enl(setting('supper_about_p2')) ?></p><?php endif; ?>
  </div>
</section>
<?php
    },
    'supper_photos' => function (): void {
        if (!section_visible('supper_photos')) return;
        if (!setting('supper_photo1_image') && !setting('supper_photo2_image')) return;
        ?>
<section class="supper-photos reveal">
  <div class="container">
    <div class="supper-photos-grid">
      <?php if (setting('supper_photo1_image')): ?>
        <div class="supper-photo">
          <img loading="lazy" decoding="async" src="<?= e(asset(setting('supper_photo1_image'))) ?>" alt="<?= e(setting('supper_title', 'Supper Club')) ?>">
        </div>
      <?php endif; ?>
      <?php if (setting('supper_photo2_image')): ?>
        <div class="supper-photo">
          <img loading="lazy" decoding="async" src="<?= e(asset(setting('supper_photo2_image'))) ?>" alt="<?= e(setting('supper_title', 'Supper Club')) ?>">
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php
    },
    'supper_menu' => function (): void {
        if (!section_visible('supper_menu')) return;
        if (!setting('supper_menu_heading')) return;
        ?>
<section class="section supper-menu reveal">
  <div class="container">
    <div class="supper-menu-card">
      <h2><?= e(setting('supper_menu_heading', 'The menu')) ?></h2>
      <?php if (setting('supper_menu_price')): ?><p class="supper-menu-price"><?= e(setting('supper_menu_price')) ?></p><?php endif; ?>
      <?php if (setting('supper_menu_p1')): ?><p><?= enl(setting('supper_menu_p1')) ?></p><?php endif; ?>
      <?php if (setting('supper_menu_dishes')): ?><p class="supper-menu-dishes"><?= enl(setting('supper_menu_dishes')) ?></p><?php endif; ?>
      <?php if (setting('supper_menu_addon_heading')): ?>
        <p class="supper-menu-addon-heading">
          <?= e(setting('supper_menu_addon_heading')) ?>
          <?php if (setting('supper_menu_addon_price')): ?><span class="supper-menu-addon-price"><?= e(setting('supper_menu_addon_price')) ?></span><?php endif; ?>
        </p>
      <?php endif; ?>
      <?php if (setting('supper_menu_addon_items')): ?><p class="supper-menu-addon-items"><?= e(setting('supper_menu_addon_items')) ?></p><?php endif; ?>
      <?php if (setting('supper_menu_pdf')): ?>
        <div class="btn-wrap">
          <a class="tag-btn" href="<?= e(asset(setting('supper_menu_pdf'))) ?>" target="_blank" rel="noopener" download>Download Menu</a>
        </div>
      <?php endif; ?>
      <?php if (setting('supper_menu_footnote')): ?><p class="hours-footnote"><?= enl(setting('supper_menu_footnote')) ?></p><?php endif; ?>
    </div>
  </div>
</section>
<?php
    },
    'supper_eras' => function () use ($eraCards): void {
        if (!section_visible('supper_eras')) return;
        ?>
<section class="maroon-band supper-eras reveal">
  <div class="container">
    <h2><?= e(setting('supper_eras_heading', 'Pick your era')) ?></h2>
    <?php if (setting('supper_eras_subheading')): ?><p class="lede"><?= enl(setting('supper_eras_subheading')) ?></p><?php endif; ?>

    <?php if ($eraCards): ?>
      <div class="supper-era-grid">
        <?php foreach ($eraCards as $card): ?>
          <div class="supper-era-card">
            <?php if ($card['subtitle']): ?><p class="supper-era-date"><?= e($card['subtitle']) ?></p><?php endif; ?>
            <h3 class="supper-era-name"><?= e($card['title']) ?></h3>
            <?php if ($card['body']): ?><p class="supper-era-desc"><?= enl($card['body']) ?></p><?php endif; ?>
            <?php if ($card['link_url']): ?>
              <a class="supper-era-link" href="<?= e(url($card['link_url'])) ?>"><?= e($card['link_url2'] ?: 'Book A Seat') ?></a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (setting('supper_eras_footer')): ?><p class="supper-eras-footer"><?= e(setting('supper_eras_footer')) ?></p><?php endif; ?>
  </div>
</section>
<?php
    },
    'supper_closing' => function (): void {
        if (!section_visible('supper_closing')) return;
        if (!setting('supper_closing_heading')) return;
        ?>
<section class="section supper-closing reveal">
  <div class="container">
    <h2><?= e(setting('supper_closing_heading', 'Find the people who skip the same songs you do.')) ?></h2>
    <?php if (setting('supper_closing_btn_label')): ?>
      <div class="btn-wrap">
        <a class="tag-btn" href="<?= e(url(setting('supper_closing_btn_url', '#'))) ?>"><?= e(setting('supper_closing_btn_label')) ?></a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
    },
];
foreach (section_order('supperclub', array_keys($supper_sections)) as $supper_key) {
    $supper_sections[$supper_key]();
}
?>

<?php include __DIR__ . '/includes/footer.php'; ?>
