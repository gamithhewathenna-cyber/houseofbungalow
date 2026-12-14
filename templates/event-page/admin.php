<?php
require_once __DIR__ . '/auth.php';
require_role('content');
require_once __DIR__ . '/helpers.php';

$fieldGroups = [
    'hero'      => ['__PREFIX___hero_image', '__PREFIX___hero_image_mobile'],
    'intro'     => ['__PREFIX___heading', '__PREFIX___subheading', '__PREFIX___lede', '__PREFIX___p1', '__PREFIX___p2', '__PREFIX___p3', '__PREFIX___date', '__PREFIX___btn1_label', '__PREFIX___btn1_url', '__PREFIX___btn2_label', '__PREFIX___btn2_url'],
    'menu'      => ['__PREFIX___menu_heading', '__PREFIX___menu_lede', '__PREFIX___menu_pdf', '__PREFIX___menu_footnote', '__PREFIX___menu_btn_url'],
    'feature'   => ['__PREFIX___feature_eyebrow', '__PREFIX___feature_heading', '__PREFIX___feature_p1', '__PREFIX___feature_p2', '__PREFIX___feature_btn_label', '__PREFIX___feature_btn_url', '__PREFIX___feature_image'],
    'summary'   => ['__PREFIX___summary_heading', '__PREFIX___summary_subheading', '__PREFIX___summary_p1', '__PREFIX___summary_date', '__PREFIX___summary_btn_label', '__PREFIX___summary_btn_url'],
];
$visibilitySections = [
    '__PREFIX___hero'    => 'Hero',
    '__PREFIX___intro'   => 'Top Intro',
    '__PREFIX___menu'    => 'The Set Menu',
    '__PREFIX___feature' => 'Feature Section',
    '__PREFIX___summary' => 'Closing Summary',
];
// Reorderable content sections (admin > Section Order, admins only) - Hero
// and Intro always stay fixed at the top.
$sectionOrderKeys = ['__PREFIX___menu', '__PREFIX___feature', '__PREFIX___summary'];
$catType = '__PREFIX___sitting_cat';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'Session expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            // ---- Section visibility ----
            if ($action === 'save_visibility') {
                foreach ($visibilitySections as $vkey => $vlabel) {
                    save_setting($vkey . '_visible', isset($_POST['vis_' . $vkey]) ? '1' : '0');
                }
                header('Location: __PAGEKEY__.php?tab=visibility&saved=1'); exit;
            }

            // ---- Section order (admins only) ----
            if ($action === 'save_section_order') {
                if (!admin_can('admin')) {
                    $error = 'Only full Admins can reorder sections.';
                } else {
                    $order = array_values(array_intersect(array_filter(array_map('trim', explode(',', $_POST['order'] ?? ''))), $sectionOrderKeys));
                    save_setting('__PAGEKEY___section_order', implode(',', $order));
                    header('Location: __PAGEKEY__.php?tab=order&saved=1'); exit;
                }
            }

            // ---- Generic settings groups ----
            if ($action === 'save_section') {
                $group = $_POST['group'] ?? '';
                if (isset($fieldGroups[$group])) {
                    $keys = $fieldGroups[$group];
                    $placeholders = implode(',', array_fill(0, count($keys), '?'));
                    $stmt = db()->prepare("SELECT * FROM settings WHERE skey IN ($placeholders)");
                    $stmt->execute($keys);
                    foreach ($stmt->fetchAll() as $f) {
                        $key = $f['skey']; $type = $f['field_type'];
                        if ($type === 'image') {
                            $uploaded = handle_upload('file_' . $key);
                            if ($uploaded !== null) {
                                save_setting($key, $uploaded);
                            }
                        } elseif ($type === 'video') {
                            $uploaded = handle_video_upload('file_' . $key);
                            if ($uploaded !== null) {
                                save_setting($key, $uploaded);
                            } elseif (isset($_POST['remove_' . $key])) {
                                save_setting($key, '');
                            }
                        } elseif ($type === 'pdf') {
                            $uploaded = handle_document_upload('file_' . $key);
                            if ($uploaded !== null) {
                                save_setting($key, $uploaded);
                            } elseif (isset($_POST['remove_' . $key])) {
                                save_setting($key, '');
                            }
                        } else {
                            if (array_key_exists($key, $_POST)) {
                                save_setting($key, $_POST[$key]);
                            }
                        }
                    }
                }
                header('Location: __PAGEKEY__.php?tab=' . urlencode($group) . '&saved=1'); exit;
            }

            // ---- Sitting categories ----
            if ($action === 'save_sitting_categories') {
                save_setting('__PREFIX___menu_default_cat', trim((string) ($_POST['default_cat'] ?? '')));
                foreach (($_POST['cat_title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $pdf = handle_document_upload('file_pdf_' . $id);
                    if ($pdf === null && isset($_POST['remove_pdf_' . $id])) {
                        $pdf = '';
                    }
                    if ($pdf !== null) {
                        $q = db()->prepare('UPDATE blocks SET title=?, subtitle=?, body=?, link_url=?, link_url2=?, sort=?, image=? WHERE id=? AND block_type=?');
                        $q->execute([
                            trim($title),
                            trim($_POST['cat_price'][$id] ?? ''),
                            trim($_POST['cat_note'][$id] ?? ''),
                            trim($_POST['cat_btn_url'][$id] ?? ''),
                            trim($_POST['cat_btn_label'][$id] ?? ''),
                            (int) ($_POST['cat_sort'][$id] ?? 0),
                            $pdf,
                            $id,
                            $catType,
                        ]);
                    } else {
                        $q = db()->prepare('UPDATE blocks SET title=?, subtitle=?, body=?, link_url=?, link_url2=?, sort=? WHERE id=? AND block_type=?');
                        $q->execute([
                            trim($title),
                            trim($_POST['cat_price'][$id] ?? ''),
                            trim($_POST['cat_note'][$id] ?? ''),
                            trim($_POST['cat_btn_url'][$id] ?? ''),
                            trim($_POST['cat_btn_label'][$id] ?? ''),
                            (int) ($_POST['cat_sort'][$id] ?? 0),
                            $id,
                            $catType,
                        ]);
                    }
                }
                header('Location: __PAGEKEY__.php?tab=dishes&saved=1'); exit;
            }
            if ($action === 'add_sitting_category') {
                $label = trim($_POST['new_cat_title'] ?? '');
                if ($label === '') {
                    $error = 'Enter a sitting name (e.g. "5:30 PM Sitting").';
                } else {
                    $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,sort,active) VALUES (?,?,?,?,?,1)');
                    $q->execute([$catType, $label, trim($_POST['new_cat_price'] ?? ''), trim($_POST['new_cat_note'] ?? ''), (int) ($_POST['new_cat_sort'] ?? 99)]);
                    $newId = (int) db()->lastInsertId();
                    header('Location: __PAGEKEY__.php?tab=dishes&cat=' . $newId . '&saved=1'); exit;
                }
            }
            if ($action === 'delete_sitting_category') {
                $catId = (int) ($_POST['cat_id'] ?? 0);
                db()->prepare('DELETE FROM blocks WHERE id=? AND block_type=?')->execute([$catId, $catType]);
                db()->prepare('DELETE FROM blocks WHERE block_type=?')->execute(['__PREFIX___sitting_item_' . $catId]);
                db()->prepare('DELETE FROM blocks WHERE block_type=?')->execute(['__PREFIX___sitting_addon_' . $catId]);
                header('Location: __PAGEKEY__.php?tab=dishes&saved=1'); exit;
            }

            // ---- Dishes (per sitting) ----
            if ($action === 'save_sitting_items') {
                $catId = (int) ($_POST['cat'] ?? 0);
                $blockType = '__PREFIX___sitting_item_' . $catId;
                $allowedTypes = ['', 'title', 'heading', 'line', 'note'];
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $type = $_POST['type'][$id] ?? '';
                    if (!in_array($type, $allowedTypes, true)) { $type = ''; }
                    $q = db()->prepare('UPDATE blocks SET title=?, subtitle=?, body=?, link_url=?, sort=? WHERE id=? AND block_type=?');
                    $q->execute([trim($title), trim($_POST['price'][$id] ?? ''), trim($_POST['desc'][$id] ?? ''), $type, (int) ($_POST['sort'][$id] ?? 0), $id, $blockType]);
                }
                header('Location: __PAGEKEY__.php?tab=dishes&cat=' . $catId . '&saved=1'); exit;
            }
            if ($action === 'add_sitting_item') {
                $catId = (int) ($_POST['cat'] ?? 0);
                $allowedTypes = ['', 'title', 'heading', 'line', 'note'];
                $newType = $_POST['new_type'] ?? '';
                if (!in_array($newType, $allowedTypes, true)) { $newType = ''; }
                $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,link_url,sort,active) VALUES (?,?,?,?,?,?,1)');
                $q->execute(['__PREFIX___sitting_item_' . $catId, trim($_POST['new_title'] ?? 'New Dish'), trim($_POST['new_price'] ?? ''), trim($_POST['new_desc'] ?? ''), $newType, (int) ($_POST['new_sort'] ?? 99)]);
                header('Location: __PAGEKEY__.php?tab=dishes&cat=' . $catId . '&saved=1'); exit;
            }
            if ($action === 'delete_sitting_item') {
                $catId = (int) ($_POST['cat'] ?? 0);
                db()->prepare('DELETE FROM blocks WHERE id=? AND block_type=?')->execute([(int) ($_POST['id'] ?? 0), '__PREFIX___sitting_item_' . $catId]);
                header('Location: __PAGEKEY__.php?tab=dishes&cat=' . $catId . '&saved=1'); exit;
            }

            // ---- Optional additions (per sitting) ----
            if ($action === 'save_sitting_addons') {
                $catId = (int) ($_POST['cat'] ?? 0);
                $blockType = '__PREFIX___sitting_addon_' . $catId;
                foreach (($_POST['addon_title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $q = db()->prepare('UPDATE blocks SET title=?, subtitle=?, body=?, sort=? WHERE id=? AND block_type=?');
                    $q->execute([trim($title), trim($_POST['addon_price'][$id] ?? ''), trim($_POST['addon_desc'][$id] ?? ''), (int) ($_POST['addon_sort'][$id] ?? 0), $id, $blockType]);
                }
                header('Location: __PAGEKEY__.php?tab=dishes&cat=' . $catId . '&saved=1'); exit;
            }
            if ($action === 'add_sitting_addon') {
                $catId = (int) ($_POST['cat'] ?? 0);
                $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,sort,active) VALUES (?,?,?,?,?,1)');
                $q->execute(['__PREFIX___sitting_addon_' . $catId, trim($_POST['new_addon_title'] ?? 'New Addition'), trim($_POST['new_addon_price'] ?? ''), trim($_POST['new_addon_desc'] ?? ''), (int) ($_POST['new_addon_sort'] ?? 99)]);
                header('Location: __PAGEKEY__.php?tab=dishes&cat=' . $catId . '&saved=1'); exit;
            }
            if ($action === 'delete_sitting_addon') {
                $catId = (int) ($_POST['cat'] ?? 0);
                db()->prepare('DELETE FROM blocks WHERE id=? AND block_type=?')->execute([(int) ($_POST['id'] ?? 0), '__PREFIX___sitting_addon_' . $catId]);
                header('Location: __PAGEKEY__.php?tab=dishes&cat=' . $catId . '&saved=1'); exit;
            }
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

$allRows = db()->query("SELECT * FROM settings WHERE section='__PAGEKEY___page'")->fetchAll();
$bySkey = [];
foreach ($allRows as $r) {
    $bySkey[$r['skey']] = $r;
}
$sittingCats = db()->query("SELECT * FROM blocks WHERE block_type='$catType' ORDER BY sort ASC, id ASC")->fetchAll();
$sittingItemsByCat = [];
$sittingAddonsByCat = [];
foreach ($sittingCats as $cat) {
    $sittingItemsByCat[(int) $cat['id']] = db()->query("SELECT * FROM blocks WHERE block_type='__PREFIX___sitting_item_{$cat['id']}' ORDER BY sort ASC, id ASC")->fetchAll();
    $sittingAddonsByCat[(int) $cat['id']] = db()->query("SELECT * FROM blocks WHERE block_type='__PREFIX___sitting_addon_{$cat['id']}' ORDER BY sort ASC, id ASC")->fetchAll();
}

$tabs = [
    'hero'      => 'Hero Image',
    'intro'     => 'Top Intro',
    'menu'      => 'Set Menu Settings',
    'dishes'    => 'Sittings & Dishes',
    'feature'   => 'Feature Section',
    'summary'   => 'Closing Summary',
    'visibility' => 'Section Visibility',
];
if (admin_can('admin')) {
    $tabs['order'] = 'Section Order';
}
$activeTab = $_GET['tab'] ?? 'intro';
if (!isset($tabs[$activeTab])) {
    $activeTab = 'intro';
}
$activeCat = isset($_GET['cat']) ? (int) $_GET['cat'] : ($sittingCats[0]['id'] ?? 0);
$currentSectionOrder = section_order('__PAGEKEY__', $sectionOrderKeys);

function render___PREFIX___field(array $f): void
{
    $key = $f['skey']; $val = $f['svalue']; $type = $f['field_type'];
    ?>
    <div class="field-row">
      <label>
        <?= e($f['label'] ?: $key) ?>
        <?php if ($type === 'textarea'): ?>
          <textarea name="<?= e($key) ?>" rows="3"><?= e($val) ?></textarea>
        <?php elseif ($type === 'image'): ?>
          <?php if ($val): ?>
            <div class="thumb-preview"><img src="<?= e(asset($val)) ?>" alt=""></div>
          <?php endif; ?>
          <input type="file" name="file_<?= e($key) ?>" accept="image/*" data-crop-ratio="<?= e(crop_ratio_for_key($key)) ?>">
          <span class="help">Current: <code><?= e($val ?: 'none') ?></code>. Leave empty to keep it.</span>
        <?php elseif ($type === 'video'): ?>
          <?php if ($val): ?>
            <div class="thumb-preview">
              <video src="<?= e(asset($val)) ?>" style="max-height:160px;max-width:100%;" controls muted></video>
            </div>
            <span class="help" style="display:block;margin:6px 0;">
              <input type="checkbox" name="remove_<?= e($key) ?>" value="1"> Remove this video
            </span>
          <?php endif; ?>
          <input type="file" name="file_<?= e($key) ?>" accept="video/mp4,video/webm,video/quicktime">
          <span class="help"><strong>MP4 (H.264) recommended</strong> - WEBM will not play in Safari. Leave empty to keep the current video.</span>
        <?php elseif ($type === 'pdf'): ?>
          <?php if ($val): ?>
            <div class="thumb-preview"><a href="<?= e(asset($val)) ?>" target="_blank" rel="noopener">View current PDF</a></div>
            <span class="help" style="display:block;margin:6px 0;">
              <input type="checkbox" name="remove_<?= e($key) ?>" value="1"> Remove this PDF (hides the "Download Menu" link)
            </span>
          <?php endif; ?>
          <input type="file" name="file_<?= e($key) ?>" accept="application/pdf">
          <span class="help">Upload a PDF (max 15&nbsp;MB). Leave empty to keep the current file.</span>
        <?php else: ?>
          <input type="text" name="<?= e($key) ?>" value="<?= e($val) ?>">
        <?php endif; ?>
      </label>
    </div>
    <?php
}

$csrf = csrf_token();
$page_title = '__LABEL__';
include __DIR__ . '/layout.php';
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>

<div class="tab-nav">
  <?php foreach ($tabs as $key => $label): ?>
    <button type="button" class="tab-btn<?= $activeTab === $key ? ' active' : '' ?>" data-tab="<?= e($key) ?>"><?= e($label) ?></button>
  <?php endforeach; ?>
</div>

<?php foreach ($fieldGroups as $group => $keys): ?>
  <div class="tab-panel settings-group<?= $activeTab === $group ? ' active' : '' ?>" data-tab="<?= e($group) ?>">
    <h3><?= e($tabs[$group]) ?></h3>
    <?php if ($group === 'menu'): ?>
      <p class="group-help">This heading/intro/PDF/footnote sit above and around the sittings below - add the actual sittings and their dishes under the "Sittings &amp; Dishes" tab. "Booking link" is the fallback used when a sitting doesn't have its own link set.</p>
    <?php endif; ?>
    <?php if ($group === 'feature'): ?>
      <p class="group-help">An optional promo block with text on one side and a photo on the other - handy for calling out something like "Friday &amp; Saturday" or a special add-on. Leave the heading empty and it won't show (see Section Visibility to hide it outright). Use Section Order to move it above or below the Set Menu / Closing Summary.</p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="save_section">
      <input type="hidden" name="group" value="<?= e($group) ?>">
      <?php foreach ($keys as $key): if (!isset($bySkey[$key])) continue; render___PREFIX___field($bySkey[$key]); endforeach; ?>
      <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
    </form>
  </div>
<?php endforeach; ?>

<div class="tab-panel settings-group<?= $activeTab === 'dishes' ? ' active' : '' ?>" data-tab="dishes">
  <h3>Sittings</h3>
  <p class="group-help">Each sitting becomes its own tab on the live page (e.g. "5:30 PM Sitting"). Price is just the number - it's shown on the tab as "$120 PP" and above the dishes as "$120 per person" automatically. "Note" is the short line under the price (e.g. "Glass of champagne included"). Leave "Book button label/link" empty to fall back to the Set Menu Settings tab's booking link and an automatic "BOOK [sitting name]" label. Each sitting can have its own "Download Menu" PDF - if left empty it falls back to the shared PDF set in Set Menu Settings. "Default" picks which tab is open when a visitor first lands on the page.</p>
  <?php $defaultCatId = (int) setting('__PREFIX___menu_default_cat'); ?>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_sitting_categories">
    <table>
      <tr><th>Sitting Name</th><th style="width:90px;">Price ($)</th><th>Note</th><th>Book Button Label</th><th>Book Link</th><th style="width:160px;">Menu PDF</th><th style="width:60px;">Default</th><th style="width:70px;">Order</th><th style="width:90px;"></th></tr>
      <?php foreach ($sittingCats as $cat): ?>
        <tr>
          <td><input type="text" name="cat_title[<?= $cat['id'] ?>]" value="<?= e($cat['title']) ?>"></td>
          <td><input type="text" name="cat_price[<?= $cat['id'] ?>]" value="<?= e($cat['subtitle']) ?>"></td>
          <td><input type="text" name="cat_note[<?= $cat['id'] ?>]" value="<?= e($cat['body']) ?>"></td>
          <td><input type="text" name="cat_btn_label[<?= $cat['id'] ?>]" value="<?= e($cat['link_url2']) ?>" placeholder="BOOK <?= e(strtoupper($cat['title'])) ?>"></td>
          <td><input type="text" name="cat_btn_url[<?= $cat['id'] ?>]" value="<?= e($cat['link_url']) ?>" placeholder="reserve.php"></td>
          <td>
            <?php if ($cat['image']): ?>
              <div><a href="<?= e(asset($cat['image'])) ?>" target="_blank" rel="noopener">View PDF</a></div>
              <label style="display:block;font-size:11px;font-weight:400;"><input type="checkbox" name="remove_pdf_<?= $cat['id'] ?>" value="1"> Remove</label>
            <?php endif; ?>
            <input type="file" name="file_pdf_<?= $cat['id'] ?>" accept="application/pdf" style="max-width:150px;">
          </td>
          <td style="text-align:center;"><input type="radio" name="default_cat" value="<?= $cat['id'] ?>"<?= $defaultCatId === (int) $cat['id'] ? ' checked' : '' ?>></td>
          <td><input type="text" name="cat_sort[<?= $cat['id'] ?>]" value="<?= (int) $cat['sort'] ?>"></td>
          <td><button form="delsittingcat<?= $cat['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this sitting and ALL its dishes/additions? This cannot be undone.')">Delete</button></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <div class="form-actions"><button class="btn">Save Sittings</button></div>
  </form>
  <?php foreach ($sittingCats as $cat): ?>
    <form id="delsittingcat<?= $cat['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="delete_sitting_category">
      <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
    </form>
  <?php endforeach; ?>

  <h4 style="margin-top:20px;font-size:14px;">Add a Sitting</h4>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_sitting_category">
    <div class="row-actions">
      <input type="text" name="new_cat_title" placeholder="e.g. 5:30 PM Sitting" style="max-width:180px;">
      <input type="text" name="new_cat_price" placeholder="Price ($)" style="width:90px;">
      <input type="text" name="new_cat_note" placeholder="Note (optional)" style="max-width:200px;">
      <input type="text" name="new_cat_sort" placeholder="Order" value="99" style="width:70px;">
      <button class="btn btn-sm">+ Add Sitting</button>
    </div>
  </form>

  <hr style="margin:34px 0;border:0;border-top:1px solid #e0d3c4;">
  <h3>Dishes &amp; Optional Additions</h3>
  <?php if (!$sittingCats): ?>
    <p class="group-help">Add a sitting above first - its dishes will appear here once it exists.</p>
  <?php else: ?>
    <div class="tab-nav" style="margin-bottom:18px;">
      <?php foreach ($sittingCats as $cat): ?>
        <button type="button" class="tab-btn menu-cat-btn<?= $activeCat === (int) $cat['id'] ? ' active' : '' ?>" data-menu-cat="<?= $cat['id'] ?>"><?= e($cat['title']) ?></button>
      <?php endforeach; ?>
    </div>

    <?php
    $itemTypeLabels = [
        ''        => 'Dish (name + description)',
        'title'   => 'Page title (big heading) - description box becomes its subtitle',
        'heading' => 'Section heading (e.g. "DESSERT")',
        'line'    => 'Plain line of text - put it in the Description box',
        'note'    => 'Small footnote - put it in the Description box',
    ];
    ?>
    <p class="group-help">Most rows are a normal <strong>Dish</strong> (name + description, no price shown). Use <strong>Section heading</strong> to insert a label like "DESSERT" before a dish. Drag the <strong>⠿</strong> handle to reorder - click Save afterwards.</p>

    <?php foreach ($sittingCats as $cat): $catId = (int) $cat['id']; ?>
      <div class="menu-cat-panel<?= $activeCat === $catId ? ' active' : '' ?>" data-menu-cat-panel="<?= $catId ?>" style="<?= $activeCat === $catId ? '' : 'display:none;' ?>">
        <h4 style="font-size:14px;">Dishes - <?= e($cat['title']) ?></h4>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="save_sitting_items">
          <input type="hidden" name="cat" value="<?= $catId ?>">
          <table class="menu-items-table">
            <tr><th style="width:30px;"></th><th style="width:150px;">Type</th><th>Dish / Heading</th><th>Description</th><th style="width:70px;">Order</th><th style="width:150px;"></th></tr>
            <?php foreach ($sittingItemsByCat[$catId] as $item): ?>
              <tr>
                <td class="drag-handle" title="Drag to reorder">⠿</td>
                <td>
                  <select name="type[<?= $item['id'] ?>]">
                    <?php foreach ($itemTypeLabels as $tVal => $tLabel): ?>
                      <option value="<?= e($tVal) ?>"<?= $item['link_url'] === $tVal ? ' selected' : '' ?>><?= e($tLabel) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><input type="text" name="title[<?= $item['id'] ?>]" value="<?= e($item['title']) ?>"></td>
                <td><textarea name="desc[<?= $item['id'] ?>]" rows="2" style="min-height:0;"><?= e($item['body']) ?></textarea></td>
                <td><input type="text" class="sort-input" name="sort[<?= $item['id'] ?>]" value="<?= (int) $item['sort'] ?>"></td>
                <td><div class="row-actions"><button type="submit" class="btn btn-sm">Save</button><button form="delsittingitem<?= $item['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this dish?')">Delete</button></div></td>
              </tr>
            <?php endforeach; ?>
          </table>
          <div class="form-actions"><button class="btn">Save <?= e($cat['title']) ?> Dishes</button></div>
        </form>
        <?php foreach ($sittingItemsByCat[$catId] as $item): ?>
          <form id="delsittingitem<?= $item['id'] ?>" method="post" class="inline-form">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete_sitting_item">
            <input type="hidden" name="cat" value="<?= $catId ?>">
            <input type="hidden" name="id" value="<?= $item['id'] ?>">
          </form>
        <?php endforeach; ?>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="add_sitting_item">
          <input type="hidden" name="cat" value="<?= $catId ?>">
          <div class="row-actions">
            <select name="new_type">
              <?php foreach ($itemTypeLabels as $tVal => $tLabel): ?>
                <option value="<?= e($tVal) ?>"><?= e($tLabel) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="new_title" placeholder="Dish / heading name" style="max-width:200px;">
            <input type="text" name="new_desc" placeholder="Description" style="max-width:260px;">
            <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
            <button class="btn btn-sm">+ Add Dish</button>
          </div>
        </form>

        <h4 style="margin-top:28px;font-size:14px;">Optional Additions - <?= e($cat['title']) ?></h4>
        <p class="group-help">A small separate list shown under its own "Optional Additions" heading, each with its own price (e.g. "Rock oysters · $7 each").</p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="save_sitting_addons">
          <input type="hidden" name="cat" value="<?= $catId ?>">
          <table>
            <tr><th>Name</th><th style="width:100px;">Price</th><th>Description</th><th style="width:70px;">Order</th><th style="width:90px;"></th></tr>
            <?php foreach ($sittingAddonsByCat[$catId] as $addon): ?>
              <tr>
                <td><input type="text" name="addon_title[<?= $addon['id'] ?>]" value="<?= e($addon['title']) ?>"></td>
                <td><input type="text" name="addon_price[<?= $addon['id'] ?>]" value="<?= e($addon['subtitle']) ?>"></td>
                <td><input type="text" name="addon_desc[<?= $addon['id'] ?>]" value="<?= e($addon['body']) ?>"></td>
                <td><input type="text" name="addon_sort[<?= $addon['id'] ?>]" value="<?= (int) $addon['sort'] ?>"></td>
                <td><button form="delsittingaddon<?= $addon['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this addition?')">Delete</button></td>
              </tr>
            <?php endforeach; ?>
          </table>
          <div class="form-actions"><button class="btn">Save Additions</button></div>
        </form>
        <?php foreach ($sittingAddonsByCat[$catId] as $addon): ?>
          <form id="delsittingaddon<?= $addon['id'] ?>" method="post" class="inline-form">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete_sitting_addon">
            <input type="hidden" name="cat" value="<?= $catId ?>">
            <input type="hidden" name="id" value="<?= $addon['id'] ?>">
          </form>
        <?php endforeach; ?>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="add_sitting_addon">
          <input type="hidden" name="cat" value="<?= $catId ?>">
          <div class="row-actions">
            <input type="text" name="new_addon_title" placeholder="e.g. Rock oysters" style="max-width:180px;">
            <input type="text" name="new_addon_price" placeholder="Price" style="width:80px;">
            <input type="text" name="new_addon_desc" placeholder="Description" style="max-width:260px;">
            <input type="text" name="new_addon_sort" placeholder="Order" value="99" style="width:70px;">
            <button class="btn btn-sm">+ Add Addition</button>
          </div>
        </form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<div class="tab-panel settings-group<?= $activeTab === 'visibility' ? ' active' : '' ?>" data-tab="visibility">
  <h3>Section Visibility</h3>
  <p class="group-help">Untick a section to hide it from the live page without deleting its content.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_visibility">
    <div class="visibility-list">
      <?php foreach ($visibilitySections as $vkey => $vlabel): ?>
        <label class="visibility-row">
          <input type="checkbox" name="vis_<?= e($vkey) ?>" value="1"<?= section_visible($vkey) ? ' checked' : '' ?>>
          <?= e($vlabel) ?>
        </label>
      <?php endforeach; ?>
    </div>
    <div class="form-actions"><button class="btn">Save Visibility</button></div>
  </form>
</div>

<?php if (admin_can('admin')): ?>
<div class="tab-panel settings-group<?= $activeTab === 'order' ? ' active' : '' ?>" data-tab="order">
  <h3>Section Order</h3>
  <p class="group-help">Drag sections up or down to change where they appear on the live page, below the Hero and Top Intro (which always stay at the top).</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_section_order">
    <input type="hidden" name="order" id="sectionOrderInput" value="<?= e(implode(',', $currentSectionOrder)) ?>">
    <ul class="section-order-list" id="sectionOrderList">
      <?php foreach ($currentSectionOrder as $key): ?>
        <li class="section-order-row" draggable="true" data-key="<?= e($key) ?>">
          <span class="drag-handle">⠿</span>
          <span><?= e($visibilitySections[$key] ?? $key) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="form-actions"><button class="btn">Save Order</button></div>
  </form>
</div>
<script>
(function () {
  var list = document.getElementById('sectionOrderList');
  var input = document.getElementById('sectionOrderInput');
  if (!list || !input) return;
  var dragEl = null;
  function updateInput() {
    var keys = Array.prototype.map.call(list.querySelectorAll('.section-order-row'), function (r) { return r.dataset.key; });
    input.value = keys.join(',');
  }
  function afterElement(y) {
    var rows = Array.prototype.slice.call(list.querySelectorAll('.section-order-row:not(.dragging)'));
    return rows.reduce(function (closest, child) {
      var box = child.getBoundingClientRect();
      var offset = y - box.top - box.height / 2;
      if (offset < 0 && offset > closest.offset) {
        return { offset: offset, element: child };
      }
      return closest;
    }, { offset: -Infinity, element: null }).element;
  }
  list.querySelectorAll('.section-order-row').forEach(function (row) {
    row.addEventListener('dragstart', function (e) {
      dragEl = row;
      row.classList.add('dragging');
      e.dataTransfer.setData('text/plain', '');
    });
    row.addEventListener('dragend', function () {
      row.classList.remove('dragging');
      dragEl = null;
      updateInput();
    });
  });
  list.addEventListener('dragover', function (e) {
    e.preventDefault();
    if (!dragEl) return;
    var after = afterElement(e.clientY);
    if (after == null) {
      list.appendChild(dragEl);
    } else {
      list.insertBefore(dragEl, after);
    }
  });
})();
</script>
<?php endif; ?>

<script>
document.querySelectorAll('.tab-btn:not(.menu-cat-btn)').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.querySelectorAll('.tab-btn:not(.menu-cat-btn)').forEach(function (b) { b.classList.remove('active'); });
    document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });
    btn.classList.add('active');
    var panel = document.querySelector('.tab-panel[data-tab="' + btn.dataset.tab + '"]');
    if (panel) panel.classList.add('active');
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '?tab=' + btn.dataset.tab);
    }
  });
});
document.querySelectorAll('.menu-cat-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.querySelectorAll('.menu-cat-btn').forEach(function (b) { b.classList.remove('active'); });
    document.querySelectorAll('.menu-cat-panel').forEach(function (p) { p.style.display = 'none'; });
    btn.classList.add('active');
    var panel = document.querySelector('.menu-cat-panel[data-menu-cat-panel="' + btn.dataset.menuCat + '"]');
    if (panel) panel.style.display = 'block';
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '?tab=dishes&cat=' + btn.dataset.menuCat);
    }
  });
});

