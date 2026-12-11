# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | T5ioryy |
| ETU 1 (numéro étudiant du membre 1) | 3957 |
| Membre 2 (user git) | sandajune |
| ETU 2 (numéro étudiant du membre 2) | 4364 |
| Contexte choisi (gargote, papeterie, autre) | animalerie |
| Nom du projet | Patte & Compagnie |
| Adresse du dépôt Git | https://github.com/T5iory/animalerie |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :**

Les protections des routes ont été revérifiées côté serveur : les rôles sont lus en base, les requêtes POST sont protégées par CSRF et les droits sont centralisés dans `DROITS`. Il reste à réaliser le clone neuf dans un environnement sans dépendances préinstallées et le test utilisateur extérieur prévu à l'étape 9.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 8/12/26 |
| 2 | Commandes et lignes de commande | Terminé | 09/12/2026 |
| 3 | Tri, recherche et filtres | Terminé | 09/12/2026 |
| 4 | Formulaires complets | Terminé | 8/12/23 |
| 5 | Suppression logique et suppression définitive | Terminé | 8/12/23 |
| 6 | Tableau de bord | Terminé | 09/12/2026 |
| 7 | Profil et paramètres | Terminé | 8/12/23 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 8/12/23 |
| 9 | Design finalisé | En cours | … |
| 10 | Jalon final et démonstration | En cours | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 07/12/2026 | 3957 |
| Liste des produits avec leur catégorie | [x] | 07/12/2026 | 3957 |
| Détail d'un produit | [x] | 07/12/2026 | 4364 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 07/12/2026 | 4364 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 07/12/2026 | 4364 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

`categories.id` est la clé étrangère de `products.category_id` pour garantir qu’un article appartient toujours à une catégorie existante. `orders.customer_id` référence `customers.id`, `orders.user_id` référence `users.id` avec vendeur nul possible pour une commande en ligne, et `order_lines.order_id` référence `orders.id` avec cascade. `order_lines.product_id` conserve la clé du produit tandis que `prix_unitaire` garde le prix historique. Les contraintes `CHECK` empêchent prix, stock, quantités et total négatifs ; `PRAGMA foreign_keys=ON` active les relations à chaque connexion.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 09/12/2026 | 3957 |
| Création d'une commande avec plusieurs lignes | [x] | 09/12/2026 | 3957 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 09/12/2026 | 3957 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 09/12/2026 | 3957 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 09/12/2026 | 3957 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 09/12/2026 | 3957 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 09/12/2026 | 3957 |
| Annulation d'une commande par le gestionnaire | [x] | 09/12/2026 | 3957 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Pour chaque ligne, `OrderModel::creer()` lit le prix actuel du produit, calcule `quantité × prix`, additionne les montants côté serveur et insère cette somme dans `orders.total`. Le même prix lu est enregistré dans `order_lines.prix_unitaire`, tandis que `products.prix` peut changer plus tard. Ainsi, une ancienne vente garde exactement son prix historique et son chiffre d'affaires ne change pas.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Le 09/12/2026, un script PDO a appelé `trouver(1, 2)` sur une vente appartenant au client 1 : la méthode doit renvoyer `null`, et le test a réussi. Dans `CustomerAuthController`, la commande est recherchée avec l'identifiant du client connecté grâce à `trouver(id, customerId)` ; tenter de modifier l'identifiant dans l'URL ne donne pas accès à une autre vente.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 09/12/2026 | 3957 |
| Recherche textuelle avec délai de déclenchement | [x] | 09/12/2026 | ETU 4364 |
| Filtres (statut, date, catégorie) | [x] | 09/12/2026 | 3957 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 09/12/2026 | 3957 |
| Message clair quand aucun résultat ne correspond | [x] | 09/12/2026 | ETU 4364 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

La vue envoie les paramètres `q`, `statut`, `du`, `au`, `tri`, `ordre` et `page` dans l'adresse HTTP. `SaleController` valide les dates et les valeurs de tri sur une liste blanche, puis `OrderModel::lister()` construit `WHERE`, `ORDER BY`, `LIMIT` et `OFFSET` avec des paramètres PDO. Les liens de tri/pagination conservent les filtres grâce à `http_build_query()` et les listes de clients/articles utilisent aussi des colonnes autorisées côté serveur.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 141 lignes de ventes au total ont été utilisées, dont 120 lignes insérées dans l'échantillon du test. `lister()` a renvoyé 135 ventes payées au total et 10 lignes sur la page demandée ; le relevé local pour la requête paginée a été de **0,707 ms** le 09/12/2026.
---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

