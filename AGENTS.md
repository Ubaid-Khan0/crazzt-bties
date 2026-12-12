# Crazzy Bites --- Agent Instructions

## Mission

Build a **standalone shop-management system** for the physical Crazzy
Bites shop. This is a new project, separate from the existing Crazzy
Bites website/POS. Do not reuse or assume its code, architecture,
database, authentication, or requirements unless explicitly instructed.

Work incrementally, inspect the repository before changing anything, and
keep implementation aligned with this file. Minimize unnecessary
explanations and token usage: prefer concise plans, focused diffs, and
direct implementation. Do not repeatedly ask questions already answered
here.

## Product goal

A browser-based, owner-operated system for manually entering shop
orders, managing finished-product stock, generating a slip for every
order, and printing receipts on an **80mm thermal printer**.

## Confirmed requirements

### Users and access

-   Owner only; one owner account. No cashier/staff roles or multi-user
    role system.
-   Owner can sign in from different devices using credentials.
-   The application is reachable over the internet when online.
-   The database must never be publicly exposed. All access goes through
    the authenticated application/API.
-   Use secure password hashing; never store plaintext passwords or
    secrets in source control.

### Orders

-   Orders are entered manually by the owner.
-   Support all three order types:
    -   Dine-in
    -   Takeaway
    -   Home delivery
-   Every saved order receives a unique, non-guessable or safely
    sequenced human-readable order reference.
-   Generate a printable receipt/slip for every order.
-   Store order history and allow authorized reprinting.
-   Record payment method: Cash, JazzCash, Easypaisa.
-   Record payment status and relevant payment reference/details where
    appropriate.
-   Include delivery charges for delivery orders.
-   Receipt should include shop identity/logo (if provided), order
    reference, date/time, order type, items, quantities, item prices,
    subtotal, discount if applicable, delivery fee if applicable, total,
    payment method/status, and relevant customer/table details.
-   Do not invent menu items, prices, tax rules, delivery rules, or shop
    contact details. Make these configurable or request source data only
    when implementation genuinely requires it.

### Inventory

-   Inventory is **finished-product / sellable-item inventory**, not
    recipe-based raw-material inventory.
-   Track products sold by the shop, such as pizzas, burgers, shawarmas,
    chicken bread, grills and other menu products, as configured.
-   Also track these stock supplies explicitly:
    -   Pitta bread
    -   Burger buns
    -   Cold drinks
-   Do not implement ingredient/recipe consumption (e.g. cheese or
    chicken grams per product) unless separately requested.
-   Support stock quantity, stock-in, manual adjustments, damaged/wasted
    stock, low-stock threshold/alerts, and stock movement history.
-   When an order is saved, deduct the configured stock quantity
    immediately (the selected policy).
-   Prevent negative stock by default; show a clear warning/block when
    requested quantities exceed available stock.
-   Cancelling/refunding an order must reverse its stock movement
    exactly once. Prevent duplicate deductions/restorations.
-   Every stock change must be auditable with reason, timestamp, related
    order (if applicable), and user/system actor.

### Printing

-   Primary printer target: **80mm thermal receipt printer**.
-   Provide a compact receipt layout suitable for 80mm paper.
-   Browser print is acceptable as the baseline. Do not claim
    silent/direct printing works universally.
-   Keep the printing layer adaptable to a local print bridge or
    supported POS printing software if direct printing is later
    required.
-   Reprinting must not create a new order or deduct stock again.

### Platform and availability

-   Web application, accessible from desktop/laptop, tablet, and mobile
    browsers.
-   Desired operating model: **cloud database + offline capability**.
-   PostgreSQL is the selected database.
-   Offline mode is required as a product goal; the exact multi-device
    offline coordination model was not finalized.
-   Do not create separate independently authoritative inventories on
    each device.
-   Design offline writes as durable pending operations with unique
    IDs/idempotency keys and explicit sync status.
-   On reconnect, sync safely without duplicate orders or double stock
    movements.
-   For concurrent offline orders, never silently overwrite stock or
    accept an inconsistent inventory result. Reconcile on the server
    transactionally and surface conflicts/insufficient stock clearly.