// Drag-and-drop reordering of dish rows (updates the Order boxes - click Save to keep it)
document.querySelectorAll('.menu-items-table').forEach(function (table) {
  var draggedRow = null;
  var rows = Array.prototype.slice.call(table.rows);
  function renumber() {
    rows.forEach(function (row, i) {
      if (i === 0) return;
      var input = row.querySelector('.sort-input');
      if (input) input.value = i * 10;
    });
  }
  rows.forEach(function (row) {
    var handle = row.querySelector('.drag-handle');
    if (!handle) return;
    handle.setAttribute('draggable', 'true');
    handle.addEventListener('dragstart', function (e) {
      draggedRow = row;
      row.classList.add('dragging');
      try { e.dataTransfer.setData('text/plain', ''); } catch (err) {}
      e.dataTransfer.effectAllowed = 'move';
    });
    handle.addEventListener('dragend', function () {
      if (draggedRow) draggedRow.classList.remove('dragging');
      draggedRow = null;
      renumber();
    });
    row.addEventListener('dragover', function (e) {
      if (!draggedRow || draggedRow === row) return;
      e.preventDefault();
      var rect = row.getBoundingClientRect();
      var midpoint = rect.top + rect.height / 2;
      if (e.clientY < midpoint) {
        row.parentNode.insertBefore(draggedRow, row);
      } else {
        row.parentNode.insertBefore(draggedRow, row.nextSibling);
      }
    });
  });
});
</script>

<?php include __DIR__ . '/layout_end.php'; ?>