Vérifié le 09/12/2026 par ETU 4364, par des requêtes envoyées directement au serveur (sans passer par le navigateur, donc sans les contrôles HTML) :

- Formulaire refusé : code **422**, résumé en haut (« corrigez le(s) N champ(s) signalé(s) »), message « ⚠ … » **sous chaque champ fautif**, relié au champ par `aria-describedby` ; toutes les valeurs saisies sont réaffichées (sauf les mots de passe).
- Double envoi : chaque formulaire de création contient un jeton à usage unique (`jeton_envoi`). Deux envois du même formulaire → **un seul** client créé ; le second affiche « Ce formulaire a déjà été envoyé : le client n'a pas été créé une deuxième fois. » En plus, le bouton passe à « Enregistrement… » et ignore un second clic.
- Jeton CSRF absent ou faux → **403** « Le formulaire a expiré. Rechargez la page et réessayez. »
- Serveur au moins aussi strict que l'interface : un nom de 101 caractères (le `maxlength="100"` du navigateur contourné) est refusé ; un prix « -5 », « 12,5 » ou « abc » est refusé ; une catégorie inexistante (id 999) est refusée.
- Corrections faites pendant la vérification : le téléphone « -------- » était accepté (aucun chiffre) → il faut maintenant 8 à 15 chiffres ; un mot de passe web pouvait être donné à un client sans e-mail (compte inutilisable) → refusé ; les mots de passe sont limités à 72 caractères partout (limite de bcrypt) ; le formulaire « mot de passe d'un client » a été aligné sur les autres (erreur sous le champ, code 422).

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Client (équipe) | nom et prénom obligatoires, 100 caractères max ; téléphone obligatoire, 8 à 15 chiffres, caractères autorisés `0-9 + ( ) . -` et espace, 20 caractères max ; e-mail facultatif, format valide, 255 max, unique parmi les clients non supprimés ; adresse 255 max | « Numéro de téléphone invalide : 8 à 15 chiffres, espaces et + ( ) . - acceptés (ex. 034 12 345 67). » · « Cet e-mail est déjà utilisé par un autre client. » |
| Client : accès au site (à la création) | mot de passe facultatif ; s'il est saisi : 8 à 72 caractères, confirmation identique, e-mail obligatoire | « Un e-mail est obligatoire pour créer un accès au site (il sert à se connecter). » · « Les mots de passe ne correspondent pas. » |
| Mot de passe d'un client (gestionnaire, admin) | 8 à 72 caractères, confirmation identique ; refusé si le client n'a pas d'e-mail | « Le mot de passe doit contenir au moins 8 caractères. » · « Ce client n'a pas d'e-mail : ajoutez-en un… » |
| Article | nom obligatoire, 150 max ; catégorie choisie dans la liste ; prix obligatoire, entier d'ariary sans virgule ni signe (0 à 999 999 999) ; stock obligatoire, entier ≥ 0 (6 chiffres max) ; description 1000 max | « Le prix doit être un nombre entier d'ariary, sans virgule ni signe moins (ex. 25000). » · « Choisissez une catégorie dans la liste. » |
| Catégorie | nom obligatoire, 60 max, unique sans tenir compte des majuscules | « La catégorie « nourriture » existe déjà. » |
| Vente | client obligatoire (non supprimé) ; au moins un article ; quantité entière de 1 à 9999 ; article en vente et stock suffisant (vérifié dans la transaction) ; statut « payée » ou « en cours » seulement | « Choisissez le client. » · « Ajoutez au moins un article. » · « Stock insuffisant pour « … » : 5 demandé(s), 2 disponible(s). » |
| Profil : informations | nom obligatoire, 100 max ; e-mail obligatoire, valide, unique ; mot de passe actuel exigé si l'e-mail change ; un champ `role` envoyé est ignoré | « Pour changer d'e-mail, saisissez votre mot de passe actuel. » · « Cet e-mail est déjà utilisé par un autre compte. » |
| Profil : mot de passe | ancien mot de passe correct ; nouveau de 8 à 72 caractères, différent de l'ancien ; confirmation identique | « Mot de passe actuel incorrect. » · « La confirmation ne correspond pas au nouveau mot de passe. » |
| Inscription équipe | nom obligatoire, 100 max ; e-mail valide et unique ; mot de passe 8 à 72 caractères + confirmation ; rôle toujours « vendeur » | « Cette adresse e-mail est déjà utilisée. » |
| Inscription client (site) | e-mail obligatoire ; mot de passe 8 à 72 caractères + confirmation ; mêmes règles que la fiche client | « L'e-mail est obligatoire : il sert à vous connecter. » |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

