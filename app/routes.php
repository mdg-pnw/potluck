<?php
declare(strict_types=1);

/*
 * URL map
 *   /                                   landing page
 *   /admin                              first-run setup, login, event list, create event
 *   /admin/logout
 *   /admin/event/<event>                event details, contributions, delete
 *   /admin/event/<event>/labels         printable QR label sheet
 *   /<event>                            public list of contributions
 *   /<event>/<item>                     new: contribution form / existing: contribution page + feedback form
 *   /<event>/<item>/edit?t=<token>      contributor's private edit page (admins need no token)
 *   /<event>/<item>/media/<name>          photo files (primary, label-xxxxxx)
 */

require APP_DIR . '/handlers/public.php';
require APP_DIR . '/handlers/admin.php';

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$bp = base_path();
if ($bp !== '' && str_starts_with($path, $bp)) {
    $path = substr($path, strlen($bp));
}
$seg = array_values(array_filter(explode('/', trim($path, '/')), fn($s) => $s !== ''));
if (($seg[0] ?? '') === 'index.php') {
    array_shift($seg);
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!$seg) {
    home_page();
}
if ($seg[0] === 'admin') {
    admin_route(array_slice($seg, 1), $method);
}

// QR codes and hand-typed links may arrive in mixed case; IDs are lowercase.
$lower = array_map('strtolower', $seg);
if ($lower !== $seg && $method === 'GET') {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect(implode('/', $lower) . ($qs !== '' ? "?$qs" : ''));
}
$seg = $lower;

$event = Store::getEvent($seg[0]) ?? not_found("We couldn't find that event. Check the link and try again.");

if (count($seg) === 1) {
    event_page($event);
}
$itemId = $seg[1];
if (!valid_id($itemId)) {
    not_found('That label ID looks wrong. Use letters, numbers and dashes only.');
}
if (count($seg) === 2) {
    item_page($event, $itemId, $method);
}
if (count($seg) === 3 && $seg[2] === 'edit') {
    item_edit($event, $itemId, $method);
}
if (count($seg) === 4 && $seg[2] === 'media') {
    item_media($event, $itemId, $seg[3]);
}
not_found();
