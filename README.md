# Slotwise

[![CI](https://github.com/lucasf5/slotwise/actions/workflows/ci.yml/badge.svg)](https://github.com/lucasf5/slotwise/actions/workflows/ci.yml)
![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20)
![React 19](https://img.shields.io/badge/React-19-61DAFB)
![PostgreSQL 17](https://img.shields.io/badge/PostgreSQL-17-4169E1)

**Multi-tenant scheduling with Pix checkout for service businesses.** Salons, clinics and studios publish a booking page; customers pick a time, pay with Pix, and get a WhatsApp confirmation plus a reminder the day before. No-shows drop because every slot is paid upfront.

<p align="center">
  <img src="docs/screenshots/booking.png" alt="Public booking page with the time grid and the appointment summary" width="72%">
  <img src="docs/screenshots/mobile.png" alt="Booking page on a phone" width="24%">
</p>

<p align="center">
  <img src="docs/screenshots/pix.png" alt="Pix payment screen with QR code and countdown" width="48%">
  <img src="docs/screenshots/dashboard.png" alt="Owner dashboard with monthly revenue, upcoming appointments and sent messages" width="48%">
</p>

## Run it

```bash
docker compose up --build
```

Open <http://localhost:8080>. The demo business is seeded automatically:

| What | Where |
| --- | --- |
| Public booking page | <http://localhost:8080/b/studio-aurora> |
| Owner panel | <http://localhost:8080/entrar> (`owner@slotwise.test` / `slotwise-demo-2026`) |
| Staff account (read-only catalog) | `staff@slotwise.test` / `slotwise-demo-2026` |

Book a slot, then press **Simular pagamento** on the Pix screen. The sandbox signs a real `charge.paid` webhook, the booking turns confirmed, and the WhatsApp confirmation shows up on the dashboard.

No API keys are needed: payments and messaging run on sandbox drivers by default.

## Architecture

```mermaid
flowchart LR
    customer([Customer]) --> web
    owner([Owner / staff]) --> web
    subgraph stack [docker compose]
        web[nginx + React SPA] -->|/api, /sanctum| api[Laravel API on FrankenPHP]
        api --> pg[(PostgreSQL 17)]
        api --> redis[(Redis)]
        worker[Queue worker] --> redis
        worker --> pg
        scheduler[Scheduler] --> redis
    end
    psp[Pix provider] -->|signed webhook| api
    worker -->|confirmation, reminder| wa[WhatsApp gateway]
```

| Path | What lives there |
| --- | --- |
| `backend/app/Tenancy` | Tenant context, global scope and model trait |
| `backend/app/Scheduling` | Slot generation from availability rules, in the tenant's timezone |
| `backend/app/Actions` | Use cases: create booking, process webhook, cancel, expire, remind |
| `backend/app/Payments` | `PaymentGateway` contract, sandbox driver and the Pix BR Code encoder |
| `backend/app/Messaging` | `MessagingGateway` contract and message templates |
| `frontend/src/features/booking` | Public booking flow and Pix screen |
| `frontend/src/features/admin` | Owner panel: overview, agenda, services, team |

## Engineering decisions

**Tenant isolation fails closed.** Every tenant-owned model uses a global scope that filters by the tenant bound to the request. When no tenant is bound, queries return nothing and inserts fail on `NOT NULL tenant_id`, so a forgotten middleware can never leak data. Cross-tenant work (webhooks, scheduled jobs) has to opt in explicitly with `Model::acrossTenants()`. Route model binding runs after the tenant is resolved, so another tenant's IDs return 404.

**Double booking is impossible, not just unlikely.** The application checks availability, but the guarantee comes from PostgreSQL: an exclusion constraint over `tstzrange(starts_at, ends_at)` per professional rejects overlaps for active bookings. Two customers racing for the same slot get one booking and one `409`.

**Webhooks are idempotent and verified.** Payloads are checked with an HMAC-SHA256 signature in constant time. Each event ID is recorded inside the same transaction that updates the payment, with row locks on the payment and booking. Replays return `duplicate`, and a payment that lands after its charge expired is flagged as `refund_pending` instead of silently confirming a slot that may be gone.

**Real Pix codes.** `PixBrCode` builds the EMV payload defined by the Banco Central (merchant account, amount, transliterated merchant name and city, txid, CRC16-CCITT). Swapping the sandbox for a real PSP means implementing `PaymentGateway` and adding a driver in `AppServiceProvider`.

**Time is stored in UTC and rendered in the business timezone.** Slots are generated from local availability windows, so a 09:00 opening stays 09:00 for the business regardless of where the server or the customer is.

**Background work is safe to retry.** Unpaid charges expire every minute and release their slot. Reminders are claimed with an atomic `UPDATE ... WHERE reminder_sent_at IS NULL`, and each outbound message is unique per booking and template, so retries never send twice.

**Session auth for the SPA.** The panel uses Sanctum's cookie-based session with CSRF protection instead of tokens in `localStorage`. Login and public booking endpoints are rate limited.

## API

| Method | Endpoint | Access |
| --- | --- | --- |
| `POST` | `/api/auth/register`, `/api/auth/login`, `/api/auth/logout` | Public / session |
| `GET` | `/api/me`, `/api/dashboard` | Session |
| `GET` `POST` `PUT` `DELETE` | `/api/services`, `/api/professionals` | Session; writes are owner-only |
| `GET` | `/api/bookings?status=&from=&to=` | Session |
| `PATCH` | `/api/bookings/{id}/cancel` | Session |
| `GET` | `/api/public/{business}` | Public |
| `GET` | `/api/public/{business}/slots?service_id=&professional_id=&date=` | Public |
| `POST` | `/api/public/{business}/bookings` | Public |
| `GET` | `/api/public/{business}/bookings/{id}` | Public |
| `POST` | `/api/webhooks/payments` | Signed (`X-Signature`) |

## Development

Requirements: PHP 8.3 with `pdo_pgsql`, Composer, Node 22 and a PostgreSQL 17 database.

```bash
# API
cd backend
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve

# Web (proxies /api to localhost:8000)
cd frontend
npm install
VITE_DEMO_MODE=true npm run dev
```

### Tests

```bash
cd backend && php artisan test        # 39 tests: tenancy, booking races, webhooks, expiry, reminders
cd frontend && npm test               # booking flow, slot grid, timezone formatting
```

The API suite runs against PostgreSQL because it exercises the exclusion constraint. CI runs Pint, both test suites, a production build, and a `docker compose` smoke test that books a slot, pays it through the sandbox, signs in and waits for the worker to send the confirmation.

## Roadmap

- Real PSP drivers (Mercado Pago, Efí, Stone) behind `PaymentGateway`
- WhatsApp Cloud API driver behind `MessagingGateway`
- Automatic refunds for `refund_pending` payments
- Customer self-service rescheduling and cancellation links

## License

[MIT](LICENSE)
