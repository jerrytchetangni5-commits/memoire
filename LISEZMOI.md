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

## 7. Page de garde dans le catalogue

Chaque mémoire affiche la première page de son PDF, en image, dans le catalogue et sur sa fiche.

- La miniature est générée **localement** par Node.js (`pdfjs-dist` + `@napi-rs/canvas`) avec `scripts/generer-couvertures.mjs` : le PDF ne quitte jamais le disque privé, seule l'image JPEG est publiée.
- Colonne `memoires.couverture` (migration `2026_12_18_100000_add_couverture_to_memoires_table`).
- La miniature est produite au dépôt, à la validation si elle manque, ou à la main :

```
npm install                              # une seule fois (pdfjs-dist, @napi-rs/canvas)
php artisan memoires:couvertures         # uniquement les manquantes
php artisan memoires:couvertures --force  # tout régénérer
php artisan memoires:couvertures --id=12  # un seul mémoire
```

Le binaire Node se règle avec `MEMOIRES_NODE` dans `.env`. Si Node est absent (serveur sans Node),
le dépôt continue normalement et les miniatures manquantes restent remplacées par une vignette générique.

## 8. Détection de plagiat visible avant l'envoi

- Le formulaire de dépôt (étudiant **et** responsable) contient un panneau « Détection de plagiat » qui compare en direct le titre + le résumé saisis aux mémoires des années académiques antérieures.
- Endpoint : `POST /mes-depots/similarite` (`etudiant.depots.similarite`, `responsable.depots.similarite`), protégé par session + limitation de débit.
- Même seuil partout : `config/memoires.php` → `seuil_similarite` (20 %). Au-delà, le dépôt est rejeté automatiquement à l'envoi (le serveur refait le calcul).
- Le score est aussi affiché sur les fiches de suivi (`<x-similarite-badge>`) et dans l'espace de validation (`<x-similarite-badge-admin>`). Le titre d'un dépôt non publié n'est jamais communiqué au navigateur.
- Seuls le titre et le résumé sont analysés, jamais le contenu du PDF (voir `SimilariteService`).

## 9. Protection contre les captures d'écran

Le lecteur PDF (`<x-pdf-reader :secure-reading="true">`) applique :

- un filigrane répété avec l'identifiant du lecteur (e-mail + date/heure) au-dessus des pages ;
- blocage du clic droit, du glisser-déposer, de la sélection et de la copie (presse-papiers vidé) ;
- blocage de Ctrl/Cmd + P, S, U, A, C, X et de F12 / Ctrl+Shift+I,J,C,
- masquage du document à l'impression (`@media print`) et neutralisation de `window.print()` ;
- brouillage du document quand l'onglet perd le focus et détection de la touche Impr. écran.

