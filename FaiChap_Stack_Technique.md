# FaiChap Livraison — Stack technique

> **Document de référence technique** — basé sur le cahier des charges fonctionnel du 29 novembre 2026
> **Version :** 1.8 — 26 décembre 2026 (sécurité : connexions, droits, codes chiffrés, opérations sous verrou)
> **Statut :** proposition (le choix du prestataire de paiement reste à valider)

---

## 1. Principe d'architecture

Une **application monolithique Laravel**, avec une **base de données MySQL centrale**, qui sert les quatre espaces :

| Espace | Technologie d'interface | Utilisateurs |
|---|---|---|
| Client | Blade + Livewire (PWA) | Clients (avec ou sans compte) |
| Partenaire | Filament (panel dédié) | Restaurants et commerces |
| Livreur | Blade + Livewire (PWA mobile) | Livreurs |
| Administrateur | Filament (panel dédié) | Équipe FaiChap (7 profils) |

**Pourquoi un monolithe ?**
- Une seule base de code à maintenir, déployer et documenter.
- Une seule base de données, comme l'exige le cahier des charges (section 2).
- Une API REST documentée est exposée en parallèle pour l'outil de gestion existant, une future application mobile et la future intégration WhatsApp.
- L'architecture reste évolutive : les modules sont séparés dans le code (domaines) et peuvent être extraits plus tard si nécessaire.

---

## 2. Stack retenue

### 2.1 Back-end

| Composant | Choix | Rôle |
|---|---|---|
| Langage | PHP 8.3+ | — |
| Framework | **Laravel** (dernière version stable) | Cœur de l'application |
| Base de données | **MySQL 8** | Base centrale unique |
| Cache / files d'attente | **Redis** | Cache, sessions, queues |
| Supervision des queues | **Laravel Horizon** | Suivi des jobs, relances, échecs |
| Temps réel | **Laravel Reverb** (WebSockets) | Statuts en direct, position livreur, chat |
| API | Laravel Sanctum + routes API versionnées (`/api/v1`) | Authentification API par jetons |
| Documentation API | **Scribe** (ou L5-Swagger / OpenAPI) | API documentée (section 15) |

### 2.2 Front-end

| Composant | Choix | Rôle |
|---|---|---|
| Admin & partenaires | **Filament** | Tableaux de bord, CRUD, filtres, exports |
| Client & livreur | **Blade + Livewire + Alpine.js** | Interfaces légères et réactives |
| CSS | **Tailwind CSS** | Design responsive mobile-first |
| Scènes 3D (client) | **Three.js** | Accueil, page restaurant et suivi ; chargé uniquement sur ces pages (section 4.10) |
| PWA | Manifest + Service Worker (ex. `vite-plugin-pwa`) | Installation sur téléphone, cache hors ligne partiel |
| Build | **Vite** | Compilation des assets |

### 2.3 Packages Laravel essentiels

| Package | Usage dans FaiChap |
|---|---|
| `spatie/laravel-permission` | 7 profils d'accès (section 7.9) |
| `spatie/laravel-activitylog` | Journal des actions importantes (sections 7.9 et 15) |
| `spatie/laravel-medialibrary` | Logos, photos produits, conversion WebP |
| `spatie/laravel-backup` | Sauvegardes automatiques base + fichiers |
| `spatie/laravel-sitemap` | Référencement Google des restaurants et produits |
| `intervention/image` | Génération des cartes de partage 9:16 |
| `maatwebsite/excel` | Exports Excel |
| `barryvdh/laravel-dompdf` | Factures, reçus, relevés partenaires en PDF |
| `pxlrbt/filament-excel` (optionnel) | Exports directement depuis Filament |
| `laravel-notification-channels/webpush` | Notifications push sur téléphone (PWA) |
| Canaux personnalisés `WhatsAppChannel` et `SmsChannel` | Envoi via la Cloud API Meta et l'agrégateur SMS |

### 2.4 Services externes

