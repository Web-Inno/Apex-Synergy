# Backend / Frontend Integration Gap Report

**Reviewed:** 2026-12-22  
**Scope:** `routes/web.php`, controllers, and Blade/JS under `resources/views` and `resources/js`. A gap means backend behavior or JSON endpoints exist but no matching user-facing page or frontend request/action was found.

## Confirmed gaps

| Priority | Feature | Backend present | Frontend gap |
| --- | --- | --- | --- |
| High | Admin finance reporting and reconciliation | `FinancialReportController` exposes platform summary, ledger, reconciliation, and commission override endpoints (`routes/web.php:658-686`). | `resources/views/pages/admin/reports/index.blade.php` is only a comment; no page calls the summary, ledger, or reconciliation routes. There is no reports entry in the admin navigation. |
| High | Admin tax setup and remittance | `TaxManagementController` supports tax-rule list/create/update, tax summary, and remittance (`routes/web.php:669-685`). | No tax page or frontend calls were found. Admin navigation has no tax entry. |
| High | Admin branch location and coverage operations | `LocationManagementController` supports location verification, service-area editing, zone assignment, and area analytics (`routes/web.php:689-700`). | No UI calls these endpoints. Admin branch `show` and `edit` Blade files are placeholders; the branch list only reviews registration approval. |
| High | Growth operations | Restaurant APIs support ad creation, collaboration proposals and responses, agreement acceptance, sponsorship requests, and campaign responses (`RestaurantGrowthController`). Admin APIs support managing ads, invoices, business partners, collaborations, sponsorships, and campaigns (`routes/web.php:703-817`). | Both growth pages only fetch an overview/analytics endpoint. No action calls were found in the restaurant growth page, and the admin growth page has summary cards only. The admin navigation has no Growth entry. |
| Medium | Restaurant billing history | Restaurant API provides subscription invoices (`routes/web.php:389`) and settlement history (`routes/web.php:405`). | Restaurant subscription UI loads plans and active subscription only; it does not call the invoice endpoint. No restaurant page calls the settlement-history endpoint. |

## Partial coverage

- Admin subscriptions includes invoice list/payment integration, while the partner-facing restaurant subscription page omits its own invoice history.
- Public campaign and offer browsing exists. The admin and restaurant growth workflows that create and manage those records are only represented by aggregate overview pages.
- Admin branch approval and service-zone management pages exist, but they do not expose the separate branch pin verification, polygon/radius coverage, branch-zone assignment, or coverage analytics endpoints.

## Items checked and not counted as gaps

Customer ordering, phone verification during checkout, saved addresses, favourites, voucher claiming, restaurant menu/add-on management, content-policy acceptance, rider location tracking, rider payout details/history, COD workflows, and admin settlement processing have corresponding UI calls or forms in the inspected frontend.

## Suggested implementation order

1. Build admin finance and tax pages, since those workflows affect financial visibility and compliance operations.
2. Add branch location/coverage controls to an admin branch detail/edit page.
3. Add action flows to the restaurant and admin Business Growth pages.
4. Add restaurant invoice and settlement history to the partner billing/earnings area.

This is a source-code coverage review, not an execution-level check. Routes may also be consumed by clients outside this repository; those integrations were not counted as local frontend pages.
