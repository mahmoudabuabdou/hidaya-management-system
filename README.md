# Hidaya Management System

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white) ![MySQL](https://img.shields.io/badge/Database-MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white) ![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?logo=javascript&logoColor=black) ![Version](https://img.shields.io/badge/Version-1.2-2563EB)

An Arabic, right-to-left (RTL) web application for managing a gift shop's daily sales, products, inventory, customers, reservations and invoices. Built with PHP, MySQL/MariaDB, HTML, CSS and vanilla JavaScript, it is intended for internal shop operations rather than online shopping.

## Features

- **Dashboard:** sales summaries, recent invoices, popular products and low-stock alerts.
- **Point of sale:** search products by name or barcode, manage the cart, apply discounts and save invoices.
- **Customer management:** search by name or phone and add a customer without clearing the sales cart.
- **Inventory and reservations:** track stock, reserve quantities and manage reservation fulfillment or cancellation.
- **Invoices:** A4 and 80 mm thermal print layouts, browser-generated PDF downloads and access to saved invoices.
- **WhatsApp sharing:** prepare an invoice message and download the PDF, then open the confirmed customer's chat. The employee attaches the PDF and sends it manually; no WhatsApp API or automatic messaging is required.
- **Reports:** sales summaries based on saved sales invoices.
- **Access control:** password hashing, role-based access, session checks, prepared database queries and CSRF protection on relevant updated actions.

## Screenshots

All screenshots show demonstration data, not actual customer records. Example phone numbers have been masked.

### Login

![Arabic login page](screenshots/login.png)

### Point of sale and customer search

![Invoice creation and customer search](screenshots/customer-search.png)

### Invoice PDF

<img src="screenshots/invoice.png" alt="Sample A4 invoice with demonstration data" width="620">

## Technology stack

| Layer | Technology |
| --- | --- |
| Frontend | HTML5, CSS3, vanilla JavaScript, Arabic RTL |
| Backend | PHP 8.x, PDO |
| Database | MySQL / MariaDB |
| Local development | Apache via XAMPP |

## Run locally (Windows / XAMPP)

1. Install XAMPP with PHP 8.x, PDO MySQL and mbstring. Start Apache and MySQL.
2. Clone the project into `C:\xampp\htdocs\gift` (choose an unused directory if you already have a live shop installation):

   ```powershell
   git clone https://github.com/mahmoudabuabdou/hidaya-management-system.git C:\xampp\htdocs\gift
   cd C:\xampp\htdocs\gift
   ```

3. Create a new, empty database in phpMyAdmin, such as `hidaya_demo`, and import `database/schema.sql` into it. This file contains only table definitions and related schema statements, not shop records.
4. Copy the example configuration:

   ```powershell
   Copy-Item config.example.php config.php
   ```

   Edit `config.php` with your local database name and credentials. Never commit this file.
5. Create the first developer account with the command below, from the project directory. This command is intended for an empty database with no existing users. Choose a unique, strong password and run it privately because the password prompt may be visible.

   ```powershell
   & "C:\xampp\php\php.exe" create_admin.php
   ```

6. Open `http://localhost/gift/` and sign in using the new account.

There are no bundled default login credentials. Do not import the schema into an existing live database.

## Implementation notes

- Active reservations reduce available stock; fulfillment deducts physical stock and cancellation releases the reservation.
- Sales reports cover sales invoices, not payments for reservations.
- PDF downloads use rendered page images to preserve Arabic text appearance. Use the browser's A4 print dialog and Save as PDF for a text-selectable alternative where supported.
- For thermal printing, select an 80 mm paper size in the printer driver.
- Verify the customer's international phone number and consent before opening WhatsApp. The message and attachment are sent manually.
- Use HTTPS and additional server-side login throttling and access controls before an internet-facing deployment. The current login throttle is session-based; this project has not undergone a full production security audit.

## Data privacy

Do not publish live database exports, private configuration, passwords, customer records, transaction records or real invoices. Use a separate demo database for public demonstrations.

## Developer

**Mahmoud Abu Abdou** — Full Stack Web Developer

- [GitHub](https://github.com/mahmoudabuabdou)
- [Portfolio](https://mahmoudabuabdou.xo.je)

No open-source license is specified. Obtain permission from the relevant rights holders before redistribution or reuse.
