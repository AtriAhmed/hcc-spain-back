# Spain email settings

`/admin/email-settings/` provides Spain-only templates in Spanish and English for certification applications, enquiries, certificate checks, feedback, complaints, and Saudi applications. Its email design is adapted from the Netherlands studio, with Spain branding, contact details and a Spanish flag.

Access requires the existing Spain administrator role (`role = 1`) and an admin API token. This uses the existing Spain authorization system and does not introduce Netherlands authority levels or permission packages.

Team notifications remain enabled by default. An empty recipient override preserves the previous routing: all existing users for the five standard forms, and users with `saudi = 1` for Saudi applications. A saved override replaces that list for the selected form. Client confirmations are available but disabled by default.

Admins can edit subjects, inbox previews, headings, paragraphs, button text, recipient explanations, field labels/order, brand colors/contact details, sender/reply addresses and delivery language. Desktop/mobile previews and HTML/plain-text exports do not send mail. Template text is escaped, variables are validated, and save-version checks protect concurrent edits. Client buttons use Spain's `/es/contact/information` or `/en/contact/information` route. The Saudi admin link uses `/admin/saudi-applies`.

The primary SMTP account stays in server configuration. An optional fallback account uses TEMPORARY_EMAIL and TEMPORARY_MAIL_PASSWORD (or MAIL_PASSWORD) on the configured SMTP host. Failed transport attempts are logged and do not discard form submissions. SMTP passwords are not exposed by the settings API.

Deployment: run `php artisan migrate --force` to create `email_settings`, then deploy the frontend. Before migration, existing form notifications still use the default Spain templates and original recipients. Editing settings requires the table. No data is copied from the Netherlands database.

Certificate reminders, reminder contacts, delivery tracking, cron commands, certificate printing and scan uploads are excluded from this change. Spain's certificate system and existing schedules are unchanged.

Verification: `php artisan test --filter=EmailSettingsTest`. Tests use a disposable in-memory database and fake mail.
