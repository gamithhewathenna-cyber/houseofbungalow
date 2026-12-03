<?php
require_once __DIR__ . '/auth.php';
require_role('admin');
require_once __DIR__ . '/helpers.php';

const CUSTOM_PAGE_LIMIT = 2;

/**
 * The "Event Page" template's settings fields: suffix => [default value,
 * admin label, field_type, sort]. A brand-new page is seeded with these
 * under its own prefix (e.g. "christmasday_heading") - mostly blank or
 * short bracketed placeholders, so the live page never looks broken,
 * but nothing event-specific (no real dates, prices or dish names) is
 * assumed. Mirrors the Melbourne Cup page's own field list exactly, so
 * admin/templates/event-page/admin.php's tabs line up with these keys.
 */
function event_page_template_fields(): array
{
    return [
        'hero_image'   => ['', 'Hero image (poster/fallback)', 'image', 1],
        'hero_video'   => ['', 'Hero video (mp4/webm, ideally 1280×720)', 'video', 1],

        'heading'      => ['', 'Top Intro - heading (leave empty to use "[Name] At House Of Bungalow")', 'text', 2],
        'subheading'   => ['Add a short subheading here.', 'Top Intro - subheading', 'text', 3],
        'lede'         => ['Add a one-line tagline here.', 'Top Intro - lede', 'text', 4],
        'p1'           => ['Write an introduction to this event here.', 'Top Intro - paragraph 1', 'textarea', 5],
        'p2'           => ['Add a second paragraph here.', 'Top Intro - paragraph 2', 'textarea', 6],
        'p3'           => ['', 'Top Intro - paragraph 3 (optional)', 'textarea', 7],
        'date'         => ['Add the event date here', 'Top Intro - date line', 'text', 8],
        'btn1_label'   => ['BOOK THE RESTAURANT', 'Top Intro - button 1 label', 'text', 9],
        'btn1_url'     => ['reserve.php', 'Top Intro - button 1 URL', 'text', 10],
        'btn2_label'   => ['BOOK BELOW', 'Top Intro - button 2 label', 'text', 11],
        'btn2_url'     => ['reserve.php', 'Top Intro - button 2 URL', 'text', 12],

        'rest_image'           => ['', 'Restaurant - top image (rectangle, 16:9)', 'image', 12],
        'rest_eyebrow'         => ['', 'Restaurant - eyebrow label', 'text', 13],
        'rest_heading'         => ['The Restaurant', 'Restaurant - heading', 'text', 13],
        'rest_subheading'      => ['Add a subheading here.', 'Restaurant - subheading', 'text', 14],
        'rest_lede'            => ['', 'Restaurant - lede (optional)', 'text', 15],
        'rest_p1'              => ['Describe this event at the Restaurant here.', 'Restaurant - paragraph 1', 'textarea', 16],
        'rest_p2'              => ['', 'Restaurant - paragraph 2 (optional)', 'textarea', 17],
        'rest_date'            => ['Add the event date here', 'Restaurant - date line', 'text', 18],
        'rest_price_eyebrow'   => ['', 'Restaurant - price eyebrow', 'text', 19],
        'rest_price'           => ['$0pp', 'Restaurant - big price', 'text', 19],
        'rest_price_note'      => ['', 'Restaurant - price note (optional)', 'text', 20],
        'rest_btn_label'       => ['BOOK THE RESTAURANT', 'Restaurant - "Book" button label (shown after the menu section)', 'text', 21],
        'rest_btn_url'         => ['reserve.php', 'Restaurant - "Book" button URL', 'text', 22],
        'rest_expander1_label' => ['View The Menu', 'Restaurant - jump link 1 label (links to "The Menu")', 'text', 22],
        'rest_expander2_label' => ['', 'Restaurant - jump link 2 label (links to Beverage Packages - leave empty to hide)', 'text', 22],

        'rest_bev_lede'                 => ['', 'Beverage Packages - lede (optional)', 'text', 23],
        'rest_bev_intro'                => ['', 'Beverage Packages - intro (optional)', 'textarea', 24],
        'rest_bev_standard_heading'     => ['Standard Package', 'Beverage Packages - Standard label', 'text', 25],
        'rest_bev_standard_price'       => ['', 'Beverage Packages - Standard price', 'text', 25],
        'rest_bev_standard_items'       => ['', 'Beverage Packages - Standard items (one per line - leave empty to hide the whole section)', 'textarea', 26],
        'rest_bev_premium_heading'      => ['Premium Package', 'Beverage Packages - Premium label', 'text', 27],
        'rest_bev_premium_price'        => ['', 'Beverage Packages - Premium price', 'text', 27],
        'rest_bev_premium_items'        => ['', 'Beverage Packages - Premium items (one per line)', 'textarea', 28],
        'rest_bev_note1'                => ['', 'Beverage Packages - note (optional)', 'text', 29],
        'rest_bev_note2'                => ['', 'Beverage Packages - dietary note (optional)', 'textarea', 30],

        'below_image'           => ['', 'Below - top image (rectangle, 16:9)', 'image', 30],
        'below_eyebrow'         => ['', 'Below - eyebrow label', 'text', 31],
        'below_heading'         => ['Below', 'Below - heading', 'text', 31],
        'below_subheading'      => ['Add a subheading here.', 'Below - subheading', 'text', 32],
        'below_lede'            => ['', 'Below - lede (optional)', 'text', 33],
        'below_p1'              => ['Describe this event at Below here.', 'Below - paragraph 1', 'textarea', 34],
        'below_p2'              => ['', 'Below - paragraph 2 (optional)', 'textarea', 35],
        'below_date'            => ['Add the event date here', 'Below - date line', 'text', 36],
        'below_price_eyebrow'   => ['', 'Below - price eyebrow', 'text', 37],
        'below_price'           => ['$0pp', 'Below - big price', 'text', 37],
        'below_btn_label'       => ['BOOK BELOW', 'Below - "Book" button label (shown after the menu section)', 'text', 38],
        'below_btn_url'         => ['reserve.php', 'Below - "Book" button URL', 'text', 39],
        'below_expander1_label' => ['View The Menu', 'Below - jump link 1 label (links to "The Menu")', 'text', 39],
        'below_expander2_label' => ['', 'Below - jump link 2 label (links to The Drinks - leave empty to hide)', 'text', 39],

        'below_drinks_lede'             => ['', 'The Drinks - lede (optional)', 'text', 40],
        'below_drinks_champagne_items'  => ['', 'The Drinks - Champagne (one per line)', 'textarea', 41],
        'below_drinks_white_items'      => ['', 'The Drinks - White Wine (one per line)', 'textarea', 42],
        'below_drinks_rose_items'       => ['', 'The Drinks - Rosé (one per line)', 'textarea', 43],
        'below_drinks_red_items'        => ['', 'The Drinks - Red Wine (one per line)', 'textarea', 44],
        'below_drinks_beer_items'       => ['', 'The Drinks - Beer (one per line)', 'textarea', 45],
        'below_drinks_cocktails_items'  => ['', 'The Drinks - Signature Cocktails (one per line)', 'textarea', 46],

        'menus_heading'     => ['The Menu', 'The Menu section - heading', 'text', 46],
        'menus_rest_label'  => ['The Table', 'The Menu section - switcher label 1 (Restaurant side)', 'text', 46],
        'menus_below_label' => ['The Menu', 'The Menu section - switcher label 2 (Below side)', 'text', 46],

        'summary_heading'          => ['Two Experiences. One House.', 'Closing Summary - heading', 'text', 47],
        'summary_subheading'       => ['', 'Closing Summary - subheading (optional)', 'text', 48],
        'summary_p1'               => ['Add a closing paragraph here.', 'Closing Summary - paragraph', 'textarea', 49],
        'summary_date'             => ['Add the event date here', 'Closing Summary - date line', 'text', 50],
        'summary_rest_detail1'     => ['', 'Closing Summary - Restaurant detail 1', 'text', 51],
        'summary_rest_detail2'     => ['', 'Closing Summary - Restaurant detail 2', 'text', 52],
        'summary_rest_btn_label'   => ['BOOK THE RESTAURANT', 'Closing Summary - Restaurant button label', 'text', 53],
        'summary_rest_btn_url'     => ['reserve.php', 'Closing Summary - Restaurant button URL', 'text', 54],
        'summary_below_detail1'    => ['', 'Closing Summary - Below detail', 'text', 55],
        'summary_below_btn_label'  => ['BOOK BELOW', 'Closing Summary - Below button label', 'text', 56],
        'summary_below_btn_url'    => ['reserve.php', 'Closing Summary - Below button URL', 'text', 57],
    ];
}

