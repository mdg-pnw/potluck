<?php
declare(strict_types=1);

function home_page(): never
{
    if (is_admin()) {
        redirect('admin');
    }
    message_page((string) cfg('site_title', 'Potluck'),
        'Use the event link from your organizer to see what everyone is bringing.');
}

function event_page(array $event): never
{
    render('event', [
        'title' => $event['name'],
        'event' => $event,
        'items' => Store::listItems($event['id']),
    ]);
}

/** /<event>/<item>: show the contribution if it exists, otherwise the "add your contribution" form. */
function item_page(array $event, string $itemId, string $method): never
{
    $item = Store::getItem($event['id'], $itemId);

    if ($method === 'POST') {
        $item ? handle_feedback($event, $item) : handle_create($event, $itemId);
    }
    if ($item) {
        show_item($event, $item);
    }
    if (empty($event['open']) && !is_admin()) {
        message_page('Not accepting contributions', 'This event is no longer accepting new contributions.', 200, ['event' => $event]);
    }
    render('item_form', [
        'title'  => 'Add your contribution',
        'event'  => $event,
        'mode'   => 'create',
        'itemId' => $itemId,
        'item'   => [],
        'errors' => [],
    ]);
}

function show_item(array $event, array $item, array $errors = [], array $old = []): never
{
    render('item_view', [
        'title'  => $item['name'],
        'event'  => $event,
        'item'   => $item,
        'rating' => Store::ratingSummary(Store::getFeedback($event['id'], $item['id'])),
        'errors' => $errors,
        'old'    => $old,
    ]);
}

/**
 * Shared validation for the create and edit forms.
 * Returns [cleaned data, errors keyed by field name].
 */
function collect_item_fields(): array
{
    $errors = [];
    if (post_too_large()) {
        $errors['photo'] = 'Those photos were too large to upload. Try smaller ones.';
    }
    $d = [
        'name'        => post_str('name', 120),
        'brought_by'  => post_str('brought_by', 120),
        'email'       => post_str('email', 200),
        'ingredients' => post_str('ingredients', 3000),
        'description' => post_str('description', 1000),
        'contains'    => post_keys('contains', (array) cfg('allergens', [])),
        'suitable'    => post_keys('suitable', (array) cfg('diets', [])),
    ];
    if ($d['name'] === '') {
        $errors['name'] = 'Tell us what you brought.';
    }
    if ($d['brought_by'] === '') {
        $errors['brought_by'] = 'Add your name so people know who to thank.';
    }
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address so we can send your edit link.';
    }
    return [$d, $errors];
}

function handle_create(array $event, string $itemId): never
{
    if (empty($event['open']) && !is_admin()) {
        message_page('Not accepting contributions', 'This event is no longer accepting new contributions.');
    }
    if (post_str('website') !== '') { // honeypot field bots fill in
        redirect($event['id']);
    }

    [$data, $errors] = collect_item_fields();
    if (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE && !isset($errors['photo'])) {
        $errors['photo'] = 'Add a photo of your contribution.';
    }
    $form = fn(array $errors) => render('item_form', [
        'title' => 'Add your contribution', 'event' => $event, 'mode' => 'create',
        'itemId' => $itemId, 'item' => $data, 'errors' => $errors,
    ]);
    if ($errors) {
        $form($errors);
    }

    if (!Store::claimItem($event['id'], $itemId)) {
        flash('info', 'Someone already posted a contribution with this label. Grab a fresh label and scan that one.');
        redirect("{$event['id']}/$itemId");
    }

    $dir = Store::itemDir($event['id'], $itemId);
    [$labelFiles, $skipped] = limit_label_uploads(0);
    try {
        $photo = Store::saveImage($_FILES['photo'] ?? null, $dir, 'primary');
    } catch (RuntimeException $e) {
        rrmdir($dir); // release the label so they can retry
        $form(['photo' => $e->getMessage()]);
    }
    try {
        $labels = Store::saveLabelPhotos($labelFiles, $dir);
    } catch (RuntimeException $e) {
        rrmdir($dir);
        $form(['label_photos' => $e->getMessage()]);
    }

    $item = $data + [
        'id'           => $itemId,
        'event'        => $event['id'],
        'photo'        => $photo,
        'label_photos' => $labels,
        'edit_token'   => bin2hex(random_bytes(16)),
        'created'      => time(),
    ];
    Store::saveItem($item);

    if (send_edit_link($event, $item)) {
        flash('success', "Thanks! Your contribution is posted. We emailed a private link to {$item['email']} so you can edit it and read feedback.");
    } else {
        flash('warning', "Your contribution is posted, but we couldn't send the email. Bookmark this private link to edit your contribution and read feedback:", edit_url($item, true));
    }
    skipped_labels_notice($skipped);
    redirect("{$event['id']}/$itemId");
}

/**
 * The ingredient-label uploads in this request, cut to the configured limit.
 * $alreadyKept is how many label photos the contribution keeps from before.
 * Returns [files to save, how many were left out].
 */
function limit_label_uploads(int $alreadyKept): array
{
    $files = uploaded_files('label_photos');
    $room = max(0, (int) cfg('max_label_photos', 6) - $alreadyKept);
    return [array_slice($files, 0, $room), max(0, count($files) - $room)];
}

function skipped_labels_notice(int $skipped): void
{
    if ($skipped > 0) {
        $max = (int) cfg('max_label_photos', 6);
        flash('info', "Contributions can have up to $max ingredient photos, so $skipped " . ($skipped === 1 ? "photo wasn't" : "photos weren't") . ' added.');
    }
}

