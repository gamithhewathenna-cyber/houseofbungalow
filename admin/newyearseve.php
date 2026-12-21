<?php
require_once __DIR__ . '/auth.php';
require_role('content');
require_once __DIR__ . '/helpers.php';

$fieldGroups = [
    'intro'   => ['nye_hero_image', 'nye_date_line', 'nye_hero_eyebrow', 'nye_hero_heading_l1', 'nye_hero_heading_l2', 'nye_hero_p1', 'nye_hero_btn1_label', 'nye_hero_btn1_url', 'nye_hero_btn2_label', 'nye_hero_btn2_url'],
    'photos'  => ['nye_photo1_image', 'nye_photo1_caption', 'nye_photo2_image', 'nye_photo2_caption'],
    'pick'    => ['nye_pick_heading'],
    'dinner'  => ['nye_dinner_eyebrow', 'nye_dinner_heading', 'nye_dinner_p1', 'nye_dinner_bullets', 'nye_dinner_footnote'],
    'below'   => ['nye_below_eyebrow', 'nye_below_heading', 'nye_below_p1', 'nye_below_bullets', 'nye_below_tickets_heading', 'nye_below_tickets_price', 'nye_below_tickets_btn_label', 'nye_below_tickets_btn_url', 'nye_below_vip_heading', 'nye_below_vip_note', 'nye_below_vip_desc', 'nye_below_vip_btn_label', 'nye_below_vip_btn_url', 'nye_below_footnote'],
    'band'    => ['nye_band_eyebrow', 'nye_band_heading', 'nye_band_p1', 'nye_band_btn1_label', 'nye_band_btn1_url', 'nye_band_btn2_label', 'nye_band_btn2_url'],
    'closing' => ['nye_closing_heading', 'nye_closing_subheading', 'nye_closing_btn1_label', 'nye_closing_btn1_url', 'nye_closing_btn2_label', 'nye_closing_btn2_url'],
];
$visibilitySections = [
    'nye_hero'    => 'Hero / Intro',
    'nye_photos'  => 'Photos',
    'nye_pick'    => 'Pick Your NYE',
    'nye_split'   => 'Dinner & Below Panel',
    'nye_band'    => 'Make A Night Of It',
    'nye_faq'     => 'Good To Know (FAQs)',
    'nye_closing' => 'Closing Summary',
];
// Reorderable content sections (admin > Section Order, admins only) - the
// Hero / Intro always stays fixed at the top, so it's left out of this list.
$sectionOrderKeys = ['nye_photos', 'nye_pick', 'nye_split', 'nye_band', 'nye_faq', 'nye_closing'];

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
                header('Location: newyearseve.php?tab=visibility&saved=1'); exit;
            }

            // ---- Section order (admins only) ----
            if ($action === 'save_section_order') {
                if (!admin_can('admin')) {
                    $error = 'Only full Admins can reorder sections.';
                } else {
                    $order = array_values(array_intersect(array_filter(array_map('trim', explode(',', $_POST['order'] ?? ''))), $sectionOrderKeys));
                    save_setting('nye2027_section_order', implode(',', $order));
                    header('Location: newyearseve.php?tab=order&saved=1'); exit;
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
                        } else {
                            if (array_key_exists($key, $_POST)) {
                                save_setting($key, $_POST[$key]);
                            }
                        }
                    }
                }
                header('Location: newyearseve.php?tab=' . urlencode($group) . '&saved=1'); exit;
            }

            // ---- Pick Your NYE cards ----
            if ($action === 'save_pick_cards') {
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $q = db()->prepare('UPDATE blocks SET title=?, subtitle=?, body=?, sort=? WHERE id=? AND block_type="nye_pick_card"');
                    $q->execute([trim($title), trim($_POST['subtitle'][$id] ?? ''), trim($_POST['desc'][$id] ?? ''), (int) ($_POST['sort'][$id] ?? 0), $id]);
                }
                header('Location: newyearseve.php?tab=pick&saved=1'); exit;
            }
            if ($action === 'add_pick_card') {
                $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,sort,active) VALUES ("nye_pick_card",?,?,?,?,1)');
                $q->execute([trim($_POST['new_title'] ?? 'New Option'), trim($_POST['new_subtitle'] ?? ''), trim($_POST['new_desc'] ?? ''), (int) ($_POST['new_sort'] ?? 99)]);
                header('Location: newyearseve.php?tab=pick&saved=1'); exit;
            }
            if ($action === 'delete_pick_card') {
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type="nye_pick_card"');
                $q->execute([(int) ($_POST['id'] ?? 0)]);
                header('Location: newyearseve.php?tab=pick&saved=1'); exit;
            }

            // ---- Dinner sittings ----
            if ($action === 'save_sittings') {
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $pdf = handle_document_upload('pdf_' . $id);
                    if ($pdf !== null) {
                        db()->prepare('UPDATE blocks SET image=? WHERE id=? AND block_type="nye_sitting"')->execute([$pdf, $id]);
                    } elseif (isset($_POST['pdf_remove'][$id])) {
                        db()->prepare('UPDATE blocks SET image=? WHERE id=? AND block_type="nye_sitting"')->execute(['', $id]);
                    }
                    $q = db()->prepare('UPDATE blocks SET title=?, subtitle=?, body=?, link_url=?, link_url2=?, sort=? WHERE id=? AND block_type="nye_sitting"');
                    $q->execute([
                        trim($title),
                        trim($_POST['price'][$id] ?? ''),
                        trim($_POST['dishes'][$id] ?? ''),
                        trim($_POST['book_url'][$id] ?? ''),
                        trim($_POST['book_label'][$id] ?? ''),
                        (int) ($_POST['sort'][$id] ?? 0),
                        $id,
                    ]);
                }
                header('Location: newyearseve.php?tab=dinner&saved=1'); exit;
            }
            if ($action === 'add_sitting') {
                $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,link_url,link_url2,sort,active) VALUES ("nye_sitting",?,?,?,?,?,?,1)');
                $q->execute([trim($_POST['new_title'] ?? 'New Sitting'), trim($_POST['new_price'] ?? ''), trim($_POST['new_dishes'] ?? ''), trim($_POST['new_book_url'] ?? ''), trim($_POST['new_book_label'] ?? ''), (int) ($_POST['new_sort'] ?? 99)]);
                header('Location: newyearseve.php?tab=dinner&saved=1'); exit;
            }
            if ($action === 'delete_sitting') {
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type="nye_sitting"');
                $q->execute([(int) ($_POST['id'] ?? 0)]);
                header('Location: newyearseve.php?tab=dinner&saved=1'); exit;
            }

            // ---- Below ticket time slots ----
            if ($action === 'save_ticket_slots') {
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $q = db()->prepare('UPDATE blocks SET title=?, body=?, sort=? WHERE id=? AND block_type="nye_ticket_slot"');
                    $q->execute([trim($title), trim($_POST['desc'][$id] ?? ''), (int) ($_POST['sort'][$id] ?? 0), $id]);
                }
                header('Location: newyearseve.php?tab=below&saved=1'); exit;
            }
            if ($action === 'add_ticket_slot') {
                $q = db()->prepare('INSERT INTO blocks (block_type,title,body,sort,active) VALUES ("nye_ticket_slot",?,?,?,1)');
                $q->execute([trim($_POST['new_title'] ?? 'New Time'), trim($_POST['new_desc'] ?? ''), (int) ($_POST['new_sort'] ?? 99)]);
                header('Location: newyearseve.php?tab=below&saved=1'); exit;
            }
            if ($action === 'delete_ticket_slot') {
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type="nye_ticket_slot"');
                $q->execute([(int) ($_POST['id'] ?? 0)]);
                header('Location: newyearseve.php?tab=below&saved=1'); exit;
            }

            // ---- Make A Night Of It timeline steps ----
            if ($action === 'save_timeline_steps') {
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $q = db()->prepare('UPDATE blocks SET title=?, body=?, sort=? WHERE id=? AND block_type="nye_timeline_step"');
                    $q->execute([trim($title), trim($_POST['desc'][$id] ?? ''), (int) ($_POST['sort'][$id] ?? 0), $id]);
                }
                header('Location: newyearseve.php?tab=band&saved=1'); exit;
            }
            if ($action === 'add_timeline_step') {
                $q = db()->prepare('INSERT INTO blocks (block_type,title,body,sort,active) VALUES ("nye_timeline_step",?,?,?,1)');
                $q->execute([trim($_POST['new_title'] ?? 'New Time'), trim($_POST['new_desc'] ?? ''), (int) ($_POST['new_sort'] ?? 99)]);
                header('Location: newyearseve.php?tab=band&saved=1'); exit;
            }
            if ($action === 'delete_timeline_step') {
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type="nye_timeline_step"');
                $q->execute([(int) ($_POST['id'] ?? 0)]);
                header('Location: newyearseve.php?tab=band&saved=1'); exit;
            }

            // ---- FAQs ----
            if ($action === 'save_faqs') {
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id = (int) $id;
                    $q = db()->prepare('UPDATE blocks SET title=?, body=?, sort=? WHERE id=? AND block_type="nye_faq"');
                    $q->execute([trim($title), trim($_POST['desc'][$id] ?? ''), (int) ($_POST['sort'][$id] ?? 0), $id]);
                }
                header('Location: newyearseve.php?tab=faqs&saved=1'); exit;
            }
            if ($action === 'add_faq') {
                $q = db()->prepare('INSERT INTO blocks (block_type,title,body,sort,active) VALUES ("nye_faq",?,?,?,1)');
                $q->execute([trim($_POST['new_title'] ?? 'New Question'), trim($_POST['new_desc'] ?? ''), (int) ($_POST['new_sort'] ?? 99)]);
                header('Location: newyearseve.php?tab=faqs&saved=1'); exit;
            }
            if ($action === 'delete_faq') {
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type="nye_faq"');
                $q->execute([(int) ($_POST['id'] ?? 0)]);
                header('Location: newyearseve.php?tab=faqs&saved=1'); exit;
            }
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

