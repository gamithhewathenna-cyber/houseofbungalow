<?php
require_once __DIR__ . '/auth.php';
require_role('content');
require_once __DIR__ . '/helpers.php';

$fieldGroups = [
    'herovideo' => ['pe_hero_video'],
    'intro'     => ['pe_heading', 'pe_subheading', 'pe_lede', 'pe_p1', 'pe_p2', 'pe_p3', 'pe_btn_label', 'pe_guide_btn_label', 'pe_guide_pdf'],
    'final'     => ['pe_final_heading', 'pe_final_p1', 'pe_final_btn_label'],
    'emails'    => ['pe_enquiry_to_email', 'pe_enquiry_cc_email', 'pe_enquiry_thankyou_subject', 'pe_enquiry_thankyou_message'],
    'klaviyo'   => ['klaviyo_private_api_key', 'klaviyo_list_id'],
];
$visibilitySections = [
    'pe_hero'  => 'Hero',
    'pe_intro' => 'Intro',
    'pe_cards' => 'Event Cards',
    'pe_final' => 'Make The House Yours',
];
// Reorderable content sections (admin > Section Order, admins only) - Hero
// and Intro always stay fixed at the top, so they're left out of this list.
$sectionOrderKeys = ['pe_cards', 'pe_final'];

$error = '';
$ok = '';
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
                header('Location: privateevents.php?tab=visibility&saved=1'); exit;
            }

            // ---- Klaviyo test event ----
            if ($action === 'test_klaviyo') {
                $apiKey = trim(setting('klaviyo_private_api_key'));
                if ($apiKey === '') {
                    $error = 'Save a Klaviyo API key below first, then test it.';
                } else {
                    $testEmail = setting('pe_enquiry_to_email') ?: 'test@example.com';
                    [$sent, $resultMessage] = klaviyo_send_event(
                        $apiKey,
                        'Website Enquiry Submitted',
                        ['Form Name' => 'Admin Test', 'Customer Name' => 'Test Event', 'Message' => 'Sent from the Send Test Event button.', 'Website URL' => site_origin()],
                        ['email' => $testEmail, 'first_name' => 'Test', 'last_name' => 'Event'],
                        'admin-test-' . time()
                    );
                    if (!$sent) {
                        $error = 'Klaviyo event test failed: ' . $resultMessage;
                    } else {
                        $ok = 'Test event sent - ' . $resultMessage . ' Check Klaviyo under Analytics > Metrics > "Website Enquiry Submitted" (it can take a minute to appear).';
                        $listId = trim(setting('klaviyo_list_id'));
                        if ($listId !== '') {
                            [$subscribed, $subMessage] = klaviyo_subscribe_profile_to_list($apiKey, $listId, ['email' => $testEmail]);
                            if ($subscribed) {
                                $ok .= ' List subscription also succeeded - check Audience > Lists & Segments.';
                            } else {
                                $ok .= ' But list subscription failed: ' . $subMessage;
                            }
                        }
                    }
                }
            }

            // ---- Section order (admins only) ----
            if ($action === 'save_section_order') {
                if (!admin_can('admin')) {
                    $error = 'Only full Admins can reorder sections.';
                } else {
                    $order = array_values(array_intersect(array_filter(array_map('trim', explode(',', $_POST['order'] ?? ''))), $sectionOrderKeys));
                    save_setting('privateevents_section_order', implode(',', $order));
                    header('Location: privateevents.php?tab=order&saved=1'); exit;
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
                header('Location: privateevents.php?tab=' . urlencode($group) . '&saved=1'); exit;
            }

            // ---- Event cards ----
            if ($action === 'save_cards') {
                foreach (($_POST['title'] ?? []) as $id => $title) {
                    $id  = (int) $id;
                    $img = handle_upload('file_' . $id);
                    $fields = ['title=?', 'subtitle=?', 'body=?', 'link_url=?', 'sort=?'];
                    $params = [trim($title), trim($_POST['subtitle'][$id] ?? ''), trim($_POST['desc'][$id] ?? ''), trim($_POST['link'][$id] ?? '#'), (int) ($_POST['sort'][$id] ?? 0)];
                    if ($img !== null) {
                        $fields[] = 'image=?';
                        $params[] = $img;
                    }
                    $params[] = $id;
                    $q = db()->prepare('UPDATE blocks SET ' . implode(',', $fields) . ' WHERE id=? AND block_type="pe_event_card"');
                    $q->execute($params);
                }
                header('Location: privateevents.php?tab=cards&saved=1'); exit;
            }
            if ($action === 'add_card') {
                $img = handle_upload('new_file');
                $q = db()->prepare('INSERT INTO blocks (block_type,title,subtitle,body,link_url,image,sort,active) VALUES ("pe_event_card",?,?,?,?,?,?,1)');
                $q->execute([trim($_POST['new_title'] ?? 'New Event Type'), trim($_POST['new_subtitle'] ?? ''), trim($_POST['new_desc'] ?? ''), trim($_POST['new_link'] ?? '#'), $img ?? '', (int) ($_POST['new_sort'] ?? 99)]);
                header('Location: privateevents.php?tab=cards&saved=1'); exit;
            }
            if ($action === 'delete_card') {
                $q = db()->prepare('DELETE FROM blocks WHERE id=? AND block_type="pe_event_card"');
                $q->execute([(int) ($_POST['id'] ?? 0)]);
                header('Location: privateevents.php?tab=cards&saved=1'); exit;
            }
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

$allRows = db()->query("SELECT * FROM settings WHERE section='privateevents_page'")->fetchAll();
$bySkey = [];
foreach ($allRows as $r) {
    $bySkey[$r['skey']] = $r;
}
$cards = db()->query("SELECT * FROM blocks WHERE block_type='pe_event_card' ORDER BY sort ASC, id ASC")->fetchAll();

$tabs = [
    'herovideo' => 'Hero Video',
    'intro'     => 'Intro',
    'cards'     => 'Event Cards',
    'final'     => 'Make The House Yours',
    'emails'    => 'Enquiry Emails',
    'klaviyo'   => 'Klaviyo Integration',
    'visibility' => 'Section Visibility',
];
if (admin_can('admin')) {
    $tabs['order'] = 'Section Order';
}
$activeTab = $_GET['tab'] ?? 'herovideo';
if (!isset($tabs[$activeTab])) {
    $activeTab = 'herovideo';
}
$currentSectionOrder = section_order('privateevents', $sectionOrderKeys);

function render_pe_field(array $f): void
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
        <?php elseif ($type === 'pdf'): ?>
          <?php if ($val): ?>
            <div class="thumb-preview">
              <a href="<?= e(asset($val)) ?>" target="_blank" rel="noopener">View current PDF</a>
            </div>
            <span class="help" style="display:block;margin:6px 0;">
              <input type="checkbox" name="remove_<?= e($key) ?>" value="1"> Remove this PDF (hides the button on the live page)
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
$page_title = 'Private Events';
include __DIR__ . '/layout.php';
?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php if ($ok): ?><div class="alert ok"><?= e($ok) ?></div><?php endif; ?>

<div class="tab-nav">
  <?php foreach ($tabs as $key => $label): ?>
    <button type="button" class="tab-btn<?= $activeTab === $key ? ' active' : '' ?>" data-tab="<?= e($key) ?>"><?= e($label) ?></button>
  <?php endforeach; ?>
</div>

<?php foreach ($fieldGroups as $group => $keys): ?>
  <div class="tab-panel settings-group<?= $activeTab === $group ? ' active' : '' ?>" data-tab="<?= e($group) ?>">
    <h3><?= e($tabs[$group]) ?></h3>
    <?php if ($group === 'emails'): ?>
      <p class="group-help">Controls what happens when someone submits the ENQUIRE popup form. No email server setup needed - this sends straight from the website. Leave "Send enquiries to" empty to only save enquiries here in the admin (under "Enquiries") without emailing anyone.</p>
    <?php endif; ?>
    <?php if ($group === 'intro' || $group === 'final'): ?>
      <p class="group-help">The main button (<?= e($group === 'intro' ? $bySkey['pe_btn_label']['label'] ?? 'Button label' : $bySkey['pe_final_btn_label']['label'] ?? 'Button label') ?>) opens the enquiry popup form instead of linking anywhere, so there's no URL field to set.</p>
    <?php endif; ?>
    <?php if ($group === 'intro'): ?>
      <p class="group-help">The second button next to it ("Events Guide" fields below) is a real download link - upload a PDF and it appears automatically; remove the PDF to hide that button again.</p>
    <?php endif; ?>
    <?php if ($group === 'klaviyo'): ?>
      <p class="group-help">This connects every form on the site to Klaviyo - each submission (Private Events enquiry, VIP Bottle Service, Join Our Team application, Press enquiry) creates/updates a Klaviyo profile and a <strong>"Website Enquiry Submitted"</strong> event (with a <code>Form Name</code> property so you can tell them apart), while the footer newsletter signup fires its own <strong>"Newsletter Signup"</strong> event. All five also subscribe the person to the List below, if one is set.</p>
      <p class="group-help"><strong>API Key:</strong> paste your Klaviyo Private API Key (starts with <code>pk_</code>, found in Klaviyo under Settings &gt; API Keys &gt; Private API Keys). It needs the <strong>Events</strong>, <strong>Profiles</strong> and <strong>Lists</strong> scopes set to Full Access, or requests will fail even though the key still shows as "used". Leave empty to turn this off everywhere - every form keeps saving here and emailing as normal either way.</p>
      <p class="group-help"><strong>List ID</strong> (optional): in Klaviyo go to Audience &gt; Lists &amp; Segments, open the list, and copy its ID from the page URL. Leave empty to skip list subscription - profiles and events are still created either way.</p>
      <p class="group-help">Save your changes below first, then use "Send Test Event" to confirm it actually works - it shows Klaviyo's real response if something's wrong.</p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="save_section">
      <input type="hidden" name="group" value="<?= e($group) ?>">
      <?php foreach ($keys as $key): if (!isset($bySkey[$key])) continue; render_pe_field($bySkey[$key]); endforeach; ?>
      <div class="form-actions">
        <button type="submit" class="btn">Save Changes</button>
        <?php if ($group === 'klaviyo'): ?>
          <button type="submit" form="testKlaviyoForm" class="btn btn-ghost">Send Test Event</button>
        <?php endif; ?>
      </div>
    </form>
  </div>
<?php endforeach; ?>

<form id="testKlaviyoForm" method="post" class="inline-form">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="action" value="test_klaviyo">
</form>

<!-- Event Cards tab -->
<div class="tab-panel settings-group<?= $activeTab === 'cards' ? ' active' : '' ?>" data-tab="cards">
  <h3>Event Cards</h3>
  <p class="group-help">The two cards below the intro (e.g. "Restaurant Events" / "Below Events"). Add more if the House offers another kind of private event space. Note: the ENQUIRE button now opens the enquiry popup form instead of the link below - the "ENQUIRE link URL" field is kept for reference but is no longer used by the button. Submitted enquiries appear under "Enquiries" in the sidebar.</p>

  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="save_cards">
    <div class="dj-admin-list">
      <?php foreach ($cards as $c): ?>
        <div class="dj-admin-card">
          <div class="dj-admin-media">
            <div class="thumb-preview<?= $c['image'] ? '' : ' empty' ?>">
              <?php if ($c['image']): ?><img src="<?= e(asset($c['image'])) ?>" alt=""><?php else: ?>No photo yet<?php endif; ?>
            </div>
            <input type="file" name="file_<?= $c['id'] ?>" accept="image/*" data-crop-ratio="4:3">
            <span class="help">Replace photo</span>
          </div>
          <div class="dj-admin-fields">
            <div class="field-row">
              <label>Heading
                <input type="text" name="title[<?= $c['id'] ?>]" value="<?= e($c['title']) ?>">
              </label>
            </div>
            <div class="field-row">
              <label>Tagline (short line)
                <input type="text" name="subtitle[<?= $c['id'] ?>]" value="<?= e($c['subtitle']) ?>">
              </label>
            </div>
            <div class="field-row">
              <label>Description
                <textarea name="desc[<?= $c['id'] ?>]"><?= e($c['body']) ?></textarea>
              </label>
            </div>
            <div class="field-grid">
              <label>ENQUIRE link URL
                <input type="text" name="link[<?= $c['id'] ?>]" value="<?= e($c['link_url']) ?>">
              </label>
              <label>Order
                <input type="text" name="sort[<?= $c['id'] ?>]" value="<?= (int)$c['sort'] ?>">
              </label>
            </div>
          </div>
          <div class="dj-admin-actions">
            <button form="delcard<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this card?')">Delete</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="form-actions"><button class="btn">Save Changes</button></div>
  </form>
  <?php foreach ($cards as $c): ?>
    <form id="delcard<?= $c['id'] ?>" method="post" class="inline-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_card"><input type="hidden" name="id" value="<?= $c['id'] ?>">
    </form>
  <?php endforeach; ?>

  <h3 style="margin-top:30px;">Add a Card</h3>
  <form method="post" enctype="multipart/form-data" class="dj-admin-card dj-admin-add">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="add_card">
    <div class="dj-admin-media">
      <div class="thumb-preview empty">No photo yet</div>
      <input type="file" name="new_file" accept="image/*" data-crop-ratio="4:3">
      <span class="help">Upload photo</span>
    </div>
    <div class="dj-admin-fields">
      <div class="field-row">
        <label>Heading
          <input type="text" name="new_title" placeholder="e.g. Cafe Events">
        </label>
      </div>
      <div class="field-row">
        <label>Tagline (short line)
          <input type="text" name="new_subtitle" placeholder="e.g. Daytime gatherings, done differently.">
        </label>
      </div>
      <div class="field-row">
        <label>Description
          <textarea name="new_desc" placeholder="Longer description of this event space..."></textarea>
        </label>
      </div>
      <div class="field-grid">
        <label>ENQUIRE link URL
          <input type="text" name="new_link" placeholder="#">
        </label>
        <label>Order
          <input type="text" name="new_sort" value="99">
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
  <p class="group-help">Untick a section to hide it from the live Private Events page without deleting its content - tick it again any time to bring it back.</p>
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
