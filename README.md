# Hotel System: QR Table Ordering (Laravel 12)

Customers scan the QR code on their table, see the menu, order, track the order live, pay (online, cash or at the counter) and leave a review.
The kitchen sees orders live, waiters get table calls, and the owner manages everything from the dashboard and gets WhatsApp alerts.

**Stack:** Laravel 12 · PHP 8.2 · MySQL · Blade + Tailwind 4 + Alpine.js · Chart.js · Razorpay · WhatsApp Cloud API

## Screens

| Screen | URL | Demo login |
|---|---|---|
| Customer (Table 05) | `/t/05` | none (scan the QR) |
| Owner Dashboard | `/admin` | owner@hotel.test / password |
| Kitchen Display | `/kitchen` | kitchen@hotel.test / password |
| Waiter screen | `/waiter` | waiter@hotel.test / password |

> Change the demo passwords in **Admin → Staff** before you use the system for real.

## 1. Setup on a new computer (Herd + MySQL Workbench)

```bash
git clone https://github.com/kishansejani/hotel_system.git
cd hotel_system
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
```

1. In MySQL Workbench, run `CREATE DATABASE hotel_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. In `.env`, set your MySQL password. Wrap it in **single quotes** if it contains `$` or `#`:
   ```
   DB_DATABASE=hotel_system
   DB_USERNAME=root
   DB_PASSWORD='your_password'
   ```
3. Run `php artisan migrate --seed` to create the tables and load the demo menu, tables and staff.
4. Run `php artisan storage:link` so uploaded menu photos are served.
5. Put the folder inside your Herd sites folder and open `http://<folder-name>.test`. Set `APP_URL` to the same address.

## 2. Scanning the QR codes from a phone

A QR code only works if the phone can open the address inside it. `*.test` addresses work only on the PC, so a phone shows "copy text".

**Testing from any phone (WiFi or mobile data):**

```bash
php artisan share
```

This prints a temporary public link (`https://....trycloudflare.com`) and points all table QR codes to it. Then open **Admin → Tables & QR** on the PC and scan a code.

- Keep the terminal window open. Press Ctrl+C to stop sharing.
- The link is different every time, so it is for testing, not for printed QR cards.
- Anyone who has the link can open the site, so change the demo staff passwords first.
- Needs `cloudflared` (`winget install Cloudflare.cloudflared`).

**Real restaurant:** host the site on your own domain, put it in **Admin → Settings → QR code address** (e.g. `https://yourrestaurant.com`), then print the QR codes once.
## 3. Razorpay (online payment)

The code is already in place. You only need to add your keys.

1. Sign up at https://dashboard.razorpay.com and switch on **Test Mode** (top bar).
2. Go to **Account & Settings → API Keys → Generate Key**, then copy the **Key ID** and **Key Secret**.
3. Add them to `.env`, then run `php artisan config:clear`:
   ```
   RAZORPAY_KEY_ID=rzp_test_xxxxxxxx
   RAZORPAY_KEY_SECRET=xxxxxxxxxxxx
   ```
4. Test the payment:
   1. Open `/t/05` and place an order.
   2. Go to **Bill → Online Payment → Pay Online**.
   3. In the popup, use UPI ID `success@razorpay`, or a test card from https://razorpay.com/docs/payments/payments/test-card-details/
   4. After payment the bill shows as **Paid**, and it appears in **Admin → Online Payments**.
5. **Webhook (recommended).** This marks the bill paid even if the customer closes the phone browser mid-payment.
   1. Go to **Account & Settings → Webhooks → Add New Webhook**.
   2. URL: `https://YOUR-DOMAIN/razorpay/webhook`. Admin → Online Payments shows the exact URL.
   3. Secret: any strong text. Put the same text in `.env` as `RAZORPAY_WEBHOOK_SECRET=...`
   4. Events: `payment.captured`, `payment.failed`, `order.paid`

   Razorpay cannot reach `*.test` on your PC. To test webhooks locally, use `herd share` and its public URL.