**Limite à connaître** : aucun site web ne peut empêcher une capture faite par le système (touche Impr. écran,
outil de découpe Windows, photo de l'écran au téléphone, extension de navigateur). Ces mesures dissuadent et
tracent (filigrane nominatif) ; un blocage réel exigerait une application native avec DRM.

## 10. Paiement FedaPay : correctif important

Le widget `checkout.js` appelle `onComplete` avec **un seul objet** `{ reason, transaction }`.
L'ancien code attendait `(reason, transaction)`, donc `reason` recevait l'objet, la condition était toujours
fausse et **rien ne se passait après le paiement**. Le retour est maintenant basé sur la seule référence
numérique de la transaction, la vérification restant entièrement côté serveur.

Diagnostic rapide (aucun paiement réel) :

```
php artisan fedapay:diagnostic                     # crée une transaction et relit son statut
php artisan fedapay:diagnostic --transaction=12345 # vérifie une transaction existante
```

Le sandbox FedaPay peut être lent : le service tolère 20 s et retente une fois la vérification (sans effet de bord).

## 11. Remplissage automatique à partir du PDF

Le formulaire de dépôt (étudiant **et** responsable) commence par le choix du fichier. Dès qu'un PDF est
sélectionné, `resources/js/extraction-document.js` lit sa page de garde **dans le navigateur** (pdf.js,
aucun envoi réseau) et pré-remplit :

| Champ | Comment il est trouvé |
|---|---|
| Titre | police la plus grande de la page de garde, sur une ou plusieurs lignes |
| Autres auteurs | lignes qui suivent « Réalisé par », « Présenté par », « Auteur(s) » — vous-même êtes exclu |
| Encadreur | lignes qui suivent « Sous la direction de », « Supervisé par », « Encadré par », « Directeur de mémoire » |
| Année académique | motif `20XX-20XX`, reporté sur l'option correspondante du menu déroulant |
| Mots-clés | ligne « Mots-clés : … » |
| Résumé | bloc qui suit « RÉSUMÉ » / « ABSTRACT », arrêté aux mots-clés ou à l'introduction |
| Filière (responsable) | nom de la filière présent sur la page de garde |

Règles de conduite :

- un champ **déjà saisi n'est jamais écrasé** ; seuls les champs vides sont complétés ;
- la liste des champs remplis est affichée, avec un bouton « Annuler le remplissage automatique » ;
- un PDF sans texte (document scanné en images) affiche un message et laisse la saisie manuelle ;
- une panne de lecture n'empêche jamais l'envoi du formulaire.

Les règles de lecture sont isolées dans `resources/js/extraction-regles.js` et vérifiées hors navigateur :

```
node scripts/verifier-extraction.mjs   # cas synthétiques + un PDF réel du dépôt
```

## 12. FedaPay : page de paiement injoignable (sandbox)

Constat mesuré (le 18/12, depuis le poste de développement **et** depuis un contrôleur externe) :

| Hôte | État |
|---|---|
| `sandbox-api.fedapay.com` (API serveur) | joignable, ~0,5 s |
| `sandbox-checkout.fedapay.com` (page de paiement) | **connexion impossible** (délai dépassé, 20 s) |
| `checkout.fedapay.com` (page de paiement live) | joignable, ~0,4 s |

La transaction est donc créée côté serveur sans problème, mais la page de paiement sandbox ne s'ouvre
jamais : aucun paiement ne peut aboutir, et cela ne vient ni du code, ni du réseau du poste.

Pour le vérifier à tout moment :

```
php artisan fedapay:diagnostic
```

La commande teste la configuration, les **deux hôtes** (API et page de paiement), crée une transaction
et relit son statut. Elle affiche clairement « page de paiement injoignable » quand c'est le cas.

### Tester le parcours malgré tout : paiement de démonstration

`.env` :

```
FEDAPAY_DEMO=true
```

Un bouton **« Paiement de démonstration (sans payer) »** apparaît alors sous le bouton de paiement.
Il délivre un vrai code d'accès (table `paiements`, `prestataire = demo`) sans appeler FedaPay, ce qui
permet de vérifier de bout en bout : code affiché, lecture, filigrane, téléchargement, historique.

Garde-fous : le mode est ignoré si `APP_ENV=production`, chaque utilisation écrit un avertissement dans
`storage/logs/laravel.log`, et la route n'existe pas (404) quand l'option est désactivée.

À supprimer de `.env` (ou passer à `false`) dès que la page sandbox répond de nouveau.

### Côté interface

Si la page de paiement ne charge pas, une alerte apparaît au bout de 20 secondes au lieu de laisser une
fenêtre vide : elle explique l'indisponibilité et renvoie vers la saisie manuelle du numéro de reçu
(« J'ai déjà payé »), qui ne dépend que de l'API et fonctionne.

### Solution appliquée : page de paiement hébergée par FedaPay

FedaPay héberge **deux services distincts**, et seul le premier est tombé :

| Service | Hôte | État mesuré |
|---|---|---|
| Widget / page de paiement intégrée | `sandbox-checkout.fedapay.com` | injoignable |
| Page de paiement directe (lien généré par l'API) | `sandbox-process.fedapay.com` | **joignable** |

L'application n'utilise donc plus uniquement le widget. À chaque affichage d'un mémoire payant, elle
teste la disponibilité de l'hôte du widget (résultat mémorisé 5 minutes) :

- **widget disponible** : bouton « Payer » habituel + lien secondaire « Payer sur la page FedaPay » ;
- **widget indisponible** : le bouton principal devient directement « Payer … sur la page FedaPay »,
  et un message explique la bascule. Le lien est produit par `POST /v1/transactions/{id}/token`.

Le retour est automatique : la transaction créée est mémorisée en session (`paiement_en_cours`) et la
page du mémoire propose « J'ai payé — vérifier mon paiement ». Un clic appelle FedaPay, et si le statut
est `approved`, le code d'accès est délivré sans ressaisir de numéro de reçu.

Réglages utiles :

```
FEDAPAY_FORCER_LIEN=true   # toujours utiliser la page hébergée (sans tester le widget)
```

Note : la page hébergée est protégée par Cloudflare (« Vérification de sécurité en cours ») ; ce contrôle
se résout seul dans un navigateur normal, mais bloque les navigateurs automatisés — la dernière étape
du paiement doit donc être faite à la main.

## 13. Changer les clés API FedaPay (rotation)

Les clés se créent dans l'espace marchand FedaPay : **app.fedapay.me → Développeurs → Clés API**
(choisir Sandbox pour tester, Live pour encaisser réellement). Il faut trois valeurs :

| Variable `.env` | Rôle | Visible où |
|---|---|---|
| `FEDAPAY_PUBLIC_KEY` | widget de paiement (navigateur) | `pk_sandbox_…` ou `pk_live_…` |
| `FEDAPAY_SECRET` | création et vérification des transactions (serveur) | **jamais** dans le navigateur |
| `FEDAPAY_SANDBOX` | `true` en test, `false` en production | — |

Procédure :

```
1. remplacer les deux clés dans .env
2. php artisan config:clear
3. php artisan fedapay:diagnostic
4. php artisan cache:clear        # la disponibilité de la page de paiement y est mémorisée 5 min
```

La commande de diagnostic dit précisément ce qui ne va pas :

- `FEDAPAY_PUBLIC_KEY ne ressemble pas a une cle sandbox` → clé Live alors que `FEDAPAY_SANDBOX=true` ;
- `FedaPay refuse la cle secrete (HTTP 401/403)` → clé révoquée, mal copiée, ou issue d'un autre compte ;
- `page de paiement injoignable` → incident FedaPay, indépendant de l'application (le bouton bascule alors
  automatiquement sur la page de paiement hébergée).

Ne jamais committer `.env` (déjà dans `.gitignore`). `.env.example` ne contient que des valeurs vides.

### Journal de la rotation du 18/12

- Anciennes clés : refusées par FedaPay (`HTTP 401` à la création de transaction) — d'où l'impossibilité totale de payer.
- Nouvelles clés sandbox : **acceptées**, transaction de test `#563665` créée et relue (`pending`, 500 XOF, `memoire_id` = 1).
- Page de paiement intégrée `sandbox-checkout.fedapay.com` : toujours injoignable côté FedaPay.
  L'application bascule donc automatiquement sur la page hébergée `sandbox-process.fedapay.com`,
  dont le lien est généré avec les nouvelles clés (vérifié : la redirection aboutit).