// ---- Load data ----
$allRows = db()->query("SELECT * FROM settings WHERE section='nye2027'")->fetchAll();
$bySkey = [];
foreach ($allRows as $r) {
    $bySkey[$r['skey']] = $r;
}
$pickCards     = db()->query("SELECT * FROM blocks WHERE block_type='nye_pick_card' ORDER BY sort ASC, id ASC")->fetchAll();
$sittings      = db()->query("SELECT * FROM blocks WHERE block_type='nye_sitting' ORDER BY sort ASC, id ASC")->fetchAll();
$ticketSlots   = db()->query("SELECT * FROM blocks WHERE block_type='nye_ticket_slot' ORDER BY sort ASC, id ASC")->fetchAll();
$timelineSteps = db()->query("SELECT * FROM blocks WHERE block_type='nye_timeline_step' ORDER BY sort ASC, id ASC")->fetchAll();
$faqs          = db()->query("SELECT * FROM blocks WHERE block_type='nye_faq' ORDER BY sort ASC, id ASC")->fetchAll();

$tabs = [
    'intro'   => 'Hero / Intro',
    'photos'  => 'Photos',
    'pick'    => 'Pick Your NYE',
    'dinner'  => 'Dinner Panel',
    'below'   => 'Below Panel',
    'band'    => 'Make A Night Of It',
    'faqs'    => 'FAQs',
    'closing' => 'Closing Summary',
    'visibility' => 'Section Visibility',
];
if (admin_can('admin')) {
    $tabs['order'] = 'Section Order';
}
$activeTab = $_GET['tab'] ?? 'intro';
if (!isset($tabs[$activeTab])) {
    $activeTab = 'intro';
}
$currentSectionOrder = section_order('nye2027', $sectionOrderKeys);

