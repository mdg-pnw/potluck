# How to back up, restore and recover

All of the app's state lives in the `data/` folder, and your settings live in `app/config.php`. Those are the only two things you need to keep.

## Back up

Copy the `data/` folder while the app is running. Every file is written atomically, so a copy never catches a half-written record.

```sh
tar -czf potluck-backup-$(date +%F).tar.gz data app/config.php
```

To back up on a schedule, put that command in a cron job and copy the archive somewhere off the server.

## Restore everything

1. Stop accepting traffic, or put the site in maintenance mode, if it's busy.
2. Replace the `data/` folder (and `app/config.php`) with the backed-up copies.
3. Check that the PHP user can still write to `data/`.

## Restore a deleted contribution or event

Deleting from the admin pages moves folders into `data/trash/` with a timestamped name:

```
data/trash/20261203-155309-item-<event>-<contribution>-aet9
data/trash/20261203-160012-event-<event>-hsum
```

To restore a contribution, move its folder back and rename it to the contribution ID:

```sh
mv data/trash/20261203-155309-item-<event>-<contribution>-aet9 data/events/<event>/items/<contribution>
```

To restore an event:

```sh
mv data/trash/20261203-160012-event-<event>-hsum data/events/<event>
```

The trash is never emptied automatically. Delete old entries yourself when you're sure you don't need them.

## Reset the admin password

Delete `data/admin.json`, then visit `/admin`. You'll be asked to choose a new password. Events and contributions aren't affected.

Do this when you can visit `/admin` straight away, because anyone who opens it first can set the password.

## Move to a new server

1. Deploy the app on the new server. See [Deploy to a web server](deploy.md).
2. Copy `data/` and `app/config.php` across.
3. If the address changed, update `base_url`.

Printed labels contain the old address, so if the domain changes you'll need to redirect the old domain or reprint the labels. Emailed edit links have the same problem.
