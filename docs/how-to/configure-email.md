# How to set up email

Potluck sends two kinds of plain-text email:

- the contributor's **private edit link** after they post a contribution, and
- a **feedback notification** to the contributor when someone rates their contribution (optional).

Both go through SMTP using the bundled PHPMailer library.

## 1. Get an SMTP mailbox

Create a mailbox on a domain you control, for example `potluck@example.com`, with your email or hosting provider. Note its:

- SMTP server name (for example `smtp.example.com`)
- port and encryption (usually 465 with SSL, or 587 with STARTTLS)
- username (often the full address) and password

Using a real mailbox on your own domain matters. Mail "from" a domain that didn't authorize your server is likely to land in spam or be rejected.

## 2. Fill in the config

In `app/config.php`:

```php
'mail' => [
    'from_email'  => 'potluck@example.com',
    'from_name'   => 'Potluck',
    'smtp_host'   => 'smtp.example.com',
    'smtp_port'   => 465,
    'smtp_secure' => 'ssl',        // 'ssl' for 465, 'tls' for 587
    'smtp_user'   => 'potluck@example.com',
    'smtp_pass'   => 'your-mailbox-password',
    'notify_owner_on_feedback' => true,
],
```

If `from_email` is blank, the app uses `smtp_user` as the sender.

## 3. Send a test

1. Create a test event and open any label URL, such as `/<event>/test1`.
2. Post a contribution using your own email address.
3. Check your inbox and spam folder.

If the email can't be sent, the app still saves the contribution and shows the edit link on screen, so nobody gets locked out.

## Troubleshooting

Every attempt is logged to `data/logs/mail.log`:

```
2026-12-03T15:52:50-08:00 sent to alex@example.com: Your contribution to Practice Potluck
2026-12-03T15:53:10-08:00 FAILED to sam@example.com: SMTP Error: Could not authenticate.
```

| Log message | Likely cause |
|---|---|
| `NOT SENT ... set mail.from_email` | No sender address configured. |
| `Could not authenticate` | Wrong username or password. Many providers need the full address as the username. |
| `Could not connect to SMTP host` | Wrong host or port, or your server's firewall blocks outbound SMTP. |
| Connection hangs, then times out | Port and encryption don't match. Try 465 with `ssl` or 587 with `tls`. |
| Sent, but lands in spam | Make sure the sender domain has SPF and DKIM records that include your SMTP provider. |

## Turn off feedback notifications

Set `'notify_owner_on_feedback' => false`. Contributors can still read feedback any time through their edit link.

## Use PHP mail() instead of SMTP

Leave `smtp_host` blank and the app falls back to PHP's `mail()` function. This only works if your server has a working local mail transfer agent, and messages are much more likely to be marked as spam.
