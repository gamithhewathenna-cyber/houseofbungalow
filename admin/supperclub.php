<?php
require_once __DIR__ . '/auth.php';
require_role('content');
require_once __DIR__ . '/helpers.php';

$fieldGroups = [
    'intro'   => ['supper_hero_image', 'supper_eyebrow', 'supper_title', 'supper_subheading_l1', 'supper_subheading_l2', 'supper_lede', 'supper_intro_btn_label', 'supper_intro_btn_url'],
    'about'   => ['supper_about_p1', 'supper_quote_label', 'supper_quote_text', 'supper_about_p2'],
    'photos'  => ['supper_photo1_image', 'supper_photo2_image'],
    'menu'    => ['supper_menu_heading', 'supper_menu_price', 'supper_menu_p1', 'supper_menu_dishes', 'supper_menu_addon_heading', 'supper_menu_addon_price', 'supper_menu_addon_items', 'supper_menu_footnote', 'supper_menu_pdf'],
    'eras'    => ['supper_eras_heading', 'supper_eras_subheading', 'supper_eras_footer'],
    'closing' => ['supper_closing_heading', 'supper_closing_btn_label', 'supper_closing_btn_url'],
];
$visibilitySections = [
    'supper_intro'   => 'Hero / Intro',
    'supper_about'   => 'About',
    'supper_photos'  => 'Photos',
    'supper_menu'    => 'The Menu',
    'supper_eras'    => 'Pick Your Era',
    'supper_closing' => 'Closing',
];
// Reorderable content sections (admin > Section Order, admins only) - the
// Hero / Intro always stays fixed at the top, so it's left out of this list.
$sectionOrderKeys = ['supper_about', 'supper_photos', 'supper_menu', 'supper_eras', 'supper_closing'];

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
                header('Location: supperclub.php?tab=visibility&saved=1'); exit;
            }

            // ---- Section order (admins only) ----
            if ($action === 'save_section_order') {
                if (!admin_can('admin')) {
                    $error = 'Only full Admins can reorder sections.';
                } else {
                    $order = array_values(array_intersect(array_filter(array_map('trim', explode(',', $_POST['order'] ?? ''))), $sectionOrderKeys));
                    save_setting('supperclub_section_order', implode(',', $order));
                    header('Location: supperclub.php?tab=order&saved=1'); exit;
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
                        } elseif ($type === 'file') {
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
                header('Location: supperclub.php?tab=' . urlencode($group) . '&saved=1'); exit;
            }

            // ---- Era cards ----
            if ($action === 'save_era_cards') {
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $q = db()->prepare('UPDATE blocks SET title=?, subtitle=?, body=?, link_url=?, link_url2=?, sort=? WHERE id=? AND block_type="supper_era_card"');
                    $q->execute([
                        trim($title),
                        trim($_POST['subtitle'][$id] ?? ''),
                        trim($_POST['desc'][$id] ?? ''),
                        trim($_POST['link_url'][$id] ?? ''),
                        trim($_POST['link_label'][$id] ?? ''),
                        (int) ($_POST['sort'][$id] ?? 0),
                        $id,
                    ]);
                }
                header('Location: supperclub.php?tab=eras&saved=1'); exit;
            }
            if ($action === 'add_era_card') {
                $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,link_url,link_url2,sort,active) VALUES ("supper_era_card",?,?,?,?,?,?,1)');
                $q->execute([
                    trim($_POST['new_title'] ?? 'New Era'),
                    trim($_POST['new_subtitle'] ?? ''),
                    trim($_POST['new_desc'] ?? ''),
                    trim($_POST['new_link_url'] ?? ''),
                    trim($_POST['new_link_label'] ?? 'Book A Seat'),
                    (int) ($_POST['new_sort'] ?? 99),
                ]);
                header('Location: supperclub.php?tab=eras&saved=1'); exit;
            }
            if ($action === 'delete_era_card') {
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type="supper_era_card"');
                $q->execute([(int) ($_POST['id'] ?? 0)]);
                header('Location: supperclub.php?tab=eras&saved=1'); exit;
            }
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

// ---- Load data ----
$allRows = db()->query("SELECT * FROM settings WHERE section='supperclub'")->fetchAll();
$bySkey = [];
foreach ($allRows as $r) {
    $bySkey[$r['skey']] = $r;
}
$eraCards = db()->query("SELECT * FROM blocks WHERE block_type='supper_era_card' ORDER BY sort ASC, id ASC")->fetchAll();

$tabs = [
    'intro'   => 'Hero / Intro',
    'about'   => 'About',
    'photos'  => 'Photos',
    'menu'    => 'The Menu',
    'eras'    => 'Pick Your Era',
    'closing' => 'Closing',
    'visibility' => 'Section Visibility',
];
if (admin_can('admin')) {
    $tabs['order'] = 'Section Order';
}
$activeTab = $_GET['tab'] ?? 'intro';
if (!isset($tabs[$activeTab])) {
    $activeTab = 'intro';
}
$currentSectionOrder = section_order('supperclub', $sectionOrderKeys);

function render_supper_field(array $f): void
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
        <?php elseif ($type === 'file'): ?>
          <?php if ($val): ?>
            <div style="margin-bottom:6px;"><a href="<?= e(asset($val)) ?>" target="_blank" rel="noopener">Current PDF</a></div>
            <span class="help" style="display:block;margin-bottom:4px;"><input type="checkbox" name="remove_<?= e($key) ?>" value="1"> Remove</span>
          <?php endif; ?>
          <input type="file" name="file_<?= e($key) ?>" accept="application/pdf">
          <span class="help">Upload a PDF to show a "Download Menu" button on the live page. Leave empty to keep the current one.</span>
        <?php else: ?>
          <input type="text" name="<?= e($key) ?>" value="<?= e($val) ?>">
        <?php endif; ?>
      </label>
    </div>
    <?php
}

