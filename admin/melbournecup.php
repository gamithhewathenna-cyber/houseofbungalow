<?php
require_once __DIR__ . '/auth.php';
require_role('content');
require_once __DIR__ . '/helpers.php';

$fieldGroups = [
    'herovideo' => ['mcup_hero_video'],
    'intro'     => ['mcup_heading', 'mcup_subheading', 'mcup_lede', 'mcup_p1', 'mcup_p2', 'mcup_p3', 'mcup_date', 'mcup_btn1_label', 'mcup_btn1_url', 'mcup_btn2_label', 'mcup_btn2_url'],
    'rest'      => ['mcup_rest_image', 'mcup_rest_eyebrow', 'mcup_rest_heading', 'mcup_rest_subheading', 'mcup_rest_lede', 'mcup_rest_p1', 'mcup_rest_p2', 'mcup_rest_date', 'mcup_rest_price_eyebrow', 'mcup_rest_price', 'mcup_rest_price_note', 'mcup_rest_expander1_label', 'mcup_rest_expander2_label', 'mcup_rest_btn_label', 'mcup_rest_btn_url'],
    'bev'       => ['mcup_rest_bev_lede', 'mcup_rest_bev_intro', 'mcup_rest_bev_standard_heading', 'mcup_rest_bev_standard_price', 'mcup_rest_bev_standard_items', 'mcup_rest_bev_premium_heading', 'mcup_rest_bev_premium_price', 'mcup_rest_bev_premium_items', 'mcup_rest_bev_note1', 'mcup_rest_bev_note2'],
    'below'     => ['mcup_below_image', 'mcup_below_eyebrow', 'mcup_below_heading', 'mcup_below_subheading', 'mcup_below_lede', 'mcup_below_p1', 'mcup_below_p2', 'mcup_below_date', 'mcup_below_price_eyebrow', 'mcup_below_price', 'mcup_below_expander1_label', 'mcup_below_expander2_label', 'mcup_below_btn_label', 'mcup_below_btn_url'],
    'drinks'    => ['mcup_below_drinks_lede', 'mcup_below_drinks_champagne_items', 'mcup_below_drinks_white_items', 'mcup_below_drinks_rose_items', 'mcup_below_drinks_red_items', 'mcup_below_drinks_beer_items', 'mcup_below_drinks_cocktails_items'],
    'menus'     => ['mcup_menus_heading', 'mcup_menus_rest_label', 'mcup_menus_below_label'],
    'summary'   => ['mcup_summary_heading', 'mcup_summary_subheading', 'mcup_summary_p1', 'mcup_summary_date', 'mcup_summary_rest_detail1', 'mcup_summary_rest_detail2', 'mcup_summary_rest_btn_label', 'mcup_summary_rest_btn_url', 'mcup_summary_below_detail1', 'mcup_summary_below_btn_label', 'mcup_summary_below_btn_url'],
];
$visibilitySections = [
    'mcup_hero'    => 'Hero',
    'mcup_intro'   => 'Top Intro',
    'mcup_rest'    => 'The Restaurant (+ Beverage Packages)',
    'mcup_below'   => 'Below (+ The Drinks)',
    'mcup_summary' => 'Closing Summary',
];
// Reorderable content sections (admin > Section Order, admins only) - Hero
// and Intro always stay fixed at the top. "The Menu" (category browser)
// has no settings of its own worth hiding, so it isn't offered here - it
// simply shows whenever there's at least one menu category.
$sectionOrderKeys = ['mcup_rest', 'mcup_below', 'mcup_summary'];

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
                header('Location: melbournecup.php?tab=visibility&saved=1'); exit;
            }

            // ---- Section order (admins only) ----
            if ($action === 'save_section_order') {
                if (!admin_can('admin')) {
                    $error = 'Only full Admins can reorder sections.';
                } else {
                    $order = array_values(array_intersect(array_filter(array_map('trim', explode(',', $_POST['order'] ?? ''))), $sectionOrderKeys));
                    save_setting('melbournecup_section_order', implode(',', $order));
                    header('Location: melbournecup.php?tab=order&saved=1'); exit;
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
                        } else {
                            if (array_key_exists($key, $_POST)) {
                                save_setting($key, $_POST[$key]);
                            }
                        }
                    }
                }
                header('Location: melbournecup.php?tab=' . urlencode($group) . '&saved=1'); exit;
            }

            // ---- Menu categories + items (Restaurant side and Below side share this logic) ----
            foreach (['rest', 'below'] as $side) {
                $catType = 'mcup_' . $side . '_menu_cat';

                if ($action === 'save_' . $side . '_categories') {
                    foreach (($_POST['cat_title'] ?? []) as $id => $title) {
                        $id = (int) $id;
                        $q = db()->prepare('UPDATE blocks SET title=?, subtitle=?, sort=? WHERE id=? AND block_type=?');
                        $q->execute([trim($title), trim($_POST['cat_subtitle'][$id] ?? ''), (int) ($_POST['cat_sort'][$id] ?? 0), $id, $catType]);
                    }
                    header('Location: melbournecup.php?tab=' . $side . 'menu&saved=1'); exit;
                }
                if ($action === 'add_' . $side . '_category') {
                    $label = trim($_POST['new_cat_title'] ?? '');
                    if ($label === '') {
                        $error = 'Enter a category name.';
                    } else {
                        $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,sort,active) VALUES (?,?,?,?,1)');
                        $q->execute([$catType, $label, trim($_POST['new_cat_subtitle'] ?? ''), (int) ($_POST['new_cat_sort'] ?? 99)]);
                        $newId = (int) db()->lastInsertId();
                        header('Location: melbournecup.php?tab=' . $side . 'menu&cat=' . $newId . '&saved=1'); exit;
                    }
                }
                if ($action === 'delete_' . $side . '_category') {
                    $catId = (int) ($_POST['cat_id'] ?? 0);
                    db()->prepare('DELETE FROM blocks WHERE id=? AND block_type=?')->execute([$catId, $catType]);
                    db()->prepare('DELETE FROM blocks WHERE block_type=?')->execute(['mcup_' . $side . '_menu_item_' . $catId]);
                    header('Location: melbournecup.php?tab=' . $side . 'menu&saved=1'); exit;
                }
                if ($action === 'save_' . $side . '_menu_items') {
                    $catId = (int) ($_POST['cat'] ?? 0);
                    $blockType = 'mcup_' . $side . '_menu_item_' . $catId;
                    foreach (($_POST['title'] ?? []) as $id => $title) {
                        $id = (int) $id;
                        $q = db()->prepare('UPDATE blocks SET title=?, body=?, sort=? WHERE id=? AND block_type=?');
                        $q->execute([trim($title), trim($_POST['desc'][$id] ?? ''), (int) ($_POST['sort'][$id] ?? 0), $id, $blockType]);
                    }
                    header('Location: melbournecup.php?tab=' . $side . 'menu&cat=' . $catId . '&saved=1'); exit;
                }
                if ($action === 'add_' . $side . '_menu_item') {
                    $catId = (int) ($_POST['cat'] ?? 0);
                    $q = db()->prepare('INSERT INTO blocks (block_type,title,body,sort,active) VALUES (?,?,?,?,1)');
                    $q->execute(['mcup_' . $side . '_menu_item_' . $catId, trim($_POST['new_title'] ?? 'New Item'), trim($_POST['new_desc'] ?? ''), (int) ($_POST['new_sort'] ?? 99)]);
                    header('Location: melbournecup.php?tab=' . $side . 'menu&cat=' . $catId . '&saved=1'); exit;
                }
                if ($action === 'delete_' . $side . '_menu_item') {
                    $catId = (int) ($_POST['cat'] ?? 0);
                    db()->prepare('DELETE FROM blocks WHERE id=? AND block_type=?')->execute([(int) ($_POST['id'] ?? 0), 'mcup_' . $side . '_menu_item_' . $catId]);
                    header('Location: melbournecup.php?tab=' . $side . 'menu&cat=' . $catId . '&saved=1'); exit;
                }
            }
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

