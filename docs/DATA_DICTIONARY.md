# CargoTrace Data Dictionary

| Table | Important fields | Constraints and purpose |
|---|---|---|
| `users` | `name`, `email`, `password`, `role` | Email unique; role is `admin`, `operator`, or `customer`. Passwords are hashed. |
| `carriers` | `name`, `code`, `contact_email` | Code is unique and identifies a carrier. |
| `locations` | `name`, `city`, `country`, `latitude`, `longitude` | Coordinates are nullable decimals bounded by latitude/longitude ranges at request validation. |
| `shipments` | `shipment_number`, customer/carrier/origin/destination IDs, cargo type, weight, volume, expected departure/arrival, current status | Shipment number unique; foreign keys protect references; arrival must follow departure; status follows the lifecycle. |
| `shipment_items` | shipment ID, description, quantity, weight | Shipment deletion cascades; represents item-level cargo details. |
| `tracking_events` | shipment ID, status, event time, location, coordinates, description, creator, estimated arrival | Historical rows are retained; event timestamps are indexed and validated against later events. |
| `shipment_exceptions` | shipment ID, type, severity, status, description, detected/resolved times | Status is `OPEN`, `INVESTIGATING`, or `RESOLVED`; severity is `LOW`, `MEDIUM`, or `HIGH`. |
| `notifications` | UUID, notifiable morph key, data, read time | Laravel database notifications; shipment status/tracking changes notify the shipment customer. |
| `audit_logs` | actor, action, entity type/ID, before/after JSON, IP, timestamps | Captures actor and before/after snapshots for important operational changes. |
| `personal_access_tokens` | tokenable morph key, token hash, abilities, expiry | Managed by Laravel Sanctum for API token authentication. |

Shipment foreign keys restrict deletion of referenced users/carriers/locations where preserving historical ownership is important. Tracking events and exceptions are deleted with their shipment.
