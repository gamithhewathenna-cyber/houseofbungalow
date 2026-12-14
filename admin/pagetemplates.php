<?php
require_once __DIR__ . '/auth.php';
require_role('admin');
require_once __DIR__ . '/helpers.php';

const CUSTOM_PAGE_LIMIT = 2;

/**
 * The "Event Page" template's settings fields: suffix => [default value,
 * admin label, field_type, sort]. A brand-new page is seeded with these
 * under its own prefix (e.g. "christmasday_heading") - mostly blank or
 * short bracketed placeholders, so the live page never looks broken.
 * The menu itself is a flexible "sittings" model (e.g. "5:30 PM Sitting"
 * / "7:30 PM Sitting"), each with its own set menu and optional add-ons -
 * managed as blocks, not settings, so it isn't listed here (see
 * admin/templates/event-page/admin.php's "Sittings & Dishes" tab).
 */
function event_page_template_fields(): array
{
    return [
        'hero_image'        => ['', 'Hero image', 'image', 1],
        'hero_image_mobile' => ['', 'Hero image - mobile (optional, falls back to the image above)', 'image', 1],

        'heading'      => ['', 'Top Intro - heading (leave empty to use "[Name] At House Of Bungalow")', 'text', 2],
        'subheading'   => ['Add a short subheading here.', 'Top Intro - subheading', 'text', 3],
        'lede'         => ['Add a one-line tagline here.', 'Top Intro - lede', 'text', 4],
        'p1'           => ['Write an introduction to this event here.', 'Top Intro - paragraph 1', 'textarea', 5],
        'p2'           => ['Add a second paragraph here.', 'Top Intro - paragraph 2', 'textarea', 6],
        'p3'           => ['', 'Top Intro - paragraph 3 (optional)', 'textarea', 7],
        'date'         => ['Add the event date here', 'Top Intro - date line', 'text', 8],
        'btn1_label'   => ['BOOK NOW', 'Top Intro - button 1 label', 'text', 9],
        'btn1_url'     => ['reserve.php', 'Top Intro - button 1 URL', 'text', 10],
        'btn2_label'   => ['', 'Top Intro - button 2 label (optional)', 'text', 11],
        'btn2_url'     => ['reserve.php', 'Top Intro - button 2 URL', 'text', 12],

        'menu_heading'  => ['The Set Menu', 'Set Menu Settings - heading', 'text', 13],
        'menu_lede'     => ['', 'Set Menu Settings - intro (optional)', 'textarea', 14],
        'menu_pdf'      => ['', 'Set Menu Settings - downloadable menu PDF (optional)', 'pdf', 15],
        'menu_footnote' => ['Please let us know of any allergies or dietary requirements.', 'Set Menu Settings - footnote', 'text', 16],
        'menu_btn_url'  => ['reserve.php', 'Set Menu Settings - fallback booking link (used when a sitting has no link of its own)', 'text', 17],

        'feature_eyebrow'   => ['', 'Feature Section - small label above the heading (optional)', 'text', 18],
        'feature_heading'   => ['', 'Feature Section - heading', 'text', 19],
        'feature_p1'        => ['', 'Feature Section - paragraph 1', 'textarea', 20],
        'feature_p2'        => ['', 'Feature Section - paragraph 2 (optional)', 'textarea', 21],
        'feature_btn_label' => ['', 'Feature Section - button label (optional)', 'text', 22],
        'feature_btn_url'   => ['reserve.php', 'Feature Section - button URL', 'text', 23],
        'feature_image'     => ['', 'Feature Section - image', 'image', 24],

        'summary_heading'    => ['We Look Forward To Welcoming You', 'Closing Summary - heading', 'text', 25],
        'summary_subheading' => ['', 'Closing Summary - subheading (optional)', 'text', 26],
        'summary_p1'         => ['Add a closing paragraph here.', 'Closing Summary - paragraph', 'textarea', 27],
        'summary_date'       => ['Add the event date here', 'Closing Summary - date line', 'text', 28],
        'summary_btn_label'  => ['BOOK NOW', 'Closing Summary - button label', 'text', 29],
        'summary_btn_url'    => ['reserve.php', 'Closing Summary - button URL', 'text', 30],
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
 * True only if $pageKey's page file on disk is unmistakably debris left
 * behind by THIS template system (e.g. a server permissions hiccup made
 * an earlier delete's unlink() silently fail) - never true for a real,
 * hand-built site page, which could never contain this exact generated
 * function name. Used to safely auto-clean a name before reusing it,
 * without any risk of touching a real page by mistake.
 */
function event_page_remnant_exists(string $pageKey): bool
{
    $pageFile = APP_ROOT . '/' . $pageKey . '.php';
    if (!is_file($pageFile)) {
        return false;
    }
    $contents = file_get_contents($pageFile);
    return $contents !== false && strpos($contents, 'function render_' . $pageKey . '_sitting_items') !== false;
}

/**
 * Renders the Event Page template's two PHP files for one page (substituting
 * its prefix/key/label into the shared template source) and writes them to
 * disk, overwriting whatever is already at that path. Used both when a page
 * is first created and when "Update Pages" re-stamps existing pages onto a
 * newer copy of the template - the template files hold no page content
 * (that all lives in the settings/blocks tables), so overwriting them never
 * touches anything the admin has actually typed in. Returns true on
 * success, or an error string.
 */
function write_event_page_files(string $pageKey, string $label)
{
    $pageTemplatePath = APP_ROOT . '/templates/event-page/page.php';
    $adminTemplatePath = APP_ROOT . '/templates/event-page/admin.php';
    if (!is_file($pageTemplatePath) || !is_file($adminTemplatePath)) {
        return 'The Event Page template is missing from the server (templates/event-page/) - re-upload it and try again.';
    }
    if (!is_writable(APP_ROOT) || !is_writable(APP_ROOT . '/admin')) {
        return 'This server does not allow the admin panel to write files here. Ask your host to grant write permission to the site folder.';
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

    $pageDest = APP_ROOT . '/' . $pageKey . '.php';
    $adminDest = APP_ROOT . '/admin/' . $pageKey . '.php';
    if (file_put_contents($pageDest, $pageContent) === false) {
        return 'Could not write the page file.';
    }
    if (file_put_contents($adminDest, $adminContent) === false) {
        return 'Could not write the admin file.';
    }

    return true;
}

/**
 * Writes the two new PHP files, seeds its settings + seo_meta rows, and
 * registers it in custom_pages. Returns true on success, or an error
 * string. Rolls back any file it already wrote if a later step fails.
 */
function create_event_page(string $pageKey, string $label)
{
    $pageDest = APP_ROOT . '/' . $pageKey . '.php';
    $adminDest = APP_ROOT . '/admin/' . $pageKey . '.php';
    if (file_exists($pageDest) || file_exists($adminDest)) {
        return 'A file already exists at that location on the server.';
    }

    $written = write_event_page_files($pageKey, $label);
    if ($written !== true) {
        return $written;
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

/**
 * Re-stamps every existing "Event Page" custom page onto the current copy
 * of templates/event-page/{page.php,admin.php}, and adds any settings
 * fields the template has gained since that page was created (or last
 * updated) - e.g. a brand-new section added to the template. Never touches
 * a field that already exists for that page, so nothing the admin has
 * already written (text, images) is ever changed or lost. Returns a list
 * of per-page result strings.
 */
function update_all_event_pages(): array
{
    $results = [];
    $pages = db()->query("SELECT page_key, label FROM custom_pages WHERE template = 'event-page' ORDER BY created_at ASC")->fetchAll();

    $fields = event_page_template_fields();
    foreach ($pages as $p) {
        $pageKey = $p['page_key'];
        $written = write_event_page_files($pageKey, $p['label']);
        if ($written !== true) {
            $results[] = ['label' => $p['label'], 'ok' => false, 'message' => $written];
            continue;
        }

        $existingStmt = db()->prepare('SELECT skey FROM settings WHERE section = ?');
        $existingStmt->execute([$pageKey . '_page']);
        $existing = array_flip($existingStmt->fetchAll(PDO::FETCH_COLUMN));

        $added = 0;
        $ins = db()->prepare('INSERT INTO settings (skey, svalue, section, label, field_type, sort) VALUES (?,?,?,?,?,?)');
        foreach ($fields as $suffix => $f) {
            $skey = $pageKey . '_' . $suffix;
            if (isset($existing[$skey])) {
                continue;
            }
            [$default, $flabel, $ftype, $sort] = $f;
            $ins->execute([$skey, $default, $pageKey . '_page', $flabel, $ftype, $sort]);
            $added++;
        }

        $results[] = [
            'label' => $p['label'],
            'ok' => true,
            'message' => $added > 0 ? "{$added} new field" . ($added === 1 ? '' : 's') . ' added.' : 'already up to date.',
        ];
    }

    return $results;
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
                        $slugInput = trim($_POST['slug'] ?? '');
                        $pageKey = substr(strtolower(preg_replace('/[^a-z0-9]/', '', $slugInput !== '' ? $slugInput : $label)), 0, 40);
                        if (strlen($pageKey) < 2) {
                            $error = $slugInput !== ''
                                ? 'The slug needs at least 2 letters or numbers in it.'
                                : 'That name needs at least 2 letters or numbers in it.';
                        } else {
                            // Self-heal: if an earlier delete of this exact
                            // page left debris behind (e.g. a server
                            // permissions hiccup during unlink), and it
                            // isn't a currently active custom page, clear
                            // the leftovers now so the name is free again.
                            $activeStmt = db()->prepare('SELECT 1 FROM custom_pages WHERE page_key = ?');
                            $activeStmt->execute([$pageKey]);
                            if (!$activeStmt->fetchColumn() && event_page_remnant_exists($pageKey)) {
                                delete_custom_page($pageKey);
                            }
                        }
                        if (strlen($pageKey) >= 2 && in_array($pageKey, reserved_page_keys(), true)) {
                            $error = '"' . $label . '" is too close to an existing page name on this site - try something more specific.';
                        } elseif (strlen($pageKey) >= 2) {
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
            if ($action === 'update_pages') {
                $results = update_all_event_pages();
                $failed = array_filter($results, fn($r) => !$r['ok']);
                if ($failed) {
                    $error = 'Some pages could not be updated - ' . implode(' ', array_map(fn($r) => '"' . $r['label'] . '": ' . $r['message'], $failed));
                } else {
                    header('Location: pagetemplates.php?updated=1'); exit;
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
<?php if (isset($_GET['updated'])): ?><div class="alert ok">All custom pages have been refreshed to match the current template. If the template gained a new section, open a page's own admin section to find and fill it in - existing text, images and menu items were left exactly as they were.</div><?php endif; ?>

<div class="panel-callout" style="background:#faf6f0;border:1px solid #e0d3c4;border-radius:10px;padding:18px 20px;margin-bottom:24px;">
  <p class="group-help" style="margin:0;">Create a brand-new page straight from the admin panel, built from a ready-made layout (currently just <strong>"Event Page"</strong> - a top intro, a Set Menu with up to as many "sittings" as you like (e.g. "5:30 PM Sitting" / "7:30 PM Sitting"), each with its own price, dishes and optional add-ons, and a closing summary). You can have up to <strong><?= CUSTOM_PAGE_LIMIT ?> custom pages</strong> at a time. Every field starts empty or with a short placeholder, so open the new page's own admin section straight away to fill it in and upload real photos.</p>
</div>

<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
  <h3 style="margin:0;">Your Custom Pages (<?= count($pages) ?> of <?= CUSTOM_PAGE_LIMIT ?>)</h3>
  <?php if ($pages): ?>
    <form method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="update_pages">
      <button class="btn btn-sm btn-ghost" onclick="return confirm('Re-apply the current Event Page template to every custom page listed below? This adds any new sections/fields the template has gained and refreshes their code - it never changes any text, images or menu items you\'ve already entered.')">Update Pages</button>
    </form>
  <?php endif; ?>
</div>
<p class="group-help" style="margin-top:4px;">Made a change to the Event Page template itself (e.g. added a new section)? Click <strong>Update Pages</strong> to apply it to every page below at once, without touching their existing content.</p>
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
      <label>Page Title
        <input type="text" name="label" id="newPageLabel" placeholder="e.g. Christmas Day" maxlength="100" required>
      </label>
      <span class="help">This becomes the page heading and its sidebar label.</span>
    </div>
    <div class="field-row">
      <label>Slug (web address)
        <input type="text" name="slug" id="newPageSlug" placeholder="auto-generated from the title, e.g. christmasday" maxlength="40">
      </label>
      <span class="help">This becomes the page's web address (e.g. "christmasday" → yoursite.com/christmasday.php). Letters and numbers only - leave empty to generate it from the title automatically.</span>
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
  <script>
  (function () {
    var label = document.getElementById('newPageLabel');
    var slug = document.getElementById('newPageSlug');
    if (!label || !slug) return;
    var slugTouched = false;
    slug.addEventListener('input', function () { slugTouched = true; });
    label.addEventListener('input', function () {
      if (slugTouched) return;
      slug.value = label.value.toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 40);
    });
  })();
  </script>
<?php else: ?>
  <p class="group-help" style="margin-top:30px;">You're at the <?= CUSTOM_PAGE_LIMIT ?>-page limit - delete one above to create a different one.</p>
<?php endif; ?>

<?php include __DIR__ . '/layout_end.php'; ?>