$allRows = db()->query("SELECT * FROM settings WHERE section='melbournecup_page'")->fetchAll();
$bySkey = [];
foreach ($allRows as $r) {
    $bySkey[$r['skey']] = $r;
}
$restCats = db()->query("SELECT * FROM blocks WHERE block_type='mcup_rest_menu_cat' ORDER BY sort ASC, id ASC")->fetchAll();
$restItemsByCat = [];
foreach ($restCats as $cat) {
    $restItemsByCat[(int) $cat['id']] = db()->query("SELECT * FROM blocks WHERE block_type='mcup_rest_menu_item_{$cat['id']}' ORDER BY sort ASC, id ASC")->fetchAll();
}
$belowCats = db()->query("SELECT * FROM blocks WHERE block_type='mcup_below_menu_cat' ORDER BY sort ASC, id ASC")->fetchAll();
$belowItemsByCat = [];
foreach ($belowCats as $cat) {
    $belowItemsByCat[(int) $cat['id']] = db()->query("SELECT * FROM blocks WHERE block_type='mcup_below_menu_item_{$cat['id']}' ORDER BY sort ASC, id ASC")->fetchAll();
}

$tabs = [
    'herovideo' => 'Hero Video',
    'intro'     => 'Top Intro',
    'rest'      => 'The Restaurant',
    'bev'       => 'Beverage Packages',
    'restmenu'  => 'Restaurant Menu',
    'below'     => 'Below',
    'drinks'    => 'The Drinks',
    'belowmenu' => 'Below Menu',
    'menus'     => 'Menu Switcher Labels',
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
$activeRestCat  = isset($_GET['cat']) ? (int) $_GET['cat'] : ($restCats[0]['id'] ?? 0);
$activeBelowCat = isset($_GET['cat']) ? (int) $_GET['cat'] : ($belowCats[0]['id'] ?? 0);
$currentSectionOrder = section_order('melbournecup', $sectionOrderKeys);

function render_mcup_field(array $f): void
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
              <input type="checkbox" name="remove_<?= e($key) ?>" value="1"> Remove this video (revert to the static hero image)
            </span>
          <?php endif; ?>
          <input type="file" name="file_<?= e($key) ?>" accept="video/mp4,video/webm,video/quicktime">
          <span class="help"><strong>MP4 (H.264) recommended</strong> - WEBM will not play in Safari. Leave empty to keep the current video.</span>
        <?php else: ?>
          <input type="text" name="<?= e($key) ?>" value="<?= e($val) ?>">
        <?php endif; ?>
      </label>
    </div>
    <?php
}

