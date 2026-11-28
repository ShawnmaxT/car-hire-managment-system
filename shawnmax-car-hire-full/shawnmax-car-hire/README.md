# Shawnmax Car Hire

A car hire management system in PHP and MySQL for XAMPP. Staff share one database, and logins are checked on the server.

## Features

- **Admin login and staff login** (separate tabs), passwords hashed with `password_hash`
- **Dashboard**: cars available, on hire, overdue, monthly booked value, fleet status bar, cars due back, upcoming pickups
- **Bookings**: live price quote, deposit and payment method (M-Pesa, cash, card), double-booking prevention, overdue-car check, printable hire agreement and receipt
- **Returns**: late days charged at the daily rate, balance to collect worked out for you
- **Fleet**: add, edit, delete (when no history), send to workshop and back
- **Customers**: ID number and licence required, search, add during booking
- **Users** (admin): add staff or admins, change access, reset passwords, remove
- **Reports** (admin): booked value by month and by car, balance still to collect

## Roles

| Action | Admin | Staff |
|---|---|---|
| Create bookings, process returns, manage customers | yes | yes |
| Add, edit, delete cars, send cars to workshop | yes | no |
| Cancel bookings, delete customers | yes | no |
| Reports, user management, monthly totals | yes | no |

## Install on XAMPP

Requires PHP 8.1 or newer (current XAMPP versions qualify).

1. Copy the `shawnmax-car-hire` folder into `C:\xampp\htdocs\`
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**
3. Open http://localhost/shawnmax-car-hire/install.php
4. Create your admin account (tick the box for example data if you want to look around first)
5. Delete `install.php` from the folder
6. Log in at http://localhost/shawnmax-car-hire/

If your MySQL has a password or a different user, edit `config.php` first.
To use phpMyAdmin instead, import `sql/database.sql`, then still open `install.php` to create the admin.

## Files

```
config.php            database settings, name, timezone, currency
install.php           one-time installer (delete after use)
login.php, logout.php admin and staff login
dashboard.php         overview
bookings.php          list and filters
booking_new.php       create booking (checks clashes inside a database transaction)
booking_return.php    process a return and late fees
booking_cancel.php    cancel (admin)
booking_view.php      agreement and receipt, printable
cars.php, car_form.php
customers.php, customer_form.php
users.php, user_form.php   (admin)
reports.php                (admin)
includes/bootstrap.php     database, sessions, helpers, CSRF, auth, state logic
includes/layout.php        header, footer, booking table
assets/style.css, assets/app.js
sql/schema.sql, sql/database.sql
```

## Security notes

- Passwords are hashed. Five wrong passwords lock that account for 5 minutes.
- Every form has a CSRF token. All queries use prepared statements. All output is escaped.
- The `includes` and `sql` folders are blocked from the browser by `.htaccess` (XAMPP allows this by default).
- Before using it on the internet: serve it over https, delete `install.php`, use a MySQL user other than `root`, and set a MySQL password.

## How money is worked out

- Hire total = days (return date minus pickup date) x the car's daily rate. The rate is saved on the booking, so later price changes do not alter old bookings.
- On return: days used = pickup to actual return (minimum 1). Final total = the larger of planned days and days used, times the daily rate. Returning early does not refund days.
- Balance due = total minus deposit.
