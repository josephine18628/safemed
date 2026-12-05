# SafeMed — pharmacy e-commerce

SafeMed is an online pharmacy for multivitamins, over-the-counter (OTC) and prescription medicines,
built with the same structure and languages as the **shoppn** lab project:
PHP (MVC folders) + MySQL + vanilla HTML/CSS/JavaScript, with **Paystack** for payments.

## How an order works

1. **Customer adds medicines to the cart.** For safety, nobody can have **5 or more** units of the same
   medicine. The limit is 4 per medicine (the admin can set a lower one, e.g. 1 for an antibiotic). It
   counts the cart **plus everything the customer ordered in the last 7 days**, so a large amount can't
   be split into several small orders. This is checked on the server every time: when adding to the cart,
   when changing a quantity and again at checkout.
2. **Checkout.** If the cart has a **prescription-only** medicine, the customer must enter the doctor's
   name and upload a photo of the **signed prescription**. Anyone can add a note about symptoms, age and
   allergies, which helps with OTC medicines. The customer also ticks a box to confirm the information is true.
   No money is taken at this step.
3. **Pharmacist review (admin).** The admin sees the prescription, the health note, and a ⚠️ warning when
   the customer recently ordered the same medicine. They **approve**, or **reject with a reason**
   (for example possible misuse, abuse or illegal use).
4. **After approval** the customer picks **home delivery** (GH₵ 20) or **free pharmacy pickup**, then
   **pays with Paystack**. The server checks the payment with Paystack's API (status, reference, amount
   and currency) before it marks the order as paid.
5. **Dispensing.** Medicines are released only after approval **and** payment. The admin marks the order
   *ready* (out for delivery or ready for pickup) and then *completed*.

## Folder structure (same pattern as shoppn)

```
index.php, logout.php
actions/      form handlers (login, cart, place order, review, pay, Paystack callback, images)
classes/      models — all SQL (CustomerClass, ProductClass, CartClass, OrderClass)
controllers/  link actions/views to the models (+ the quantity safety rule in CartController)
core/         core.php (sessions, helpers, safety constants), db_class.php, db_cred.php, helpers.php
css/ js/      style.css; cart.js, checkout.js, pay.js, review.js, validate.js, sidebar.js
database/     safemed.sql (schema + starter medicines), install.php (one-time web setup)
views/        shop pages; views/account (customer), views/admin (pharmacy admin), views/layout
images/       logo.svg  (medicine and prescription pictures are stored IN the database)
Dockerfile, render.yaml   for hosting on Render
```

The main safety settings are at the top of `core/core.php`: `MAX_QTY_PER_MEDICINE` (4),
`QTY_LIMIT_WINDOW_DAYS` (7) and `DELIVERY_FEE` (20).

---

## Run it on your own computer (XAMPP)

SafeMed uses **only the TiDB Cloud database**, including on your laptop. XAMPP's MySQL is not used, so you
see the same data locally and on Render.

1. Copy the `safemed` folder into `C:\xampp\htdocs\` and start **Apache** (MySQL is not needed).
2. Open `core/env_local.php` and paste your TiDB password into `'DB_PASS'`.
   The TiDB host and username are already in `core/db_cred.php`.
3. Check that `C:/xampp/php/extras/ssl/cacert.pem` exists. If it doesn't, download `cacert.pem` from
   curl.se and update `DB_SSL_CA`. This certificate file lets Windows make the encrypted connection to TiDB.
4. Open `http://localhost/safemed/`.

---

## Host it on Render (step by step)

Render runs this app from the included **Dockerfile** (PHP 8.2 + Apache). Render does **not** provide
MySQL, so the database runs on **TiDB Cloud Starter**, which is free and MySQL-compatible. Aiven's free
MySQL is no longer available for new databases (Aiven stopped creating them on 6 November 2026).

### Conditions the code already handles for Render

| Render condition | What SafeMed does |
|---|---|
| Free web services lose uploaded files on every restart or deploy | Medicine pictures and prescription photos are stored **in the database** |
| The app must listen on the `PORT` Render gives (10000) | The Dockerfile makes Apache listen on `${PORT}` |
| Secrets must not be in GitHub | Everything is read from **environment variables**, and `core/env_local.php` is in `.gitignore` |
| HTTPS goes through Render's proxy | `X-Forwarded-Proto` is used to detect HTTPS, and session cookies are `Secure` + `HttpOnly` |
| Many visitors can share one proxy IP | The cart belongs to the logged-in **customer**, not to the IP address |
| The database needs TLS (TiDB Cloud) | `DB_SSL=true` turns on an encrypted connection with the system CA bundle |
| Private folders must not be downloadable | `.htaccess` blocks `core/`, `classes/`, `controllers/`, `error/`, `.git` and `safemed.sql` |
| The old shoppn `logout.php` pointed at a fixed server address | Logout now uses a relative link, so it works on any domain |