/**
 * Renders one side's "Menu" tab (category CRUD + per-category item CRUD) -
 * used for both the Restaurant side and the Below side, which are
 * completely separate menus under the hood.
 */
function render_mcup_menu_tab(string $side, string $sideLabel, array $cats, array $itemsByCat, int $activeCat, string $csrf): void
{
    ?>
    <h3>Cup Day Menu Categories - <?= e($sideLabel) ?></h3>
    <p class="group-help">These become the sub-tabs under "<?= e($sideLabel) ?>" in "The Menu" section. The optional note (e.g. "Alternate Drop") shows next to the tab name.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="save_<?= e($side) ?>_categories">
      <table>
        <tr><th>Category Name</th><th>Note (optional)</th><th style="width:70px;">Order</th><th style="width:90px;"></th></tr>
        <?php foreach ($cats as $cat): ?>
          <tr>
            <td><input type="text" name="cat_title[<?= $cat['id'] ?>]" value="<?= e($cat['title']) ?>"></td>
            <td><input type="text" name="cat_subtitle[<?= $cat['id'] ?>]" value="<?= e($cat['subtitle']) ?>"></td>
            <td><input type="text" name="cat_sort[<?= $cat['id'] ?>]" value="<?= (int) $cat['sort'] ?>"></td>
            <td><button form="delmcupcat<?= e($side) ?><?= $cat['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category and ALL its items? This cannot be undone.')">Delete</button></td>
          </tr>
        <?php endforeach; ?>
      </table>
      <div class="form-actions"><button class="btn">Save Categories</button></div>
    </form>
    <?php foreach ($cats as $cat): ?>
      <form id="delmcupcat<?= e($side) ?><?= $cat['id'] ?>" method="post" class="inline-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="delete_<?= e($side) ?>_category">
        <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
      </form>
    <?php endforeach; ?>

    <h4 style="margin-top:20px;font-size:14px;">Add a Category</h4>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="add_<?= e($side) ?>_category">
      <div class="row-actions">
        <input type="text" name="new_cat_title" placeholder="e.g. Entrée" style="max-width:200px;">
        <input type="text" name="new_cat_subtitle" placeholder="Note (optional)" style="max-width:160px;">
        <input type="text" name="new_cat_sort" placeholder="Order" value="99" style="width:70px;">
        <button class="btn btn-sm">+ Add Category</button>
      </div>
    </form>

    <hr style="margin:34px 0;border:0;border-top:1px solid #e0d3c4;">
    <h3>Dishes - <?= e($sideLabel) ?></h3>
    <?php if (!$cats): ?>
      <p class="group-help">Add a category above first - its dishes will appear here once it exists.</p>
    <?php else: ?>
      <div class="tab-nav" style="margin-bottom:18px;">
        <?php foreach ($cats as $cat): ?>
          <button type="button" class="tab-btn menu-cat-btn<?= $activeCat === (int) $cat['id'] ? ' active' : '' ?>" data-menu-cat="<?= $cat['id'] ?>"><?= e($cat['title']) ?></button>
        <?php endforeach; ?>
      </div>

      <?php foreach ($cats as $cat): $catId = (int) $cat['id']; ?>
        <div class="menu-cat-panel<?= $activeCat === $catId ? ' active' : '' ?>" data-menu-cat-panel="<?= $catId ?>" style="<?= $activeCat === $catId ? '' : 'display:none;' ?>">
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save_<?= e($side) ?>_menu_items">
            <input type="hidden" name="cat" value="<?= $catId ?>">
            <table class="menu-items-table">
              <tr><th style="width:30px;"></th><th>Dish Name</th><th>Description</th><th style="width:70px;">Order</th><th style="width:150px;"></th></tr>
              <?php foreach ($itemsByCat[$catId] ?? [] as $item): ?>
                <tr>
                  <td class="drag-handle" title="Drag to reorder">⠿</td>
                  <td><input type="text" name="title[<?= $item['id'] ?>]" value="<?= e($item['title']) ?>"></td>
                  <td><input type="text" name="desc[<?= $item['id'] ?>]" value="<?= e($item['body']) ?>"></td>
                  <td><input type="text" class="sort-input" name="sort[<?= $item['id'] ?>]" value="<?= (int) $item['sort'] ?>"></td>
                  <td><div class="row-actions"><button type="submit" class="btn btn-sm">Save</button><button form="delmcupitem<?= e($side) ?><?= $item['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this dish?')">Delete</button></div></td>
                </tr>
              <?php endforeach; ?>
            </table>
            <div class="form-actions"><button class="btn">Save <?= e($cat['title']) ?> Dishes</button></div>
          </form>
          <?php foreach ($itemsByCat[$catId] ?? [] as $item): ?>
            <form id="delmcupitem<?= e($side) ?><?= $item['id'] ?>" method="post" class="inline-form">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="delete_<?= e($side) ?>_menu_item">
              <input type="hidden" name="cat" value="<?= $catId ?>">
              <input type="hidden" name="id" value="<?= $item['id'] ?>">
            </form>
          <?php endforeach; ?>

          <h3 style="margin-top:24px;font-size:14px;">Add a Dish to <?= e($cat['title']) ?></h3>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="add_<?= e($side) ?>_menu_item">
            <input type="hidden" name="cat" value="<?= $catId ?>">
            <div class="row-actions">
              <input type="text" name="new_title" placeholder="Dish name" style="max-width:220px;">
              <input type="text" name="new_desc" placeholder="Description" style="max-width:320px;">
              <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
              <button class="btn btn-sm">+ Add Dish</button>
            </div>
          </form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
    <?php
}