function render_nye_field(array $f): void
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
        <?php else: ?>
          <input type="text" name="<?= e($key) ?>" value="<?= e($val) ?>">
        <?php endif; ?>
      </label>
    </div>
    <?php
}

$csrf = csrf_token();
$page_title = "New Year's Eve 2027";
include __DIR__ . '/layout.php';
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert ok">Changes saved.</div><?php endif; ?>

<div class="tab-nav">
  <?php foreach ($tabs as $key => $label): ?>
    <button type="button" class="tab-btn<?= $activeTab === $key ? ' active' : '' ?>" data-tab="<?= e($key) ?>"><?= e($label) ?></button>
  <?php endforeach; ?>
</div>

<?php foreach (['intro', 'photos'] as $group): ?>
  <div class="tab-panel settings-group<?= $activeTab === $group ? ' active' : '' ?>" data-tab="<?= e($group) ?>">
    <h3><?= e($tabs[$group]) ?></h3>
    <?php if ($group === 'intro'): ?>
      <p class="group-help">Upload a top header image to show a full-width banner at the very top of the page (above the text intro below), plus the site's usual header menu. Leave it empty to show just the text intro with no banner. Leave the two button labels empty to hide that row of buttons.</p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="save_section">
      <input type="hidden" name="group" value="<?= e($group) ?>">
      <?php foreach ($fieldGroups[$group] as $key): if (!isset($bySkey[$key])) continue; render_nye_field($bySkey[$key]); endforeach; ?>
      <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
    </form>
  </div>
