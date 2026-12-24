# SoukDesk

An order and stock dashboard for small online shops that take cash on delivery.
Built with plain PHP, MySQL, CSS and JavaScript, with no framework and nothing to compile.

![SoukDesk overview page](docs/overview.png)

## The problem

Many small shops sell through Instagram and Facebook, then write orders in a notebook or a chat.
Orders get lost, products are sold twice, and nobody knows how many parcels come back.
SoukDesk keeps the orders, the stock and the returns in one place.

## What it does

- **Orders:** create an order, then move it from new to confirmed, shipped and delivered
- **Stock:** goes down when an order is created and comes back when it is cancelled or returned
- **Overview:** orders per day, income from delivered orders, return rate and low-stock warnings
- **Search and export:** filter by status or customer, then download a CSV for Excel or Google Sheets
- **Order tracking:** customers check their order with its number and the last 4 digits of their phone
- **Phone friendly:** every page works on a small screen

| Order page | Tracking on a phone |
|---|---|
| ![Order page](docs/order.png) | ![Tracking page](docs/track-mobile.png) |

All names and orders in the screenshots are invented.

## Run it on your computer

You need PHP 8.1 or newer and MySQL 8 or MariaDB 10.4 or newer. XAMPP includes both.

1. Copy this folder to `C:\xampp\htdocs\soukdesk` and start Apache and MySQL in XAMPP.
2. Open `http://localhost/phpmyadmin`, create a database called `soukdesk` and import `schema.sql`.
3. Copy `config.example.php`, name the copy `config.php` and check the database settings.
4. Open `http://localhost/soukdesk` and create the owner account.

To add demo products and orders, run this in the project folder:

```bash
php tools/demo-data.php
```

If Windows cannot find `php`, use `C:\xampp\php\php.exe` instead.

## Run the tests

```bash
php tools/test.php
```

The tests check the order rules, for example that a shop cannot sell more than it has.

## How the code is organised

| File | Job |
|---|---|
| `includes/orders.php` | The order rules: totals, stock and status changes |
| `includes/bootstrap.php` | Database, session, form protection and login limits |
| `includes/layout.php` | The shared page header, messages and status labels |
| `index.php`, `orders.php`, `order.php` | Overview, order list and one order |
| `order-new.php`, `products.php` | Forms for orders and products |
| `track.php` | The public tracking page |

## Security

- Every database query uses prepared statements, and text is escaped before it is shown.
- Forms are protected against cross-site requests (CSRF).
- Passwords are stored with `password_hash()`.
- Login and tracking are blocked for 15 minutes after too many wrong tries.
- Creating an order locks the products, so two orders cannot take the same last item.

## Not included yet

- More than one user or user roles
- Password reset by email
- French and Arabic versions of the pages
- Delivery company connections

This project was built with help from an AI assistant.
