<?php
require_once __DIR__ . '/auth.php';
require_role('content');
require_once __DIR__ . '/helpers.php';

/**
 * Maps a CSV "Type" cell to the internal type code, accepting the plain
 * internal word (heading/title/line/note) as well as friendlier labels
 * (e.g. "Section Header", "Page Title", "Footnote", "Menu Item"). Anything
 * unrecognised - or a blank cell - is treated as a normal menu item.
 */
function brunch_menu_type_from_label(string $label): string
{
    $key = strtolower(trim($label));
    $map = [
        ''                => '',
        'item'            => '',
        'menu item'       => '',
        'dish'            => '',
        'heading'         => 'heading',
        'section header'  => 'heading',
        'section heading' => 'heading',
        'title'           => 'title',
        'page title'      => 'title',
        'line'            => 'line',
        'plain line'      => 'line',
        'note'            => 'note',
        'footnote'        => 'note',
    ];
    return $map[$key] ?? '';
}

$fieldGroups = [
    'herovideo' => ['brunch_hero_video'],
    'intro'     => ['brunch_heading', 'brunch_subheading', 'brunch_lede1', 'brunch_lede2', 'brunch_p1', 'brunch_hours', 'brunch_btn1_label', 'brunch_btn1_url', 'brunch_btn2_label', 'brunch_btn2_url'],
    'menu'      => ['brunch_menu_heading', 'brunch_menu_lede'],
    'guest'     => ['brunch_guest_eyebrow', 'brunch_guest_heading', 'brunch_guest_p1', 'brunch_guest_p2', 'brunch_guest_btn_label', 'brunch_guest_btn_url', 'brunch_guest_image'],
];
$catBlockType = 'brunch_menu_cat';
$visibilitySections = [
    'brunch_hero'    => 'Hero',
    'brunch_intro'   => 'Intro',
    'brunch_gallery' => 'Gallery',
    'brunch_menu'    => 'Menu',
    'brunch_guest'   => 'Guest Artists',
    'brunch_guest_cards' => 'Guest Artist Cards',
];
// Reorderable content sections (admin > Section Order, admins only) - Hero
// and Intro always stay fixed at the top, so they're left out of this list.
$sectionOrderKeys = ['brunch_gallery', 'brunch_menu', 'brunch_guest', 'brunch_guest_cards'];