<?php endforeach; ?>

<!-- Pick Your NYE tab: heading + 3 cards -->
<div class="tab-panel settings-group<?= $activeTab === 'pick' ? ' active' : '' ?>" data-tab="pick">
  <h3>Pick Your NYE</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_section">
    <input type="hidden" name="group" value="pick">
    <?php foreach ($fieldGroups['pick'] as $key): if (!isset($bySkey[$key])) continue; render_nye_field($bySkey[$key]); endforeach; ?>
    <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
  </form>

  <h3 style="margin-top:30px;">Cards</h3>
  <p class="group-help">Normally 3 cards (e.g. "The Dinner", "The Party", "The Whole House"). The small label above the title is optional.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_pick_cards">
    <table>
      <tr><th>Label</th><th>Title</th><th>Description</th><th style="width:70px;">Order</th><th style="width:80px;"></th></tr>
      <?php foreach ($pickCards as $card): ?>
        <tr>
          <td><input type="text" name="subtitle[<?= $card['id'] ?>]" value="<?= e($card['subtitle']) ?>"></td>
          <td><input type="text" name="title[<?= $card['id'] ?>]" value="<?= e($card['title']) ?>"></td>
          <td><textarea name="desc[<?= $card['id'] ?>]" rows="2" style="min-height:0;"><?= e($card['body']) ?></textarea></td>
          <td><input type="text" name="sort[<?= $card['id'] ?>]" value="<?= (int) $card['sort'] ?>" style="width:56px;"></td>
          <td><button form="delpick<?= $card['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this card?')">Delete</button></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <div class="form-actions"><button class="btn">Save Changes</button></div>
  </form>
  <?php foreach ($pickCards as $card): ?>
    <form id="delpick<?= $card['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_pick_card"><input type="hidden" name="id" value="<?= $card['id'] ?>">
    </form>
  <?php endforeach; ?>
  <h4 style="margin-top:20px;font-size:14px;">Add a Card</h4>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_pick_card">
    <div class="row-actions">
      <input type="text" name="new_subtitle" placeholder="Label (optional)" style="max-width:140px;">
      <input type="text" name="new_title" placeholder="Title" style="max-width:180px;">
      <input type="text" name="new_desc" placeholder="Description" style="max-width:260px;">
      <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
      <button class="btn btn-sm">+ Add Card</button>
    </div>
  </form>
</div>

