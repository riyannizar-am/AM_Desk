# AM Desk Deployment Guide

Follow these steps to deploy AM Desk (internal accounts task tracker) to your Hostinger environment.

## 1. Database Setup (Hostinger)
1. Log in to your **Hostinger Control Panel (hPanel)**.
2. Navigate to **Databases** > **MySQL Databases**.
3. Create a new database:
   - **Database Name**: `u970943961_AM_desk` (or your preferred name)
   - **Username**: `u970943961_AM_desk`
   - **Password**: `AM_desk@123`
4. Open **phpMyAdmin** for this database.
5. Import the following SQL files in order:
   - `schema.sql` (Phase 0 tables)
   - `phase1.sql` (Events & templates)
   - `phase5.sql` (Automation logs)

## 2. File Upload
1. Use the **Hostinger File Manager** or an **FTP client** (like FileZilla).
2. Upload the entire `AM_Desk` folder into your `public_html` directory (so the path is `amaudiovisuals.com/AM_Desk`).
3. Ensure the `api/` folder is uploaded as it contains critical backend functions.

## 3. Configuration
1. Open `includes/config.php` on the server.
2. Verify the following constants:
   - `BASE_URL` should be `'/AM_Desk'`.
   - `WEBHOOK_SECRET` is set to `'AMDESK_WEBHOOK_2025'`.
   - Database credentials match what you created in Step 1.

## 4. Setup Automated Fixed Events (Cron Job)
To ensure fixed events (like Salary Processing) are created every month:
1. In hPanel, go to **Advanced** > **Cron Jobs**.
2. Create a new Cron Job:
   - **Type**: PHP
   - **Command**: `/usr/bin/php /home/u970943961/domains/amaudiovisuals.com/public_html/AM_Desk/auto_create_fixed_events.php`
   - **Schedule**: Custom (`0 8 1 * *`) — This runs at 8:00 AM on the 1st of every month.

## 5. Connecting AWS Webapp
Configure your AWS webapp to send a `POST` request to:
`https://amaudiovisuals.com/AM_Desk/webhook.php`

**Headers required:**
- `Content-Type: application/json`
- `X-Webhook-Secret: AMDESK_WEBHOOK_2025`

## 6. End-to-End Testing
1. **Login**: Visit `amaudiovisuals.com/AM_Desk`. Use `riyan` / `amoffice@137137`.
2. **Template Check**: Go to **Templates**. Select an event type and verify the substeps.
3. **Webhook Test**: Use Postman to send a test payload to the webhook URL. Check if the event appears on the Dashboard.
4. **Member Action**: Log in as a member, mark a step as **Done**. Log in as another member of the same group and **Crosscheck** it.
5. **Auto-Close**: Complete all steps in an event and verify it moves to the **Closed Tickets Archive**.

## 7. Default Credentials
- **Admin**: `riyan` / `amoffice@137137`
- **New Members**: Create them via **Admin Panel > System Settings**. Default password for new users is `amoffice@137137`.

---
*AM Desk — Built for AM Audiovisuals Internal Accounts Workflow.*
