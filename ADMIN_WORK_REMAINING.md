# Admin dashboard work remaining

This list tracks the live Nibas dashboard. Mark an item complete only after its normal UI flow and backend are verified on the live server.

## In progress

- [ ] Dashboard and Analytics — operations queues, recent orders and restocking are on Dashboard. Daily measures, period comparison and product rankings are on Analytics. Shared metric cards implemented and fixture-render tested. Authenticated live interaction check pending.

## Functional gaps

- [ ] Orders — replace the basic cards with a searchable, filterable order table, details view, status changes and courier actions.
- [ ] Products — complete product publishing status, stock and price filters, validation and edit flow.
- [ ] Customers — show order history and customer detail beyond the current searchable summary.
- [ ] Landing pages and storefront design — unify page list and editor navigation in the dashboard and verify save, preview and publish.
- [ ] Pixel and tracking — expose delivery errors and retry controls for existing tracking events.
- [ ] Fraud guard — provide clear repeat order and checkout review signals with a review workflow.
- [ ] Settings — create editable store settings backed by persisted data.
- [ ] Staff and roles — create staff accounts with enforced permissions and management UI.
- [ ] Facebook catalog — generate a product feed and show its URL and health.
- [ ] Marketing and comms — implement an opt-in audience and campaign workflow when the delivery channel is selected.
- [ ] Media manager — add image upload and selection in the product form. It currently lists image URLs from products.

## Verification

- [ ] Test desktop and mobile layouts for each tab.
- [ ] Test authorization, validation and state changes through the UI.
- [ ] Push each completed change to GitHub before deploying it to live.