/**
 * Every settings-key / block-type prefix already in use on the site
 * (e.g. "rest", "below", "wo", "mcup"), plus every real page filename -
 * a brand-new page's name can't be allowed to collide with any of these,
 * or creating/deleting it would corrupt an existing page's content.
 */
function reserved_page_keys(): array
{
    $reserved = ['admin', 'assets', 'uploads', 'includes', 'config', 'templates', 'seorouter', 'index', 'sitemap', 'robots'];
    foreach (glob(APP_ROOT . '/*.php') as $f) {
        $reserved[] = strtolower(basename($f, '.php'));
    }
    try {
        $rows = db()->query("SELECT DISTINCT SUBSTRING_INDEX(skey, '_', 1) AS p FROM settings")->fetchAll();
        foreach ($rows as $r) {
            $reserved[] = strtolower($r['p']);
        }
    } catch (Throwable $e) {
        // settings table always exists on this site, but fail quietly either way.
    }
    return array_unique($reserved);
}

/**
 * Writes the two new PHP files, seeds its settings + seo_meta rows, and
 * registers it in custom_pages. Returns true on success, or an error
 * string. Rolls back any file it already wrote if a later step fails.
 */
function create_event_page(string $pageKey, string $label)
{
    $pageTemplatePath = APP_ROOT . '/templates/event-page/page.php';
    $adminTemplatePath = APP_ROOT . '/templates/event-page/admin.php';
    if (!is_file($pageTemplatePath) || !is_file($adminTemplatePath)) {
        return 'The Event Page template is missing from the server (templates/event-page/) - re-upload it and try again.';
    }

    $pageDest = APP_ROOT . '/' . $pageKey . '.php';
    $adminDest = APP_ROOT . '/admin/' . $pageKey . '.php';
    if (file_exists($pageDest) || file_exists($adminDest)) {
        return 'A file already exists at that location on the server.';
    }
    if (!is_writable(APP_ROOT) || !is_writable(APP_ROOT . '/admin')) {
        return 'This server does not allow the admin panel to create new files here. Ask your host to grant write permission to the site folder.';
    }

    // Safe to embed inside the generated file's single-quoted PHP strings -
    // strips PHP tag delimiters outright and escapes backslashes/quotes.
    // Backslashes MUST be escaped before quotes, or the quote-escaping's
    // own backslash would get caught and double-escaped by this same call.
    $safeLabel = str_replace(['\\', "'", '<?', '?>'], ['\\\\', "\\'", '', ''], $label);

    $find = ['__PREFIX__', '__PAGEKEY__', '__LABEL__'];
    $replace = [$pageKey, $pageKey, $safeLabel];
    $pageContent = str_replace($find, $replace, file_get_contents($pageTemplatePath));
    $adminContent = str_replace($find, $replace, file_get_contents($adminTemplatePath));

    if (file_put_contents($pageDest, $pageContent) === false) {
        return 'Could not write the new page file.';
    }
    if (file_put_contents($adminDest, $adminContent) === false) {
        @unlink($pageDest);
        return 'Could not write the new admin file.';
    }

    try {
        db()->prepare('INSERT INTO seo_meta (page_key, page_file, page_label) VALUES (?,?,?)')
            ->execute([$pageKey, $pageKey . '.php', $label]);

        $ins = db()->prepare('INSERT INTO settings (skey, svalue, section, label, field_type, sort) VALUES (?,?,?,?,?,?)');
        foreach (event_page_template_fields() as $suffix => $f) {
            [$default, $flabel, $ftype, $sort] = $f;
            $ins->execute([$pageKey . '_' . $suffix, $default, $pageKey . '_page', $flabel, $ftype, $sort]);
        }

        db()->prepare('INSERT INTO custom_pages (page_key, label, template, created_by, created_at) VALUES (?,?,?,?,NOW())')
            ->execute([$pageKey, $label, 'event-page', current_admin()['username'] ?? '']);
    } catch (Throwable $e) {
        @unlink($pageDest);
        @unlink($adminDest);
        return 'Database error while setting up the page - nothing was created. (' . $e->getMessage() . ')';
    }

    return true;
}

