# CargoTrace Architecture

```mermaid
flowchart LR
    Browser[Blade UI / Vanilla JS] --> Web[Web routes + auth middleware]
    Client[Postman / API client] --> API[REST routes + Sanctum]
    Web --> Controllers[HTTP controllers]
    API --> Controllers
    Controllers --> Services[Shipment lifecycle / ETA / audit / external data services]
    Services --> Models[Eloquent models]
    Models --> DB[(MySQL)]
    Services --> External[Open-Meteo / Nominatim via Laravel HTTP Client]
    Models --> Notifications[Database notifications]
```

Controllers validate and authorize web/API requests. Services hold reusable domain rules such as sequential shipment transitions, ETA calculations, audit writes, and external HTTP calls. Eloquent models provide database relations and query scopes. MySQL stores operational data, audit snapshots, notifications, and API tokens.

External service failures are returned as explicit JSON errors with a gateway status; external data is not treated as verified delay evidence.
