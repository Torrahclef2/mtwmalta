# Made To Worship Malta 2026

Laravel 13 / PHP 8.3, Blade, Bootstrap 5, vanilla JavaScript. The repository was empty before implementation. Event settings are in `config/mtw.php`. No public account creation is enabled.

## Setup

1. Run `composer install` and copy `.env.example` to `.env`; run `php artisan key:generate`.
2. Set `APP_NAME`, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`. Set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` for your provisioned MySQL/MariaDB database. Local verification uses SQLite.
3. Set `QUEUE_CONNECTION=database`. Configure `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` and the transport scheme supported by `config/mail.php`. Never commit credentials.
4. Run `php artisan migrate --force`. Point the web server document root to `public/`; allow writes to storage and bootstrap/cache. Use HTTPS and `SESSION_SECURE_COOKIE=true`.
5. Create an organiser using `php artisan tinker`: `$u = new App\Models\User; $u->name = 'Organiser'; $u->email = 'your-email'; $u->password = Illuminate\Support\Facades\Hash::make('your-strong-password'); $u->is_admin = true; $u->save();`. Sign in at `/login`. Admin privilege is explicitly assigned, never accepted from a public form.
6. Run `php artisan queue:work --tries=3 --timeout=60` under a process supervisor. Restart workers after deployments with `php artisan queue:restart`. Inspect `php artisan queue:failed`; resolve SMTP issues before `queue:retry`. Email status `sent` means SMTP transport accepted the message, not inbox delivery. Failed dispatches can be retried from Tinker using `App\Jobs\SendConfirmation::dispatch($registrationId)` after fixing the queue.

## Verification

Run `php artisan test`, `vendor/bin/pint --test`, and `php artisan view:cache`. No frontend compilation is required: the application uses public/mtw.css and CDN Bootstrap/Icons/fonts. The starter Vite files are unused. For deployments with a restrictive CSP or offline requirements, self-host these assets.

## Deployment checklist

- Configure production database, SMTP, HTTPS, secure cookies and queue supervision.
- Back up the database, run migrations, cache configuration/views, restart workers.
- Test real SMTP and registration, organiser login, check-in and CSV download.
- Confirm date/venue in config/mtw.php and provide an organiser privacy contact before launch. Set an operational data retention/deletion policy and restrict database/backups to authorised staff.
- Keep attendee pages uncached at the proxy; use private session cookies. Confirmation access requires the registering browser session. CSV export includes personal data and is admin-only.
- No photography was provided; the visual design uses CSS gradients. No invented social/contact links are published.

## Files

Feature code: routes/web.php; config/mtw.php; app/Models/Registration.php; app/Http/Requests/RegisterRequest.php; app/Jobs/SendConfirmation.php; app/Mail/Confirmation.php; database/migrations/2026_12_17_000001_create_registrations_table.php; resources/views/{layout,landing,confirmation,login,admin,detail}.blade.php; resources/views/emails/*; public/mtw.css; tests/Feature/MtwTest.php. Remaining files form the standard Laravel application scaffold.

## QR confirmation email

Registration queues the branded HTML/plain-text confirmation with an embedded PNG QR pass. QR generation uses endroid/qr-code locally; PHP GD must be enabled on queue workers. No attendee information is sent to external QR services. Set APP_URL to the public HTTPS address before running workers so codes link to the correct site. The QR contains an admin URL with the random registration reference; only authorised organisers may view it. Scanning is read-only; use the existing check-in button to confirm arrival. Logo and QR images are embedded as MIME attachments, with the printed reference as a fallback. Prayer requests are never included in the pass or email.

Run `php artisan queue:work --tries=3` to process registrations after configuring SMTP. Real inbox delivery and email-client rendering must be verified with your mail provider. No live confirmation was sent during development.

## Organiser dashboard

Visit `/login` to sign in, then `/admin`. Create your first administrator with `php artisan mtw:admin`; the command prompts for name, email and a password of at least 12 characters without echoing the password. Existing users are not automatically promoted. The dashboard includes attendance progress, registration totals, prayer-request filtering, queue/failure counts, date and text filters, paginated attendee records and CSV download. Prayer text is visible only in the protected detail page and is excluded from CSV. Attendee responses send private/no-store caching headers. QR scans return to the requested attendee record after login.

## Email all registered guests

Open Admin → Email guests (`/admin/emails`). Enter a plain-text subject and message, review the draft, then tick the confirmation checkbox to queue the update for all currently registered guests. Messages are sent individually using the branded HTML/plain-text template, without prayer requests. A campaign can only be submitted once. Delivery history shows queued, sent and failed counts; sent means accepted by the configured transport. Requires configured SMTP and `php artisan queue:work --tries=3`. The new migration adds guest_emails and guest_email_recipients. Worker failures use the standard failed-jobs mechanism; resolve the transport issue before retrying failed jobs. Dispatch failures are recorded as failed and can be re-dispatched using `App\Jobs\SendGuestUpdate::dispatch($recipientId)` by an operator. No live broadcasts were sent during development.
