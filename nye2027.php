<?php
require_once __DIR__ . '/includes/functions.php';

$page_meta_title       = setting('nye_hero_heading_l1', "New Year's Eve 2027");
$page_meta_description = setting('nye_hero_p1');

include __DIR__ . '/includes/header.php';

$pickCards     = blocks('nye_pick_card');
$sittings      = blocks('nye_sitting');
$ticketSlots   = blocks('nye_ticket_slot');
$timelineSteps = blocks('nye_timeline_step');
$faqs          = blocks('nye_faq');
?>

<!-- Top header image, then the Hero / Intro content below it ---------- -->
<?php if (section_visible('nye_hero') && setting('nye_hero_image')): ?>
<section class="hero" style="background-image:url('<?= e(asset(setting('nye_hero_image'))) ?>');"></section>
<?php endif; ?>

<?php if (section_visible('nye_hero')): ?>
<section class="page-hero-intro nye-hero reveal">
  <div class="container">
    <?php if (setting('nye_date_line')): ?><p class="hours-line nye-date-line"><?= e(setting('nye_date_line')) ?></p><?php endif; ?>
    <?php if (setting('nye_hero_eyebrow')): ?><p class="nye-eyebrow"><?= e(setting('nye_hero_eyebrow')) ?></p><?php endif; ?>
    <h1>
      <?= e(setting('nye_hero_heading_l1', "Dinner upstairs.")) ?><br>
      <?= e(setting('nye_hero_heading_l2', 'Dancefloor below.')) ?>
    </h1>
    <p><?= enl(setting('nye_hero_p1')) ?></p>
    <?php if (setting('nye_hero_btn1_label') || setting('nye_hero_btn2_label')): ?>
      <div class="btn-wrap-row">
        <?php if (setting('nye_hero_btn1_label')): ?>
          <a class="link-underline" href="<?= e(url(setting('nye_hero_btn1_url', '#'))) ?>"><?= e(setting('nye_hero_btn1_label')) ?></a>
        <?php endif; ?>
        <?php if (setting('nye_hero_btn2_label')): ?>
          <a class="link-underline" href="<?= e(url(setting('nye_hero_btn2_url', '#'))) ?>"><?= e(setting('nye_hero_btn2_label')) ?></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php
/**
 * Content sections below the Hero, in their admin-configurable order
 * (admin > New Year's Eve 2027 > Section Order, admins only - the Hero
 * always stays fixed at the top).
 */
