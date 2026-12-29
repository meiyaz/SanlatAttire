# Sanlat Attire

Shop page and sales CRM for Sanlat Attire, Tiruppur.

- **Shop:** customers pick a size, see what is in stock and send an order request on WhatsApp.
- **CRM (`/admin`):** enquiries, orders, customers, products with stock by size and colour, bills, reports.

PHP and MySQL, no framework. Tested on PHP 8.3 with MariaDB.

## Try it on your PC

1. Install PHP (XAMPP is fine).
2. Double-click `start-local.cmd`. It opens http://localhost:8000
3. Go to http://localhost:8000/admin and create the owner login.

To try it with made-up products and orders, run `php tools/sample-data.php` first.
Local data stays in `app/data`. Delete that folder to start fresh.

## Put it on cPanel

1. **MySQL Databases:** create a database and a user, and give the user all privileges on it.
2. Upload everything except `app/data`, `start-local.cmd` and `.git` to `public_html`. If an old `index.html` is there, delete it.
3. Copy `config.sample.php` to `config.php`. Fill in the database details and make up a `setup_key`.
4. Turn on SSL for the domain.
5. Open `https://your-domain/admin`, enter the setup key and create the owner login.
6. In **Settings**, check the WhatsApp number, sizes and cash on delivery. Then add products.

Back up the MySQL database and the `uploads` folder regularly.

## The sample on Vercel

https://sanlatattire.vercel.app shows the shop and CRM with made-up items. Nothing entered there is saved, and `/admin` opens without a login. It needs no settings.

Don't use it as the real shop. Vercel keeps no files or database of its own, so orders and photos would be lost. The real shop belongs on cPanel, as above.

## How stock works

- Saving an order takes the pieces out of stock. Cancelling or returning it puts them back, unless you untick the box.
- An order can't be saved for more pieces than you have.
- Every change is listed under **Stock history** on the product.

## Files

| Path | What it is |
|---|---|
| `index.php`, `product.php`, `thanks.php` | The shop |
| `admin/` | The CRM |
| `app/` | Database, login, stock and order rules |
| `api/index.php`, `vercel.json` | Only for the sample on Vercel |
| `assets/` | Styles, scripts, logo, font (Archivo, SIL Open Font License) |
| `uploads/` | Product photos |
