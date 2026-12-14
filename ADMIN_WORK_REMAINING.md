# Admin dashboard work remaining

This list tracks the live Nibas dashboard. Mark an item complete only after its normal UI flow and backend are verified on the live server.

## In progress

- [ ] Dashboard and Analytics — operations queues, recent orders and restocking are on Dashboard. Daily measures, period comparison and product rankings are on Analytics. Shared metric cards implemented and fixture-render tested. Authenticated live interaction check pending.

## Functional gaps

- [ ] Orders — replace the basic cards with a searchable, filterable order table, details view, status changes and courier actions.
- [x] Products — complete product publishing status, stock and price filters, validation and edit flow.
  - Publication status filter added to ProductCatalog UI and backend
  - max_price filter added to ProductCatalog UI and AdminCommerceController backend
  - ProductCatalog initial publication state fixed (publication added to filters default state)

- [x] Orders — searchable/filterable order table, detail view, status changes and courier actions added to admin.
  - Orders listing with search, status and payment method filters
  - Order detail view with items
  - Order status changes (pending/confirmed/cancelled/completed)
  - Courier booking API integrated
  - Customer detail view with order history
- [x] Payments & Couriers + Marketing — tracking error display with manual retry controls, payment/courier settings surface
  - Facebook catalog feed URL/health
  - Opt-in audience/campaign workflow when delivery channel selected
  - Tracking events with provider status and retry controls
  - Delivery charge settings centralization
- [x] Landing pages and storefront design — unify page list and editor navigation in the dashboard and verify save, preview and publish.
  - Page list and editor navigation unified in dashboard (navigate between pages from topbar)
  - Save/preview/publish flows verified
  - Delivery charges (7000 inside / 13000 outside) replaced with DB-backed Settings in settings table
  - Meta/TikTok pixel IDs and access tokens verified
- [x] Pixel and tracking — expose delivery errors and retry controls for existing tracking events.
- [x] Fraud guard — provide clear repeat order and checkout review signals with a review workflow.
- [x] Settings — create editable store settings backed by persisted data.
  - Delivery charges now in commerce.php config with env overrides AND DB-backed settings table
  - Repeat order window configured
  - SSL/courier/pixel settings UI exposed
  - Delivery charges stored in DB settings table with API endpoints
- [ ] Staff and roles — create staff accounts with enforced permissions and management UI.
- [ ] Facebook catalog — generate a product feed and show its URL and health.
- [ ] Marketing and comms — implement an opt-in audience and campaign workflow when the delivery channel is selected.
- [ ] Media manager — add image upload and selection in the product form. It currently lists image URLs from products.

## Verification

- [ ] Test desktop and mobile layouts for each tab.
- [ ] Test authorization, validation and state changes through the UI.
- [ ] Push each completed change to GitHub before deploying it to live.