// ---- Export one category's menu items as a CSV (admin > Bottomless Brunch > Menu) ----
if (($_GET['export_menu_csv'] ?? '') === '1' && isset($_GET['cat'])) {
    $exportCatId = (int) $_GET['cat'];
    $exportCatStmt = db()->prepare('SELECT * FROM blocks WHERE id=? AND block_type=?');
    $exportCatStmt->execute([$exportCatId, $catBlockType]);
    $exportCat = $exportCatStmt->fetch();
    if ($exportCat) {
        $exportItemsStmt = db()->prepare('SELECT * FROM blocks WHERE block_type=? ORDER BY sort ASC, id ASC');
        $exportItemsStmt->execute(['brunch_menu_item_' . $exportCatId]);
        $exportTypeLabels = ['' => 'Menu Item', 'heading' => 'Section Header', 'title' => 'Page Title', 'line' => 'Plain Line', 'note' => 'Footnote'];
        $exportSlug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($exportCat['title'])), '-') ?: 'menu';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $exportSlug . '-menu.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Type', 'Title', 'Price', 'Description', 'Order']);
        foreach ($exportItemsStmt->fetchAll() as $exportItem) {
            fputcsv($out, [
                $exportTypeLabels[$exportItem['link_url']] ?? 'Menu Item',
                $exportItem['title'],
                $exportItem['subtitle'],
                $exportItem['body'],
                (int) $exportItem['sort'],
            ]);
        }
        fclose($out);
        exit;
    }
}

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
                header('Location: brunch.php?tab=visibility&saved=1'); exit;
            }

            // ---- Section order (admins only) ----
            if ($action === 'save_section_order') {
                if (!admin_can('admin')) {
                    $error = 'Only full Admins can reorder sections.';
                } else {
                    $order = array_values(array_intersect(array_filter(array_map('trim', explode(',', $_POST['order'] ?? ''))), $sectionOrderKeys));
                    save_setting('brunch_section_order', implode(',', $order));
                    header('Location: brunch.php?tab=order&saved=1'); exit;
                }
            }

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
                        } else {
                            if (array_key_exists($key, $_POST)) {
                                save_setting($key, $_POST[$key]);
                            }
                        }
                    }
                }
                header('Location: brunch.php?tab=' . urlencode($group) . '&saved=1'); exit;
            }

            // ---- Menu categories ----
            if ($action === 'save_categories') {
                foreach (($_POST['cat_title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $catPdf = handle_document_upload('cat_pdf_' . $id);
                    if ($catPdf !== null) {
                        db()->prepare('UPDATE blocks SET link_url=? WHERE id=? AND block_type=?')->execute([$catPdf, $id, $catBlockType]);
                    } elseif (isset($_POST['cat_pdf_remove'][$id])) {
                        db()->prepare('UPDATE blocks SET link_url=? WHERE id=? AND block_type=?')->execute(['', $id, $catBlockType]);
                    }
                    $q = db()->prepare('UPDATE blocks SET title=?, sort=? WHERE id=? AND block_type=?');
                    $q->execute([trim($title), (int) ($_POST['cat_sort'][$id] ?? 0), $id, $catBlockType]);
                }
                header('Location: brunch.php?tab=menu&saved=1'); exit;
            }
            if ($action === 'add_category') {
                $label = trim($_POST['new_cat_title'] ?? '');
                if ($label === '') {
                    $error = 'Enter a category name.';
                } else {
                    $q = db()->prepare('INSERT INTO blocks (block_type,title,sort,active) VALUES (?,?,?,1)');
                    $q->execute([$catBlockType, $label, (int) ($_POST['new_cat_sort'] ?? 99)]);
                    $newId = (int) db()->lastInsertId();
                    header('Location: brunch.php?tab=menu&cat=' . $newId . '&saved=1'); exit;
                }
            }
            if ($action === 'delete_category') {
                $catId = (int) ($_POST['cat_id'] ?? 0);
                db()->prepare('DELETE FROM blocks WHERE id=? AND block_type=?')->execute([$catId, $catBlockType]);
                db()->prepare('DELETE FROM blocks WHERE block_type=?')->execute(['brunch_menu_item_' . $catId]);
                header('Location: brunch.php?tab=menu&saved=1'); exit;
            }

            // ---- Menu items (per category) ----
            if ($action === 'save_menu_items') {
                $catId = (int) ($_POST['cat'] ?? 0);
                $blockType = 'brunch_menu_item_' . $catId;

                // The "Delete Selected" button submits this same form - handle
                // that first instead of saving/overwriting the checked rows.
                if (isset($_POST['bulk_delete'])) {
                    $ids = array_map('intval', $_POST['del'] ?? []);
                    if ($ids) {
                        $placeholders = implode(',', array_fill(0, count($ids), '?'));
                        $q = db()->prepare("DELETE FROM blocks WHERE block_type=? AND id IN ($placeholders)");
                        $q->execute(array_merge([$blockType], $ids));
                    }
                    header('Location: brunch.php?tab=menu&cat=' . $catId . '&saved=1'); exit;
                }

                $allowedTypes = ['', 'title', 'heading', 'line', 'note'];
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $type = $_POST['type'][$id] ?? '';
                    if (!in_array($type, $allowedTypes, true)) { $type = ''; }
                    $q = db()->prepare('UPDATE blocks SET title=?, subtitle=?, body=?, link_url=?, sort=? WHERE id=? AND block_type=?');
                    $q->execute([trim($title), trim($_POST['price'][$id] ?? ''), trim($_POST['desc'][$id] ?? ''), $type, (int) ($_POST['sort'][$id] ?? 0), $id, $blockType]);
                }
                header('Location: brunch.php?tab=menu&cat=' . $catId . '&saved=1'); exit;
            }
            if ($action === 'add_menu_item') {
                $catId = (int) ($_POST['cat'] ?? 0);
                $allowedTypes = ['', 'title', 'heading', 'line', 'note'];
                $newType = $_POST['new_type'] ?? '';
                if (!in_array($newType, $allowedTypes, true)) { $newType = ''; }
                $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,link_url,sort,active) VALUES (?,?,?,?,?,?,1)');
                $q->execute(['brunch_menu_item_' . $catId, trim($_POST['new_title'] ?? 'New Item'), trim($_POST['new_price'] ?? ''), trim($_POST['new_desc'] ?? ''), $newType, (int) ($_POST['new_sort'] ?? 99)]);
                header('Location: brunch.php?tab=menu&cat=' . $catId . '&saved=1'); exit;
            }
            if ($action === 'delete_menu_item') {
                $catId = (int) ($_POST['cat'] ?? 0);
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type=?');
                $q->execute([(int) ($_POST['id'] ?? 0), 'brunch_menu_item_' . $catId]);
                header('Location: brunch.php?tab=menu&cat=' . $catId . '&saved=1'); exit;
            }
            if ($action === 'delete_all_menu_items') {
                $catId = (int) ($_POST['cat'] ?? 0);
                db()->prepare('DELETE FROM blocks WHERE block_type=?')->execute(['brunch_menu_item_' . $catId]);
                header('Location: brunch.php?tab=menu&cat=' . $catId . '&saved=1'); exit;
            }

            // ---- Import one category's menu items from a CSV ----
            // Fully replaces every row currently in this category with the
            // rows from the file - no Category column needed, since the
            // category is whichever one this upload form was submitted from.
            if ($action === 'import_category_csv') {
                $catId = (int) ($_POST['cat'] ?? 0);
                if (empty($_FILES['menu_csv']['tmp_name']) || $_FILES['menu_csv']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Choose a CSV file to upload first.';
                } else {
                    $handle = fopen($_FILES['menu_csv']['tmp_name'], 'r');
                    if ($handle === false) {
                        $error = 'Could not read that file.';
                    } else {
                        // Skip a UTF-8 BOM if Excel added one when saving as CSV.
                        if (fread($handle, 3) !== "\xEF\xBB\xBF") { rewind($handle); }

                        $header = fgetcsv($handle);
                        if ($header === false) {
                            $error = 'That file looks empty.';
                            fclose($handle);
                        } else {
                            // A few friendlier header spellings are accepted for the
                            // "Title" column, to match the example spreadsheets.
                            $headerAliases = ['item / heading' => 'title', 'item/heading' => 'title', 'item' => 'title', 'name' => 'title', 'desc' => 'description'];
                            $header = array_map(function ($h) use ($headerAliases) {
                                $h = strtolower(trim((string) $h));
                                return $headerAliases[$h] ?? $h;
                            }, $header);
                            $col = array_flip($header);
                            $need = ['type', 'title', 'price', 'description', 'order'];
                            $missing = array_values(array_diff($need, array_keys($col)));
                            if ($missing) {
                                $error = 'That CSV is missing column(s): ' . implode(', ', $missing) . '. The header row must read: Type, Title (or "Item / Heading"), Price, Description, Order.';
                                fclose($handle);
                            } else {
                                $items = [];
                                while (($row = fgetcsv($handle)) !== false) {
                                    if (!array_filter($row, fn($v) => trim((string) $v) !== '')) continue;
                                    $type = brunch_menu_type_from_label((string) ($row[$col['type']] ?? ''));
                                    $items[] = [
                                        'type'  => $type,
                                        'title' => trim($row[$col['title']] ?? ''),
                                        'price' => ltrim(trim((string) ($row[$col['price']] ?? '')), '$'),
                                        'desc'  => trim($row[$col['description']] ?? ''),
                                        'sort'  => (int) ($row[$col['order']] ?? 0),
                                    ];
                                }
                                fclose($handle);

                                if (!$items) {
                                    $error = 'No usable rows found in that file.';
                                } else {
                                    $blockType = 'brunch_menu_item_' . $catId;
                                    db()->prepare('DELETE FROM blocks WHERE block_type=?')->execute([$blockType]);
                                    $ins = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,link_url,sort,active) VALUES (?,?,?,?,?,?,1)');
                                    foreach ($items as $i => $item) {
                                        $sort = $item['sort'] ?: (($i + 1) * 10);
                                        $ins->execute([$blockType, $item['title'], $item['price'], $item['desc'], $item['type'], $sort]);
                                    }
                                    header('Location: brunch.php?tab=menu&cat=' . $catId . '&imported=' . count($items)); exit;
                                }
                            }
                        }
                    }
                }
            }

            // ---- Gallery ----
            if ($action === 'save_gallery') {
                foreach (($_POST['g_sort'] ?? []) as $id => $sort) {
                    $id  = (int) $id;
                    $img = handle_upload('file_' . $id);
                    if ($img !== null) {
                        $q = db()->prepare('UPDATE blocks SET sort=?, image=? WHERE id=? AND block_type="brunch_gallery"');
                        $q->execute([(int) $sort, $img, $id]);
                    } else {
                        $q = db()->prepare('UPDATE blocks SET sort=? WHERE id=? AND block_type="brunch_gallery"');
                        $q->execute([(int) $sort, $id]);
                    }
                }
                header('Location: brunch.php?tab=gallery&saved=1'); exit;
            }
            if ($action === 'add_gallery') {
                $img = handle_upload('new_file');
                if ($img === null) {
                    $error = 'Choose an image to add to the gallery.';
                } else {
                    $q = db()->prepare('INSERT INTO blocks (block_type,title,image,sort,active) VALUES ("brunch_gallery","",?,?,1)');
                    $q->execute([$img, (int) ($_POST['new_sort'] ?? 99)]);
                    header('Location: brunch.php?tab=gallery&saved=1'); exit;
                }
            }
            if ($action === 'delete_gallery') {
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type="brunch_gallery"');
                $q->execute([(int) ($_POST['id'] ?? 0)]);
                header('Location: brunch.php?tab=gallery&saved=1'); exit;
            }

            // ---- Guest Artist Cards ----
            if ($action === 'save_guest_cards') {
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id  = (int) $id;
                    $img = handle_upload('file_' . $id);
                    $fields = ['title=?', 'subtitle=?', 'body=?', 'link_url=?', 'sort=?'];
                    $params = [trim($title), trim($_POST['day'][$id] ?? ''), trim($_POST['time'][$id] ?? ''), trim($_POST['artist'][$id] ?? ''), (int) ($_POST['sort'][$id] ?? 0)];
                    if ($img !== null) {
                        $fields[] = 'image=?';
                        $params[] = $img;
                    }
                    $params[] = $id;
                    $q = db()->prepare('UPDATE blocks SET ' . implode(',', $fields) . ' WHERE id=? AND block_type="brunch_guest_card"');
                    $q->execute($params);
                }
                header('Location: brunch.php?tab=guestcards&saved=1'); exit;
            }
            if ($action === 'add_guest_card') {
                $img = handle_upload('new_file');
                $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,link_url,image,sort,active) VALUES ("brunch_guest_card",?,?,?,?,?,?,1)');
                $q->execute([trim($_POST['new_title'] ?? 'New Session'), trim($_POST['new_day'] ?? ''), trim($_POST['new_time'] ?? ''), trim($_POST['new_artist'] ?? ''), $img ?? '', (int) ($_POST['new_sort'] ?? 99)]);
                header('Location: brunch.php?tab=guestcards&saved=1'); exit;
            }
            if ($action === 'delete_guest_card') {
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type="brunch_guest_card"');
                $q->execute([(int) ($_POST['id'] ?? 0)]);
                header('Location: brunch.php?tab=guestcards&saved=1'); exit;
            }
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

