# Projet de caisse avec paiement par QR code

## Présentation

Ce projet explore une solution d’encaissement en boutique adaptée au contexte béninois, où les paiements par Mobile Money occupent une place importante.

L’objectif est de simplifier le parcours de paiement : le caissier prépare la commande, puis le client scanne un QR code pour accéder à une page de paiement sur son téléphone.

Cette démonstration utilise Stripe Checkout pour expérimenter le paiement par carte via QR code. Elle ne constitue pas encore une solution prête à être déployée commercialement au Bénin.

## Objectifs

- Simplifier la préparation et l’encaissement des commandes.
- Limiter les saisies manuelles pendant le paiement.
- Permettre au client de consulter le montant et de payer depuis son téléphone.
- Afficher le statut du paiement sur l’interface de caisse.

La réduction du temps d’encaissement et des frais constitue une piste à évaluer, et non un résultat garanti.

## Fonctionnement prévu

1. Le caissier ajoute les produits au panier et ajuste les quantités.
2. L’application calcule le montant à payer.
3. Le caissier sélectionne le paiement par QR code.
4. Laravel crée une session Stripe Checkout associée à la commande.
5. Le client scanne le QR code et règle sa commande par carte.
6. L’application confirme le paiement après vérification côté serveur.

## Technologies

- Laravel et Livewire
- Tailwind CSS et Flux UI
- JavaScript, jQuery et SweetAlert
- Stripe Checkout
- Génération de QR codes avec `linkxtr/laravel-qrcode`

## Configuration de Stripe

### Installation du SDK PHP

Depuis la racine du projet Laravel :

```bash
composer require stripe/stripe-php
```

### Variables d’environnement

Ajouter les clés de test dans le fichier `.env` :

```dotenv
STRIPE_SECRET=sk_test_votre_cle
STRIPE_WEBHOOK_SECRET=whsec_votre_secret
```

Le secret du webhook est obtenu lors de sa configuration. Il est différent de la clé secrète API.

Ne jamais publier ces secrets dans le dépôt Git.

### Configuration Laravel

Dans le tableau retourné par `config/services.php`, ajouter :

```php
'stripe' => [
    'secret' => env('STRIPE_SECRET'),
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
],
```

Ce fichier centralise la configuration des services externes utilisés par Laravel.

Vider ensuite le cache de configuration :

```bash
php artisan config:clear
```

## État du projet

- Interface de caisse : réalisée.
- Structure de la base de données : en cours de conception.
- Gestion du panier et des commandes : à implémenter.
- Intégration du paiement Stripe et des webhooks : en cours.

## Limites de la démonstration

- Les essais sont réalisés en environnement de test Stripe.
- Le QR code contient un lien vers la page de paiement ; il ne confirme pas le paiement à lui seul.
- Les opérateurs Mobile Money nécessiteront des intégrations distinctes.
- Un déploiement réel nécessitera de vérifier la disponibilité du prestataire dans le pays concerné, les frais et les conditions d’utilisation.


## Structuration de la base de données

#### Pour une seule entreprise
| Table | Ce qu’elle conserve |
|---|---|
| `users` | Le caissier qui réalise la vente |
| `products` | Les produits, leurs prix et le stock |
| `order_items` | Les produits vendus, les quantités et les prix appliqués |
| `orders` | La commande, son statut, ses totaux et son caissier |
| `payments` | Chaque tentative, son moyen, son prestataire, son montant et son statut |

![Ilustration de la structure](Bank_Beta_structure_corrigee.drawio.png)

**Ilustration de la structure**
##### Pour plusieurs
| Table | Rôle |
|---|---|
| `businesses` | Les entreprises qui utilisent ton application |
| `users` | Les utilisateurs : propriétaires, responsables, caissiers |
| `business_user` | Les utilisateurs rattachés à chaque entreprise et leur rôle |
| `products` | Le catalogue de chaque entreprise, avec `business_id` |
| `orders` | Les commandes, avec `business_id` et `cashier_id` |
| `order_items` | Les articles et prix enregistrés pour chaque commande |
| `payments` | Les tentatives de paiement liées à une commande |
| `stores` | Les boutiques appartenant à une entreprise |
| `stocks` | Le stock de chaque produit dans chaque boutique |
