# Tests

The suite runs against a **separate MySQL database, `rosheta_testing`**: there is
no SQLite driver on the dev machines and several migrations are MySQL-only.
Every test runs inside a transaction that is rolled back, and `tests/TestCase.php`
refuses to run against any database whose name does not end in `_testing`.

## First-time setup (or after the schema changed a lot)

Copy the real schema — no patient data — plus the location reference tables:

```bash
M=/c/laragon/bin/mysql/mysql-8.0.30-winx64/bin
$M/mysql -uroot -e "DROP DATABASE IF EXISTS rosheta_testing; CREATE DATABASE rosheta_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
$M/mysqldump -uroot --no-data --skip-triggers --set-gtid-purged=OFF rosheta | $M/mysql -uroot rosheta_testing
$M/mysqldump -uroot --no-create-info --set-gtid-purged=OFF rosheta migrations governorates cities areas | $M/mysql -uroot rosheta_testing
```

GitHub loads `tests/schema.sql` instead (see `deploy/README.md`); you can load it here too.

## After adding a migration

```bash
DB_DATABASE=rosheta_testing php artisan migrate --force
```

(Alongside `php artisan migrate` and `php artisan demo:sync-structure --apply`.)

## Run

```bash
php artisan test
php artisan test tests/Feature/Pharmacy   # one folder
```

## What is covered

- `Feature/Pharmacy/PharmacyOrderCycleTest` — the website loop: a patient sends a
  prescription → pharmacies are notified and offer → the patient accepts or
  rejects → order with lines → preparing / delivering / delivered → paid; plus
  the guards (one winning offer, ownership, own address, a pharmacy offers only
  as itself and once, guests locked out, one pharmacy cannot touch another's
  order).
- `Feature/Api/ClientApiOrderCycleTest` — the same loop from the patient app,
  and that a patient only ever sees her own requests, offers and orders.
- `Feature/Pharmacy/DeliveryTest` — delivery people: notified, first one takes
  the order, sees the patient's phone and address only then, collects, delivers,
  and the cash stays owed until the pharmacy confirms it.
- `Feature/Pharmacy/OrderChangesTest` — cancel by either side, withdrawn offers,
  edited / deleted / expired / repeated requests, and the hidden pharmacy setting.
- `Feature/Pharmacy/FollowUpTest` — around the straight path: failed deliveries,
  refunds, reminders, delivery cities, deleted addresses and accounts, and the
  pharmacy's tools (staff, reports, invoice, pause, offer message).
- `Feature/Pharmacy/AccessTest` — who reaches the admin panel, prescriptions,
  competitors' offers and other people's accounts.
- `Feature/Auth/PhoneLoginTest` — sign in / sign up with a phone number and a
  one-time code (web + API), number normalisation, throttling, single use,
  expiry, never showing the code in production, and the password reset that
  now requires its code.

- `browser/order-cycle.cjs` — the same cycle clicked through in a real browser against
  the dev site. Not part of `php artisan test`; see the top of the file.

Test data is built in `tests/Concerns/BuildsPharmacyWorld.php` rather than with
the model factories, which have drifted from the live schema.
