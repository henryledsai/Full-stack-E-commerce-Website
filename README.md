# Mộc · Cosmetics storefront

**Project owner · [Henry Le](https://github.com/henryledsai)**

A Vietnamese PHP storefront with a fictional catalog. Browse by category, search, manage a cart and submit a cash-on-delivery demo order. Admins can change prices, adjust inventory and move orders through fulfillment.

![Catalog preview](preview.png)

## Run locally

Requires PHP 8.2+ with PDO, PDO SQLite and sessions. From the repository root run

```sh
php -S 127.0.0.1:8080 -t public
```

Open [the store](http://127.0.0.1:8080). Use **Đăng nhập → Tạo tài khoản** with a fictional email and a new test password. The first request creates a local SQLite database with six products. Keep `var/` writable by the PHP process. Only `public/` should be served.

To test administration, register a second test account, then promote it in another terminal. Replace the example with that registered address.

```sh
php admin.php owner@example.invalid
```

Refresh the store and select **Quản trị**. A customer order starts at **Mới**, then progresses to **Đang giao** and **Hoàn tất**. The app keeps the item price recorded at checkout even after an admin changes the catalog.

## Implementation

- [Bridge.php](mvc/Bridge.php) handles session identity, roles, CSRF checks, prepared statements and transactional inventory updates.
- [schema.sql](mvc/schema.sql) creates the data model and synthetic fixtures. The public edition uses SQLite in place of the original MySQL dump.
- [view.php](mvc/view.php) renders the catalog, account, cart, checkout and administration screens.
- [shop.cjs](tests/shop.cjs) runs the browser smoke test. Use a separate test database and a fresh server on port 8462.

```sh
# Terminal 1, from the repository root
STORE_DB="$PWD/var/test.sqlite" php -S 127.0.0.1:8462 -t public
# Terminal 2, from the same directory
npm install --no-save playwright
npx playwright install chromium
STORE_DB="$PWD/var/test.sqlite" node tests/shop.cjs
```

Run against a fresh test database. The test creates a random local account, submits an order, promotes the test account and changes stock. Never run it against production.

This is a local demonstration with no live payments, delivery service or public checkout. Use fictional customer details. The PHP development server is intended for local use only.
