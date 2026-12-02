# Modèle de données

```mermaid
erDiagram
    USER ||--o{ VEHICLE : possede
    USER ||--o{ RIDE : conduit
    VEHICLE ||--o{ RIDE : utilise
    RIDE ||--|{ RIDE_STOP : comporte
    CITY ||--o{ RIDE_STOP : localise
    RIDE ||--o{ BOOKING : recoit
    USER ||--o{ BOOKING : reserve
    RIDE_STOP ||--o{ BOOKING : depart
    RIDE_STOP ||--o{ BOOKING : arrivee
    RIDE ||--o{ REVIEW : concerne
    USER ||--o{ REVIEW : redige
    USER ||--o{ REVIEW : recoit

    USER {
        int id PK
        string full_name
        string email UK
        string password
        json roles
    }
    CITY {
        int id PK
        string name
        string region
        decimal latitude
        decimal longitude
    }
    VEHICLE {
        int id PK
        int owner_id FK
        string make
        string model
        string plate_number UK
        int seats
    }
    RIDE {
        int id PK
        int driver_id FK
        int vehicle_id FK
        datetime departure_at
        decimal price_per_km
        string status
        json route_geometry
    }
    RIDE_STOP {
        int id PK
        int ride_id FK
        int city_id FK
        int position
        datetime arrival_at
        decimal distance_from_previous_km
    }
    BOOKING {
        int id PK
        int ride_id FK
        int passenger_id FK
        int start_stop_id FK
        int end_stop_id FK
        int seats
        decimal total_price
        string status
    }
    REVIEW {
        int id PK
        int ride_id FK
        int author_id FK
        int target_id FK
        int rating
        string comment
    }
```

## Invariants et relations

- `RideStop.position` est unique par trajet et définit l'ordre du parcours. `distanceFromPreviousKm` décrit le segment qui arrive à cette étape ; le premier arrêt porte une distance nulle.
- Une réservation conserve ses deux étapes de départ/arrivée, son nombre de places, son prix à la confirmation et son état. Les réservations annulées restent en base pour l'historique, mais ne consomment plus de capacité.
- Pour chaque segment demandé, la somme des places réservées par les réservations dont l'intervalle chevauche ce segment ne dépasse pas la capacité passager du véhicule.
- Le prix est `somme(distance des segments) × tarif MAD/km du conducteur × nombre de places`.
- Un compte peut être à la fois conducteur et passager ; le rôle de conducteur découle de la possession d'un véhicule et de la publication de trajets.
- Un avis relie un auteur, un destinataire et un trajet. Une contrainte unique empêche un doublon auteur/destinataire pour le même trajet.

Les migrations Doctrine sont dans `migrations/`. Les entités Doctrine sont dans `src/Entity/`.