$allRows = db()->query("SELECT * FROM settings WHERE section='brunch_page'")->fetchAll();
$bySkey = [];
foreach ($allRows as $r) {
    $bySkey[$r['skey']] = $r;
}
$menuCats = db()->query("SELECT * FROM blocks WHERE block_type='brunch_menu_cat' ORDER BY sort ASC, id ASC")->fetchAll();
$menuItemsByCat = [];
foreach ($menuCats as $cat) {
    $catId = (int) $cat['id'];
    $menuItemsByCat[$catId] = db()->query("SELECT * FROM blocks WHERE block_type='brunch_menu_item_$catId' ORDER BY sort ASC, id ASC")->fetchAll();
}
$gallery = db()->query("SELECT * FROM blocks WHERE block_type='brunch_gallery' ORDER BY sort ASC, id ASC")->fetchAll();
$guestCards = db()->query("SELECT * FROM blocks WHERE block_type='brunch_guest_card' ORDER BY sort ASC, id ASC")->fetchAll();

$tabs = [
    'herovideo' => 'Hero Video',
    'intro'     => 'Intro',
    'gallery'   => 'Gallery',
    'menu'      => 'Menu',
    'guest'     => 'Guest Artists',
    'guestcards' => 'Guest Artist Cards',
    'visibility' => 'Section Visibility',
];
if (admin_can('admin')) {
    $tabs['order'] = 'Section Order';
}
$activeTab = $_GET['tab'] ?? 'herovideo';
if (!isset($tabs[$activeTab])) {
    $activeTab = 'herovideo';
}
$activeCat = isset($_GET['cat']) ? (int) $_GET['cat'] : ($menuCats[0]['id'] ?? 0);
$currentSectionOrder = section_order('brunch', $sectionOrderKeys);

