# Modèles WhatsApp à faire valider par Meta

Ces modèles sont envoyés par l’application (classe `App\Notifications\Clients\ClientMessage`, qui fait foi).
À créer dans le gestionnaire WhatsApp de Meta Business, **langue : français (fr)**.

- Les variables `{{1}}`, `{{2}}`… suivent l’ordre indiqué.
- Règles Meta respectées : aucun texte ne commence ni ne finit par une variable, et aucune variable n’est envoyée vide.
- Si Meta refuse l’envoi, ou si le message n’est pas délivré après 3 minutes, le même texte part par SMS.

| Nom du modèle | Catégorie | Texte | Variables, dans l’ordre |
|---|---|---|---|
| `faichap_commande_confirmee` | Utility | Bonjour {{1}}, votre commande {{2}} est confirmée par les restaurants. Suivez-la ici : {{3}} — FaiChap | name, ref, url |
| `faichap_refus_partiel` | Utility | Bonjour {{1}}, {{2}} ne peut pas préparer sa partie de la commande {{3}} ({{4}}). Le reste est maintenu, nouveau total : {{5}} FCFA. Suivi : {{6}} — FaiChap | name, restaurant, ref, reason, total, url |
| `faichap_livreur_affecte` | Utility | Bonjour {{1}}, {{2}} est votre livreur pour la commande {{3}}. Suivi : {{4}} — FaiChap | name, courier, ref, url |
| `faichap_en_route` | Utility | Bonne nouvelle {{1}} : votre commande {{2}} est en route ! {{3}}Suivi : {{4}} — FaiChap | name, ref, collect, url |
| `faichap_livree` | Utility | Votre commande {{1}} est livrée. Merci {{2}} et bon appétit ! — FaiChap | ref, name |
| `faichap_annulee` | Utility | Bonjour {{1}}, votre commande {{2}} a été annulée : {{3}}. FaiChap vous contacte si un remboursement est nécessaire. | name, ref, reason |
| `faichap_paiement_confirme` | Utility | Paiement de {{1}} FCFA reçu pour la commande {{2}}. Merci {{3}} ! | total, ref, name |
| `faichap_lien_suivi_course` | Utility | Bonjour {{1}}, FaiChap a créé votre course {{2}}. Suivez-la ici : {{3}} — FaiChap | name, ref, url |
| `faichap_code_connexion` | Authentication | Texte imposé par Meta pour cette catégorie (« {{1}} est votre code de vérification… »), avec bouton « Copier le code » | code |

## Signification des variables

| Variable | Contenu |
|---|---|
| name | Prénom du client |
| ref | Référence de la commande ou de la course |
| url | Lien de suivi sans inscription |
| restaurant | Nom du restaurant |
| reason | Motif (refus, annulation) |
| total | Montant en FCFA |
| courier | Nom du livreur |
| collect | « Préparez X FCFA. » si paiement à la livraison, sinon « Rien à payer au livreur. » |

## Configuration

Variables d’environnement : `WHATSAPP_DRIVER=cloud`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_TOKEN`, `WHATSAPP_APP_SECRET`, `WHATSAPP_VERIFY_TOKEN`.

URL du webhook à déclarer chez Meta : `https://<domaine>/api/webhooks/whatsapp` (abonnement au champ « messages »).