<!-- Dinner Panel tab: settings + sitting cards -->
<div class="tab-panel settings-group<?= $activeTab === 'dinner' ? ' active' : '' ?>" data-tab="dinner">
  <h3>Dinner Panel</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_section">
    <input type="hidden" name="group" value="dinner">
    <?php foreach ($fieldGroups['dinner'] as $key): if (!isset($bySkey[$key])) continue; render_nye_field($bySkey[$key]); if ($key === 'nye_dinner_bullets'): ?>
      <p class="group-help" style="margin-top:-10px;">One bullet per line.</p>
    <?php endif; endforeach; ?>
    <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
  </form>

  <h3 style="margin-top:30px;">Sittings</h3>
  <p class="group-help">Usually 2 sittings (e.g. Early sitting · 5.30pm / Late sitting · 7.30pm). Dish list can be multiple lines - line breaks show on the live page. Book Button Label shows as a button, e.g. "BOOK 5.30PM". The PDF is an optional downloadable menu for that sitting.</p>
  <?php foreach ($sittings as $sitting): ?>
    <form method="post" enctype="multipart/form-data" style="border:1px solid #e0d3c4;border-radius:10px;padding:14px 16px;margin-bottom:14px;">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="save_sittings">
      <div class="field-row"><label>Sitting Name<input type="text" name="title[<?= $sitting['id'] ?>]" value="<?= e($sitting['title']) ?>"></label></div>
      <div class="field-row"><label>Price<input type="text" name="price[<?= $sitting['id'] ?>]" value="<?= e($sitting['subtitle']) ?>"></label></div>
      <div class="field-row"><label>Dish List<textarea name="dishes[<?= $sitting['id'] ?>]"><?= e($sitting['body']) ?></textarea></label></div>
      <div class="field-row"><label>Book Button URL<input type="text" name="book_url[<?= $sitting['id'] ?>]" value="<?= e($sitting['link_url']) ?>"></label></div>
      <div class="field-row"><label>Book Button Label<input type="text" name="book_label[<?= $sitting['id'] ?>]" value="<?= e($sitting['link_url2']) ?>" placeholder="Book This Sitting"></label></div>
      <div class="field-row">
        <label>
          Menu PDF
          <?php if ($sitting['image']): ?>
            <div style="margin-bottom:6px;"><a href="<?= e(asset($sitting['image'])) ?>" target="_blank" rel="noopener">Current PDF</a></div>
            <span class="help" style="display:block;margin-bottom:4px;"><input type="checkbox" name="pdf_remove[<?= $sitting['id'] ?>]" value="1"> Remove</span>
          <?php endif; ?>
          <input type="file" name="pdf_<?= $sitting['id'] ?>" accept="application/pdf">
        </label>
      </div>
      <div class="field-row"><label>Order<input type="text" name="sort[<?= $sitting['id'] ?>]" value="<?= (int) $sitting['sort'] ?>" style="width:70px;"></label></div>
      <div class="form-actions"><button type="submit" class="btn btn-sm">Save</button> <button form="delsitting<?= $sitting['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this sitting?')">Delete</button></div>
    </form>
  <?php endforeach; ?>
  <?php foreach ($sittings as $sitting): ?>
    <form id="delsitting<?= $sitting['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_sitting"><input type="hidden" name="id" value="<?= $sitting['id'] ?>">
    </form>
  <?php endforeach; ?>
  <h4 style="margin-top:20px;font-size:14px;">Add a Sitting</h4>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_sitting">
    <div class="row-actions">
      <input type="text" name="new_title" placeholder="e.g. First Sitting" style="max-width:180px;">
      <input type="text" name="new_price" placeholder="Price" style="width:80px;">
      <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
      <button class="btn btn-sm">+ Add Sitting</button>
    </div>
  </form>
</div>

<!-- Below Panel tab: settings + ticket time slots + VIP -->
<div class="tab-panel settings-group<?= $activeTab === 'below' ? ' active' : '' ?>" data-tab="below">
  <h3>Below Panel</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_section">
    <input type="hidden" name="group" value="below">
    <?php foreach ($fieldGroups['below'] as $key): if (!isset($bySkey[$key])) continue; render_nye_field($bySkey[$key]); if ($key === 'nye_below_bullets'): ?>
      <p class="group-help" style="margin-top:-10px;">One bullet per line.</p>
    <?php endif; endforeach; ?>
    <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
  </form>

  <h3 style="margin-top:30px;">Ticket Time Slots</h3>
  <p class="group-help">Shown inside the "Below NYE Tickets" card (e.g. 9PM / 10:30PM / Midnight entry times).</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_ticket_slots">
    <table>
      <tr><th style="width:140px;">Time</th><th>Label</th><th style="width:70px;">Order</th><th style="width:80px;"></th></tr>
      <?php foreach ($ticketSlots as $slot): ?>
        <tr>
          <td><input type="text" name="title[<?= $slot['id'] ?>]" value="<?= e($slot['title']) ?>"></td>
          <td><input type="text" name="desc[<?= $slot['id'] ?>]" value="<?= e($slot['body']) ?>"></td>
          <td><input type="text" name="sort[<?= $slot['id'] ?>]" value="<?= (int) $slot['sort'] ?>" style="width:56px;"></td>
          <td><button form="delslot<?= $slot['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this time slot?')">Delete</button></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <div class="form-actions"><button class="btn">Save Changes</button></div>
  </form>
  <?php foreach ($ticketSlots as $slot): ?>
    <form id="delslot<?= $slot['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_ticket_slot"><input type="hidden" name="id" value="<?= $slot['id'] ?>">
    </form>
  <?php endforeach; ?>
  <h4 style="margin-top:20px;font-size:14px;">Add a Time Slot</h4>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_ticket_slot">
    <div class="row-actions">
      <input type="text" name="new_title" placeholder="e.g. 9:00 PM" style="max-width:140px;">
      <input type="text" name="new_desc" placeholder="Label" style="max-width:220px;">
      <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
      <button class="btn btn-sm">+ Add</button>
    </div>
  </form>
