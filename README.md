# USTED Hostel Booking and Management System

A PHP + MySQL academic project prototype for university-owned hostel accommodation.

## Features
- Student registration, login and dashboard
- Hostel directory and room listings
- Automatic first-come, first-served booking
- Supports whole-room booking and individual-bed booking
- Database transaction and row locking to reduce double-booking risk
- Student booking history and cancellation
- Admin dashboard, hostel management, room inventory and booking reports
- In-app notifications
- Optional Twilio SMS integration hook

## Requirements
- Windows laptop
- XAMPP (Apache + MySQL)
- PHP 8.0 or later recommended
- MySQL/MariaDB with InnoDB support
- Modern web browser

## Installation with XAMPP
1. Extract the ZIP file.
2. Copy the folder `usted_hostel_booking_system` into `C:\xampp\htdocs\`.
3. Open XAMPP Control Panel and start **Apache** and **MySQL**.
4. Open `http://localhost/phpmyadmin`.
5. Choose **Import**, select `database.sql` from this folder and import it.
6. Open `config.php`. The default settings are for XAMPP:
   - DB_HOST: `127.0.0.1`
   - DB_NAME: `usted_hostel_db`
   - DB_USER: `root`
   - DB_PASS: blank
   If your MySQL has a password, enter it in DB_PASS.
7. Visit `http://localhost/usted_hostel_booking_system/setup.php`.
8. Sign in using:
   - Email: `admin@usted.edu.gh`
   - Password: `Admin@123`
9. After setup, delete or rename `setup.php` and change the default administrator password by updating the account through a secure password-management process. Do not use the default password in a live deployment.
10. Add the verified university-owned hostel names and rooms from the admin dashboard.

## Student test
1. Register a student account using a unique student ID and email.
2. Sign in as the administrator and add a hostel.
3. Add rooms under that hostel.
4. Choose `Individual beds in shared room` to allow multiple students to book separate beds, or `Entire room` for one reservation per room.
5. Sign out and sign in as a student.
6. Browse hostels, open the room list and click **Book now**.
7. Open **My bookings** to view the booking reference or cancel the reservation.

## Booking logic
- A student must be signed in.
- One active confirmed booking per student is enforced by the application.
- The application locks the student and room rows inside a database transaction.
- For whole-room booking, only one confirmed reservation can exist for that room.
- For bed booking, the application assigns the first unoccupied bed number.
- A successful reservation is confirmed immediately and an in-app notification is created.
- Cancellation changes the booking status and releases the room/bed for future reservations.

## Optional SMS integration
The project includes an optional Twilio integration hook in `includes/functions.php`. To enable real SMS, add these constants to `config.php` using credentials from a Twilio account and ensure PHP cURL is enabled:
```php
define('TWILIO_SID', 'your_account_sid');
define('TWILIO_TOKEN', 'your_auth_token');
define('TWILIO_FROM', '+10000000000');
```
A student phone number must be stored in international format. Without these values, the system uses in-app notifications only. Do not put real API credentials in a public GitHub repository.

## Important academic-project notes
- This is a functional prototype, not an official USTED platform.
- Only add hostel names, room details, prices, allocation conditions and cancellation policies after checking official university information.
- The sample administrator and room/hostel records are not real university data.
- The prototype does not process real accommodation payments.
- Before public deployment, add password reset, email verification, rate limiting, audit logging, stricter admin user management, HTTPS, backup automation and a university-approved privacy policy.
- Test simultaneous booking attempts with at least two student accounts before demonstration.
