# CargoTrace Architecture

```mermaid
flowchart LR
    Browser[Blade UI / Vanilla JS] --> Web[Web routes + auth middleware]
    Client[Postman / API client] --> API[REST routes + Sanctum]
    Web --> Controllers[HTTP controllers]
    API --> Controllers
    Controllers --> Services[TrackingService / ExceptionService / shipment lifecycle / ETA / audit / external data services]
    Services --> Models[Eloquent models]
    Models --> DB[(MySQL)]
    Services --> External[Open-Meteo / Nominatim via Laravel HTTP Client]
    Models --> Notifications[Database notifications]
```

Controllers validate and authorize web/API requests. `TrackingService` owns tracking-event creation, time ordering, lifecycle validation, audit writes, customer notifications, and terminal-delivery enforcement. `ExceptionService` owns exception creation, updates, resolution timestamps, and audit writes. These services are shared by both web and API controllers and wrap multi-record changes in database transactions. Other services provide shipment lifecycle rules, ETA calculations, audit logging, and external HTTP calls. Eloquent models provide database relations and query scopes. MySQL stores operational data, shipment items, audit snapshots, notifications, and API tokens.

External service failures are returned as explicit JSON errors with a gateway status; external data is not treated as verified delay evidence.