</div>

<!-- Make A Night Of It tab: settings + timeline steps -->
<div class="tab-panel settings-group<?= $activeTab === 'band' ? ' active' : '' ?>" data-tab="band">
  <h3>Make A Night Of It</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_section">
    <input type="hidden" name="group" value="band">
    <?php foreach ($fieldGroups['band'] as $key): if (!isset($bySkey[$key])) continue; render_nye_field($bySkey[$key]); endforeach; ?>
    <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
  </form>

  <h3 style="margin-top:30px;">Timeline Steps</h3>
  <p class="group-help">Usually 5 steps showing how the night flows (e.g. 5:30PM Dinner Seating → 10PM Doors Open Below → Midnight Countdown).</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_timeline_steps">
    <table>
      <tr><th style="width:140px;">Time</th><th>Label</th><th style="width:70px;">Order</th><th style="width:80px;"></th></tr>
      <?php foreach ($timelineSteps as $step): ?>
        <tr>
          <td><input type="text" name="title[<?= $step['id'] ?>]" value="<?= e($step['title']) ?>"></td>
          <td><input type="text" name="desc[<?= $step['id'] ?>]" value="<?= e($step['body']) ?>"></td>
          <td><input type="text" name="sort[<?= $step['id'] ?>]" value="<?= (int) $step['sort'] ?>" style="width:56px;"></td>
          <td><button form="delstep<?= $step['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this step?')">Delete</button></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <div class="form-actions"><button class="btn">Save Changes</button></div>
  </form>
  <?php foreach ($timelineSteps as $step): ?>
    <form id="delstep<?= $step['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_timeline_step"><input type="hidden" name="id" value="<?= $step['id'] ?>">
    </form>
  <?php endforeach; ?>
  <h4 style="margin-top:20px;font-size:14px;">Add a Step</h4>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_timeline_step">
    <div class="row-actions">
      <input type="text" name="new_title" placeholder="e.g. 5:30 PM" style="max-width:140px;">
      <input type="text" name="new_desc" placeholder="Label" style="max-width:220px;">
      <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
      <button class="btn btn-sm">+ Add</button>
    </div>
  </form>
</div>

<!-- FAQs tab -->
<div class="tab-panel settings-group<?= $activeTab === 'faqs' ? ' active' : '' ?>" data-tab="faqs">
  <h3>Good To Know (FAQs)</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_faqs">
    <table>
      <tr><th>Question</th><th>Answer</th><th style="width:70px;">Order</th><th style="width:80px;"></th></tr>
      <?php foreach ($faqs as $f): ?>
        <tr>
          <td><input type="text" name="title[<?= $f['id'] ?>]" value="<?= e($f['title']) ?>"></td>
          <td><textarea name="desc[<?= $f['id'] ?>]" rows="2" style="min-height:0;"><?= e($f['body']) ?></textarea></td>
          <td><input type="text" name="sort[<?= $f['id'] ?>]" value="<?= (int) $f['sort'] ?>" style="width:56px;"></td>
          <td><button form="delfaq<?= $f['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this question?')">Delete</button></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <div class="form-actions"><button class="btn">Save Changes</button></div>
  </form>
  <?php foreach ($faqs as $f): ?>
    <form id="delfaq<?= $f['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_faq"><input type="hidden" name="id" value="<?= $f['id'] ?>">
    </form>
  <?php endforeach; ?>
  <h4 style="margin-top:20px;font-size:14px;">Add a Question</h4>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_faq">
    <div class="row-actions">
      <input type="text" name="new_title" placeholder="Question" style="max-width:260px;">
      <textarea name="new_desc" placeholder="Answer" style="max-width:320px;min-height:0;" rows="2"></textarea>
      <input type="text" name="new_sort" placeholder="Order" value="99" style="width:70px;">
      <button class="btn btn-sm">Add</button>
    </div>
  </form>
</div>

<!-- Closing Summary tab -->
<div class="tab-panel settings-group<?= $activeTab === 'closing' ? ' active' : '' ?>" data-tab="closing">
  <h3>Closing Summary</h3>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_section">
    <input type="hidden" name="group" value="closing">
    <?php foreach ($fieldGroups['closing'] as $key): if (!isset($bySkey[$key])) continue; render_nye_field($bySkey[$key]); endforeach; ?>
    <div class="form-actions"><button type="submit" class="btn">Save Changes</button></div>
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
