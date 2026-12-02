# Journal des décisions métier

## 2026-12-02 — Première version fonctionnelle

### Capacité et étapes

Une place libérée à un arrêt intermédiaire peut être réservée par un passager pour le segment suivant. Une réservation n'occupe que les segments compris entre ses deux arrêts. Le conducteur peut réserver plusieurs places en une seule demande ; toutes sont comptabilisées sur chacun des segments concernés.

### Tarification

OSRM fournit les distances routières entre les arrêts consécutifs. Le conducteur définit un tarif commun en MAD/km, proposé par défaut à 0,80 MAD/km. Le prix d'une réservation est la somme des distances de la portion demandée, multipliée par ce tarif puis par le nombre de places. Le prix enregistré ne change pas si le tarif du conducteur change ultérieurement.

### Modifications après réservation

Une fois un trajet publié, son parcours, ses étapes et son horaire ne sont pas modifiables dans cette version. Cela évite de déplacer silencieusement les réservations et leurs prix. Si le conducteur ne peut plus assurer le trajet, il l'annule ; les réservations confirmées sont annulées et les passagers voient l'information dans leur espace. Une nouvelle version du trajet peut ensuite être publiée.

### Annulations

Un passager peut annuler plus de 24 heures avant l'heure de départ de sa portion. Le conducteur peut annuler avant le départ général du trajet, quel que soit le délai restant. Les réservations annulées ne consomment plus de places. Aucun paiement ou remboursement réel n'est effectué.

### Avis

Après l'heure d'arrivée finale, chaque passager confirmé peut noter le conducteur et le conducteur peut noter chaque passager confirmé. Une seule note par auteur, destinataire et trajet ; aucun avis sur soi-même, aucun avis avant l'arrivée.

### Concurrence et intégrité

MySQL verrouille la ligne du trajet (`SELECT ... FOR UPDATE`) pendant la vérification et la création de réservation. Les réservations concurrentes d'un même trajet sont ainsi contrôlées séquentiellement avant confirmation, même lorsque leurs portions se chevauchent partiellement.

### Géocodage et itinéraire

Les coordonnées manquantes sont demandées à Nominatim, mises en cache 30 jours et les requêtes sont espacées globalement d'au moins une seconde par verrou applicatif MySQL. OSRM calcule distance et géométrie, mis en cache 24 heures. La carte et la documentation créditent OpenStreetMap. Les services publics sont utilisés à faible volume et sans garantie de disponibilité.
