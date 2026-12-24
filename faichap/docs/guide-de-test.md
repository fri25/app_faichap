# Guide de test — FaiChap (phase 1)

Adresse : **http://localhost:8000** · Données de démonstration fictives · Mot de passe des comptes admin et partenaires : **`password`**

## Avant de commencer

**Utilisez une fenêtre de navigateur distincte par rôle.** Les espaces client, admin, partenaire et livreur partagent la même session : se connecter en partenaire dans une fenêtre déconnecte l’admin de cette même fenêtre. Le plus simple :

| Rôle | Navigateur conseillé | Adresse | Connexion |
|---|---|---|---|
| Client | Chrome (fenêtre normale) | `/` | sans compte, ou `/connexion` avec n’importe quel numéro `01…` |
| Admin FaiChap | Chrome, fenêtre privée | `/admin` | 01 90 00 00 00 · `password` |
| Partenaire Jojo Grill | Edge | `/partenaire` | 01 66 00 00 01 · `password` |
| Partenaire Fraîcheur Bissap | Edge, fenêtre privée | `/partenaire` | 01 66 00 00 05 · `password` |
| Livreur Koffi | Firefox, ou un autre profil Chrome | `/livreur` | 01 62 00 00 11 · le code s’affiche à l’écran |

**Pour voir la version mobile** : touche F12, puis l’icône téléphone (mode appareil).

**Pour voir les messages WhatsApp et SMS** : en local, rien n’est réellement envoyé. Ouvrez `storage/logs/laravel.log` et cherchez `[WhatsApp` et `[SMS`. Les codes de connexion y figurent aussi.

**Horaires** : les restaurants de démonstration sont ouverts environ de 8 h à 21 h selon l’établissement. Le soir, ils apparaissent « Fermé » et la commande est bloquée : c’est normal. « Douceurs de Natiti » est toujours fermé, pour tester ce cas.

---

## Scénario 1 — Commande multi-restaurants, du panier à la livraison

**Client**
- [ ] Sur l’accueil, cherchez « chawarma » : les plats et les restaurants correspondants s’affichent.
- [ ] Ouvrez **Jojo Grill** et ajoutez 2 × *Chawarma poulet* avec l’instruction « sans piment ». Cliquez sur la carte du plat pour ouvrir la fiche.
- [ ] Ouvrez **Fraîcheur Bissap** et ajoutez 1 × *Jus de bissap*.
- [ ] Dans le **Panier**, vous voyez 2 cartes, « Retrait 1 » et « Retrait 2 ». Changez le quartier : les frais varient (500 F de base, 200 F par retrait supplémentaire, plus le supplément de quartier).
- [ ] Remplissez nom, téléphone et repère, choisissez **MTN Mobile Money**, acceptez les CGU, puis cliquez sur **Commander**.
- [ ] La page de suivi s’ouvre : « En attente de confirmation », avec les instructions de paiement.
- [ ] Saisissez une référence de transaction (par ex. `MP241217.1530.A1`) : le paiement passe à « En vérification ».

**Partenaires** (une fenêtre chacun)
- [ ] Les deux partenaires cliquent d’abord sur **« Activer le son et les notifications »**, en bas à droite.
- [ ] Dans **Commandes reçues**, chacun voit **uniquement sa** partie de la commande, sans le téléphone du client.
- [ ] Jojo Grill → **Accepter** (temps de préparation 15 min) → **Lancer la préparation** → **Prête**.
- [ ] Fraîcheur Bissap → **Accepter** : côté client, le statut passe à « Commande confirmée ».

**Admin**
- [ ] La cloche signale « Paiement à vérifier ». Ouvrez **Commandes**, puis la commande.
- [ ] **Valider le paiement** : le paiement devient « Réussi » côté client.
- [ ] **Affecter un livreur** → Koffi A.

