# Mise à jour : catalogue public, auteurs, paiement FedaPay

## 1. Application

Ce dépôt contient l'application Laravel de la bibliothèque numérique ENEAM. Les contrôleurs, routes, modèles et vues mentionnés ci-dessous sont déjà intégrés au projet ; il n'y a pas de fichiers à copier ou à supprimer manuellement.

Aucun paquet Composer n'est ajouté : les transactions FedaPay sont créées et vérifiées avec le client HTTP de Laravel.

## 2. Configuration FedaPay

`.env` (Sandbox pour le développement et les tests) :

```
FEDAPAY_PUBLIC_KEY=
FEDAPAY_SECRET=
FEDAPAY_SANDBOX=true
```

`config/services.php` lit ces clés via `services.fedapay`. La clé publique sert au widget Checkout.js ; la clé secrète sert uniquement aux appels serveur. Le serveur fixe le montant, la devise et le mémoire avant d'ouvrir le widget, puis vérifie la transaction auprès de FedaPay avant de délivrer le code d'accès.

Le prix (500 FCFA) est dans `config/memoires.php`. Après chaque changement de configuration : `php artisan config:clear`.

**En production** : `FEDAPAY_SANDBOX=false` avec les clés Live. Ne déployez pas avec le mode Sandbox activé.

## 3. Modèles

Les champs des mémoires, la relation `lectures` et la relation optionnelle au paiement sont déjà présents dans les modèles. Aucune modification manuelle des modèles n'est nécessaire.

## 4. Base de données

```
php artisan migrate
```

Les colonnes liées aux auteurs et aux dépôts sans compte sont déclarées directement dans la création de `memoires`. Les paiements et les lectures anonymes sont également définis dans leurs migrations de création.

Si ces migrations ont déjà été exécutées dans votre base de développement, modifier les fichiers ne change pas cette base automatiquement. Pour la reconstruire avec le nouveau schéma, sauvegardez d'abord vos données puis lancez `php artisan migrate:fresh --seed`. Cette commande supprime toutes les tables et leurs données : ne l'exécutez pas sur une base à conserver.

## 5. Comment l'accès fonctionne

| Qui | Lecture | Téléchargement |
|---|---|---|
| Connecté (étudiant, responsable, admin) | règle existante : public, ou propriétaire, ou staff | seulement si `telechargement_autorise` est coché |
| Externe ayant payé (code valide pour CE mémoire) | oui, si le mémoire est public | oui, toujours |

Le code d'accès est généré après vérification serveur, affiché une seule fois, et seul son hash SHA-256 est stocké.
Il est mémorisé en session après le paiement, et peut être ressaisi (« J'ai déjà payé ») depuis un autre appareil.

## 6. Test en Sandbox

1. Déconnecté, ouvrir un mémoire du catalogue : le résumé est visible, le PDF ne l'est pas, le bouton de paiement apparaît.
2. Effectuer un paiement dans l'environnement Sandbox FedaPay : retour sur la page avec le code d'accès et le PDF.
3. Se déconnecter / vider les cookies, saisir le code : l'accès revient.
4. Réutiliser la même référence de transaction : refusée. Utiliser le code sur un autre mémoire : refusé.
5. Vérifier en base : `paiements` (statut `reussi`, `jeton_hash` rempli) et `lectures` (`user_id` NULL, `paiement_id` rempli).