### Step 1 — Push the code to GitHub

```bash
cd safemed
git init
git add .
git status          # make sure core/env_local.php is NOT in the list
git commit -m "SafeMed pharmacy e-commerce"
git branch -M main
git remote add origin https://github.com/<your-username>/safemed.git
git push -u origin main
```

### Step 2 — Create the database (TiDB Cloud Starter, free) ✅ done

The TiDB host, username, port (4000), database name (`safemed`) and SSL setting are already in
`core/db_cred.php`. Only the password has to be added, as `DB_PASS` on Render.

1. Sign up at **tidbcloud.com** and create a **Starter** cluster. For the region, choose **Frankfurt
   (eu-central-1)**, the same region you will pick on Render.
2. Open the cluster, click **Connect**, then click **Generate Password**. Write down the **host**
   (`gateway01.…tidbcloud.com`), **port** (`4000`), **user** (for example `4AbCdEf.root`, which
   includes a prefix) and **password**.
3. In the cluster's **SQL Editor**, run: `CREATE DATABASE safemed;`

### Step 3 — Create the web service on Render

1. Go to **render.com**, then **New → Web Service**, and connect your `safemed` GitHub repo.
2. Set **Language** to **Docker**, **Region** to **Frankfurt**, and **Instance type** to **Free**.
3. Under **Environment Variables**, add:

| Key | Value |
|---|---|
| `DB_PASS` | the TiDB password (**required**, the only database setting not in the code) |
| `ADMIN_ID` | the secret Admin ID, e.g. `SAFEMED-ADM-K9FI-WE5Y` (**required** to create and log in to admin accounts) |
| `PAYSTACK_PUBLIC_KEY` | `pk_test_…` (your test public key) |
| `PAYSTACK_SECRET_KEY` | `sk_test_…` (your test secret key) |
| `APP_URL` | *(optional)* `https://<your-app>.onrender.com` |

4. Click **Create Web Service** and wait for the deploy to show **Live**. The first build takes a few minutes.

(Another option: **New → Blueprint** uses `render.yaml` and asks you for the same values.)

### Step 4 — Tables (automatic) and the admin account (needs the Admin ID)

1. The **first time anyone opens the site**, it creates all the tables in TiDB and adds 8 starter medicines.
2. To become an admin, open **Admin** in the top bar (`/views/admin/register.php`) and click
   **Create one with your Admin ID**. Enter the Admin ID plus your name, email, phone and password.
3. Admins **log in** at `/views/admin/login.php` with **Admin ID + email + password**. Admin accounts
   cannot log in on the normal customer login page, and normal sign-ups are always customers.
4. After 5 wrong Admin IDs, that browser is locked out for 15 minutes.

What the admin can do:
- **Medicines:** add and edit the name, picture, description, price, type, safety limit, category and brand
- **Brands and categories:** add and rename
- **Orders:** review prescriptions, approve or reject, then mark orders ready and completed

### Step 5 — Paystack settings

- In the Paystack dashboard, make sure you are in **Test Mode** and the account currency is **GHS**.
- The return address after payment is sent with each payment, so no extra setting is required.
  If you want one anyway, set **Settings → API Keys & Webhooks → Test Callback URL** to
  `https://<your-app>.onrender.com/actions/process_payment_action.php`.

### Step 6 — Test the whole flow

1. Register as a customer and add Paracetamol. Try to get a 5th unit: it is refused.
2. Add Amoxicillin (prescription only), check out, and upload a photo of a prescription.
3. Log in as the admin, open **Orders to review**, look at the prescription and click **Approve**.
4. Log in as the customer again, open **My orders**, click **Pay now**, choose delivery or pickup,
   and pay with the test card **4084 0840 8408 4081**, any future expiry date, CVV **408**.
5. As the admin, mark the order **ready** and then **completed**.

### Good to know

- **Free Render services sleep** after about 15 minutes with no visitors. The next visit takes up to a
  minute to wake the service. Open the site before a demo.
- PHP errors appear in Render's **Logs** tab. Locally they go to `error/error.log`.
- TiDB auto-increment IDs can jump (for example 1, then 30001). This is normal for TiDB.
- **Before going live** with real money, switch to the Paystack **live** keys in Render's Environment
  (never in the code), and create new test keys, because the current ones have been shared in chat.
