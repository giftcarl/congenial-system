# Peak Pulse Gym — Run Locally on Your PC

This is a PHP + MySQL website (registration, login, member dashboard).
Because it uses PHP and a database, it **cannot** be opened by double-clicking
the `.html`/`.php` files in a browser — it needs a local server. The easiest
way is **XAMPP** (free, works on Windows/Mac/Linux).

## 1. Install XAMPP
1. Download XAMPP from https://www.apachefriends.org
2. Install it, then open the **XAMPP Control Panel**.
3. Click **Start** next to both **Apache** and **MySQL**. Both rows should turn green.

## 2. Copy the website files
1. Go to your XAMPP installation folder, then into `htdocs`
   (e.g. `C:\xampp\htdocs` on Windows, `/Applications/XAMPP/htdocs` on Mac).
2. Create a new folder called `peakpulsegym`.
3. Copy **all** the files from this package into that folder:
   - `index.html`
   - `register.php`
   - `login.php`
   - `dashboard.php`
   - `db_connect.php`
   - `setup.sql`
   - `imggym.png`

Your folder should look like:
```
htdocs/
  peakpulsegym/
    index.html
    register.php
    login.php
    dashboard.php
    db_connect.php
    setup.sql
    imggym.png
```

## 3. Create the database
1. Open your browser and go to: http://localhost/phpmyadmin
2. Click **Import** in the top menu.
3. Click **Choose File**, select `setup.sql` from this package.
4. Click **Go** at the bottom. This creates the `peak_pulse_gym` database
   and the `members` table automatically.

(Alternative: open the **SQL** tab in phpMyAdmin, paste the contents of
`setup.sql`, and click **Go**.)

## 4. Open the website
Go to: **http://localhost/peakpulsegym/index.html**

That's it — registration, login, and the dashboard will now work with real
data stored in MySQL.

## Default database credentials
`db_connect.php` is already configured for a fresh XAMPP install:
- Host: `localhost`
- Username: `root`
- Password: *(empty)*
- Database: `peak_pulse_gym`

If your MySQL has a different username/password (common on MAMP or a
custom install), open `db_connect.php` and update these lines near the top:
```php
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'peak_pulse_gym');
```

## Troubleshooting
- **"Service Temporarily Unavailable" message** → MySQL isn't running in
  XAMPP, or the credentials in `db_connect.php` don't match your setup.
  Start MySQL in the XAMPP Control Panel and re-check step 4 above.
- **Blank white page** → Open XAMPP's `php_error_log` (Control Panel →
  Apache → Logs) to see the exact PHP error line.
- **"Table 'peak_pulse_gym.members' doesn't exist"** → Step 3 (importing
  `setup.sql`) wasn't completed — go to phpMyAdmin and import it.
- **Images not showing** → Make sure `imggym.png` was copied into the same
  `peakpulsegym` folder as `index.html`.
- **Port 80/3306 already in use** → Another program (like Skype or another
  local server) may be using that port. In XAMPP Control Panel, click
  **Config** next to Apache/MySQL to change the port, or close the
  conflicting program.

## What was fixed in this version
- `login.php` had a corrupted line (`require_once '';{`) that broke the
  entire page with a fatal PHP syntax error — this is now fixed so the
  "already logged in" redirect works correctly.
- `index.html`'s navigation and hero buttons were pointing to the old
  static `register.html` / `login.html` pages instead of the working
  `register.php` / `login.php` pages — now all links are consistent.