function render_brunch_field(array $f): void
{
    $key = $f['skey']; $val = $f['svalue']; $type = $f['field_type'];
    ?>
    <div class="field-row">
      <label>
        <?= e($f['label'] ?: $key) ?>
        <?php if ($type === 'textarea'): ?>
          <textarea name="<?= e($key) ?>"><?= e($val) ?></textarea>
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
              <input type="checkbox" name="remove_<?= e($key) ?>" value="1"> Remove this video (revert to the static hero image)
            </span>
          <?php endif; ?>
          <input type="file" name="file_<?= e($key) ?>" accept="video/mp4,video/webm,video/quicktime">
          <span class="help"><strong>MP4 (H.264) recommended</strong> - WEBM will not play in Safari. Ideally 1280×720 (720p), short and compressed (max 60&nbsp;MB) so it loads quickly. Leave empty to keep the current video.</span>
        <?php else: ?>
          <input type="text" name="<?= e($key) ?>" value="<?= e($val) ?>">
        <?php endif; ?>
      </label>
    </div>
    <?php
}

$csrf = csrf_token();
$page_title = 'Bottomless Brunch';
include __DIR__ . '/layout.php';
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($_GET['imported'])): ?><div class="alert ok">Imported <?= (int) $_GET['imported'] ?> menu row(s) from the CSV.</div><?php endif; ?>

<div class="tab-nav">
  <?php foreach ($tabs as $key => $label): ?>
    <button type="button" class="tab-btn<?= $activeTab === $key ? ' active' : '' ?>" data-tab="<?= e($key) ?>"><?= e($label) ?></button>
  <?php endforeach; ?>
</div>

