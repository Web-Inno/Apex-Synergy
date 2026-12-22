# Database Schema Report

**Snapshot date:** 2026-12-22  
**Database:** `apex_synergy_db` (configured MySQL connection)

## Counts

| Measure | Count | Scope |
| --- | ---: | --- |
| Tables | 101 | Live database tables, including Laravel support tables |
| Application tables | 93 | Tables after excluding 8 Laravel support tables |
| Database foreign-key constraints | 201 | Live schema metadata |
| Typed Eloquent relationship methods | 230 | `app/Models`, grouped below |
| Migration files / recorded migrations | 81 / 81 | Repository and live database |
| Current rows | 434 | Exact count across all 101 tables at snapshot time |

### Eloquent relationship methods

| Type | Count |
| --- | ---: |
| `BelongsTo` | 161 |
| `HasMany` | 51 |
| `HasOne` | 9 |
| `BelongsToMany` | 9 |
| **Total** | **230** |

These are relationship methods declared with one of the listed return types. Inverse Eloquent methods count separately from the underlying foreign key, so the relationship count is not expected to equal the 201 database constraints.

## Main schema areas

- **Identity and access:** users, role and permission tables, customer and rider profiles, OTP and registration records.
- **Marketplace and ordering:** restaurants, branches, menus, carts, orders, payments, refunds, reviews, and vouchers.
- **Delivery:** delivery requests and assignments, rider profiles, locations, service zones, status history, and COD remittances.
- **Finance:** financial transactions, journal entries and lines, settlements, settlement transaction links, tax liabilities, and remittances.
- **Business growth:** campaigns, participants, advertising, collaborations, sponsorships, invoices, and daily statistics.
- **Platform support:** support tickets and messages, notifications, public pages, settings, and audit logs.

## Notes

- Application tables are kept in `apex_synergy_db`; the server also contains tables in other schemas. Counts above are scoped to the configured database.
- The current database contains 434 rows total. The largest tables at snapshot time are `role_permissions` (95), `permissions` (75), `modules` (21), `restaurant_hours` (21), and `users` (18).
- The schema uses a mix of relational constraints and Eloquent relationships. Examples include a unique order-to-delivery association and many-to-many links for roles/permissions, menu add-ons, settlements/transactions, and tax remittances/liabilities.
- Row counts describe the local database at the time of inspection and will change as the application is used.