$csrf = csrf_token();
$page_title = 'Melbourne Cup';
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
    <?php if ($group === 'rest' || $group === 'below'): ?>
      <p class="group-help">The two "jump" buttons link straight down to the Beverage Packages / Drinks and "The Menu" sections further down this same page - there's nothing to set for them beyond the label.</p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="save_section">
      <input type="hidden" name="group" value="<?= e($group) ?>">
      <?php foreach ($keys as $key): if (!isset($bySkey[$key])) continue; render_mcup_field($bySkey[$key]); endforeach; ?>
      <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
    </form>
  </div>
<?php endforeach; ?>

<div class="tab-panel settings-group<?= $activeTab === 'restmenu' ? ' active' : '' ?>" data-tab="restmenu">
  <?php render_mcup_menu_tab('rest', 'The Restaurant', $restCats, $restItemsByCat, $activeRestCat, $csrf); ?>
</div>

<div class="tab-panel settings-group<?= $activeTab === 'belowmenu' ? ' active' : '' ?>" data-tab="belowmenu">
  <?php render_mcup_menu_tab('below', 'Below', $belowCats, $belowItemsByCat, $activeBelowCat, $csrf); ?>
</div>

<div class="tab-panel settings-group<?= $activeTab === 'visibility' ? ' active' : '' ?>" data-tab="visibility">
  <h3>Section Visibility</h3>
  <p class="group-help">Untick a section to hide it from the live Melbourne Cup page without deleting its content.</p>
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
  <p class="group-help">Drag sections up or down to change where they appear on the live page, below the Hero and Top Intro (which always stay at the top). "The Menu" (category browser) always shows directly after these, before the Closing Summary.</p>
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
    var panel = document.querySelector('.menu-cat-panel[data-menu-cat-panel="' + btn.dataset.menuCat + '"]');
    var siblingBtns = panel ? panel.closest('.tab-panel').querySelectorAll('.menu-cat-btn') : [];
    var siblingPanels = panel ? panel.closest('.tab-panel').querySelectorAll('.menu-cat-panel') : [];
    siblingBtns.forEach(function (b) { b.classList.remove('active'); });
    siblingPanels.forEach(function (p) { p.style.display = 'none'; });
    btn.classList.add('active');
    if (panel) panel.style.display = 'block';
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '?tab=' + (document.querySelector('.tab-btn.active') ? document.querySelector('.tab-btn.active').dataset.tab : '') + '&cat=' + btn.dataset.menuCat);
    }
  });
});

// Drag-and-drop reordering of menu item rows (updates the Order boxes - click Save to keep it)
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