- **Suppression normale = suppression logique** (clients et articles) : `deleted_at` est rempli, la ligne reste en base. Le client ou l'article disparaît des listes, des recherches, du catalogue et du choix d'une nouvelle vente, mais **ses ventes restent intactes** : une vente garde la clé du client et, dans chaque ligne, la clé de l'article et le **prix unitaire figé** au moment de la vente. Le chiffre d'affaires passé ne change donc pas, et la vente s'affiche toujours avec son client et ses articles.
- **Restauration** depuis la corbeille : gestionnaire (clients et articles), administrateur (clients).
- **Suppression définitive = administrateur seul**, depuis la corbeille, après une page de confirmation, et **bloquée** si l'élément figure dans au moins une vente (même annulée). Effacer un client ou un article vendu casserait l'historique des ventes : on préfère le garder dans la corbeille. Un élément sans vente peut être effacé.
- **Catégorie** : pas de suppression logique ; suppression **bloquée** tant qu'un article (même dans la corbeille) y est rattaché, pour ne jamais laisser d'article sans catégorie.

Tests du 09/12/2026 (ETU 4364) :

| Test | Résultat |
|---|---|
| Vendeur : POST direct `/clients/12/supprimer` | 403, `deleted_at` toujours vide |
| Gestionnaire supprime un client qui a 2 ventes | ligne toujours en base, `deleted_at` rempli, ses 2 ventes intactes et consultables |
| Liste et recherche « Rakoto » après suppression ; fiche du client supprimé | absent de la liste ; fiche → 404 |
| Client supprimé dans le formulaire « Nouvelle vente » | absent de la liste des clients |
| Vendeur ouvre `/corbeille` | 403 |
| Gestionnaire : POST direct de suppression définitive | 403, ligne conservée |
| Admin : suppression définitive d'un client qui a des ventes (page puis POST forcé) | page « Suppression impossible : cet élément figure dans 2 vente(s) » sans bouton ; POST refusé, ligne conservée |
| Admin : suppression définitive d'un client sans vente | ligne effacée de la base |
| Article vendu placé dans la corbeille | la vente n° 1 affiche toujours l'article et son prix figé ; suppression définitive refusée |
| Restauration par le gestionnaire (client, article) | `deleted_at` remis à vide, de nouveau dans les listes |
| Catégorie avec articles | suppression refusée |

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 09/12/2026 | 3957 |
| Chiffre d'affaires | [x] | 09/12/2026 | 3957 |
| Commandes en attente | [x] | 09/12/2026 | 3957 |
| Choix de la période | [x] | 09/12/2026 | 3957 |
| Graphique d'évolution adapté à la donnée | [x] | 09/12/2026 | 3957 |
| Totaux identiques à ceux des listes | [x] | 09/12/2026 | 3957 |

**Type de graphique choisi et justification :**

Un graphique en barres verticales est utilisé pour le chiffre d'affaires par jour : les longueurs permettent de comparer rapidement les journées, même avec des jours à zéro complétés par `DashboardController::completerJours()`. Les quatre valeurs principales sont : chiffre d'affaires du jour (ventes payées), nombre de ventes du jour (hors annulées), commandes en attente (`en_cours`) et choix de période 7, 14 ou 30 jours. Le test du 09/12/2026 après recréation a trouvé **696 000 Ariary** de chiffre d'affaires du jour et **126 ventes du jour** dans l'échantillon testé, cohérents avec les requêtes SQL équivalentes.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT date(created_at) AS jour, SUM(total) AS total
FROM orders
WHERE deleted_at IS NULL
  AND statut = 'payee'
  AND date(created_at) >= ?
