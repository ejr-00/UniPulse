# UniPulse

UniPulse is an AI-powered, multi-university student companion built for the CS341 Web Technologies final project. The application uses PHP, MySQL, HTML, CSS and vanilla JavaScript.

## Included modules

- Student registration, login and PHP session authentication
- Multi-university data model and university-scoped campus content
- Dashboard with timetable, task and event summaries
- Weekly timetable with manual entry and AI screenshot extraction
- Tasks with categories, priorities, due dates and completion tracking
- Campus event submissions and approval moderation
- Lost & Found listings with image uploads and private enquiries
- AI assistant grounded in the signed-in student's timetable, tasks and approved campus events
- Microsoft 365 / Outlook OAuth connection and inbox synchronization
- Notifications, account settings and audit logging
- Responsive dark interface with electric-blue accents

## Requirements

- PHP 8.1+ (8.2+ recommended)
- MySQL 8+ or MariaDB 10.5+
- Apache with `mod_rewrite` optional; cURL, PDO MySQL, OpenSSL, Fileinfo and JSON PHP extensions
- XAMPP is suitable for local development
- A Google Gemini API key for AI features
- A Microsoft Entra app registration for Outlook integration

## Local installation (XAMPP / Windows)

1. Copy the `unipulse` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import `database/schema.sql`.
4. Copy `.env.example` to `.env` in the project root.
5. Set `APP_KEY` to a long random secret. Set `APP_URL` to `http://localhost/unipulse/public`.
6. Set database values. Default XAMPP values are usually host `127.0.0.1`, port `3306`, database `unipulse`, user `root`, blank password.
7. Add your `GEMINI_API_KEY` to `.env` to enable timetable extraction, email analysis and the AI assistant. The included example uses `gemini-3.5-flash-lite`; change `GEMINI_MODEL` if you use another model available to your API key.
8. Open `http://localhost/unipulse/public`.
9. Register a test student account and select a university.

The SQL file creates three example university records (Ashesi, University of Ghana and KNUST). These are initial seed records and can be edited or expanded in the `universities` table.

## Outlook / Microsoft 365 setup

1. Register an application in Microsoft Entra ID.
2. Add a Web redirect URI matching `MICROSOFT_REDIRECT_URI` in `.env`, for example `http://localhost/unipulse/public/integrations/outlook-callback.php`.
3. Create a client secret and add the client ID, secret and tenant to `.env`.
4. Add delegated Microsoft Graph permissions `User.Read` and `Mail.Read`, plus `openid`, `profile` and `offline_access` for sign-in and refresh tokens.
5. Grant consent as required by the university tenant. Some universities restrict third-party OAuth applications; tenant administrator approval may be necessary.
6. Sign in to UniPulse, open Smart Mail and connect Outlook.

Tokens are stored encrypted using the application key. Keep `.env` out of GitHub and use HTTPS in deployment.

## AI setup

The AI service uses the Google Gemini `generateContent` API. Configure the API key with `GEMINI_API_KEY` and the model with `GEMINI_MODEL`. The service supports:

- Image-based timetable extraction into structured class records
- Student assistant responses using the student's timetable, tasks and approved events as context

The application does not train a model. AI output must be reviewed before timetable records are saved. The assistant is informational and does not directly modify student records.

## GitHub setup

Initialize Git in the project folder and commit the source. `.env` is excluded by `.gitignore`. Never commit API keys, Microsoft client secrets, real student data or production database exports.

```bash
git init
git add .
git commit -m "Initial UniPulse application"
```

## Important development / production notes

This is a working development foundation, not a production launch certification. Before public deployment:

- Implement real email ownership verification and university-specific identity verification. The current registration flow is for development/demo use and does not prove student status.
- Configure a secure public web root pointing to `public/`; do not expose the project root, `.env`, SQL files or application source through Apache.
- Use HTTPS, secure secrets, a least-privilege database account, backups and centralized error logging.
- Add rate limiting, account recovery, stronger moderation controls and retention/deletion workflows.
- Add event poster uploads and a complete claim resolution workflow.
- Add robust AI extraction confidence checks, duplicate detection and user confirmation for all proposed tasks/events.
- Review Microsoft Graph permissions and university tenant consent requirements.
- Add automated tests and conduct security testing before handling real student information.
- Review privacy, consent and data-processing requirements with each participating university.

## Project structure

```text
unipulse/
├── app/
│   ├── config/       # Environment and PDO database connection
│   ├── includes/     # Authentication, bootstrap and shared layout
│   └── services/     # AI and Microsoft Graph integrations
├── database/         # MySQL schema and seed university records
├── docs/             # Project documentation
├── public/           # Web root, pages, APIs, assets and uploads
├── .env.example
└── README.md
```

## Suggested demo sequence

1. Register and sign in.
2. Add a class manually, then import CAMU timetable screenshots with AI.
3. Add an assignment and mark it complete.
4. Submit a campus event and demonstrate that it appears in the university community.
5. Report a lost or found item and send an enquiry.
6. Ask the AI assistant about today's classes, deadlines and upcoming events.
7. Connect Outlook using a Microsoft account where the application has permission, then sync, analyze messages and confirm proposed tasks or campus events.

## Scheduled task reminders

The project includes `app/cron/task-reminders.php`, which creates in-app notifications for pending tasks due within 24 hours and within one hour. Configure Windows Task Scheduler to run it every 15 minutes using the PHP executable from XAMPP, with the script path `C:\xampp\htdocs\unipulse\app\cron\task-reminders.php`. On a Linux host, use a cron entry such as `*/15 * * * * /usr/bin/php /path/to/unipulse/app/cron/task-reminders.php`.

The current registration prototype checks that the email domain matches the selected university's configured domain. This is a basic domain gate, not proof of mailbox ownership. For a real multi-university launch, implement one-time email verification (and university-specific verification rules) before marking a student as verified. Some institutions use different domains for students, staff and alumni; configure those explicitly rather than assuming one domain.


## Interface themes and mobile layout
- The application remains dark by default (Vercel-inspired).
- Signed-in users can switch to light mode using the sun/moon control in the top bar.
- The selected theme is saved in that browser and restored on later visits.
- Responsive refinements improve navigation, cards, forms, timetable scrolling, chat and modal layouts on phones.
