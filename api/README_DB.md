Database initialization

If you haven't created the database and bookings table yet, use one of the following options:

1) phpMyAdmin (recommended on shared hosting)
- Log into cPanel -> phpMyAdmin
- Select your database (or create one first)
- Import `db/schema.sql` or paste the SQL from that file and run it.

2) Run the included PHP helper on the host
- Edit `api/config.php` and set `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` correctly.
- From your server or via browser run:

```bash
php api/init_db.php
# or open https://yourdomain.co.za/api/init_db.php
```

The script will attempt to create the database (if allowed) and the `bookings` table and will add missing `ip` and `mail_sent` columns if necessary.

3) CLI (MySQL client)

```bash
mysql -u user -p database_name < db/schema.sql
```

After creating the table, try a booking from the site and check `api/db_test.php` for connectivity issues.
