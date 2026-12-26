# FaiChap Livraison

Plateforme de livraison multi-restaurants de Natitingou. Référence technique : `../FaiChap_Stack_Technique.md`.

**Stack :** Laravel 13 · PHP 8.3+ · MySQL 8 · Redis · Filament 5 (admin et partenaire) · Livewire.

## Démarrer en local

Prérequis : PHP 8.3+ (extensions `intl`, `gd`, `zip`, `pdo_mysql`), Composer, Node 22, Docker Desktop.

```bash
docker compose -f compose.dev.yml up -d   # MySQL 8 (port 3307) + Redis (6379)
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed          # schéma + données de démonstration
npm install && npm run build              # styles et scripts (Tailwind, Vite)
php artisan serve                          # http://localhost:8000
php artisan queue:work                     # files d'attente (Redis)
php artisan schedule:work                  # tâches planifiées (alertes partenaires)
```

## Accès de démonstration

Mot de passe de tous les comptes : `password` (données fictives, uniquement hors production).

| Espace | URL | Téléphone | Profil |
|---|---|---|---|
| Admin | `/admin` | 01 90 00 00 00 | Super administrateur |
| Admin | `/admin` | 01 63 00 00 01 | Responsable des opérations |
| Admin | `/admin` | 01 63 00 00 02 | Responsable commercial |
| Admin | `/admin` | 01 63 00 00 03 | Comptable |
| Partenaire | `/partenaire` | 01 66 00 00 01 | Gérant de Jojo Grill |
| Livreur | `/livreur` | 01 62 00 00 11 | Koffi A. (code à usage unique, comme les clients) |
| Client | `/connexion` | n’importe quel numéro 01… | Code à usage unique : affiché à l’écran en local, et écrit dans `storage/logs/laravel.log` |

L’espace client (`/`) permet aussi de commander **sans compte**.

**Paiement (en attendant le choix du prestataire)** : Mobile Money vers un numéro marchand avec validation manuelle (bouton « Valider le paiement » sur la commande dans l’admin, réservé à l’administrateur et au comptable), ou espèces à la livraison. Numéros marchands : variables `FAICHAP_MERCHANT_MTN` et `FAICHAP_MERCHANT_MOOV`.

Le lien de suivi public d'une commande s'ouvre sur `/suivi/{jeton}` : le jeton figure sur la fiche de la commande dans l'admin.

## Notifications

| Canal | Destinataires | En local |
|---|---|---|
| Site (cloche) | Équipe FaiChap, partenaires, livreurs | Actif |
| Push (PWA) | Partenaires, livreurs | Clés VAPID dans `.env` (`php artisan webpush:vapid`). Sous Windows, définir la variable d’environnement système `OPENSSL_CONF` (ex. `C:\xampp\php\extras\ssl\openssl.cnf`) |
| WhatsApp (Cloud API) | Clients, codes de connexion | `WHATSAPP_DRIVER=log` : messages écrits dans `storage/logs/laravel.log` |
| SMS (secours) | Repli WhatsApp, relance partenaire | `SMS_DRIVER=log` (agrégateur à choisir) |
| Email | Équipe (échecs de paiement) | Pilote mail de `.env` |

Les envois partent par la file d’attente : lancer `php artisan queue:work`, indispensable au repli SMS (vérification 3 minutes après chaque WhatsApp).

Les modèles WhatsApp à faire valider par Meta sont listés dans `docs/modeles-whatsapp.md`. Le journal des envois et leur coût se consultent dans l’admin, menu Paramètres → Journal des notifications.

## Mise en ligne : à vérifier

- `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, une `APP_KEY` propre au serveur (la conserver : elle chiffre des données), des mots de passe forts pour MySQL et Redis (`REDIS_PASSWORD`).
- `WHATSAPP_DRIVER=cloud` et un agrégateur SMS branché : sans eux, l’envoi est noté en échec et les codes de connexion ne partent pas.
- Nginx : racine sur `public/` uniquement, et PHP exécuté pour `index.php` seulement (jamais dans `/storage`). MySQL et Redis fermés à l’extérieur.
- Derrière Cloudflare ou un répartiteur de charge : déclarer `trustProxies` dans `bootstrap/app.php`, sinon tous les visiteurs partagent les mêmes limites d’essais.
- `composer install --no-dev`, `composer audit`, `npm ci && npm run build`, `php artisan migrate --force`, puis `php artisan queue:restart`.
- Ne pas importer la base de démonstration : ses comptes ont tous le mot de passe `password`.

## Photos et logos

Photos des plats, logos et couvertures s’envoient depuis l’admin (fiches partenaire et produit) et depuis l’espace partenaire (produits et page « Ma vitrine »). Les images sont recadrées et réduites dans le navigateur avant l’envoi, puis converties en WebP (`thumb` 320 px pour les listes, `webp` 800 px pour la page produit). Stockage : disque `public`, d’où la commande `php artisan storage:link` à lancer une fois par installation.

## Cartes de partage 9:16

Chaque plat a une page partageable (`/r/{restaurant}/{plat}`) et une carte 1080×1920 (`…/carte.jpg`, `?telecharger=1` pour la télécharger), générée par `App\Services\ShareCardGenerator`. Les cartes sont mises en cache dans `storage/app/share-cards` et régénérées automatiquement quand le nom, le prix ou la photo changent. Police : Epilogue (`resources/fonts`, licence OFL).

## Organisation du code

| Dossier | Contenu |
|---|---|
| `app/Enums` | Statuts et types (commandes, sous-commandes, courses, paiements, incidents…) |
| `app/Models` | Modèles Eloquent (30 tables métier) |
| `app/Services` | Règles métier : `DeliveryFeeCalculator`, `OrderStatusResolver`, `CourierEarningCalculator` |
| `app/Support/Roles.php` | Les 7 profils et la matrice des permissions par module |
| `app/Livewire/Client` | Espace client : accueil, vitrine, panier, suivi, connexion, compte |
| `app/Livewire/Courier` | Espace livreur : tournée, retraits, livraison, incidents, gains |
| `app/Payments` | Passerelles de paiement interchangeables (`PaymentGateway`) |
| `app/Filament/Admin` | Panel de l'équipe FaiChap |
| `app/Filament/Partenaire` | Panel des restaurants et commerces |
| `database/seeders` | Rôles, paramètres de la plateforme, données de démonstration |

## Tests

```bash
php artisan test
```

Les tests utilisent SQLite en mémoire.
