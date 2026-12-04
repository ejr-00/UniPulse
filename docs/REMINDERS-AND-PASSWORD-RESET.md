# Password reset and task reminders

## Apply database update
Import `database/feature-updates.sql` into the existing `unipulse` database. Do not re-import `schema.sql` because it drops and recreates tables.

## Password reset email
The reset flow uses PHP `mail()`. Configure a working SMTP/sendmail transport for PHP on the host before production. In local development (`APP_ENV=local`), if mail delivery is unavailable, the request page displays a development-only reset link. Set `APP_ENV=production` before deployment; reset links will never be displayed on-screen. Links expire after 30 minutes and only the SHA-256 token hash is stored.

## Automatic task reminders
Run `app/cron/task-reminders.php` every 15 minutes using Windows Task Scheduler on XAMPP or cron on Linux. Windows Task Scheduler action: Program `C:\xampp\php\php.exe`; arguments `C:\xampp\htdocs\unipulse\app\cron\task-reminders.php`. Set the task to repeat every 15 minutes indefinitely. The script is CLI-only and creates in-app notifications at 24 hours and 1 hour before a pending task deadline.
