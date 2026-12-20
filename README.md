# Group 24: USTED Hostel Management System

> Students can browse university hostels, book a room or bed and pay their fees online, so that accommodation is allocated fairly, quickly and without queues, while administrators see every booking and payment in one place.

## The problem
Students looking for hostel accommodation often have to queue at the hostel office, ask around for free rooms and depend on paper lists or phone calls. They cannot easily see which rooms or beds are still free, two students can be promised the same space, and the office has no single record of who booked and who has paid. This costs students time and causes disputes, and it makes the administrators' work slow and error-prone.

## Core features
1. **Accounts and roles** - students register and sign in; administrators manage the system - see docs/03-requirements/accounts-and-roles.md
2. **Hostel and room directory with live availability** - see docs/03-requirements/hostel-directory.md
3. **Automatic first-come, first-served booking** (whole room or individual bed, one active booking per student, cancellation) - see docs/03-requirements/booking.md
4. **Payments** (full or instalments; mobile money, bank deposit or Paystack in test mode; admin confirmation and refunds) - see docs/03-requirements/payments.md
5. **Administration and reports** (add hostels and rooms, view all bookings and payments) - see docs/03-requirements/admin-and-reports.md

Later (out of scope for now): password reset by email, editing and deactivating hostels and users, booking date ranges and waiting lists, PDF receipts, a real production payment gateway, a mobile app.

## External service and data
- External service: **Paystack** payment gateway (test mode). A payment is recorded only after the server verifies it with Paystack. Simulated mobile money and bank deposit (confirmed by an administrator) are also available. No real money is charged. An optional Twilio SMS hook also exists in the code.
- Data stored: users (students and admins), hostels, rooms, bookings, payments, notifications (MySQL database).

## Team (roles rotate every 3 weeks)
| Name | GitHub | Role (weeks 1-3) |
|------|--------|------------------|
| Obed | @OMO-coder | Project manager |
| Somaila | @ | Lead developer |
| Rebecca | @ | Tester |
| Paul | @ | Documentation lead |
| Emmanuel| @ | 

The rotation plan for weeks 4-8 is in docs/02-process-model/process-model.md.

## Process model
Scrum (agile, four two-week sprints) - see docs/02-process-model/process-model.md

## Documentation
| Folder | Contents |
|--------|----------|
| docs/01-proposal | Problem statement, member profiles |
| docs/02-process-model | Process model justification, sprint plan and role rotation |
| docs/03-requirements | SRS, requirements per feature, elicitation notes |
| docs/04-uml | UML diagrams (use case, class, activity, sequence) |
| docs/05-design | Design document |
| docs/06-testing | Test plan with results (automated tests are in `tests/`) |
| docs/07-project-management | Risk register and sprint plans |
| docs/08-final | Final presentation and individual reflections |

## How to run
Requirements: Windows or Linux, XAMPP (Apache, PHP 8 and MySQL/MariaDB), a modern browser.

1. Copy this folder into `C:\xampp\htdocs\` and name it `usted_hostel_booking_system`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, click **Import** and import `database.sql`.
4. Copy `config.sample.php` to `config.php`. The defaults suit XAMPP. If your MySQL uses another port (for example 3307), set `DB_HOST` to `'127.0.0.1;port=3307'`.
5. Optional, for Paystack: create a free Paystack account, copy the **Test Secret Key** into `PAYSTACK_SECRET_KEY` in `config.php` (never commit it), and run `database_paystack_migration.sql` if you imported an older `database.sql`. Steps: docs/05-design/paystack-integration-guide.md.
6. Open `http://localhost/usted_hostel_booking_system/setup.php` once to create the administrator account (`admin@usted.edu.gh`, default password `Admin@123`). **Change the password immediately and delete `setup.php` afterwards.**
7. Sign in as the administrator, add a hostel and a room, then register a student account to try a booking and a payment.

Run the automated tests (needs the database from step 3):
```
C:\xampp\php\php.exe tests\run_tests.php
```
Expected last line: `Result: 37 passed, 0 failed`.

This is an academic prototype. Hostel names, rooms and prices are sample data, and payments are simulated.
