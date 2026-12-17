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
php artisan serve                          # http://localhost:8000
php artisan queue:work                     # files d'attente (Redis)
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

Le lien de suivi public d'une commande s'ouvre sur `/suivi/{jeton}` : le jeton figure sur la fiche de la commande dans l'admin.

## Organisation du code

| Dossier | Contenu |
|---|---|
| `app/Enums` | Statuts et types (commandes, sous-commandes, courses, paiements, incidents…) |
| `app/Models` | Modèles Eloquent (30 tables métier) |
| `app/Services` | Règles métier : `DeliveryFeeCalculator`, `OrderStatusResolver`, `CourierEarningCalculator` |
| `app/Support/Roles.php` | Les 7 profils et la matrice des permissions par module |
| `app/Filament/Admin` | Panel de l'équipe FaiChap |
| `app/Filament/Partenaire` | Panel des restaurants et commerces |
| `database/seeders` | Rôles, paramètres de la plateforme, données de démonstration |

## Tests

```bash
php artisan test
```

Les tests utilisent SQLite en mémoire.
