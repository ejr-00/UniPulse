# UniPulse Architecture

## Request flow

Browser (HTML/CSS/vanilla JavaScript) -> PHP pages and JSON endpoints -> application services -> MySQL / external APIs.

## Tenant isolation

Every user belongs to one university. University-specific content such as campus events and lost-and-found listings is queried using the authenticated user's `university_id`. Personal data is scoped by the authenticated `user_id`.

## Main entities

- `universities`: tenant records and verification configuration
- `users`: student and moderator accounts
- `timetable_classes`: recurring weekly sessions
- `tasks`: student deadlines and reminders
- `events`: university events and moderation status
- `lost_items` / `lost_item_claims`: item reports and private enquiries
- `email_connections` / `email_messages`: OAuth credentials and synchronized message metadata
- `notifications`: in-app notifications
- `audit_logs`: account activity trail

## AI boundaries

The AI service interprets screenshots and answers questions using context retrieved by PHP. The model does not connect directly to MySQL and cannot execute arbitrary database actions. User confirmation is required before timetable extraction is persisted.