<?php foreach ($fieldGroups as $group => $keys): if ($group === 'menu') continue; ?>
  <div class="tab-panel settings-group<?= $activeTab === $group ? ' active' : '' ?>" data-tab="<?= e($group) ?>">
    <h3><?= e($tabs[$group]) ?></h3>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="save_section">
      <input type="hidden" name="group" value="<?= e($group) ?>">
      <?php foreach ($keys as $key): if (!isset($bySkey[$key])) continue; render_brunch_field($bySkey[$key]); endforeach; ?>
      <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
    </form>
  </div>
<?php endforeach; ?>

<!-- Gallery tab -->
<div class="tab-panel settings-group<?= $activeTab === 'gallery' ? ' active' : '' ?>" data-tab="gallery">
  <h3>Gallery</h3>
  <p class="group-help">The photo grid near the top of the Brunch page.</p>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_gallery">
    <table>
      <tr><th style="width:110px;">Image</th><th style="width:70px;">Order</th><th style="width:220px;">Replace image</th><th style="width:80px;"></th></tr>
      <?php foreach ($gallery as $g): ?>
        <tr>
          <td><?php if ($g['image']): ?><img src="<?= e(asset($g['image'])) ?>" alt=""><?php endif; ?></td>
          <td><input type="text" name="g_sort[<?= $g['id'] ?>]" value="<?= (int)$g['sort'] ?>" style="width:56px;"></td>
          <td><input type="file" name="file_<?= $g['id'] ?>" accept="image/*" data-crop-ratio="3:2"></td>
          <td><button form="delgal<?= $g['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this photo?')">Delete</button></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <div class="form-actions"><button class="btn">Save Changes</button></div>
  </form>
  <?php foreach ($gallery as $g): ?>
    <form id="delgal<?= $g['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_gallery"><input type="hidden" name="id" value="<?= $g['id'] ?>">
    </form>
  <?php endforeach; ?>
  <h3 style="margin-top:30px;">Add a Photo</h3>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_gallery">
    <div class="row-actions">
      <input type="file" name="new_file" accept="image/*" data-crop-ratio="3:2">
      <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
      <button class="btn btn-sm">Add</button>
    </div>
  </form>
</div>