6. **Going live:** complete KYC in Razorpay, generate **Live** keys (`rzp_live_...`), replace them in `.env`, create the webhook again in Live mode, then run `php artisan config:clear`.

Without keys, the "Online Payment" option shows as *coming soon* and Cash and Counter still work.

## 4. WhatsApp alerts for the owner (Meta WhatsApp Cloud API)

The system sends three alerts:

- New order: `New order #129 · Table 07 · Rs 2,340`
- Low stock: `Low stock: Mint Cooler – 4 portions left`
- Online payment received, and the **daily sales report** at 11 PM

Until WhatsApp is set up, the alerts are only written to `storage/logs/whatsapp.log`.

1. Go to https://developers.facebook.com, then **My Apps → Create App**. Choose type **Business** and add the **WhatsApp** product. This also creates a WhatsApp Business Account.
2. Open **WhatsApp → API Setup**. You get a free test sender number, its **Phone number ID** and a temporary access token. Under "To", add the **owner's WhatsApp number** and verify it with the OTP.
3. Add the values to `.env`:
   ```
   WHATSAPP_PHONE_ID=1234567890
   WHATSAPP_TOKEN=EAAG....
   ```
   Then, in **Admin → Settings → Owner WhatsApp number**, enter the number with the country code and no `+`, e.g. `919876543210`.
4. **Create a message template.** WhatsApp only delivers business-started messages through an approved template.
   1. Go to **WhatsApp Manager → Message templates → Create template**.
   2. Category: **Utility**. Name: `owner_alert`. Language: **English**.
   3. Body: `Spice Garden alert: {{1}}`. In the sample, put `New order #129 · Table 07 · Rs 2,340`.
   4. Submit it and wait for approval, usually a few minutes.
   5. Add it to `.env`:
      ```
      WHATSAPP_TEMPLATE=owner_alert
      WHATSAPP_TEMPLATE_LANG=en
      ```
      The language code must match the template exactly, e.g. `en` or `en_US`.
   6. Run `php artisan config:clear`.
5. **Permanent token.** The temporary token stops working after 24 hours.
   1. Go to **business.facebook.com → Business Settings → Users → System users → Add** and choose the Admin role.
   2. Use **Assign assets** to give it your App and your WhatsApp account.
   3. Use **Generate token** with the permissions `whatsapp_business_messaging` and `whatsapp_business_management`, and expiry **Never**.
   4. Replace `WHATSAPP_TOKEN` with this token.
6. Test it with `php artisan whatsapp:test`. The owner should get a message. If not, check `storage/logs/laravel.log`.
7. **Daily report automation.** Keep `php artisan schedule:work` running, or use Windows Task Scheduler to run `php artisan schedule:run` every minute.
8. **Production:** in WhatsApp Manager, add your own business phone number in place of the test number, verify the business, and add a payment method. Meta charges per message.

## Useful commands

```bash
npm run dev                         # live CSS/JS while editing
php artisan share                   # temporary public link so phones can scan the QR codes
php artisan test                    # automated tests (orders, kitchen, bill, Razorpay)
php artisan report:daily-sales      # send today's sales report now
php artisan whatsapp:test "Hello"   # test WhatsApp
php artisan schedule:work           # run the 11 PM daily report
php artisan migrate:fresh --seed    # WARNING: deletes all data and reloads demo data
```

## Code map

- `routes/web.php`: customer `/t/{table}`, `/kitchen`, `/waiter`, `/admin`, Razorpay routes
- `app/Services/OrderService.php`: placing orders, stock, bill, cash payments
- `app/Services/RazorpayService.php`: Razorpay order, signature check, webhook
- `app/Services/WhatsAppNotifier.php`: WhatsApp alerts
- `app/Services/SalesReport.php`: sales, growth %, daily report text
- `app/Http/Controllers/`: Customer, Payment, Kitchen, Waiter and `Admin/*`
- `resources/views/`: all screens
