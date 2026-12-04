<?php
declare(strict_types=1);

/** Read a config value; dots reach into nested arrays ('mail.smtp_host'). */
function cfg(string $key, mixed $default = null): mixed
{
    $v = $GLOBALS['CONFIG'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) {
            return $default;
        }
        $v = $v[$k];
    }
    return $v;
}

function h(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- URLs ---------- */

/** URL path prefix when installed in a subfolder ('' at the domain root). */
function base_path(): string
{
    static $bp = null;
    if ($bp === null) {
        $fromConfig = parse_url((string) cfg('base_url', ''), PHP_URL_PATH);
        if (is_string($fromConfig)) {
            $bp = rtrim($fromConfig, '/');
        } else {
            $bp = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/.');
        }
    }
    return $bp;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** Full URL including scheme and host, for emails and QR codes. */
function abs_url(string $path = ''): string
{
    $base = rtrim((string) cfg('base_url', ''), '/');
    if ($base === '') {
        $base = (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    return $base . '/' . ltrim($path, '/');
}

function asset(string $file): string
{
    $p = ROOT_DIR . '/assets/' . $file;
    return url('assets/' . $file) . (is_file($p) ? '?v=' . filemtime($p) : '');
}

/** Stored ingredient-label photo file names, in display order. */
function label_photos(array $item): array
{
    if (isset($item['label_photos'])) {
        return array_values(array_filter((array) $item['label_photos']));
    }
    // Records saved before multiple label photos kept a single 'label_photo'.
    return !empty($item['label_photo']) ? [$item['label_photo']] : [];
}

/** URL of the main photo, or null. */
function photo_url(array $item): ?string
{
    return media_url($item, $item['photo'] ?? null);
}

/**
 * URL for one of a contribution's stored photo files, e.g. 'primary.jpg' or
 * 'label-k7m2qx.jpg'. The URL uses the name without its extension.
 */
function media_url(array $item, ?string $file): ?string
{
    if (!$file) {
        return null;
    }
    $path = Store::itemDir($item['event'], $item['id']) . '/' . $file;
    $v = is_file($path) ? filemtime($path) : 0;
    return url("{$item['event']}/{$item['id']}/media/" . pathinfo($file, PATHINFO_FILENAME) . "?v=$v");
}

function edit_url(array $item, bool $absolute = false): string
{
    $p = "{$item['event']}/{$item['id']}/edit?t=" . urlencode($item['edit_token']);
    return $absolute ? abs_url($p) : url($p);
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

/* ---------- Rendering ---------- */

function render(string $view, array $vars = [], ?string $layout = 'layout'): never
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_DIR . "/views/$view.php";
    $content = ob_get_clean();
    if ($layout) {
        require APP_DIR . "/views/$layout.php";
    } else {
        echo $content;
    }
    exit;
}

function message_page(string $title, string $message, int $status = 200, array $vars = []): never
{
    http_response_code($status);
    render('message', ['title' => $title, 'message' => $message] + $vars);
}

function not_found(string $message = "We couldn't find that page. Check the link and try again."): never
{
    message_page('Not found', $message, 404);
}

function flash(string $type, string $msg, ?string $link = null): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg, 'link' => $link];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Filled and empty stars, e.g. ★★★★☆, rounded to the nearest whole star. */
function stars(?float $avg): string
{
    if ($avg === null) {
        return '';
    }
    $n = (int) round($avg);
    return '<span class="stars" aria-label="' . h(number_format($avg, 1)) . ' out of 5 stars">'
        . str_repeat('★', $n) . '<span class="stars-off">' . str_repeat('★', 5 - $n) . '</span></span>';
}

function label_list(array $keys, array $labels): string
{
    return implode(', ', array_map(fn($k) => $labels[$k] ?? $k, $keys));
}

function nice_date(?string $ymd): string
{
    if (!$ymd || !($t = strtotime($ymd))) {
        return '';
    }
    return date('l, F j, Y', $t);
}

/* ---------- Admin session & CSRF ---------- */

function is_admin(): bool
{
    return !empty($_SESSION['admin']);
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('admin');
    }
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}

function require_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['_csrf'] ?? ''))) {
        message_page('Form expired', 'That form expired. Go back, refresh the page, and try again.', 400);
    }
}

/* ---------- IDs & input ---------- */

/** Random ID without look-alike characters (no 0/o, 1/l/i). */
function random_id(int $len): string
{
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
    $id = '';
    for ($i = 0; $i < $len; $i++) {
        $id .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $id;
}

/** IDs become folder names, so keep them to a safe, lowercase set. */
function valid_id(string $s): bool
{
    return (bool) preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $s);
}

function post_str(string $key, int $max = 500): string
{
    $v = trim((string) ($_POST[$key] ?? ''));
    // mbstring keeps multi-byte characters (accents, emoji) intact when trimming.
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}

/** Only keep checkbox values that exist in the config list. */
function post_keys(string $key, array $allowed): array
{
    $sent = (array) ($_POST[$key] ?? []);
    return array_values(array_filter(array_keys($allowed), fn($k) => in_array($k, $sent, true)));
}

/**
 * Uploaded files for one form field as a list of single-file arrays.
 * Handles both name="x" and name="x[]" (several inputs or multiple="").
 * Empty file inputs are left out.
 */
function uploaded_files(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f) {
        return [];
    }
    if (!is_array($f['name'])) {
        return $f['error'] === UPLOAD_ERR_NO_FILE ? [] : [$f];
    }
    $out = [];
    foreach (array_keys($f['name']) as $k) {
        if ($f['error'][$k] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = [
            'name' => $f['name'][$k], 'type' => $f['type'][$k], 'tmp_name' => $f['tmp_name'][$k],
            'error' => $f['error'][$k], 'size' => $f['size'][$k],
        ];
    }
    return $out;
}

/** True when PHP silently dropped a POST for exceeding post_max_size. */
function post_too_large(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && empty($_POST) && empty($_FILES)
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $p = "$dir/$f";
        is_dir($p) ? rrmdir($p) : unlink($p);
    }
    rmdir($dir);
}

function app_log(string $file, string $line): void
{
    @file_put_contents(DATA_DIR . "/logs/$file", date('c') . ' ' . $line . "\n", FILE_APPEND | LOCK_EX);
}
