<?php
declare(strict_types=1);

/*
 * SAMPLE CONFIGURATION
 * Copy this file to config.php and fill in your own values.
 * config.php is listed in .gitignore so passwords are never pushed to GitHub.
 */
define('APP_NAME', 'USTED Hostel Booking System');
define('BASE_URL', '/usted_hostel_booking_system'); // Use '' if the site is in the web root; change if your folder name is different.
define('DB_HOST', '127.0.0.1');   // If MySQL uses another port, e.g. XAMPP on 3307: '127.0.0.1;port=3307'
define('DB_NAME', 'usted_hostel_db');
define('DB_USER', 'root');        // On live hosting, use the database user you created.
define('DB_PASS', '');            // Default XAMPP password is blank. Never commit a real password.
define('APP_TIMEZONE', 'Africa/Accra');

date_default_timezone_set(APP_TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
