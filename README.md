# Rihla — plateforme régionale de covoiturage

Application web de covoiturage pour les trajets marocains avec étapes intermédiaires et réservation de portions de parcours. Projet construit avec Symfony 7.4, PHP 8.2+ et MySQL 8.

## Fonctionnalités

- Comptes conducteur/passager, profils publics et avis.
- Enregistrement de véhicules et publication de trajets de 2 à 8 étapes.
- Recherche par villes et date.
- Réservation de plusieurs places sur tout ou partie d'un itinéraire.
- Disponibilité calculée indépendamment pour chaque segment ; les réservations concurrentes sont sérialisées en verrouillant le trajet MySQL.
- Annulation passager plus de 24 h avant son étape de départ ; le conducteur peut annuler avant le départ, ce qui annule ses réservations.
- Prix simulé par place : distance routière réelle du segment × tarif conducteur au kilomètre. Aucun paiement réel.
- Géocodage Nominatim, itinéraires OSRM mis en cache et carte OpenStreetMap avec attribution.
- Docker Compose, migration Doctrine et données de démonstration au démarrage.

## Démarrer

La méthode recommandée est Docker :

```sh
docker compose up --build
```

Ouvrir http://localhost:8080. Les détails, comptes de démonstration et dépannage sont dans [INSTALL.md](INSTALL.md).

En local, installer PHP 8.2+, Composer et MySQL 8, copier `.env.example` vers `.env`, régler `DATABASE_URL` et `APP_SECRET`, puis :

```sh
composer install
php bin/console doctrine:migrations:migrate
php bin/console app:seed-demo
php -S 127.0.0.1:8000 -t public
```

## Tests

```sh
composer install
composer test
```

Les tests ciblent la disponibilité sur des segments qui se chevauchent ou non. La protection contre les courses concurrentes de bout en bout doit être vérifiée sur MySQL 8.

## Documentation

- [Modèle de données](docs/MODELE.md)
- [Décisions métier](docs/DECISIONS.md)
- [Installation et dépannage](INSTALL.md)

## Limites connues

- Les paiements sont simulés ; aucun prestataire ni argent réel n'est impliqué.
- Les données de démonstration et identifiants MySQL sont partagés volontairement. Changez les mots de passe et `APP_SECRET` avant tout déploiement public.
- Le serveur public OSRM est un service communautaire sans garantie de disponibilité ; pour un trafic important, déployer ou choisir une instance conforme à ses conditions.
- Les temps d'arrivée des étapes intermédiaires sont estimés à 65 km/h à partir des distances OSRM, et ne constituent pas une promesse de temps réel.