GROUP BY date(created_at)
ORDER BY jour;
```

Cette requête est accompagnée des agrégations du CA/ventes du jour, de l'article le plus vendu, des commandes en attente et du stock bas, toutes situées dans `app/models/DashboardModel.php`.
---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** le 09/12/2026 (ETU 4364), avec le compte vendeur `mialy@patte.fr`, requêtes POST envoyées directement au serveur :

- `POST /profil` avec `nom=Mialy R.` et un champ ajouté à la main `role=admin` → 303 ; en base : nom modifié, **rôle toujours `vendeur`**. Le champ n'est lu nulle part (`ProfileModel::validerInfos()` ne lit que `nom` et `email`, aucune requête du profil ne touche `users.role`).
- `POST /profil/mot-de-passe` avec `role=admin` en plus → mot de passe changé, rôle toujours `vendeur`.
- `POST /inscription` (compte équipe) avec `role=admin` → compte créé avec le rôle `vendeur`.
- Changement d'e-mail sans mot de passe → 422 « Pour changer d'e-mail, saisissez votre mot de passe actuel. » ; avec un faux mot de passe → 422 ; avec l'e-mail d'un autre compte → 422 « déjà utilisé » ; avec le bon mot de passe → enregistré.
- Ancien mot de passe faux → 422 « Mot de passe actuel incorrect. » ; nouveau trop court → 422 ; confirmation différente → 422 ; tout correct → 303 et message « Mot de passe modifié. ».
- Reconnexion réussie avec le nouvel e-mail et le nouvel e-mail et le nouveau mot de passe.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** le 09/12/2026 (ETU 4364), dans Chromium piloté par un script, puis sur téléphone (390 px) :

- **Liste des articles** filtrée et triée (`/articles?q=cro&tri=prix&ordre=DESC`) → détail d'un article → retour : même adresse, la recherche « cro » est toujours dans le champ, le tri est conservé. Le fil d'Ariane du détail ramène aussi à cette liste filtrée.
- **Création d'un client** → redirection vers sa fiche (Post/Redirect/Get) avec « ✔ Client … créé. » ; rafraîchir la fiche ne recrée rien et le message ne s'affiche qu'une fois ; retour vers le formulaire puis nouvel envoi → refusé par le jeton : « Ce formulaire a déjà été envoyé… », toujours un seul client.
- **Formulaire en erreur** (article sans prix ni stock) : messages sous les champs, nom saisi conservé.
- **Détail d'une vente**, **fiche client**, **profil**, **corbeille** : retour et rafraîchissement sans erreur ni renvoi de formulaire.
- Corrections : après un retour arrière, le navigateur réaffichait le formulaire depuis son cache avec le bouton bloqué sur « Enregistrement… » (impossible de renvoyer) → le bouton est remis à neuf au retour. Le fil d'Ariane, présent seulement sur le détail d'un article, a été ajouté aux fiches et formulaires (clients, articles, catégories, ventes, mot de passe d'un client, corbeille).
- **Aucune trace technique** : le mode de Tracy est maintenant choisi dans `config.php` (`'debug' => false` par défaut). Adresses piégées essayées : `/clients?q[]=x`, `/articles?q[]=x&tri[]=a`, `/ventes?du[]=1&statut[]=x`, `/articles/abc`, `/clients/99999`, `/inexistant` → pages normales ou 404 en français, aucun nom de fichier ni message PHP à l'écran (les avertissements sont écrits dans `app/log/`). Base rendue illisible exprès → page 500 « Une erreur est survenue… » sans détail, erreur complète dans `app/log/`.
- Messages : ✔ succès, ⚠ erreur, ℹ information, toujours avec texte ; colonne triée en gras + soulignée + ▲/▼ ; étiquettes de stock « ✔ En stock » / « ⚠ Stock bas ».

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : **minimum 4,59:1** sur 723 textes, 17 écrans ; aucun sous 4,5:1)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

- **Charte** : `docs/charte.md` ; **maquettes** (captures ordinateur et téléphone) : `docs/maquettes/`.
- **Boutons** : trois niveaux seulement — principal vert (`.bouton`), secondaire ambre (`.bouton.secondaire`), danger rouge (`.bouton.danger`) ; actions de ligne en liens texte. Champs, tableaux, cartes et messages partagent les mêmes classes sur tous les écrans. Correction : le « ⚠ » des erreurs de champ apparaissait deux fois (CSS + texte).
- **Contraste**, mesuré le 09/12/2026 dans Chromium : un script parcourt chaque texte visible de 17 écrans (public et équipe, dont un formulaire en erreur), lit sa couleur et la couleur réelle de son fond, et applique la formule de contraste WCAG 2.1. Premier passage : **1 échec**, l'en-tête de la colonne triée (vert `#2E7D5B` sur vert clair `#E6F2EC`) à **4,35:1** → passé en vert foncé, **8,43:1**. Second passage : minimum **4,59:1** (« ✔ Oui » vert sur fond vert clair). Textes sur dégradé, calculés avec la même formule aux deux extrémités : blanc sur l'en-tête vert 5,00:1 à 9,68:1 ; texte foncé sur bouton ambre 7,86:1 (survol 5,09:1) ; blanc sur bouton rouge 5,62:1 à 9,77:1.
- **Téléphone** (390 px), menu, tableaux, formulaires, tableau de bord : largeur de page mesurée sur 12 écrans. Corrections : la corbeille débordait de 108 px et les fiches client, article et vente de 266, 186 et 67 px (tableaux trop larges dans une grille) → tableaux qui défilent dans leur carte, plus aucun débordement ; les liens d'action s'empilaient dans les tableaux (lignes de 197 px de haut) → une seule ligne (76 px).