**Livreur** (`/livreur`)
- [ ] Connectez-vous avec le code affiché, puis cliquez sur **Activer** (notifications et son).
- [ ] La course apparaît : **Accepter**.
- [ ] Le bouton **Récupéré** est cliquable sur les deux retraits ; **Partir en livraison** reste grisé tant qu’un retrait n’est pas fait.
- [ ] Récupérez les deux retraits → **Partir en livraison** → **Confirmer la livraison**.
- [ ] Dans **Historique & gains**, la course apparaît avec 70 % des frais de livraison, au statut « Dû ».

**Vérifications**
- [ ] Le suivi client affiche « Livraison terminée ».
- [ ] Dans `laravel.log`, on trouve les messages `faichap_commande_confirmee`, `faichap_livreur_affecte`, `faichap_paiement_confirme`, `faichap_en_route` et `faichap_livree`.
- [ ] Admin → **Paramètres → Journal des notifications** : chaque envoi apparaît avec son coût estimé.
- [ ] Admin → **Livreurs** → **Verser les gains** pour Koffi : côté livreur, la course passe à « Payé ».

## Scénario 2 — Paiement à la livraison

- [ ] Le client commande chez **Chez Tata Nadine** en choisissant **Espèces à la livraison**.
- [ ] Le livreur voit « À encaisser : X FCFA » en rouge.
- [ ] À la confirmation de livraison, le paiement devient « Réussi » tout seul.

## Scénario 3 — Refus d’un restaurant, annulation, remboursement

- [ ] Commande chez 2 restaurants, payée par Mobile Money et validée par l’admin.
- [ ] Un partenaire clique sur **Refuser** avec le motif « Rupture de stock ».
- [ ] Le client voit ces produits barrés et le nouveau total. L’admin reçoit une alerte ; le message `faichap_refus_partiel` figure dans le journal.
- [ ] Admin → **Enregistrer un remboursement** : le montant trop perçu est proposé.
- [ ] Sur une autre commande, l’admin clique sur **Annuler la commande** avec un motif : le client, les restaurants et le livreur sont prévenus.

## Scénario 4 — Partenaire qui ne répond pas

- [ ] Passez une commande et **ne répondez pas** côté partenaire.
- [ ] Au bout de 10 minutes, l’admin reçoit l’alerte « … ne répond pas », et un SMS de relance au restaurant figure dans le journal (`[SMS`).

## Scénario 5 — Course manuelle (appel ou WhatsApp)

- [ ] Admin → **Courses** → **Nouvelle course manuelle** (colis, gare routière → Winkè, 1 500 F, livreur Daniel M.).
- [ ] Le lien de suivi du client figure dans le journal (`faichap_lien_suivi_course`).
- [ ] Daniel (01 62 00 00 13) accepte la course, la récupère et la livre ; son gain est de 1 050 F.

## Scénario 6 — Incident et indisponibilité du livreur

- [ ] Le livreur clique sur **Indisponible** pour une course proposée : la course revient « À affecter » et l’admin est alerté.
- [ ] Pendant une course, le livreur clique sur **Incident** → « Adresse introuvable » : l’incident apparaît dans Admin → **Incidents** (compteur rouge), où on le **résout**.
- [ ] Admin → **Réaffecter l’étape** sur un retrait vers un autre livreur : ce livreur ne voit que cette étape.

## Scénario 7 — Compte client

- [ ] `/connexion` → saisissez un nouveau numéro `01…` → code affiché → indiquez votre nom : le compte est créé.
- [ ] Les commandes passées avant avec ce numéro sont rattachées au compte (**Mes commandes**).
- [ ] **Profil** : 2ᵉ numéro, préférences (« Sans porc »…), instructions habituelles. Au panier suivant, les instructions sont déjà remplies.
- [ ] Décochez WhatsApp dans le profil : les messages suivants partent en `[SMS` dans le journal.
- [ ] **Adresses** : ajoutez, mettez par défaut, supprimez.
- [ ] **Recommander** une ancienne commande remet les produits disponibles au panier.