| Besoin | Solution | Remarque |
|---|---|---|
| Paiement | **⏳ À définir** — voir section 6 | Couche d'abstraction prévue |
| Notifications WhatsApp | **WhatsApp Cloud API (Meta, sans intermédiaire)** | Canal principal des clients dès la phase 1 — voir section 4.6 |
| Contact / partage WhatsApp | Liens `wa.me` générés automatiquement | Bouton contact, partage produits et liens de suivi |
| Push mobile | **Web Push (VAPID)** via la PWA | Gratuit — canal principal livreurs et partenaires |
| SMS (secours + OTP de repli) | Agrégateur SMS local (devis à demander) | Utilisé uniquement en secours |
| Carte de suivi | **Leaflet + OpenStreetMap** | Gratuit, léger |
| Navigation livreur | Lien profond Google Maps | Pas de frais d'API |
| Emails | SMTP transactionnel (Brevo, Mailgun…) | Reçus, notifications admin |

### 2.5 Infrastructure

| Composant | Choix |
|---|---|
| Hébergement | VPS (2 vCPU / 4 Go RAM minimum au lancement) |
| Conteneurisation | **Docker + Docker Compose** |
| Serveur web | Nginx + PHP-FPM |
| HTTPS | Let's Encrypt (Certbot ou Traefik) |
| Environnements | `production` + `staging` (environnement de test, section 15) |
| Versionnement | Git (GitHub / GitLab), branche `main` protégée |
| CI/CD | GitHub Actions : tests + déploiement |
| Sauvegardes | Quotidiennes (base + médias), stockées hors du serveur |
| Supervision | Laravel Pulse ou Sentry (erreurs), alertes email/WhatsApp |

**Conteneurs Docker prévus :**
```
app        → PHP-FPM (Laravel)
nginx      → serveur web
mysql      → base de données
redis      → cache + queues
horizon    → workers de queues
reverb     → serveur WebSocket
scheduler  → tâches planifiées (cron Laravel)
```

---

## 3. Modèle de données (tables principales)

### 3.1 Commandes multi-restaurants

```
orders                  → commande globale (client, total, statut, paiement)
 └── sub_orders         → une sous-commande par restaurant
      └── order_items   → lignes produits avec prix FIGÉS
deliveries (courses)    → course/tournée liée à une commande OU créée manuellement
 └── delivery_stops     → étapes ordonnées : retraits (n) + livraisons (1..n)
```

**Règles clés :**
- Chaque restaurant ne voit que **sa** `sub_order`.
- Une course peut regrouper plusieurs retraits avec **un seul livreur**, mais la réaffectation par étape reste possible.
- Une course manuelle (téléphone, WhatsApp) n'a pas forcément de `order` associée.

**Statuts de la commande globale (`orders.status`) :**
`reçue` → `en_attente` (de confirmation des restaurants) → `confirmée` → `en_préparation` → `livreur_affecté` → `produits_récupérés` → `en_livraison` → `terminée`, ou `annulée` à tout moment (motif obligatoire).
Le statut global est **calculé à partir des sous-commandes** et de la course : par exemple, il reste `en_attente` tant qu'un restaurant n'a pas répondu, et passe à `annulée` si tous les restaurants refusent (remboursement si le paiement était réussi).

**Statuts d'une sous-commande (`sub_orders.status`) :**
`en_attente` → `acceptée` → `en_préparation` → `prête` → `récupérée`, ou `refusée`.
- À l'acceptation, le restaurant indique son **temps de préparation estimé** (`prep_minutes`).
- Un refus exige un **motif** (`refusal_reason`) et déclenche une alerte à l'admin.

**Acceptation de la course par le livreur :**
- Une course affectée a un statut d'acceptation : `proposée`, `acceptée` ou `refusée` (livreur indisponible).
- Un refus retire le livreur et alerte l'admin pour une réaffectation.
- Le livreur ne peut partir en livraison qu'une fois **tous les points de retrait récupérés**.

### 3.2 Prix et marges

Chaque produit porte **trois prix** :
- `usual_price` : **prix habituel** pratiqué en boutique par le partenaire (référence de négociation) ;
- `partner_price` : **prix partenaire** négocié, payé au restaurant ;
- `public_price` : **prix public** fixé par FaiChap, affiché au client.