$csrf = csrf_token();
$page_title = 'Supper Club';
include __DIR__ . '/layout.php';
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert ok">Changes saved.</div><?php endif; ?>

<div class="tab-nav">
  <?php foreach ($tabs as $key => $label): ?>
    <button type="button" class="tab-btn<?= $activeTab === $key ? ' active' : '' ?>" data-tab="<?= e($key) ?>"><?= e($label) ?></button>
  <?php endforeach; ?>
</div>

<?php foreach (['intro', 'about', 'photos', 'menu', 'closing'] as $group): ?>
  <div class="tab-panel settings-group<?= $activeTab === $group ? ' active' : '' ?>" data-tab="<?= e($group) ?>">
    <h3><?= e($tabs[$group]) ?></h3>
    <?php if ($group === 'intro'): ?>
      <p class="group-help">Upload a top header image to show a full-width banner at the very top of the page, plus the site's usual header menu. Leave it empty to show just the text intro with no banner.</p>
    <?php endif; ?>
    <?php if ($group === 'about'): ?>
      <p class="group-help">The DJ's deck quote shows as a rotated postcard graphic below the first paragraph. Leave the quote empty to hide the postcard.</p>
    <?php endif; ?>
    <?php if ($group === 'menu'): ?>
      <p class="group-help">This whole card only shows once a heading is set.</p>
    <?php endif; ?>
    <?php if ($group === 'closing'): ?>
      <p class="group-help">This whole section only shows once a heading is set.</p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="save_section">
      <input type="hidden" name="group" value="<?= e($group) ?>">
      <?php foreach ($fieldGroups[$group] as $key): if (!isset($bySkey[$key])) continue; render_supper_field($bySkey[$key]); endforeach; ?>
      <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
    </form>
  </div>
<?php endforeach; ?>

<!-- Pick Your Era tab: settings + era cards -->
<div class="tab-panel settings-group<?= $activeTab === 'eras' ? ' active' : '' ?>" data-tab="eras">
  <h3>Pick Your Era</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_section">
    <input type="hidden" name="group" value="eras">
    <?php foreach ($fieldGroups['eras'] as $key): if (!isset($bySkey[$key])) continue; render_supper_field($bySkey[$key]); endforeach; ?>
    <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
  </form>

  <h3 style="margin-top:30px;">Era Cards</h3>
  <p class="group-help">One card per edition night (e.g. "90s" / "Y2K" / "80s"). The date line is the small label above the title.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_era_cards">
    <table>
      <tr><th style="width:140px;">Date Label</th><th style="width:110px;">Era Name</th><th>Description</th><th style="width:140px;">Book URL</th><th style="width:110px;">Button Label</th><th style="width:70px;">Order</th><th style="width:80px;"></th></tr>
      <?php foreach ($eraCards as $card): ?>
        <tr>
          <td><input type="text" name="subtitle[<?= $card['id'] ?>]" value="<?= e($card['subtitle']) ?>"></td>
          <td><input type="text" name="title[<?= $card['id'] ?>]" value="<?= e($card['title']) ?>"></td>
          <td><textarea name="desc[<?= $card['id'] ?>]" rows="2" style="min-height:0;"><?= e($card['body']) ?></textarea></td>
          <td><input type="text" name="link_url[<?= $card['id'] ?>]" value="<?= e($card['link_url']) ?>"></td>
          <td><input type="text" name="link_label[<?= $card['id'] ?>]" value="<?= e($card['link_url2']) ?>" placeholder="Book A Seat"></td>
          <td><input type="text" name="sort[<?= $card['id'] ?>]" value="<?= (int) $card['sort'] ?>" style="width:56px;"></td>
          <td><button form="delera<?= $card['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this era card?')">Delete</button></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <div class="form-actions"><button class="btn">Save Changes</button></div>
  </form>
  <?php foreach ($eraCards as $card): ?>
    <form id="delera<?= $card['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_era_card"><input type="hidden" name="id" value="<?= $card['id'] ?>">
    </form>
  <?php endforeach; ?>
  <h4 style="margin-top:20px;font-size:14px;">Add An Era Card</h4>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_era_card">
    <div class="row-actions">
      <input type="text" name="new_subtitle" placeholder="e.g. WED 20 JAN" style="max-width:140px;">
      <input type="text" name="new_title" placeholder="e.g. 90s" style="max-width:110px;">
      <input type="text" name="new_desc" placeholder="Description" style="max-width:260px;">
      <input type="text" name="new_link_url" placeholder="Book URL" style="max-width:140px;">
      <input type="text" name="new_link_label" placeholder="Button Label" value="Book A Seat" style="max-width:120px;">
      <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
      <button class="btn btn-sm">+ Add Card</button>
    </div>
  </form>
</div>

<!-- Section Visibility tab -->
<div class="tab-panel settings-group<?= $activeTab === 'visibility' ? ' active' : '' ?>" data-tab="visibility">
  <h3>Section Visibility</h3>
  <p class="group-help">Untick a section to hide it from the live page without deleting its content - tick it again any time to bring it back.</p>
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
  <p class="group-help">Drag sections up or down to change where they appear on the live page, below the Hero / Intro (which always stays at the top). Changes apply as soon as you save.</p>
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
document.querySelectorAll('.tab-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
    document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });
    btn.classList.add('active');
    var panel = document.querySelector('.tab-panel[data-tab="' + btn.dataset.tab + '"]');
    if (panel) panel.classList.add('active');
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '?tab=' + btn.dataset.tab);
    }
  });
});
</script>

<?php include __DIR__ . '/layout_end.php'; ?>
