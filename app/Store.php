<?php
declare(strict_types=1);

/**
 * Flat-file storage. One folder per event, one folder per contribution:
 *
 *   data/events/<eventId>/event.json
 *   data/events/<eventId>/items/<itemId>/item.json
 *   data/events/<eventId>/items/<itemId>/feedback.json
 *   data/events/<eventId>/items/<itemId>/primary.jpg
 *   data/events/<eventId>/items/<itemId>/label.jpg
 *
 * Writes go to a temp file and are renamed into place, so a reader never sees
 * half a file. Read-modify-write (feedback) is serialised with flock().
 * Deleting moves folders to data/trash/ so mistakes can be undone by hand.
 */
final class Store
{
    /* ---------- paths ---------- */

    public static function eventDir(string $e): string
    {
        return DATA_DIR . "/events/$e";
    }

    public static function itemDir(string $e, string $i): string
    {
        return self::eventDir($e) . "/items/$i";
    }

    /* ---------- JSON primitives ---------- */

    public static function readJson(string $file, mixed $default = null): mixed
    {
        if (!is_file($file)) {
            return $default;
        }
        $d = json_decode((string) file_get_contents($file), true);
        return is_array($d) ? $d : $default;
    }

    public static function writeJson(string $file, array $data): void
    {
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException("Could not write $file");
        }
    }

    /** Run $fn while holding an exclusive lock tied to $file. */
    private static function withLock(string $file, callable $fn): mixed
    {
        $fh = fopen($file . '.lock', 'c');
        flock($fh, LOCK_EX);
        try {
            return $fn();
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    private static function trash(string $dir, string $label): void
    {
        if (is_dir($dir)) {
            rename($dir, DATA_DIR . '/trash/' . date('Ymd-His') . "-$label-" . random_id(4));
        }
    }

    /* ---------- events ---------- */

    public static function createEvent(array $data): string
    {
        do {
            $id = random_id(12);
        } while (is_dir(self::eventDir($id)));
        mkdir(self::eventDir($id) . '/items', 0775, true);
        $data['id'] = $id;
        $data['created'] = time();
        self::writeJson(self::eventDir($id) . '/event.json', $data);
        return $id;
    }

    public static function getEvent(string $id): ?array
    {
        return valid_id($id) ? self::readJson(self::eventDir($id) . '/event.json') : null;
    }

    public static function saveEvent(array $event): void
    {
        $event['updated'] = time();
        self::writeJson(self::eventDir($event['id']) . '/event.json', $event);
    }

    public static function listEvents(): array
    {
        $out = [];
        foreach (glob(DATA_DIR . '/events/*/event.json') ?: [] as $f) {
            if ($e = self::readJson($f)) {
                $e['item_count'] = count(glob(dirname($f) . '/items/*/item.json') ?: []);
                $out[] = $e;
            }
        }
        usort($out, fn($a, $b) => ($b['created'] ?? 0) <=> ($a['created'] ?? 0));
        return $out;
    }

    public static function deleteEvent(string $id): void
    {
        self::trash(self::eventDir($id), "event-$id");
    }

    /* ---------- items (contributions) ---------- */

    public static function getItem(string $e, string $i): ?array
    {
        return valid_id($i) ? self::readJson(self::itemDir($e, $i) . '/item.json') : null;
    }

    /**
     * Atomically reserve an item folder. mkdir() either creates it or fails,
     * so two people scanning the same label at once can't both claim it.
     */
    public static function claimItem(string $e, string $i): bool
    {
        if (!is_dir(self::eventDir($e) . '/items')) {
            mkdir(self::eventDir($e) . '/items', 0775, true);
        }
        return @mkdir(self::itemDir($e, $i), 0775);
    }

    public static function saveItem(array $item): void
    {
        $item['updated'] = time();
        self::writeJson(self::itemDir($item['event'], $item['id']) . '/item.json', $item);
    }

    /** All contributions in an event, oldest first, each with a 'rating' summary. */
    public static function listItems(string $e): array
    {
        $out = [];
        foreach (glob(self::eventDir($e) . '/items/*/item.json') ?: [] as $f) {
            if ($it = self::readJson($f)) {
                $fb = self::readJson(dirname($f) . '/feedback.json', []);
                $it['rating'] = self::ratingSummary($fb);
                $it['feedback_count'] = count($fb);
                $out[] = $it;
            }
        }
        usort($out, fn($a, $b) => ($a['created'] ?? 0) <=> ($b['created'] ?? 0));
        return $out;
    }

    public static function deleteItem(string $e, string $i): void
    {
        self::trash(self::itemDir($e, $i), "item-$e-$i");
    }

    /* ---------- feedback ---------- */

    public static function getFeedback(string $e, string $i): array
    {
        $fb = self::readJson(self::itemDir($e, $i) . '/feedback.json', []);
        usort($fb, fn($a, $b) => ($b['created'] ?? 0) <=> ($a['created'] ?? 0));
        return $fb;
    }

    /**
     * Add feedback. One entry per email address per contribution: posting again
     * replaces the earlier entry, so one person can't stack the average.
     * Returns true when it replaced an earlier entry.
     */
    public static function upsertFeedback(string $e, string $i, array $entry): bool
    {
        $file = self::itemDir($e, $i) . '/feedback.json';
        return self::withLock($file, function () use ($file, $entry) {
            $list = self::readJson($file, []);
            $replaced = false;
            foreach ($list as $k => $old) {
                if (strcasecmp($old['email'] ?? '', $entry['email']) === 0) {
                    $entry['id'] = $old['id'];
                    $list[$k] = $entry;
                    $replaced = true;
                }
            }
            if (!$replaced) {
                $entry['id'] = random_id(8);
                $list[] = $entry;
            }
            self::writeJson($file, array_values($list));
            return $replaced;
        });
    }

    public static function deleteFeedback(string $e, string $i, string $fid): void
    {
        $file = self::itemDir($e, $i) . '/feedback.json';
        self::withLock($file, function () use ($file, $fid) {
            $list = array_values(array_filter(self::readJson($file, []), fn($f) => ($f['id'] ?? '') !== $fid));
            self::writeJson($file, $list);
        });
    }

    public static function ratingSummary(array $feedback): array
    {
        $r = array_filter(array_map(fn($f) => (int) ($f['rating'] ?? 0), $feedback));
        return ['avg' => $r ? array_sum($r) / count($r) : null, 'count' => count($r)];
    }

    /* ---------- images ---------- */

    /**
     * Validate and store an uploaded image as <dir>/<base>.<ext>.
     * Returns the stored file name, or null if nothing was uploaded.
     * Throws RuntimeException with a message safe to show the user.
     */
    public static function saveImage(?array $file, string $dir, string $base): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException(in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'That photo is too large. Try a smaller one.'
                : 'The photo upload failed. Please try again.');
        }
        if ($file['size'] > (int) cfg('max_upload_mb', 15) * 1048576) {
            throw new RuntimeException('That photo is too large. Try a smaller one.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($exts[$mime])) {
            throw new RuntimeException('Please upload a JPG, PNG or WebP photo. (On iPhone, choose "Most Compatible" under Settings, Camera, Formats if this keeps happening.)');
        }

        foreach (glob("$dir/$base.*") ?: [] as $old) {
            unlink($old);
        }
        if (self::shrinkToJpeg($file['tmp_name'], $mime, "$dir/$base.jpg")) {
            return "$base.jpg";
        }
        $name = "$base.{$exts[$mime]}";
        if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
            throw new RuntimeException('The photo could not be saved. Please try again.');
        }
        return $name;
    }

    /**
     * Save several ingredient-label photos as label-<random>.<ext>.
     * All or nothing: if one file is rejected, the ones already saved in
     * this call are deleted before the error is passed on.
     */
    public static function saveLabelPhotos(array $files, string $dir): array
    {
        $saved = [];
        try {
            foreach ($files as $file) {
                do {
                    $base = 'label-' . random_id(6);
                } while (glob("$dir/$base.*"));
                $saved[] = self::saveImage($file, $dir, $base);
            }
        } catch (RuntimeException $e) {
            foreach ($saved as $name) {
                @unlink("$dir/$name");
            }
            throw $e;
        }
        return $saved;
    }

    /**
     * Safety net for photos the browser didn't shrink: re-encode large or
     * rotated images as a JPEG no bigger than max_image_px. Returns false
     * (keep the original) when GD is missing or no change is needed.
     */
    private static function shrinkToJpeg(string $src, string $mime, string $dest): bool
    {
        if (!extension_loaded('gd') || $mime === 'image/gif' || !($info = @getimagesize($src))) {
            return false;
        }
        [$w, $h] = $info;
        $max = (int) cfg('max_image_px', 1600);
        $orientation = 1;
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($src)['Orientation'] ?? 1);
        }
        if (max($w, $h) <= $max && $orientation === 1) {
            return false;
        }
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($src),
            'image/png'  => @imagecreatefrompng($src),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
            default      => false,
        };
        if (!$img) {
            return false;
        }
        $scale = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // flatten transparency onto white
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle) {
            $out = imagerotate($out, $angle, 0);
        }
        $ok = imagejpeg($out, $dest, 85);
        return $ok;
    }
}
