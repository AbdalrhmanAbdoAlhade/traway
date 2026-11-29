# FIGMA → Backend gap index

> الحقول فقط، وليس جردًا للشاشات. كل بند هنا له endpoint/خدمة في الكود أو Blocked صريح.

| الشاشة | الحقول/السلوك | Backend |
|---|---|---|
| D05 Admin notifications | type, unread, target screen/id | `GET /admin/notifications`, `unread-count`, `read`, `read-all` |
| D16 Admin finance | total payments, commission, dues, refunds, by service, recent transactions, document hold | `GET /admin/finance/summary` + settlements/document holds |
| D18 Content | offers, destinations, legal sections, FAQ | Admin CRUD + public `offers`, `featured-destinations`, `legal/{type}`, `faq` |
| D25/D32 Roles | custom role, permissions, templates, Owner/system protection | `POST/PATCH/DELETE organizations/{org}/roles`, `PUT .../permissions` |
| D32 Hotel staff | shift (free text) | `PATCH organizations/{org}/members/{membership}` |
| D23 Visa desk | customer messages on visa request | `GET/POST company/visa-requests/{id}/messages` |
| D28/D34 Hotel reports | 7d/month/year, revenue, occupancy, ADR, cancellation, sources, room types, arrivals, export | `hotel-reports/summary`, `export`; `guest_country`, `source`, `expected_arrival_time`, `arrival_status` |
| Customer payments | status/date/service filters, yearly paid/refunded | `GET /payments`, `GET /payments/summary` |
| Search | destinations, saved/recent, popular | `GET /search`, `/search/history`, `/search/popular` |
| City picker | cities/airports/IATA/popular | `GET /locations` |
| Hotel filters | stars, rating, amenities, cancellation, pay-at-hotel, guests, bbox | `GET /hotels` |
| Notifications | category bookings/offers/payments, preferences | `GET /notifications?category=`, `GET/PUT /notification-preferences` |
| Support/live chat | tickets, messages, booking link | `support/tickets` create/list/show/reply + admin reply/status |
| Favorites | destination type | `POST /favorites` type=`destination` |
| Cancel booking | refund preview | `GET /bookings/{id}/cancellation-preview` |
| Hotel checkout | special requests enum | `special_requests` on hotel booking |
| Profile/traveler | passport expiry warning | `passport_expiry_warning` in resources |

## Blocked

Flights, passport OCR, eSIM delivery/usage, payment/webhook, SMTP/SMS/WhatsApp/Push, bank transfer, MySQL 1045. See `OPEN-ITEMS.md`.