$nye_sections = [
    'nye_photos' => function () : void {
        if (!section_visible('nye_photos')) return;
        if (!setting('nye_photo1_image') && !setting('nye_photo2_image')) return;
        ?>
<section class="nye-photos reveal">
  <div class="container">
    <div class="nye-photos-grid">
      <?php if (setting('nye_photo1_image')): ?>
        <figure class="nye-photo">
          <img loading="lazy" decoding="async" src="<?= e(asset(setting('nye_photo1_image'))) ?>" alt="<?= e(setting('nye_photo1_caption')) ?>">
          <?php if (setting('nye_photo1_caption')): ?><figcaption><?= e(setting('nye_photo1_caption')) ?></figcaption><?php endif; ?>
        </figure>
      <?php endif; ?>
      <?php if (setting('nye_photo2_image')): ?>
        <figure class="nye-photo">
          <img loading="lazy" decoding="async" src="<?= e(asset(setting('nye_photo2_image'))) ?>" alt="<?= e(setting('nye_photo2_caption')) ?>">
          <?php if (setting('nye_photo2_caption')): ?><figcaption><?= e(setting('nye_photo2_caption')) ?></figcaption><?php endif; ?>
        </figure>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php
    },
    'nye_pick' => function () use ($pickCards): void {
        if (!$pickCards || !section_visible('nye_pick')) return;
        ?>
<section class="section nye-pick reveal">
  <div class="container">
    <h2><?= e(setting('nye_pick_heading', 'Pick your NYE')) ?></h2>
    <div class="nye-pick-grid">
      <?php foreach ($pickCards as $card): ?>
        <div class="nye-pick-card">
          <?php if ($card['subtitle']): ?><p class="nye-pick-eyebrow"><?= e($card['subtitle']) ?></p><?php endif; ?>
          <h3><?= e($card['title']) ?></h3>
          <?php if ($card['body']): ?><p><?= enl($card['body']) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
    },
    'nye_split' => function () use ($sittings, $ticketSlots): void {
        if (!section_visible('nye_split')) return;
        ?>
<section class="nye-split-section reveal">
  <div class="container">
    <div class="nye-split">
      <div class="nye-split-col nye-split-col--dinner">
        <div class="nye-split-inner">
          <?php if (setting('nye_dinner_eyebrow')): ?><p class="nye-eyebrow"><?= e(setting('nye_dinner_eyebrow')) ?></p><?php endif; ?>
          <h2><?= e(setting('nye_dinner_heading')) ?></h2>
          <p><?= enl(setting('nye_dinner_p1')) ?></p>
          <?php $dinnerBullets = array_filter(array_map('trim', explode("\n", setting('nye_dinner_bullets')))); ?>
          <?php if ($dinnerBullets): ?>
            <ul class="nye-bullets">
              <?php foreach ($dinnerBullets as $b): ?><li><?= e($b) ?></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <div class="nye-card-stack">
            <?php foreach ($sittings as $sitting): ?>
              <div class="nye-card nye-card--sitting">
                <div class="nye-card-head">
                  <h3><?= e($sitting['title']) ?></h3>
                  <?php if ($sitting['subtitle']): ?><span class="nye-card-price">$<?= e($sitting['subtitle']) ?></span><?php endif; ?>
                </div>
                <?php if ($sitting['body']): ?><p class="nye-card-dishes"><?= enl($sitting['body']) ?></p><?php endif; ?>
                <div class="nye-card-actions">
                  <?php if ($sitting['link_url']): ?>
                    <a class="nye-btn" href="<?= e(url($sitting['link_url'])) ?>"><?= e($sitting['link_url2'] ?: 'Book This Sitting') ?></a>
                  <?php endif; ?>
                  <?php if ($sitting['image']): ?>
                    <a class="nye-pdf-link" href="<?= e(asset($sitting['image'])) ?>" target="_blank" rel="noopener" download>Download Menu (PDF)</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (setting('nye_dinner_footnote')): ?><p class="hours-footnote"><?= enl(setting('nye_dinner_footnote')) ?></p><?php endif; ?>
        </div>
      </div>

      <div class="nye-split-col nye-split-col--below">
        <div class="nye-split-inner">
          <?php if (setting('nye_below_eyebrow')): ?><p class="nye-eyebrow"><?= e(setting('nye_below_eyebrow')) ?></p><?php endif; ?>
          <h2><?= e(setting('nye_below_heading')) ?></h2>
          <p><?= enl(setting('nye_below_p1')) ?></p>
          <?php $belowBullets = array_filter(array_map('trim', explode("\n", setting('nye_below_bullets')))); ?>
          <?php if ($belowBullets): ?>
            <ul class="nye-bullets">
              <?php foreach ($belowBullets as $b): ?><li><?= e($b) ?></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <div class="nye-card-stack">
            <div class="nye-card nye-card--tickets">
              <div class="nye-card-head">
                <h3><?= e(setting('nye_below_tickets_heading', 'Below NYE Tickets')) ?></h3>
                <?php if (setting('nye_below_tickets_price')): ?><span class="nye-card-price"><?= e(setting('nye_below_tickets_price')) ?></span><?php endif; ?>
              </div>
              <?php if ($ticketSlots): ?>
                <div class="nye-ticket-slots">
                  <?php foreach ($ticketSlots as $slot): ?>
                    <div class="nye-ticket-slot">
                      <span class="nye-ticket-time"><?= e($slot['title']) ?></span>
                      <span class="nye-ticket-label"><?= e($slot['body']) ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if (setting('nye_below_tickets_btn_label')): ?>
                <a class="nye-btn nye-btn--light" href="<?= e(url(setting('nye_below_tickets_btn_url', '#'))) ?>"><?= e(setting('nye_below_tickets_btn_label')) ?></a>
              <?php endif; ?>
            </div>

            <div class="nye-card nye-card--vip">
              <h3><?= e(setting('nye_below_vip_heading', 'VIP Booth & Bottle Service')) ?></h3>
              <?php if (setting('nye_below_vip_note')): ?><p class="nye-card-note"><?= e(setting('nye_below_vip_note')) ?></p><?php endif; ?>
              <?php if (setting('nye_below_vip_desc')): ?><p><?= enl(setting('nye_below_vip_desc')) ?></p><?php endif; ?>
              <?php if (setting('nye_below_vip_btn_label')): ?>
                <a class="nye-btn nye-btn--outline" href="<?= e(url(setting('nye_below_vip_btn_url', '#'))) ?>"><?= e(setting('nye_below_vip_btn_label')) ?></a>
              <?php endif; ?>
            </div>
          </div>
          <?php if (setting('nye_below_footnote')): ?><p class="hours-footnote"><?= enl(setting('nye_below_footnote')) ?></p><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php
    },
    'nye_band' => function () use ($timelineSteps): void {
        if (!section_visible('nye_band')) return;
        ?>
<section class="maroon-band nye-band reveal">
  <div class="container">
    <?php if (setting('nye_band_eyebrow')): ?><p class="nye-eyebrow nye-eyebrow-light"><?= e(setting('nye_band_eyebrow', 'The Whole House')) ?></p><?php endif; ?>
    <h2><?= e(setting('nye_band_heading', 'Make a night of it.')) ?></h2>
    <p class="lede"><?= enl(setting('nye_band_p1')) ?></p>

    <?php if ($timelineSteps): ?>
      <div class="nye-timeline">
        <?php foreach ($timelineSteps as $step): ?>
          <div class="nye-timeline-step">
            <span class="nye-timeline-time"><?= e($step['title']) ?></span>
            <span class="nye-timeline-label"><?= e($step['body']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (setting('nye_band_btn1_label') || setting('nye_band_btn2_label')): ?>
      <div class="btn-wrap-row">
        <?php if (setting('nye_band_btn1_label')): ?>
          <a class="nye-btn nye-btn--light" href="<?= e(url(setting('nye_band_btn1_url', '#'))) ?>"><?= e(setting('nye_band_btn1_label')) ?></a>
        <?php endif; ?>
        <?php if (setting('nye_band_btn2_label')): ?>
          <a class="nye-btn nye-btn--outline" href="<?= e(url(setting('nye_band_btn2_url', '#'))) ?>"><?= e(setting('nye_band_btn2_label')) ?></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
    },
    'nye_faq' => function () use ($faqs): void {
        if (!$faqs || !section_visible('nye_faq')) return;
        ?>
<section class="faq-section reveal">
  <div class="container">
    <h2>Good To Know</h2>
    <div class="faq-list">
      <?php foreach ($faqs as $i => $faq): ?>
        <div class="faq-item">
          <button type="button" class="faq-question" data-faq-index="<?= $i ?>">
            <span class="faq-chevron">▾</span>
            <span><?= e($faq['title']) ?></span>
          </button>
          <div class="faq-answer"><p><?= enl($faq['body']) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
    },
    'nye_closing' => function (): void {
        if (!section_visible('nye_closing')) return;
        if (!setting('nye_closing_heading')) return;
        ?>
<section class="section nye-closing reveal">
  <div class="container">
    <h2><?= e(setting('nye_closing_heading', 'One address. Every mood.')) ?></h2>
    <?php if (setting('nye_closing_subheading')): ?><p class="subheading"><?= e(setting('nye_closing_subheading')) ?></p><?php endif; ?>
    <?php if (setting('nye_closing_btn1_label') || setting('nye_closing_btn2_label')): ?>
      <div class="btn-wrap-row">
        <?php if (setting('nye_closing_btn1_label')): ?>
          <a class="nye-btn" href="<?= e(url(setting('nye_closing_btn1_url', '#'))) ?>"><?= e(setting('nye_closing_btn1_label')) ?></a>
        <?php endif; ?>
        <?php if (setting('nye_closing_btn2_label')): ?>
          <a class="nye-btn nye-btn--outline-maroon" href="<?= e(url(setting('nye_closing_btn2_url', '#'))) ?>"><?= e(setting('nye_closing_btn2_label')) ?></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
    },
];
foreach (section_order('nye2027', array_keys($nye_sections)) as $nye_key) {
    $nye_sections[$nye_key]();
}
?>

<script>
(function () {
  document.querySelectorAll('.faq-question').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var item = btn.closest('.faq-item');
      var isOpen = item.classList.contains('open');
      document.querySelectorAll('.faq-item.open').forEach(function (el) { el.classList.remove('open'); });
      if (!isOpen) item.classList.add('open');
    });
  });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