<!-- Menu tab: settings + per-category item CRUD -->
<div class="tab-panel settings-group<?= $activeTab === 'menu' ? ' active' : '' ?>" data-tab="menu">
  <h3>Menu</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_section">
    <input type="hidden" name="group" value="menu">
    <?php foreach ($fieldGroups['menu'] as $key): if (!isset($bySkey[$key])) continue; render_brunch_field($bySkey[$key]); endforeach; ?>
    <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
  </form>

  <h3 style="margin-top:30px;">Menu Categories</h3>
  <p class="group-help">These become the tabs shown in the "Discover Our Menus" section. This is a separate menu from the Restaurant page's menu - editing one does not affect the other. Deleting a category also deletes its menu items. An optional PDF adds a "Download Menu" button under that tab's content.</p>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_categories">
    <table>
      <tr><th>Tab Name</th><th style="width:150px;">Download Menu PDF</th><th style="width:70px;">Order</th><th style="width:90px;"></th></tr>
      <?php foreach ($menuCats as $cat): ?>
        <tr>
          <td><input type="text" name="cat_title[<?= $cat['id'] ?>]" value="<?= e($cat['title']) ?>"></td>
          <td>
            <?php if ($cat['link_url']): ?>
              <div style="margin-bottom:6px;"><a href="<?= e(asset($cat['link_url'])) ?>" target="_blank" rel="noopener">Current PDF</a></div>
              <label style="font-size:11px;display:block;margin-bottom:4px;"><input type="checkbox" name="cat_pdf_remove[<?= $cat['id'] ?>]" value="1"> Remove</label>
            <?php endif; ?>
            <input type="file" name="cat_pdf_<?= $cat['id'] ?>" accept="application/pdf" style="width:140px;">
          </td>
          <td><input type="text" name="cat_sort[<?= $cat['id'] ?>]" value="<?= (int)$cat['sort'] ?>"></td>
          <td><button form="delcat<?= $cat['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category and ALL its menu items? This cannot be undone.')">Delete</button></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <div class="form-actions"><button class="btn">Save Categories</button></div>
  </form>
  <?php foreach ($menuCats as $cat): ?>
    <form id="delcat<?= $cat['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="delete_category">
      <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
    </form>
  <?php endforeach; ?>

  <h4 style="margin-top:20px;font-size:14px;">Add a Category</h4>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_category">
    <div class="row-actions">
      <input type="text" name="new_cat_title" placeholder="e.g. Kids Menu" style="max-width:220px;">
      <input type="text" name="new_cat_sort" placeholder="Order" value="99" style="width:70px;">
      <button class="btn btn-sm">+ Add Category</button>
    </div>
  </form>

  <hr style="margin:34px 0;border:0;border-top:1px solid #e0d3c4;">
  <h3>Menu Items</h3>
  <?php if (!$menuCats): ?>
    <p class="group-help">Add a category above first - its items will appear here once it exists.</p>
  <?php else: ?>
    <p class="group-help"><strong>This is where you edit the actual dishes and prices</strong> - click a category name below to open and edit everything inside it.</p>
    <div class="tab-nav" style="margin-bottom:18px;">
      <?php foreach ($menuCats as $cat): ?>
        <button type="button" class="tab-btn menu-cat-btn<?= $activeCat === (int)$cat['id'] ? ' active' : '' ?>" data-menu-cat="<?= $cat['id'] ?>"><?= e($cat['title']) ?></button>
      <?php endforeach; ?>
    </div>

    <?php
    $menuTypeLabels = [
        ''        => 'Menu item (name + price + description)',
        'title'   => 'Page title (big heading) - description box becomes its subtitle',
        'heading' => 'Section heading (e.g. "MAINS", "SIDES")',
        'line'    => 'Plain line of text - put it in the Description box (or the Item/Heading box to show it bold, or both for a bold lead-in)',
        'note'    => 'Small footnote at the end - put the text in the Description box',
    ];
    ?>
    <p class="group-help">Most rows are a normal <strong>Menu item</strong> (name, price, description). To build a page with multiple sections, change a row's <strong>Type</strong>: use <strong>Page title</strong> for a big heading, <strong>Section heading</strong> for an uppercase label, <strong>Plain line</strong> for a line with no price, and <strong>Note</strong> for a footnote. Drag the <strong>⠿</strong> handle to reorder rows - this updates the Order numbers automatically, so remember to click Save afterwards.</p>

    <?php foreach ($menuCats as $cat): $catId = (int) $cat['id']; ?>
      <div class="menu-cat-panel<?= $activeCat === $catId ? ' active' : '' ?>" data-menu-cat-panel="<?= $catId ?>" style="<?= $activeCat === $catId ? '' : 'display:none;' ?>">
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="save_menu_items">
          <input type="hidden" name="cat" value="<?= $catId ?>">
          <table class="menu-items-table">
            <tr>
              <th style="width:26px;"><input type="checkbox" class="menu-select-all" data-menu-cat-select-all="<?= $catId ?>" title="Select all"></th>
              <th style="width:30px;"></th><th style="width:150px;">Type</th><th>Item / Heading</th><th style="width:100px;">Price</th><th>Description</th><th style="width:70px;">Order</th><th style="width:150px;"></th>
            </tr>
            <?php foreach ($menuItemsByCat[$catId] as $item): ?>
              <tr>
                <td><input type="checkbox" name="del[]" value="<?= $item['id'] ?>" class="menu-row-check" data-menu-cat-check="<?= $catId ?>"></td>
                <td class="drag-handle" title="Drag to reorder">⠿</td>
                <td>
                  <select name="type[<?= $item['id'] ?>]">
                    <?php foreach ($menuTypeLabels as $tVal => $tLabel): ?>
                      <option value="<?= e($tVal) ?>"<?= $item['link_url'] === $tVal ? ' selected' : '' ?>><?= e($tLabel) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><input type="text" name="title[<?= $item['id'] ?>]" value="<?= e($item['title']) ?>"></td>
                <td><input type="text" name="price[<?= $item['id'] ?>]" value="<?= e($item['subtitle']) ?>"></td>
                <td><textarea name="desc[<?= $item['id'] ?>]" rows="2" style="min-height:0;"><?= e($item['body']) ?></textarea></td>
                <td><input type="text" class="sort-input" name="sort[<?= $item['id'] ?>]" value="<?= (int)$item['sort'] ?>"></td>
                <td><div class="row-actions"><button type="submit" class="btn btn-sm">Save</button><button form="delmenu<?= $item['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this item?')">Delete</button></div></td>
              </tr>
            <?php endforeach; ?>
          </table>
          <div class="form-actions">
            <button class="btn">Save <?= e($cat['title']) ?> Items</button>
            <?php if ($menuItemsByCat[$catId]): ?>
              <button type="submit" name="bulk_delete" value="1" class="btn btn-sm btn-danger menu-bulk-delete" data-menu-cat-check="<?= $catId ?>">Delete Selected</button>
            <?php endif; ?>
          </div>
        </form>
        <?php if ($menuItemsByCat[$catId]): ?>
          <form id="delallmenu<?= $catId ?>" method="post" class="inline-form">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete_all_menu_items">
            <input type="hidden" name="cat" value="<?= $catId ?>">
          </form>
          <button form="delallmenu<?= $catId ?>" class="btn btn-sm btn-danger" style="margin-top:8px;" onclick="return confirm('Delete ALL menu items in &quot;<?= e(addslashes($cat['title'])) ?>&quot;? This cannot be undone.')">Delete All Items in <?= e($cat['title']) ?></button>
        <?php endif; ?>
        <?php foreach ($menuItemsByCat[$catId] as $item): ?>
          <form id="delmenu<?= $item['id'] ?>" method="post" class="inline-form">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete_menu_item">
            <input type="hidden" name="cat" value="<?= $catId ?>">
            <input type="hidden" name="id" value="<?= $item['id'] ?>">
          </form>
        <?php endforeach; ?>

        <div class="panel-callout" style="margin-top:24px;background:#faf6f0;border:1px solid #e0d3c4;border-radius:10px;padding:16px 18px;">
          <h3 style="margin-top:0;font-size:14px;">Import / Export CSV for <?= e($cat['title']) ?></h3>
          <p class="group-help">
            <a class="btn btn-sm btn-ghost" href="brunch.php?export_menu_csv=1&amp;cat=<?= $catId ?>">Export <?= e($cat['title']) ?> as CSV</a>
            - downloads every row above exactly as it is now, ready to edit and re-upload below (or just as a backup).
          </p>
          <p class="group-help">Upload a CSV just for this one category - it <strong>replaces every row above</strong> with the rows in the file. Header row must read exactly: <strong>Type, Title, Price, Description, Order</strong> (no Category column needed - every row goes into <?= e($cat['title']) ?>). Upload a separate file per category, one at a time. The Type column accepts: <strong>Menu Item</strong> (or leave blank), <strong>Section Header</strong>, <strong>Page Title</strong>, <strong>Plain Line</strong>, or <strong>Footnote</strong>.</p>
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="import_category_csv">
            <input type="hidden" name="cat" value="<?= $catId ?>">
            <div class="row-actions">
              <input type="file" name="menu_csv" accept=".csv,text/csv">
              <button class="btn btn-sm" onclick="return confirm('This will REPLACE all menu items in &quot;<?= e(addslashes($cat['title'])) ?>&quot; with the rows in this file. Continue?')">Import CSV</button>
            </div>
          </form>
        </div>

        <h3 style="margin-top:24px;font-size:14px;">Add a Row to <?= e($cat['title']) ?></h3>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="add_menu_item">
          <input type="hidden" name="cat" value="<?= $catId ?>">
          <div class="row-actions">
            <select name="new_type">
              <?php foreach ($menuTypeLabels as $tVal => $tLabel): ?>
                <option value="<?= e($tVal) ?>"><?= e($tLabel) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="new_title" placeholder="Item / heading name" style="max-width:200px;">
            <input type="text" name="new_price" placeholder="Price" style="width:80px;">
            <input type="text" name="new_desc" placeholder="Description" style="max-width:260px;">
            <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
            <button class="btn btn-sm">+ Add Row</button>
          </div>
        </form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Guest Artist Cards tab -->
