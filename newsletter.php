<?php
require_once __DIR__ . '/includes/functions.php';

$page_meta_title       = setting('nl_heading', 'Join Our Newsletter');
$page_meta_description = setting('nl_lede');

include __DIR__ . '/includes/header.php';

$nl_hero_image = asset(setting('nl_hero_image', 'assets/img/below.jpg'));
?>

<!-- Hero ------------------------------------------------------------- -->
<?php if (section_visible('nl_hero')): ?>
<section class="hero" style="background-image:url('<?= e($nl_hero_image) ?>');"></section>
<?php endif; ?>

<!-- Intro -------------------------------------------------------------- -->
<?php if (section_visible('nl_intro')): ?>
<section class="page-hero-intro reveal">
  <div class="container">
    <h1><?= e(setting('nl_heading', 'Join Our Newsletter')) ?></h1>
    <?php if (setting('nl_subheading')): ?><p class="subheading"><?= e(setting('nl_subheading')) ?></p><?php endif; ?>
    <?php if (setting('nl_lede')): ?><p class="lede"><?= enl(setting('nl_lede')) ?></p><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Sign-up (Klaviyo embedded form) -------------------------------------- -->
<?php if (section_visible('nl_embed')): ?>
<section class="section reveal">
  <div class="container nl-embed-wrap">
    <?php if (setting('nl_image')): ?>
      <img class="nl-embed-image" loading="lazy" decoding="async" src="<?= e(asset(setting('nl_image'))) ?>" alt="<?= e(setting('nl_heading', 'Join Our Newsletter')) ?>">
    <?php endif; ?>
    <div class="nl-embed-form">
      <?php
        // This is the exact embed code from Klaviyo (admin > Join Our
        // Newsletter > Sign-Up Form) - inserted as raw HTML on purpose,
        // since Klaviyo's own script looks for this exact markup.
        echo setting('nl_klaviyo_embed');
      ?>
    </div>
  </div>
</section>
<?php if (setting('nl_klaviyo_company_id')): ?>
<script type="text/javascript" async src="https://static.klaviyo.com/onsite/js/klaviyo.js?company_id=<?= e(setting('nl_klaviyo_company_id')) ?>"></script>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