Le partenaire peut proposer son prix partenaire ; le prix public reste fixé par FaiChap.

Chaque `order_item` enregistre au moment de la confirmation :

| Champ | Exemple |
|---|---|
| `usual_price` | 1 500 FCFA |
| `partner_price` | 1 400 FCFA |
| `public_price` | 1 500 FCFA |
| `margin` | 100 FCFA |
| `discount` | 0 FCFA |

➡️ **Le prix d'une commande validée ne change jamais**, même si le catalogue est modifié ensuite.

Table séparée `product_price_history` : chaque modification de prix est horodatée, avec l'auteur.

### 3.3 Autres tables importantes

| Table | Rôle |
|---|---|
| `users` | Tous les utilisateurs (rôles via Spatie) |
| `customer_profiles` | Données complémentaires des clients : second numéro joignable (WhatsApp ou proche), préférences alimentaires (ex. peu piquant, sans porc, végétarien), instructions de livraison habituelles (pré-remplies à chaque commande) |
| `partners` | Restaurants et commerces (coordonnées privées visibles par l'admin uniquement). `type` : `restaurant` / `patisserie` / `boissons` / `commerce` (donne la couleur du stand, section 4.10). `status` : `en_validation` (demande d'adhésion) → `actif` → `suspendu` |
| `products` / `product_categories` | Catalogue, statut `disponible / indisponible / masqué` |
| `product_schedules` | Programmation des menus par jour et par horaire |
| `addresses` | Quartier, repère, indication, téléphone, GPS facultatif |
| `delivery_zones` / `pricing_rules` | Tarifs de base, suppléments par point de retrait, tarifs par zone |
| `deliveries` (compléments) | `source` (site, téléphone, WhatsApp), `service_type` (voir ci-dessous), pour les courses manuelles : point de récupération, destination, description du colis, prix de la course |
| `payments` | Statut réel : `en_attente`, `en_vérification`, `réussi`, `échoué`, `remboursé` (voir section 6). Enregistre aussi les **frais du prestataire** (`provider_fee`) |
| `refunds` | Remboursements : paiement concerné, montant, motif, date, auteur, référence |
| `incidents` | Incidents signalés par les livreurs : course, livreur, type, détails, statut de traitement, date |
| `courier_earnings` | Rémunération des livreurs par course livrée (montant, règle appliquée, statut de paiement) |
| `partner_settlements` | Reversements aux restaurants (mode, référence, date, solde) |
| `tracking_links` | Jetons uniques de suivi sans inscription |
| `conversations` / `messages` | Messagerie client ↔ restaurant (modérable par l'admin) |
| `terms_versions` / `terms_acceptances` | CGU : version, date et heure d'acceptation |
| `cuisine_categories` | Catégories de l’accueil (« Que voulez-vous manger aujourd’hui ? »), avec image ou icône |
| `flash_sales` | Ventes flash : produit, prix flash, stock, quantité réservée, début, fin. Le stock est réservé à la commande et rendu en cas de refus ou d’annulation ; la réduction est financée par FaiChap (le partenaire garde son prix) |
| `products.compare_at_price` | Ancien prix barré, pour la section « meilleurs deals » |
| `promotions` / `promo_usages` | Codes promo, limites, dates de validité (phase 2) |
| `sync_logs` | Journal des échanges avec l'outil de gestion existant |
| `notification_preferences` | Canaux de notification choisis par chaque utilisateur (section 4.6) |
| `notification_logs` | Historique des envois : canal, statut de livraison, coût estimé (section 4.6) |
| `activity_log` | Historique des actions (Spatie) |

**Types de service d'une course (`service_type`) :** livraison de repas · livraison de boissons · livraison de produits de commerces · courses alimentaires et achats en boutique · récupération et livraison de colis · livraison de documents · courses personnelles et demandes spécifiques.

**Types d'incident (`incidents.type`) :** client injoignable · adresse introuvable · produit manquant ou abîmé · panne / accident · autre.

---

## 4. Modules techniques clés

### 4.1 Calcul des frais de livraison
- Service dédié `DeliveryFeeCalculator`, alimenté par des règles **configurables depuis l'admin** (aucune formule codée en dur).
- Paramètres : tarif de base, supplément par point de retrait additionnel, distance, zone de destination.
- Pas de multiplication automatique par le nombre de restaurants.
- Ajustement manuel possible par l'admin avant la validation définitive.

### 4.2 Synchronisation avec l'outil de gestion existant
- Chaque échange passe par un **job en file d'attente** (Redis + Horizon).
- **Identifiant unique par course** et **clé d'idempotence** contre les doublons.
- Relances automatiques avec délai progressif (ex. 1 min, 5 min, 30 min).
- Table `sync_logs` : requête, réponse, statut, nombre de tentatives.
- Alerte admin après un échec définitif.
- Connecteur interchangeable selon ce que permet l'ancien outil : **API**, **webhooks** ou **accès contrôlé à la base**.

> ⚠️ **Point bloquant à étudier en priorité** : les possibilités techniques de l'outil existant conditionnent le temps de développement de ce module.

### 4.3 Temps réel
- **Phase 1** : diffusion des changements de statut (client, partenaire, admin) via Reverb.
- **Phase 2** : position GPS du livreur envoyée depuis la PWA toutes les 10 à 30 s pendant une course, affichée sur une carte Leaflet.

### 4.4 Lien de suivi sans inscription
- URL signée du type `faichap.bj/suivi/{token}` (jeton aléatoire long, non devinable).
- Affiche uniquement les étapes et la position du livreur, aucune donnée personnelle sensible.
- Envoi automatique par WhatsApp (Cloud API), avec repli par SMS si le message n'est pas délivré (voir section 4.6).

### 4.5 Cartes de partage 9:16
- Génération côté serveur (1080×1920) avec Intervention Image : photo, nom du plat, restaurant, prix public, logo, appel à commander, lien.
- Mise en cache de l'image, régénérée si le produit change.
- **La carte part toujours avec le lien du plat**, qui ouvre sa page pour commander :
  - Android : carte jointe et lien en légende, via l'**API Web Share** (carte préparée avant le clic).
  - iPhone et ordinateur : ouverture de WhatsApp avec le lien, dont l'aperçu affiche une carte horizontale (1200×630, moins de 300 Ko, balises Open Graph). Image et texte joints n'y sont pas transmis ensemble de façon fiable.
  - Autres réseaux, stories et statuts : « Garder l'image » et « Copier le lien ».
- Même partage, avec le même message, à trois endroits : la page du plat, l'espace partenaire et l'admin (bouton « Partager » du catalogue et de la fiche du plat). Un plat masqué ou un partenaire inactif ne se partage pas.
- Sans photo du restaurant, la carte reprend l'illustration de la page du plat, avec la mention « Photo d'illustration ».
- Le partage exige un site public en **HTTPS** : en local, WhatsApp ne peut pas afficher l'aperçu.

### 4.6 Notifications

**Principe :** un seul système (**Notifications Laravel**), cinq canaux, du moins cher au plus cher. Les canaux payants ne servent que là où ils sont vraiment utiles.

| # | Canal | Canal Laravel | Coût | Destinataires principaux |
|---|---|---|---|---|
| 1 | Notifications dans le site (cloche + temps réel) | `database` + `broadcast` (Reverb) | Gratuit | Tous |
| 2 | Push sur téléphone (PWA) | `webpush` | Gratuit | Livreurs, partenaires (clients en bonus) |
| 3 | WhatsApp (modèles « utility » et « authentication ») | `whatsapp` | ≈ 0,004 $ / message* | Clients |
| 4 | SMS | `sms` | Le plus cher | Secours uniquement |
| 5 | Email | `mail` | Quasi gratuit | Admin, comptable, partenaires |

\* Tarif Meta « Rest of Africa » au 1er octobre 2026, à vérifier sur la grille officielle (le Bénin doit bien être dans cette région, et les tarifs évoluent chaque trimestre).

**Remarques par canal :**
- **Dans le site** : alerte **sonore** dans le tableau de bord partenaire à chaque nouvelle commande.
- **Push** : sur iPhone, nécessite iOS 16.4+ et l'ajout de la PWA à l'écran d'accueil. FaiChap demande aux livreurs et partenaires d'installer la PWA dès l'inscription.
- **WhatsApp** : vérification du compte Meta Business de FaiChap, modèles de messages validés par Meta, numéro dédié. Les **codes OTP** passent aussi par WhatsApp (catégorie authentication).
- **SMS** : seulement pour les clients sans WhatsApp, l'OTP en repli, le lien de suivi des courses manuelles si WhatsApp échoue, et la relance d'un partenaire qui ne répond pas. Nom d'expéditeur « FaiChap » et accusés de réception exigés.
- **Email** : relevés de ventes, reçus, rapports, alertes techniques.

**Qui reçoit quoi :**

| Événement | Client | Partenaire | Livreur | Admin |
|---|---|---|---|---|
| Commande confirmée / payée | Site + WhatsApp | Site + Push + son | — | Site |
| Acceptée / refusée par le restaurant | Site + WhatsApp | — | — | Site |
| Partenaire sans réponse dans le délai | — | SMS de relance | — | Site + alerte |
| Livreur affecté | Site + WhatsApp | — | Push + Site | Site |
| Produits récupérés / en route | Site + WhatsApp | — | — | Site |
| Livraison terminée | Site + WhatsApp | Site | — | Site |
| Annulation | Site + WhatsApp | Site + Push | Push | Site |
| Nouveau message (chat) | Site + Push | Site + Push | — | — |
| Lien de suivi (course manuelle) | WhatsApp, sinon SMS | — | — | — |
| Paiement confirmé | Site + WhatsApp | — | — | Site |
| Échec de synchronisation / paiement | — | — | — | Site + Email |
| Code OTP | WhatsApp, sinon SMS | — | — | — |

**Mise en œuvre technique :**
- Chaque événement métier (`OrderConfirmed`, `CourierAssigned`…) déclenche une classe de notification qui choisit ses canaux selon le tableau ci-dessus.
- **Repli automatique** : si un message WhatsApp n'est pas délivré au bout de quelques minutes (statut reçu par webhook Meta), un job envoie un SMS.
- Table `notification_preferences` : chaque utilisateur peut choisir ses canaux dans son profil.
- Table `notification_logs` : canal, statut de livraison et coût estimé de chaque envoi, pour suivre le budget.
- Tous les envois passent par les files d'attente (Horizon), avec relances en cas d'échec.

### 4.7 Alertes opérationnelles
- Tâche planifiée : alerte FaiChap si un partenaire ne répond pas à une commande dans le délai configuré.
- Alerte en cas d'échec de synchronisation ou de paiement bloqué.
- Alerte en cas de refus d'une sous-commande, de refus d'une course par un livreur (réaffectation) ou d'incident signalé.

### 4.8 Livreurs : incidents et rémunération
- **Incidents** : depuis sa tournée, le livreur signale un incident (type + détails). FaiChap est alerté (site), l'incident est journalisé et suivi jusqu'à sa résolution depuis l'admin.
- **Rémunération** : service `CourierEarningCalculator`, alimenté par une règle **configurable depuis l'admin** (ex. pourcentage des frais de livraison, montant fixe par course…). Le montant est figé à la livraison dans `courier_earnings`.
- Le livreur consulte ses courses livrées et ses gains dans son espace.

### 4.9 Suivi financier
Le module financier distingue : sommes encaissées, recettes produits, montants dus aux partenaires, marges FaiChap, frais de livraison, rémunération des livreurs, **frais des prestataires de paiement** et **remboursements**. Exports Excel et PDF.

### 4.10 Univers 3D de l'espace client
- Une petite planète « Natitingou », commune à trois scènes : **la tournée** (accueil), **la devanture** et son manège de plats (page restaurant), **le suivi de commande**. Le ciel suit l'heure locale (jour, crépuscule, nuit).
- **La couleur du stand indique le type de partenaire** (auvent rayé avec du blanc, enseigne, fond des cartes sans photo) : restaurant = rouge, pâtisserie = bleu, boissons = orange, commerce = vert. Le type se règle dans l'admin (fiche partenaire) ; couleurs définies une seule fois dans `PartnerType::awning()`. Les filtres de l'accueil servent de légende et le type est aussi écrit, pour ne pas dépendre de la seule couleur.
- Le suivi rejoue uniquement les étapes enregistrées (préparation, retrait, départ, livraison) : ce n'est pas une position GPS (prévue en phase 2) et aucune adresse n'y figure.
- Les autres pages (plat, panier, commandes, compte, connexion, conditions) utilisent des images légères rendues depuis ces scènes (`public/images/entetes`).
- Appareils modestes : qualité réduite automatiquement, image fixe si la 3D n'est pas disponible ou si l'économie de données est active, animations coupées si le téléphone le demande, bouton pause.

### 4.11 Espaces livreur, restaurant et admin
- **Même univers que le site** : ciel du moment et planète sur les pages de connexion et les bandeaux d'accueil, même barre bleue, mêmes titres et boutons. Charte commune dans `resources/css/charte.css`.
- **Livreur** (Livewire) : chaque course est une route à suivre, avec une seule grande action par étape ; montant à encaisser mis en avant ; « Mes gains ».
- **Restaurant et admin** (Filament) : thème `resources/css/filament/theme.css`, couleurs et logo dans `App\Filament\Charte`. Mode clair par défaut, mode sombre disponible.
- **Tableau de bord restaurant** : commandes à traiter avec leurs boutons (une carte par commande, lisible sur téléphone ; cadre rouge au-delà du délai de réponse), chiffres du jour, montant dû par FaiChap et derniers règlements reçus. Une commande annulée par FaiChap quitte la liste.
- **Tableau de bord admin** : commandes en direct, liste « À traiter » (partenaire sans réponse, incident, paiement à vérifier, course sans livreur ou non transmise, partenaire à valider), ventes par partenaire sur 30 jours, bloc « L'argent » par période. Chaque profil ne voit que les blocs de ses modules.
- **Règles de calcul** : une vente est due au partenaire une fois la commande livrée (`PartnerBalance`) ; la marge exclut les restaurants qui ont refusé et déduit les remises, vente flash comprise.
- **Pages d'erreur** (403, 404, 419, 429, 500, 503) et page hors connexion : une phrase claire et une seule action ; elles s'affichent sans base de données.

---

## 5. Sécurité et conformité

- HTTPS obligatoire partout.
- Authentification par téléphone + code OTP pour les **clients et les livreurs** : code haché, valable 10 minutes, 5 essais, envois limités par numéro et par adresse IP.
- **Équipe FaiChap et restaurants : mot de passe obligatoire** (8 caractères, lettres et chiffres). Un code OTP n'ouvre jamais ces comptes. Essais limités par numéro et par adresse IP ; chacun change son mot de passe dans son espace.
- L'espace livreur répond de la même façon pour un numéro connu ou inconnu : il ne révèle pas qui est livreur.
- Un compte désactivé ou un partenaire suspendu perd l'accès aussitôt, même avec une session ouverte.
- Les textes de repli SMS, qui peuvent contenir un code, sont **chiffrés en base** ; en production, aucun message n'est écrit dans les journaux.
- **Séparation des rôles sur l'argent** : seuls l'administrateur et le comptable valident ou rejettent un paiement et enregistrent un remboursement. Le comptable consulte les commandes (sans l'adresse du client) mais n'agit pas dessus ; il est prévenu des paiements à vérifier et des remboursements à faire.
- Opérations d'argent et de stock **sous verrou** : un double appui ne peut pas rembourser ni rendre un stock deux fois.
- En-têtes de protection sur toutes les pages (affichage dans un autre site interdit, types de fichiers figés, HTTPS imposé en production).
- Tests d'abus automatisés : `tests/Feature/SecurityTest.php`.
- Permissions strictes par rôle (Spatie) et politiques Laravel (Policies) sur chaque ressource.
- **Numéros personnels des partenaires masqués** côté client : FaiChap reste l'intermédiaire.
- Webhooks de paiement vérifiés par signature, jamais de validation sur la simple redirection du client.
- Journalisation des actions sensibles (prix, annulations, reversements, rôles).
- Sauvegardes chiffrées et testées régulièrement (restauration).
- Respect de la loi béninoise sur la protection des données personnelles (Code du numérique) : consentement, finalité, accès limité.
- FaiChap reste propriétaire des données et détient les accès à tous les comptes techniques (serveur, nom de domaine, prestataires).

---

## 6. Paiement — ⏳ EN SUSPENS

Le choix du prestataire n'est **pas encore arrêté**. Il dépendra des frais, des délais de reversement, de la fiabilité et des conditions contractuelles obtenues par écrit.

**Options à l'étude :**
- KKiaPay (paiement en ligne, reversement instantané selon l'offre)
- KKiaPay Chap Chap (QR / USSD pour le paiement à la livraison)
- FedaPay
- Numéro marchand MTN MoMo / Moov Money (validation manuelle)
- API MTN MoMo directe
- Espèces à la livraison

**Ce qui est déjà décidé côté technique, quel que soit le prestataire :**

1. **Couche d'abstraction** : une interface `PaymentGateway` avec une implémentation par prestataire (`KkiapayGateway`, `FedapayGateway`, `ManualMobileMoneyGateway`, `CashOnDeliveryGateway`…). On peut changer de prestataire ou en ajouter un sans toucher au reste du code.
2. **Confirmation par webhook uniquement** : une commande passe à « payée » seulement après confirmation réelle du prestataire.
3. **Statuts** : `en_attente`, `en_vérification` (paiements manuels), `réussi`, `échoué`, `remboursé`.
4. **Idempotence** : une transaction ne peut jamais être comptée deux fois.
5. **Rapprochement** : chaque paiement est lié à sa commande, avec la référence de transaction du prestataire, pour le module financier (sections 7.6 et 7.7).

---

## 7. Découpage par phases

### Phase 1 — Lancement
Site responsive (PWA) · espace client · vitrines · catalogues · menus ON/OFF · panier multi-restaurants · frais de livraison configurables · espaces partenaire, livreur et admin · courses manuelles · lien de suivi · synchronisation avec l'ancien outil · paiement (à définir) + paiement à la livraison · reversements partenaires (manuels, historisés) · notifications (site, push, WhatsApp Cloud API, SMS de secours, email) · CGU · cartes de partage 9:16 · accueil façon maquette : catégories de cuisine, ventes flash (prix, stock, période), recommandations, meilleurs deals (prix barrés).

### Phase 2 — Améliorations
Carte de suivi en temps réel · messagerie avancée · avis et notes · codes promo et fidélité · commandes programmées · statistiques avancées · commande automatisée via WhatsApp (chatbot) · automatisation de certains flux financiers.

### Phase 3 — Développement commercial
Multi-villes · marketplace avancée · optimisation automatique des tournées · application mobile native (Flutter ou React Native, branchée sur l'API existante).

---

## 8. Points restant à valider

| # | Point | Statut |
|---|---|---|
| 1 | Prestataire de paiement | ⏳ En suspens |
| 2 | Capacités techniques de l'outil de gestion existant | ⏳ À étudier en priorité |
| 3 | Fournisseur SMS de secours (devis d'agrégateurs locaux) | ⏳ À choisir |
| 4 | Vérification Meta Business + numéro WhatsApp dédié à FaiChap | ⏳ À lancer tôt (délais de validation) |
| 5 | Règles précises de calcul des frais de livraison | ⏳ À définir avec FaiChap |
| 6 | Délai de réponse attendu des partenaires avant alerte | ⏳ À définir avec FaiChap |
| 7 | Nom de domaine et hébergeur | ⏳ À valider |
| 8 | Mode de rémunération des livreurs (pourcentage des frais, montant fixe…) | ⏳ À définir avec FaiChap |
| 9 | Notifications : site + push + WhatsApp + SMS de secours + email | ✅ Validé |
| 10 | Base de données | ✅ MySQL 8 |
| 11 | Framework et architecture | ✅ Laravel monolithe + Filament + Livewire |