function delete_custom_page(string $pageKey): void
{
    db()->prepare('DELETE FROM custom_pages WHERE page_key = ?')->execute([$pageKey]);
    db()->prepare('DELETE FROM seo_meta WHERE page_key = ?')->execute([$pageKey]);
    db()->prepare('DELETE FROM settings WHERE skey LIKE ?')->execute([$pageKey . '\\_%']);
    db()->prepare('DELETE FROM blocks WHERE block_type LIKE ?')->execute([$pageKey . '\\_%']);
    @unlink(APP_ROOT . '/' . $pageKey . '.php');
    @unlink(APP_ROOT . '/admin/' . $pageKey . '.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'Session expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'create') {
                $countStmt = db()->query('SELECT COUNT(*) FROM custom_pages');
                $count = (int) $countStmt->fetchColumn();
                if ($count >= CUSTOM_PAGE_LIMIT) {
                    $error = 'You already have ' . CUSTOM_PAGE_LIMIT . ' custom pages - delete one first if you want to create a different one.';
                } else {
                    $label = trim($_POST['label'] ?? '');
                    if ($label === '') {
                        $error = 'Enter a name for the page.';
                    } else {
                        $pageKey = substr(strtolower(preg_replace('/[^a-z0-9]/', '', $label)), 0, 40);
                        if (strlen($pageKey) < 2) {
                            $error = 'That name needs at least 2 letters or numbers in it.';
                        } elseif (in_array($pageKey, reserved_page_keys(), true)) {
                            $error = '"' . $label . '" is too close to an existing page name on this site - try something more specific.';
                        } else {
                            $existsStmt = db()->prepare('SELECT 1 FROM custom_pages WHERE page_key = ?');
                            $existsStmt->execute([$pageKey]);
                            if ($existsStmt->fetchColumn()) {
                                $error = 'A page with that name already exists.';
                            } else {
                                $result = create_event_page($pageKey, $label);
                                if ($result === true) {
                                    header('Location: pagetemplates.php?created=1'); exit;
                                } else {
                                    $error = $result;
                                }
                            }
                        }
                    }
                }
            }
            if ($action === 'delete') {
                $pageKey = $_POST['page_key'] ?? '';
                $check = db()->prepare('SELECT 1 FROM custom_pages WHERE page_key = ?');
                $check->execute([$pageKey]);
                if ($check->fetchColumn()) {
                    delete_custom_page($pageKey);
                    header('Location: pagetemplates.php?deleted=1'); exit;
                }
            }
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

$pages = db()->query('SELECT * FROM custom_pages ORDER BY created_at ASC')->fetchAll();
$csrf = csrf_token();
$page_title = 'Page Templates';
include __DIR__ . '/layout.php';
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($_GET['created'])): ?><div class="alert ok">Page created - it's live now and appears in the sidebar. Open it to fill in the placeholder text and images.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert ok">That page, and everything in it, has been deleted.</div><?php endif; ?>