<div class="tab-panel settings-group<?= $activeTab === 'guestcards' ? ' active' : '' ?>" data-tab="guestcards">
  <h3>Guest Artist Cards</h3>
  <p class="group-help">The session cards shown below the Guest Artists section (day, session title, time, artist photo + name). Its own separate list - not connected to the same cards on other pages. Leave the photo empty to show an "Artist Photo" placeholder.</p>

  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_guest_cards">
    <div class="dj-admin-list">
      <?php foreach ($guestCards as $card): ?>
        <div class="dj-admin-card">
          <div class="dj-admin-media">
            <div class="thumb-preview<?= $card['image'] ? '' : ' empty' ?>">
              <?php if ($card['image']): ?><img src="<?= e(asset($card['image'])) ?>" alt=""><?php else: ?>No photo yet<?php endif; ?>
            </div>
            <input type="file" name="file_<?= $card['id'] ?>" accept="image/*" data-crop-ratio="4:3">
            <span class="help">Replace photo</span>
          </div>
          <div class="dj-admin-fields">
            <div class="field-grid">
              <label>Day (e.g. SATURDAY)
                <input type="text" name="day[<?= $card['id'] ?>]" value="<?= e($card['subtitle']) ?>">
              </label>
              <label>Session Title (e.g. DJ Sessions)
                <input type="text" name="title[<?= $card['id'] ?>]" value="<?= e($card['title']) ?>">
              </label>
            </div>
            <div class="field-grid">
              <label>Time (e.g. 12:00 - 3:00 PM)
                <input type="text" name="time[<?= $card['id'] ?>]" value="<?= e($card['body']) ?>">
              </label>
              <label>Artist Name
                <input type="text" name="artist[<?= $card['id'] ?>]" value="<?= e($card['link_url']) ?>">
              </label>
            </div>
            <div class="field-row">
              <label>Order
                <input type="text" name="sort[<?= $card['id'] ?>]" value="<?= (int)$card['sort'] ?>" style="max-width:100px;">
              </label>
            </div>
          </div>
          <div class="dj-admin-actions">
            <button form="delguestcard<?= $card['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this card?')">Delete</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="form-actions"><button class="btn">Save Changes</button></div>
  </form>
  <?php foreach ($guestCards as $card): ?>
    <form id="delguestcard<?= $card['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_guest_card"><input type="hidden" name="id" value="<?= $card['id'] ?>">
    </form>
  <?php endforeach; ?>

  <h3 style="margin-top:30px;">Add a Card</h3>
  <form method="post" enctype="multipart/form-data" class="dj-admin-card dj-admin-add">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_guest_card">
    <div class="dj-admin-media">
      <div class="thumb-preview empty">No photo yet</div>
      <input type="file" name="new_file" accept="image/*" data-crop-ratio="4:3">
      <span class="help">Upload photo</span>
    </div>
    <div class="dj-admin-fields">
      <div class="field-grid">
        <label>Day (e.g. SATURDAY)
          <input type="text" name="new_day" placeholder="e.g. SATURDAY">
        </label>
        <label>Session Title (e.g. DJ Sessions)
          <input type="text" name="new_title" placeholder="e.g. DJ Sessions">
        </label>
      </div>
      <div class="field-grid">
        <label>Time (e.g. 12:00 - 3:00 PM)
          <input type="text" name="new_time" placeholder="e.g. 12:00 - 3:00 PM">
        </label>
        <label>Artist Name
          <input type="text" name="new_artist" placeholder="Artist Name">
        </label>
      </div>
      <div class="field-row">
        <label>Order
          <input type="text" name="new_sort" value="99" style="max-width:100px;">
        </label>
      </div>
    </div>
    <div class="dj-admin-actions">
      <button class="btn btn-sm">Add Card</button>
    </div>
  </form>