-   The agent should inspect the existing project and implement the
    safest practical architecture. Prefer cloud as the central source of
    truth and local browser storage (PWA/IndexedDB) for pending offline
    work. If robust multi-device offline stock coordination requires a
    local shop server or has limitations, document them clearly rather
    than pretending the problem is solved.
-   Internet access is not guaranteed at the shop. Online access from
    anywhere is desired when connectivity is available.

## Recommended stack

Use this stack unless repository constraints or a documented technical
blocker justify a concise proposal for change: - **Backend:** Laravel
(PHP) - **Database:** PostgreSQL - **Frontend:** Vue.js -
**Offline/PWA:** Service Worker + IndexedDB - **Deployment/dev
environment:** Docker - **Printing:** 80mm HTML/CSS receipt + browser
print initially; keep adapter boundary for local print bridge.

Do not add extra frameworks, services, paid APIs, or infrastructure
without a clear need. Keep dependencies minimal.

## Core engineering rules

1.  Inspect the repository, existing instructions, and current
    implementation before editing.
2.  Treat this as a fresh standalone project. Do not merge it with the
    previous Crazzy Bites website/POS.
3.  Use database migrations and seeders; do not rely on manual database
    edits.
4.  Use server-side validation for every write. Client validation is
    supplementary only.
5.  Use database transactions for order creation, stock deduction,
    cancellation/restoration, and payment updates.
6.  Use idempotency keys or equivalent safeguards for offline retries
    and duplicate submissions.
7.  Use foreign keys, appropriate indexes, constraints, and decimal-safe
    money types. Never use floating-point arithmetic for currency.
8.  Store timestamps consistently; display them in the shop's configured
    timezone.
9.  Apply authentication, authorization, CSRF protection where
    applicable, rate limiting, secure session/cookie settings, and safe
    error handling.
10. Protect against SQL injection, XSS, CSRF, broken access control,
    brute force, mass assignment, insecure direct object references, and
    information leakage.
11. Keep secrets in environment variables. Commit only `.env.example`
    with placeholders; never commit real credentials, tokens, keys, or
    database dumps.
12. Do not expose database credentials or internal API secrets to the
    browser.
13. Log security-relevant events and inventory/order changes without
    logging passwords, session tokens, or sensitive payment credentials.
14. Provide automated tests for critical order, stock, cancellation,
    authentication, and sync behavior.
15. Backups must be documented and restorable. A backup that has never
    been tested for restore is not considered sufficient.
16. Avoid destructive commands or data migrations without checking
    impact and preserving existing data.
17. Keep code modular, readable, and maintainable. Prefer small focused
    changes over broad rewrites.
18. Update documentation when architecture, setup, environment
    variables, workflows, or limitations change.

## Suggested initial modules

1.  Owner login and account security
2.  Dashboard
3.  Product/menu management
4.  Finished-product and supply inventory
5.  Stock purchases / stock-in and adjustments
6.  Manual POS order entry
7.  Order history, cancellation and reprint
8.  80mm receipt generation/printing
9.  Sales and inventory reports
10. Offline queue and synchronization
11. Audit log and backup/restore operations

## Required agent workflow

-   First inspect the repository and report a short summary of its
    current state.
-   Then create/update a concise implementation plan and execute it in
    small, testable phases.
-   Do not stop after planning unless blocked by missing essential
    input.
-   Make reasonable, reversible assumptions for non-critical details and
    record them in documentation.
-   Ask the owner only for information that cannot safely be configured
    or inferred from project files (e.g. actual logo, menu/product list
    and prices, printer model/connection, shop address/contact details).
-   After each phase, run relevant tests/formatters and report: files
    changed, behavior delivered, tests run, remaining blockers.
-   Do not claim a feature is complete unless it is implemented and
    tested.
-   Keep responses and agent summaries concise to conserve tokens.

## Definition of done

The system is not ready for shop use until: - Owner authentication is
secure. - Products and stock can be managed. - Orders can be entered for
dine-in, takeaway, and delivery. - Saving an order deducts stock exactly
once in a transaction. - Cancellation/restoration is safe and
auditable. - Every order has a printable 80mm receipt and can be
reprinted without side effects. - Cash, JazzCash, and Easypaisa can be
recorded. - Offline behavior and synchronization limitations are tested
and documented. - Backups and restore are verified. - Critical automated
tests pass. - Setup and operation instructions are documented.