function send_edit_link(array $event, array $item): bool
{
    $body = "Hi {$item['brought_by']},\n\n"
        . "Thanks for bringing {$item['name']} to {$event['name']}!\n\n"
        . "Your contribution's public page:\n" . abs_url("{$event['id']}/{$item['id']}") . "\n\n"
        . "Your private link to edit the listing and read feedback (keep this to yourself):\n"
        . edit_url($item, true) . "\n\n"
        . "We won't share your email address or use it for anything else.\n";
    return Mailer::send($item['email'], "Your contribution to {$event['name']}", $body);
}

function handle_feedback(array $event, array $item): never
{
    if (post_str('website') !== '') {
        redirect("{$event['id']}/{$item['id']}");
    }
    $old = [
        'fb_name'    => post_str('fb_name', 80),
        'fb_email'   => post_str('fb_email', 200),
        'fb_rating'  => (int) ($_POST['fb_rating'] ?? 0),
        'fb_message' => post_str('fb_message', 2000),
    ];
    $errors = [];
    if ($old['fb_name'] === '') {
        $errors['fb_name'] = 'Add your name.';
    }
    if (!filter_var($old['fb_email'], FILTER_VALIDATE_EMAIL)) {
        $errors['fb_email'] = 'Enter a valid email address.';
    }
    if ($old['fb_rating'] < 1 || $old['fb_rating'] > 5) {
        $errors['fb_rating'] = 'Pick a star rating.';
    }
    if ($errors) {
        show_item($event, $item, $errors, $old);
    }

    $replaced = Store::upsertFeedback($event['id'], $item['id'], [
        'name'    => $old['fb_name'],
        'email'   => $old['fb_email'],
        'rating'  => $old['fb_rating'],
        'message' => $old['fb_message'],
        'created' => time(),
    ]);

    if (cfg('mail.notify_owner_on_feedback', true)) {
        $body = "Hi {$item['brought_by']},\n\n"
            . "{$old['fb_name']} left feedback on your {$item['name']} at {$event['name']}:\n\n"
            . str_repeat('*', $old['fb_rating']) . " ({$old['fb_rating']} of 5)\n"
            . ($old['fb_message'] !== '' ? "\"{$old['fb_message']}\"\n" : '')
            . "\nSee all your feedback here:\n" . edit_url($item, true) . "\n";
        Mailer::send($item['email'], "New feedback on your {$item['name']}", $body);
    }

    flash('success', $replaced ? 'Thanks! We updated your earlier feedback.' : 'Thanks for the feedback!');
    redirect("{$event['id']}/{$item['id']}");
}

/** The contributor's private page (or an admin's) for editing a contribution and reading feedback. */
function item_edit(array $event, string $itemId, string $method): never
{
    $item = Store::getItem($event['id'], $itemId) ?? not_found("That contribution doesn't exist (it may have been removed).");
    $token = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
    $admin = is_admin();
    if (!$admin && ($token === '' || !hash_equals((string) ($item['edit_token'] ?? ''), $token))) {
        message_page('Link not valid', "This edit link isn't valid. Use the link from your email, or ask the organizer.", 403, ['event' => $event]);
    }
    $back = "{$event['id']}/{$item['id']}/edit" . ($admin ? '' : '?t=' . urlencode($token));
    $view = fn(array $item, array $errors) => render('item_form', [
        'title' => 'Edit ' . $item['name'], 'event' => $event, 'mode' => 'edit',
        'itemId' => $item['id'], 'item' => $item, 'errors' => $errors, 'token' => $token,
        'feedback' => Store::getFeedback($event['id'], $item['id']),
    ]);

    if ($method === 'POST') {
        if ($admin) {
            require_csrf();
        }
        [$data, $errors] = collect_item_fields();
        $merged = array_merge($item, $data);
        if ($errors) {
            $view($merged, $errors);
        }
        $dir = Store::itemDir($event['id'], $item['id']);

        // Label photos: drop the ones ticked for removal, then add new ones
        // into the room that frees up.
        $current = label_photos($item);
        $remove = array_values(array_intersect($current, (array) ($_POST['remove_labels'] ?? [])));
        $keep = array_values(array_diff($current, $remove));
        [$labelFiles, $skipped] = limit_label_uploads(count($keep));

        // New label photos first: they're easy to roll back. Replacing the
        // main photo overwrites the old file, so it goes last.
        try {
            $added = Store::saveLabelPhotos($labelFiles, $dir);
        } catch (RuntimeException $e) {
            $view($merged, ['label_photos' => $e->getMessage()]);
        }
        try {
            if ($p = Store::saveImage($_FILES['photo'] ?? null, $dir, 'primary')) {
                $merged['photo'] = $p;
            }
        } catch (RuntimeException $e) {
            foreach ($added as $name) {
                @unlink("$dir/$name");
            }
            $view($merged, ['photo' => $e->getMessage()]);
        }
        foreach ($remove as $name) {
            @unlink("$dir/" . basename($name));
        }
        $merged['label_photos'] = array_merge($keep, $added);
        unset($merged['label_photo']); // older single-photo field
        Store::saveItem($merged);
        flash('success', 'Saved.');
        skipped_labels_notice($skipped);
        redirect($back);
    }
    $view($item, []);
}

/** Serve a stored photo. $name is its file name without the extension. */
function item_media(array $event, string $itemId, string $name): never
{
    $item = Store::getItem($event['id'], $itemId) ?? not_found();
    $file = null;
    // Only files the record lists can be served, never arbitrary names.
    foreach (array_merge([$item['photo'] ?? null], label_photos($item)) as $f) {
        if ($f && pathinfo($f, PATHINFO_FILENAME) === $name) {
            $file = $f;
        }
    }
    $path = $file ? Store::itemDir($event['id'], $itemId) . '/' . basename($file) : '';
    if (!$path || !is_file($path)) {
        not_found();
    }
    header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: public, max-age=604800'); // URLs carry ?v=<mtime>, so caching is safe
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}
