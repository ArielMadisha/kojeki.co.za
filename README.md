# Kojeki - Auto Mechanic (Static)

This is a minimal static scaffold for an auto mechanic website with a client-side chat agent called **Ask Jeki**.

Quick start:

1. Open `index.html` in your browser.
2. Use the chat widget (bottom-right) to ask about issues or say `book` to start a booking flow.

Notes:
- Bookings are stored locally in `localStorage` under `jeki_bookings` (no server included).
- After a booking completes Ask Jeki responds: "Your car has been booked please contact this number +27 (60) 633-5115 for follow-up".
- Bookings are stored locally in `localStorage` under `jeki_bookings` by default.

Server-side bookings (MySQL + PHP)
- I added a minimal PHP API to persist bookings to MySQL: `api/book.php` and DB helper `api/config.php`.
- SQL to create the `bookings` table (run in your Afrihost MySQL database):

```sql
CREATE TABLE bookings (
	id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    contact VARCHAR(100) NOT NULL,
    car VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

Deployment steps for Afrihost shared hosting:
1. Create a MySQL database in your Afrihost control panel and note the host/user/password/database.
2. Upload the site files (including the `api/` folder) to your public web directory (usually `public_html` or `www`).
3. Edit `api/config.php` and set `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` to your DB credentials.
4. Run the `CREATE TABLE` statement in phpMyAdmin (Afrihost provides phpMyAdmin) to create the `bookings` table.
5. Test the booking flow by opening `index.html` and using the chat to book — the chatbot will POST to `/api/book.php`.

Additional setup for SMTP / PHPMailer and rate-limiting

- To enable SMTP via PHPMailer (recommended for reliable delivery):
	1. Install Composer on your development machine (if you don't have it): https://getcomposer.org/
	2. From the project root run:

```bash
composer require phpmailer/phpmailer
```

	3. Upload the generated `vendor/` folder to your server alongside `api/`.
	4. Edit `api/config.php` and set `USE_SMTP` to `true`, then fill `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`, `SMTP_PORT`, `SMTP_SECURE`, and set `EMAIL_TO` / `EMAIL_FROM`.

If you prefer I can add the Composer files here so you can run the install on your server or locally. To make it easier I added `composer.json` and `api/composer-install.sh` to this project — run `composer require phpmailer/phpmailer` in the project root (or run `api/composer-install.sh`). After that upload `vendor/` to `api/vendor/` on your cPanel.

Replacing the shim with the real PHPMailer (recommended)
- I removed the temporary lightweight shim. Install the official PHPMailer via Composer and upload the `vendor/` directory to `api/vendor/`.
- Steps (local machine with Composer):

```bash
# from project root
composer require phpmailer/phpmailer
# then upload the generated vendor/ folder to api/vendor/ on your cPanel
```

Database (you said you don't see the database)
- On cPanel:
	1. Log into cPanel and open "MySQL® Databases".
	2. Create a new database (name it e.g. `kojeki_workshop`).
	3. Create a new database user and set a strong password.
	4. Add the user to the database and grant ALL PRIVILEGES.
	5. Open `phpMyAdmin` (also available in cPanel), select the new database and run the SQL below to create the `bookings` table:

```sql
CREATE TABLE bookings (
	id INT AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(255) NOT NULL,
	contact VARCHAR(100) NOT NULL,
	car VARCHAR(255) NOT NULL,
	ip VARCHAR(45) NULL,
	mail_sent TINYINT(1) DEFAULT 0,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

- Update `api/config.php` with the DB credentials you created (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`). On cPanel the DB host is usually `localhost`.
- After updating credentials you can test the connection by visiting `https://yourdomain.co.za/api/db_test.php` which will return JSON with success/time if the DB is reachable.

- The booking endpoint will attempt to auto-add two columns to the `bookings` table if they do not exist: `ip` (VARCHAR(45)) and `mail_sent` (TINYINT). If you prefer to add them manually run:

```sql
ALTER TABLE bookings ADD COLUMN ip VARCHAR(45) NULL;
ALTER TABLE bookings ADD COLUMN mail_sent TINYINT(1) DEFAULT 0;
```

- Rate limiting: the API enforces a limit of 5 bookings per IP per hour by default. You can change `$max_per_hour` in `api/book.php`.

If the server is unreachable, Ask Jeki will save the booking to `localStorage` as a fallback. If you'd like I can add:
- an admin page to view bookings on the server,
- email notifications on booking,
- or a simple authentication for viewing bookings.
