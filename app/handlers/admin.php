<?php
declare(strict_types=1);

function admin_route(array $rest, string $method): never
{
    $adminFile = DATA_DIR . '/admin.json';
    $admin = Store::readJson($adminFile);

    if (!$rest) {
        // First run: whoever opens /admin first sets the password.
        if (!$admin) {
            $error = '';
            if ($method === 'POST') {
                require_csrf();
                $pw = (string) ($_POST['password'] ?? '');
                if (strlen($pw) < 8) {
                    $error = 'Use at least 8 characters.';
                } elseif ($pw !== ($_POST['password2'] ?? '')) {
                    $error = "The passwords don't match.";
                } else {
                    Store::writeJson($adminFile, ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'created' => time()]);
                    session_regenerate_id(true);
                    $_SESSION['admin'] = true;
                    flash('success', 'Admin password set. Create your first event below.');
                    redirect('admin');
                }
            }
            render('admin_setup', ['title' => 'Set up', 'error' => $error]);
        }

        if (!is_admin()) {
            $error = '';
            if ($method === 'POST') {
                require_csrf();
                if (password_verify((string) ($_POST['password'] ?? ''), $admin['password_hash'] ?? '')) {
                    session_regenerate_id(true);
                    $_SESSION['admin'] = true;
                    redirect('admin');
                }
                sleep(1); // slow down guessing
                $error = 'Wrong password.';
            }
            render('admin_login', ['title' => 'Admin login', 'error' => $error]);
        }

        $errors = [];
        $old = [];
        if ($method === 'POST' && ($_POST['action'] ?? '') === 'create_event') {
            require_csrf();
            [$old, $errors] = collect_event_fields();
            if (!$errors) {
                $id = Store::createEvent($old + ['open' => true]);
                flash('success', 'Event created. Share the link below, and print QR labels for the food table.');
                redirect("admin/event/$id");
            }
        }
        render('admin_home', ['title' => 'Admin', 'events' => Store::listEvents(), 'errors' => $errors, 'old' => $old]);
    }

    if ($rest[0] === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('admin');
    }

    require_admin();

    if ($rest[0] === 'event' && isset($rest[1])) {
        $event = Store::getEvent(strtolower($rest[1])) ?? not_found("That event doesn't exist.");
        if (count($rest) === 2) {
            admin_event($event, $method);
        }
        if (count($rest) === 3 && $rest[2] === 'labels') {
            admin_labels($event);
        }
    }
    not_found();
}

function collect_event_fields(): array
{
    $d = [
        'name'        => post_str('name', 150),
        'description' => post_str('description', 4000),
        'date'        => post_str('date', 10),
        'location'    => post_str('location', 200),
    ];
    $errors = [];
    if ($d['name'] === '') {
        $errors['name'] = 'Give the event a name.';
    }
    if ($d['date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['date'])) {
        $errors['date'] = 'Use the date picker.';
    }
    return [$d, $errors];
}

function admin_event(array $event, string $method): never
{
    $eid = $event['id'];
    $errors = [];

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';
        $iid = strtolower((string) ($_POST['item'] ?? ''));
        $item = valid_id($iid) ? Store::getItem($eid, $iid) : null;

        switch ($action) {
            case 'update_event':
                [$data, $errors] = collect_event_fields();
                if (!$errors) {
                    Store::saveEvent(array_merge($event, $data, ['open' => !empty($_POST['open'])]));
                    flash('success', 'Event saved.');
                    redirect("admin/event/$eid");
                }
                $event = array_merge($event, $data);
                break;

            case 'delete_event':
                Store::deleteEvent($eid);
                flash('success', "Deleted \"{$event['name']}\". (It was moved to data/trash/ in case you need it back.)");
                redirect('admin');

            case 'delete_item':
                if ($item) {
                    Store::deleteItem($eid, $iid);
                    flash('success', "Removed \"{$item['name']}\".");
                }
                redirect("admin/event/$eid");

            case 'resend_link':
                if ($item) {
                    send_edit_link($event, $item)
                        ? flash('success', "Sent the edit link to {$item['email']}.")
                        : flash('warning', 'The email failed (see data/logs/mail.log). You can send this link yourself:', edit_url($item, true));
                }
                redirect("admin/event/$eid");

            case 'delete_feedback':
                if ($item) {
                    Store::deleteFeedback($eid, $iid, (string) ($_POST['feedback'] ?? ''));
                    flash('success', 'Feedback deleted.');
                }
                redirect("$eid/$iid/edit");
        }
    }

    render('admin_event', [
        'title'  => $event['name'],
        'event'  => $event,
        'items'  => Store::listItems($eid),
        'errors' => $errors,
    ]);
}

/** Printable sheet of QR labels, each pointing at a fresh, unused contribution URL. */
function admin_labels(array $event): never
{
    $count = max(1, min(120, (int) ($_GET['count'] ?? 24)));
    $ids = [];
    while (count($ids) < $count) {
        $id = random_id(6);
        if (!isset($ids[$id]) && !is_dir(Store::itemDir($event['id'], $id))) {
            $ids[$id] = true;
        }
    }
    render('labels', ['event' => $event, 'ids' => array_keys($ids), 'count' => $count], null);
}
