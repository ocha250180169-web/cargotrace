# CargoTrace Data Model

## Core entities

- `users` 1-to-many `shipments` as customer.
- `carriers` 1-to-many `shipments`.
- `locations` 1-to-many shipments as origin and destination.
- `shipments` 1-to-many `shipment_items`, `tracking_events`, and `shipment_exceptions`.
- `users` 1-to-many `tracking_events` as creator.
- `audit_logs` reference users and arbitrary entities.
- Laravel `notifications` belong polymorphically to users.

## Unique and indexed fields

- `users.email` is unique.
- `carriers.code` is unique.
- `shipments.shipment_number` is unique.
- Status, event time, shipment foreign keys, and audit entity references are indexed.

## Lifecycle

`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`

The lifecycle service prevents skipped and backward transitions. Tracking events are append-only history records and may repeat the current status for location-only updates.

## ERD

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : owns_as_customer
    USERS ||--o{ TRACKING_EVENTS : creates
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ NOTIFICATIONS : receives
    CARRIERS ||--o{ SHIPMENTS : transports
    LOCATIONS ||--o{ SHIPMENTS : origin
    LOCATIONS ||--o{ SHIPMENTS : destination
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : contains
    SHIPMENTS ||--o{ TRACKING_EVENTS : records
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : encounters

    USERS {
        bigint id PK
        string name
        string email UK
        string role
    }
    CARRIERS {
        bigint id PK
        string code UK
        string name
    }
    LOCATIONS {
        bigint id PK
        string name
        string city
        string country
        decimal latitude
        decimal longitude
    }
    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        string current_status
        datetime expected_arrival
    }
    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string description
        unsigned quantity
        decimal weight_kg
    }
    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint created_by FK
        bigint location_id FK
        string status
        datetime event_time
        datetime estimated_arrival
    }
    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        string type
        string severity
        string status
    }
    NOTIFICATIONS {
        uuid id PK
        string notifiable_type
        bigint notifiable_id
        text data
        datetime read_at
    }
    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
        string action
        string entity_type
        bigint entity_id
    }
```

See [DATA_DICTIONARY.md](./DATA_DICTIONARY.md) for field and constraint details.
