# Installer et lancer Rihla

## Prérequis

### Avec Docker (recommandé)

- Docker Desktop récent avec le plugin `docker compose`.
- Ports 8080 et 3306 disponibles.
- Accès Internet pour récupérer les images et, lors de la publication d'un trajet, consulter OSRM/Nominatim.

### Installation locale

- PHP 8.2+ avec `ctype`, `iconv`, `mbstring`, `PDO`, `pdo_mysql` et `intl`.
- Composer 2.
- MySQL 8.

## Docker Compose

1. Cloner ou télécharger le dépôt.
2. Copier `.env.example` vers `.env` si ce fichier n'existe pas, puis remplacer les valeurs de démonstration pour `APP_SECRET`, les mots de passe MySQL et `NOMINATIM_CONTACT_EMAIL`. Ne partagez pas `.env`.
3. Depuis la racine du projet, lancer :

   ```sh
   docker compose up --build
   ```

4. Ouvrir [http://localhost:8080](http://localhost:8080). Au premier démarrage, le conteneur attend MySQL, applique les migrations et charge les exemples. Les démarrages suivants conservent les données.

La base persiste dans le volume Docker `mysql_data`. Pour arrêter sans supprimer les données, utilisez `Ctrl+C`, puis `docker compose down`. Ne lancez pas `docker compose down -v` sauf si vous souhaitez supprimer la base.

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Conductrice | `conductrice@covoiturage.test` | `Covoiturage2026!` |
| Passager | `passager@covoiturage.test` | `Covoiturage2026!` |

Changez ces mots de passe, les identifiants MySQL et `APP_SECRET` avant d'exposer le site sur Internet. Utilisez des caractères URL-sûrs pour `MYSQL_PASSWORD` ou encodez-les dans l'URL de connexion.

## Commandes utiles

```sh
docker compose logs -f app
docker compose exec app php bin/console doctrine:migrations:status
docker compose exec app php bin/console app:seed-demo
docker compose down
```

Pour repartir d'une base vide, arrêtez les conteneurs et supprimez explicitement le volume `mysql_data` seulement si vous acceptez de perdre les données.

## Installation locale

1. Copier `.env.example` vers `.env` si ce fichier n'existe pas, puis modifier `.env` ou `.env.local`.
2. Configurer `DATABASE_URL` vers une base MySQL 8 accessible.
3. Installer les paquets et préparer la base :

   ```sh
   composer install
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console app:seed-demo
   ```

4. Lancer le serveur de développement :

   ```sh
   php -S 127.0.0.1:8000 -t public
   ```

5. Ouvrir [http://127.0.0.1:8000](http://127.0.0.1:8000).

## Géocodage et carte

- Le géocodage des villes inconnues utilise Nominatim. Configurez `NOMINATIM_CONTACT_EMAIL` avec une adresse de contact valide et descriptive ; les résultats sont conservés 30 jours et les requêtes manquantes sont espacées d'au moins une seconde.
- La distance et la géométrie routières sont obtenues avec le serveur public OSRM et mises en cache 24 heures.
- La carte crédite OpenStreetMap. Respectez les politiques d'utilisation des services publics Nominatim, OSRM et des tuiles OpenStreetMap ; ils ne sont pas des services de production garantis.

## Dépannage

- **MySQL n'est pas prêt** : attendez le statut `healthy` (`docker compose ps`) puis consultez `docker compose logs database`.
- **Le port 8080 est déjà pris** : modifiez le port hôte dans la section `ports` de `docker-compose.yml`, par exemple `8081:80`.
- **Erreur de connexion DB** : gardez le nom d'hôte `database` dans `DATABASE_URL` pour Docker Compose. Il ne s'agit pas de `localhost` depuis le conteneur.
- **Un trajet ne se publie pas** : vérifier les noms de villes, le format de date et l'accès Internet au service OSRM ; l'erreur est affichée dans l'application.
- **CSS non actualisé** : actualisez la page sans cache ; les styles sont servis depuis `public/styles/app.css`.

## Tests

Avec PHP et Composer installés :

```sh
composer test
```

Le test de réservation concurrente doit être exécuté avec une base MySQL 8 réelle ; les tests unitaires seuls ne simulent pas les verrous InnoDB.
