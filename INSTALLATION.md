# Libérer le panier après succès de la démo MTN

Correctif pour Bank_Beta_demo_automatique.zip. Installer ces fichiers APRÈS cette version démo,
et conserver les routes corrigées avec des compteurs throttle distincts.
Aucun paiement ni commande historique n'est supprimé.

## Comportement

Succès confirmé MTN : payments reste succeeded/is_simulated=true ; orders passe paid/is_simulated=true.
Le stock physique reste inchangé, les réservations temporaires sont libérées.
La caisse se recharge automatiquement. Comme elle cherche uniquement draft ou pending_payment,
l'ancienne commande n'est plus affichée : le panier est vide. Le prochain ajout crée la nouvelle commande.
La date paid_at de la commande représente ici la fin de simulation, pas une preuve d'encaissement réel.
Échec ou expiration : commande draft, panier conservé.
Une nouvelle commande vide n'est pas créée inutilement à chaque confirmation.

## Installation

1. Sauvegarder la base et remplacer les fichiers du correctif dans le vrai projet.
2. Appliquer la NOUVELLE migration avant de reprendre les paiements :

```bash
php artisan migrate
php artisan view:clear
npm run build
```

3. Redémarrer `php artisan schedule:work` pour charger le nouveau code.
Conserver le serveur Laravel. Ne pas utiliser migrate:fresh.
Les simulations déjà terminées avant ce correctif ne sont pas modifiées rétroactivement.
Rejouer une nouvelle simulation pour vérifier le nouveau comportement.

## Vérification

Succès : commande historique marquée paid et is_simulated=1 ; panier affiché vide ; stock inchangé.
Prochain ajout : nouvel order_id. Répéter une lecture du statut ne doit pas créer de commande ou doubler un mouvement.
Échec : articles conservés et commande draft.
Le test Laravel fourni couvre ces transitions avec Http::fake, sans requête réelle.
À lancer uniquement sur une base de test dédiée :

```bash
php artisan test --filter=MtnAutomaticPaymentTest
```

PHP et Laravel ne sont pas exécutables dans l'environnement de préparation. Ces tests restent à lancer chez toi.
La syntaxe du module JS a été contrôlée. Le correctif ne change pas le mode sandbox.
Pour de futurs rapports de ventes réelles, exclure orders.is_simulated=true et payments.is_simulated=true.
La fonctionnalité espèces existante n'est pas transformée en simulation par ce correctif.