## Scénario 8 — Photos, vitrine et cartes de partage

- [ ] Admin → **Partenaires** → Jojo Grill : envoyez un logo et une couverture. Recadrez avec l’éditeur, enregistrez, puis vérifiez l’accueil et la vitrine.
- [ ] Partenaire → **Catalogue** → un plat : envoyez une photo.
- [ ] Partenaire → **Ma vitrine** : modifiez la présentation.
- [ ] Partenaire → passez un produit en **Indisponible** : sur le site, il est grisé et impossible à commander.
- [ ] Page d’un plat (`/r/jojo/chawarma-poulet`) → **Télécharger** : vérifiez la carte 1080 × 1920 avec photo, logo et prix.
- [ ] Changez le prix public dans l’admin : la carte est régénérée avec le nouveau prix, et l’historique des prix enregistre la modification et son auteur.

## Scénario 8 bis — Accueil : catégories, ventes flash, recommandations, deals

- [ ] L’accueil affiche, dans l’ordre : « Que voulez-vous manger aujourd’hui ? », « Ventes Flash » (compte à rebours, jauge « Plus que N »), « Recommandé pour vous », « Profitez des meilleurs deals ».
- [ ] Cliquez sur la catégorie **Pizzas** : seuls les plats et les restaurants concernés restent. Un second clic ramène l’accueil complet.
- [ ] Ajoutez un plat en vente flash : le panier et la commande prennent le prix flash. Côté admin, la ligne de commande indique le prix public et la réduction.
- [ ] Admin → **Ventes flash** : la colonne « Vendus / stock » a augmenté. Annulez la commande : le stock est rendu.
- [ ] Admin → **Ventes flash** → **Créer** : un prix flash supérieur au prix public est refusé. Un prix sous le prix partenaire affiche un avertissement : la perte est pour FaiChap.
- [ ] Admin → **Catégories de l’accueil** : envoyez une image pour une catégorie, elle remplace l’icône. Glissez-déposez pour changer l’ordre.
- [ ] Admin → un produit → renseignez un **Ancien prix (barré)** : le produit apparaît dans les deals avec son pourcentage.
- [ ] Les ventes flash de démonstration durent 8 heures après le chargement des données. Ensuite, la section disparaît : créez-en une nouvelle, ou rechargez les données.

## Scénario 9 — Droits d’accès

| Compte | Doit voir | Ne doit pas voir |
|---|---|---|
| 01 63 00 00 01 (opérations) | Commandes, Courses, Livreurs, Incidents | Finance, Utilisateurs |
| 01 63 00 00 02 (commercial) | Commandes, Partenaires, Catalogue | Finance, Livreurs |
| 01 63 00 00 03 (comptable) | Règlements partenaires | Commandes |

- [ ] Un partenaire qui ouvre `/admin` reçoit un refus d’accès (403).
- [ ] Un partenaire qui modifie le numéro d’un autre produit dans l’adresse d’édition obtient une page introuvable (404).

## Scénario 10 — Application installable

- [ ] Dans Chrome, l’icône **Installer** apparaît dans la barre d’adresse (sur `/` pour le client, sur `/livreur` pour le livreur).
- [ ] Coupez le serveur et rechargez : la page « Pas de connexion » s’affiche.

---

### Ce qui ne se teste pas encore en local

- **Envoi réel des WhatsApp et SMS** : il faut les identifiants Meta et un fournisseur SMS. En attendant, les messages sont écrits dans le journal.
- **Push réel sur téléphone** : sous Windows, il faut définir la variable système `OPENSSL_CONF` ; et un téléphone n’accepte les push qu’en HTTPS. L’autorisation et l’abonnement fonctionnent ; l’envoi réel se testera sur le serveur de préproduction.
- **Synchronisation avec l’ancien outil** : pas encore développée.

### Remettre les données à zéro

```bash
php artisan migrate:fresh --seed
```
