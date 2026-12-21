<?php
/**
 * Handle an image upload from an admin form.
 * Returns a web-relative path (e.g. "uploads/xyz.jpg") on success,
 * or null if no file was uploaded, or throws on validation failure.
 */
function handle_upload(string $field): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed (error code ' . $f['error'] . ').');
    }
    if ($f['size'] > 8 * 1024 * 1024) {
        throw new RuntimeException('File is too large (max 8 MB).');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        'image/svg+xml' => 'svg',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($f['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Unsupported file type. Use JPG, PNG, WEBP, GIF or SVG.');
    }
    $ext = $allowed[$mime];

    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0755, true);
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $name;
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        throw new RuntimeException('Could not store the uploaded file.');
    }
    return 'uploads/' . $name;
}

/**
 * Handle a video upload from an admin form (used for the hero background).
 * Returns a web-relative path (e.g. "uploads/xyz.mp4") on success,
 * or null if no file was uploaded, or throws on validation failure.
 */
function handle_video_upload(string $field): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('That video is larger than this server currently allows. Ask your host to raise upload_max_filesize / post_max_size, or compress the video further.');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed (error code ' . $f['error'] . ').');
    }
    if ($f['size'] > 60 * 1024 * 1024) {
        throw new RuntimeException('Video is too large (max 60 MB). Export at 1280×720 (720p) and compress before uploading.');
    }

    $allowed = [
        'video/mp4'       => 'mp4',
        'video/webm'      => 'webm',
        'video/quicktime' => 'mov',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($f['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Unsupported video type. Use MP4 (H.264) or WEBM, ideally 1280×720.');
    }
    $ext = $allowed[$mime];

    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0755, true);
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $name;
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        throw new RuntimeException('Could not store the uploaded video.');
    }
    return 'uploads/' . $name;
}

/**
 * Handle a PDF upload from an admin form (used for downloadable menus).
 * Returns a web-relative path (e.g. "uploads/xyz.pdf") on success,
 * or null if no file was uploaded, or throws on validation failure.
 */
function handle_document_upload(string $field): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed (error code ' . $f['error'] . ').');
    }
    if ($f['size'] > 15 * 1024 * 1024) {
        throw new RuntimeException('File is too large (max 15 MB).');
    }

    $allowed = [
        'application/pdf' => 'pdf',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($f['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Unsupported file type. Use a PDF.');
    }
    $ext = $allowed[$mime];

    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0755, true);
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $name;
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        throw new RuntimeException('Could not store the uploaded file.');
    }
    return 'uploads/' . $name;
}

/**
 * Update (or insert) a settings key.
 */
function save_setting(string $key, ?string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (skey, svalue) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE svalue = :v2'
    );
    $stmt->execute([':k' => $key, ':v' => $value, ':v2' => $value]);
}

/**
 * Maps a CSV "Type" cell to the internal type code, accepting the plain
 * internal word (heading/title/line/note) as well as friendlier labels
 * (e.g. "Section Header", "Page Title", "Footnote", "Menu Item"). Anything
 * unrecognised - or a blank cell - is treated as a normal menu item. Shared
 * by every page's Menu Import/Export CSV feature.
 */
function menu_type_from_label(string $label): string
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

/**
 * The required crop aspect ratio ("W:H") for a given settings image key,
 * matching the CSS box that image actually renders into on the live site.
 * Returns '' for logos/illustrations that must keep their natural shape —
 * those are never forced through the crop tool.
 */
function crop_ratio_for_key(string $key): string
{
    static $ratios = [
        // Full-bleed hero / banner backgrounds (.hero, .lineup-section)
        'hero_image'              => '16:9',
        'rest_hero_image'         => '16:9',
        'below_hero_image'        => '16:9',
        'below_lineup_image'      => '16:9',
        'wo_hero_image'           => '16:9',
        'brunch_hero_image'       => '16:9',
        'el_hero_image'           => '16:9',
        'hh_hero_image'           => '16:9',
        'dp_hero_image'           => '16:9',
        'rr_hero_image'           => '16:9',
        'br_hero_image'           => '16:9',
        'pe_hero_image'           => '16:9',
        'cafe_hero_image'         => '16:9',
        'faq_hero_image'          => '16:9',
        'contact_hero_image'      => '16:9',
        'press_hero_image'        => '16:9',
        'nl_hero_image'            => '16:9',

        // Split-section images (.split-media, aspect-ratio 3:2)
        'rest_food_image'         => '3:2',
        'rest_room_image'         => '3:2',
        'rest_brunch_image'       => '3:2',
        'rest_fridaysat_image'    => '3:2',
        'rest_happyhour_image'    => '3:2',
        'rest_chef_image'         => '3:2',
        'rest_livelate_image'     => '3:2',
        'banner_image'            => '4:3',
        'below_guest_image'       => '3:2',
        'below_vip_image'         => '3:2',
        'wo_happyhour_image'      => '3:2',
        'wo_friday_image'         => '3:2',
        'wo_brunch_image'         => '3:2',
        'brunch_guest_image'      => '3:2',
        'el_guest_image'          => '3:2',
        'hh_guest_image'          => '3:2',
        'dp_guest_image'          => '3:2',
        'reserve_fridaysat_image' => '3:2',
        'reserve_happyhour_image' => '3:2',
        'reserve_vip_image'       => '3:2',
        'nl_image'                => '3:2',
        'nye_photo1_image'        => '3:2',
        'nye_photo2_image'        => '3:2',

        // Square photos (.trio-item, aspect-ratio 1:1)
        'below_cocktails_image1'  => '1:1',
        'below_cocktails_image2'  => '1:1',
        'below_cocktails_image3'  => '1:1',
    ];
    if (isset($ratios[$key])) {
        return $ratios[$key];
    }
    // Custom pages created from a template (admin > Page Templates) use a
    // per-page prefix (e.g. "christmasday_hero_image") that can't be
    // listed above ahead of time, so fall back by suffix instead.
    if (substr($key, -18) === '_hero_image_mobile') {
        return '4:5';
    }
    if (substr($key, -11) === '_hero_image') {
        return '16:9';
    }
    if (substr($key, -14) === '_feature_image') {
        return '3:2';
    }
    return '';
}