**Remarques de la personne qui a testé et corrections apportées :**

À faire : test du parcours « prendre une commande » par une personne extérieure au binôme (pas encore réalisé).

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Recréation complète vérifiée avec `php scripts/init_db.php` le 09/12/2026
- [x] Comptes de démonstration vérifiés après recréation
- [ ] Démonstration complète à répéter deux fois

**Adresse du dernier commit :** `ae5b2e1` — https://github.com/T5iory/animalerie/commit/ae5b2e1

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 3 | Claude Code | Ajouter le tri par colonne sur la liste des ventes (liste blanche) | Tri ASC/DESC testé, colonne piégée `id;DROP TABLE orders` ignorée, pagination qui garde le tri | … |
| 6 | Claude Code | Ajouter les indicateurs « CA de la période » et « ventes en attente » | Valeurs comparées aux listes `/ventes` filtrées pour 7, 14 et 30 jours | … |
| 3 | Claude Code | Script de test de charge (10 020 ventes) et mesure des temps | Temps relevés sur 5 appels par page | … |
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors de la vérification du 09/12/2026, le script de test écrit par l'IA envoyait l'adresse `/ventes?tri=id;DROP TABLE orders` sans l'encoder : le script s'est arrêté avec une erreur Python (`InvalidURL: URL can't contain control characters`). On aurait pu croire à une faille de l'application ; en lisant la trace, l'erreur venait de la bibliothèque `http.client` côté script, et la requête n'était jamais partie. Après encodage (`%3B`, `%20`), le serveur a répondu 200 et la colonne inconnue a bien été ignorée. Leçon : toujours vérifier *où* une erreur se produit avant d'en conclure quelque chose sur l'application.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 09/12/2026 | … | Comparaison TODO / avancement ; tests des ventes, droits, filtres, tableau de bord, administration ; tri des ventes ; indicateurs « CA de la période » et « en attente » ; test de charge ; note de recherche ; scénario de démonstration joué deux fois | Test « prendre une commande » par une personne extérieure ; commit et fusion dans `main` ; adresse du dernier commit ; démonstration en direct | Conflits Git en fusionnant les branches `Dev-Sanda` et `devTsiory` (même fichier modifié des deux côtés) : résolus à la main en gardant les deux changements ; la liste des ventes n'avait pas de tri alors que l'étape 3 était cochée « Terminé » : découvert en relisant `OrderModel.php` ; l'indicateur « commandes en attente » manquait au tableau de bord ; le script de test plantait sur une adresse non encodée (espace dans l'URL) et on a d'abord cru à une erreur de l'application ; une ancienne `database.sqlite` avait été commitée par erreur avant l'ajout de `*.sqlite` dans `.gitignore` |
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 3957) | Schéma SQLite et contraintes ; authentification (inscription, connexion, limite de tentatives, déconnexion) ; lecture des clients (liste paginée, fiche avec ventes sans N+1) ; ventes : création multi-lignes en transaction, prix figé, total serveur, statuts et annulation qui remet le stock, liste filtrée et triée ; requêtes du tableau de bord ; administration des comptes et des rôles (dernier admin protégé) ; README ; note de recherche (sécurité) |
| Membre 2 (ETU 4364) | Écriture des clients (création, modification, suppression logique, corbeille, restauration, suppression définitive admin) ; articles et catégories ; tri, recherche avec délai et filtres des clients et articles ; validation complète des formulaires (erreurs sous les champs, CSRF, jeton anti double envoi) ; profil ; droits par rôle (`DROITS`, `exigerDroit()`) ; navigation (fil d'Ariane, messages, aucune trace technique) ; affichage et graphique du tableau de bord ; catalogue public, panier, espace client ; charte, maquettes, contraste, affichage sur téléphone ; `seed.sql` et `init_db.php` ; note de recherche (données, écrans, design) |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