</div>

<!-- Section Visibility tab -->
<div class="tab-panel settings-group<?= $activeTab === 'visibility' ? ' active' : '' ?>" data-tab="visibility">
  <h3>Section Visibility</h3>
  <p class="group-help">Untick a section to hide it from the live Brunch page without deleting its content - tick it again any time to bring it back.</p>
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
<!-- Section Order tab (admins only) -->
<div class="tab-panel settings-group<?= $activeTab === 'order' ? ' active' : '' ?>" data-tab="order">
  <h3>Section Order</h3>
  <p class="group-help">Drag sections up or down to change where they appear on the live page, below the Hero and Intro (which always stay at the top). Changes apply as soon as you save.</p>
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
      window.history.replaceState(null, '', '?tab=menu&cat=' + btn.dataset.menuCat);
    }
  });
});

// Drag-and-drop reordering of menu item rows (updates the Order boxes - click Save to keep it)
document.querySelectorAll('.menu-items-table').forEach(function (table) {
  var draggedRow = null;
  var rows = Array.prototype.slice.call(table.rows);

  function renumber() {
    rows.forEach(function (row, i) {
      if (i === 0) return; // header row
      var input = row.querySelector('.sort-input');
      if (input) input.value = i * 10;
    });
  }

  rows.forEach(function (row) {
    var handle = row.querySelector('.drag-handle');
    if (!handle) return; // header row has no handle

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

// Highlight rows by Type (section headings, page titles, etc.) so they're easy to spot among normal items
document.querySelectorAll('.menu-items-table').forEach(function (table) {
  function applyRowType(select) {
    var row = select.closest('tr');
    row.classList.remove('row-type-heading', 'row-type-title', 'row-type-line', 'row-type-note');
    if (select.value) row.classList.add('row-type-' + select.value);
  }
  table.querySelectorAll('select[name^="type["]').forEach(function (select) {
    applyRowType(select);
    select.addEventListener('change', function () { applyRowType(select); });
  });
});

// "Select all" checkbox per category, for the "Delete Selected" button
document.querySelectorAll('.menu-select-all').forEach(function (selectAll) {
  var catId = selectAll.dataset.menuCatSelectAll;
  var boxes = document.querySelectorAll('.menu-row-check[data-menu-cat-check="' + catId + '"]');
  selectAll.addEventListener('change', function () {
    boxes.forEach(function (box) { box.checked = selectAll.checked; });
  });
  boxes.forEach(function (box) {
    box.addEventListener('change', function () {
      selectAll.checked = Array.prototype.every.call(boxes, function (b) { return b.checked; });
    });
  });
});

document.querySelectorAll('.menu-bulk-delete').forEach(function (btn) {
  btn.addEventListener('click', function (e) {
    var catId = btn.dataset.menuCatCheck;
    var checked = document.querySelectorAll('.menu-row-check[data-menu-cat-check="' + catId + '"]:checked');
    if (!checked.length) {
      e.preventDefault();
      alert('Select at least one row first.');
      return;
    }
    if (!confirm('Delete the ' + checked.length + ' selected row(s)? This cannot be undone.')) {
      e.preventDefault();
    }
  });
});
</script>

<?php include __DIR__ . '/layout_end.php'; ?>