<div class="panel-callout" style="background:#faf6f0;border:1px solid #e0d3c4;border-radius:10px;padding:18px 20px;margin-bottom:24px;">
  <p class="group-help" style="margin:0;">Create a brand-new page straight from the admin panel, built from a ready-made layout (currently just <strong>"Event Page"</strong> - the same layout as the Melbourne Cup page: a top intro, a Restaurant offer with optional Beverage Packages, a Below offer with optional Drinks list, a combined Menu browser, and a closing comparison). You can have up to <strong><?= CUSTOM_PAGE_LIMIT ?> custom pages</strong> at a time. Every field starts empty or with a short placeholder, so open the new page's own admin section straight away to fill it in and upload real photos.</p>
</div>

<h3>Your Custom Pages (<?= count($pages) ?> of <?= CUSTOM_PAGE_LIMIT ?>)</h3>
<?php if (!$pages): ?>
  <p class="group-help">None yet - create your first one below.</p>
<?php else: ?>
  <table>
    <tr><th>Name</th><th>Template</th><th>Created</th><th style="width:220px;"></th></tr>
    <?php foreach ($pages as $p): ?>
      <tr>
        <td><?= e($p['label']) ?></td>
        <td><?= e($p['template']) ?></td>
        <td><?= e($p['created_at']) ?></td>
        <td class="row-actions">
          <a class="btn btn-sm btn-ghost" href="<?= e($p['page_key']) ?>.php" target="_blank">Edit Content</a>
          <button form="delpage<?= e($p['page_key']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete &quot;<?= e(addslashes($p['label'])) ?>&quot; permanently? This removes its page, its admin section and ALL its content. This cannot be undone.')">Delete</button>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php foreach ($pages as $p): ?>
    <form id="delpage<?= e($p['page_key']) ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="page_key" value="<?= e($p['page_key']) ?>">
    </form>
  <?php endforeach; ?>
  <p class="help">"Edit Content" opens <code>admin/&lt;page-key&gt;.php</code> directly - it isn't in the sidebar list below since every custom page manages its own content independently; look for its name near the bottom of the main sidebar instead.</p>
<?php endif; ?>

<?php if (count($pages) < CUSTOM_PAGE_LIMIT): ?>
  <h3 style="margin-top:30px;">Create a New Page</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="create">
    <div class="field-row">
      <label>Page Name
        <input type="text" name="label" placeholder="e.g. Christmas Day" maxlength="100" required>
      </label>
      <span class="help">This becomes the page title, its sidebar label, and its web address (e.g. "Christmas Day" → yoursite.com/christmasday).</span>
    </div>
    <div class="field-row">
      <label>Template
        <select name="template" disabled>
          <option>Event Page</option>
        </select>
      </label>
      <span class="help">Only one template is available right now.</span>
    </div>
    <div class="form-actions"><button class="btn">Create Page</button></div>
  </form>
<?php else: ?>
  <p class="group-help" style="margin-top:30px;">You're at the <?= CUSTOM_PAGE_LIMIT ?>-page limit - delete one above to create a different one.</p>
<?php endif; ?>

<?php include __DIR__ . '/layout_end.php'; ?>
