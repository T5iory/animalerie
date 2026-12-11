# TODO binôme — Niveau 3, partie 1 (sécurité du compte et traçabilité)

> Projet : **Patte & Compagnie** · dépôt `T5iory/animalerie` · état de départ : branche `main` au 11/12/2026.
> **A** = T5ioryy (ETU **3957**) · **B** = sandajune (ETU **4364**).
> **État au 11/12/2026 :** les tâches de A et de B sont écrites et testées par script (code généré avec l'IA). Aucune relecture croisée n'est faite : la colonne **Relu** reste à cocher par chacun.
> À cocher au fil de l'eau, puis reporter dans `Avancement_binome_niveau3_partie1.md`.

## Principe de répartition : personne ne travaille seul

Chaque fonction est coupée en deux moitiés qui ne marchent pas l'une sans l'autre :

- **A** écrit la partie « moteur » : schéma, modèles, jetons, requêtes, transactions. C'est le prolongement de son périmètre (base de données, authentification, ventes, administration).
- **B** écrit la partie « écrans et contrôle d'accès » : vues, formulaires, droits, menu, profil, seed. C'est le prolongement de son périmètre (design, protection des routes, profil, données de démo).
- Les tâches portent un identifiant (`A3`, `B5`…). La colonne **Attend** indique ce qui doit être fini avant de commencer.
- **Relecture croisée obligatoire :** une branche de A est relue et testée par B avant la fusion dans `development`, et inversement. Celui qui relit coche la case **Relu**.
- Les deux doivent savoir expliquer **toute** la fonction en démonstration, pas seulement leur moitié.

### Ce qui existe déjà dans `main` (point de départ)

| Élément | Où | Utile pour |
|---|---|---|
| Transitions de statut contrôlées côté serveur | `OrderModel::TRANSITIONS`, `changerStatut()` (transaction + remise en stock) | Étape 4 |
| Droit `ventes.statut` réservé au gestionnaire | `DROITS` dans `app/utils/helpers.php` | Étapes 4 et 5 |
| Changement de rôle par l'admin | `AccountController::updateRole`, `UserModel::changerRole()` | Étape 3 |
| Suppressions logiques et définitives (clients, articles, catégories, corbeille) | `CustomerModel`, `ProductModel`, `CategoryModel`, `TrashController` | Étape 3 |
| Connexion avec limite de tentatives et message générique | `AuthController::connecter()` | Étapes 1 et 3 |
| Profil avec ancien mot de passe exigé | `ProfileController` | Étape 2 |
| Recréation de la base | `scripts/init_db.php`, `database/schema.sql`, `database/seed.sql`, `database/migration_001_niveau2.sql` | Toutes |

Rien n'existe encore pour : mot de passe oublié, vérification de l'e-mail, journal `AuditLog`, historique des statuts.

---

## Séance 0 — Ensemble (A + B), avant de coder

- [ ] **Clore le niveau 2** (prérequis du fichier d'avancement) :
  - [ ] B : test du parcours « prendre une commande » avec une personne extérieure, puis noter les corrections
  - [ ] A + B : passer les étapes 9 et 10 du niveau 2 à `Terminé` et noter l'adresse du dernier commit
- [ ] **Décider ensemble et noter les choix** (ils serviront dans « Choix à justifier ») :
  - [ ] Durée de validité des jetons (proposition : 30 min pour la réinitialisation, 24 h pour la vérification d'e-mail)
  - [ ] Jeton stocké **haché** en base (`hash('sha256', …)`), seul le lien envoyé contient le jeton en clair
  - [ ] Envoi **simulé** : chaque e-mail est écrit dans `storage/mails.log` (le dossier est dans `.gitignore`)
  - [ ] Limite de demandes : par exemple 3 demandes par adresse et par heure
  - [ ] Comptes concernés : personnel (`users`) seulement, ou aussi les clients du site (`customers`) ?
  - [ ] Règle d'accès avant vérification de l'e-mail (proposition : connexion possible, mais création de vente et changement de mot de passe bloqués, avec un bandeau « vérifiez votre adresse »)
  - [ ] Liste des actions journalisées (tableau de l'étape 3)
- [ ] Créer les branches de travail à partir de `development` (une par étape, par exemple `n3-reset`, `n3-verif`, `n3-journal`, `n3-statuts`)

---

## Socle commun (à faire en premier, tout le reste en dépend)

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A1 | A | `database/migration_002_niveau3.sql` + mise à jour de `schema.sql` : tables `password_resets` (user_id, token_hash, expires_at, used_at, created_at), `email_verifications` (user_id, nouvelle_adresse, token_hash, expires_at, used_at), `audit_log` (id, user_id, action, cible_type, cible_id, details, ip, created_at), `order_status_history` (order_id, ancien_statut, nouveau_statut, user_id, created_at), colonne `users.email_verified_at` ; index sur les dates et les jetons | Séance 0 | [x] | [ ] B |
| B1 | B | `seed.sql` : `email_verified_at` rempli pour les comptes de démo, un compte **non vérifié** pour la démo, quelques lignes d'`audit_log` et d'historique de statuts cohérentes avec les ventes existantes ; vérifier que `php scripts/init_db.php` recrée tout | A1 | [x] | [ ] A |
| A2 | A | Helper `envoyerEmail($destinataire, $sujet, $corps)` qui écrit dans `storage/mails.log` (date, destinataire, sujet, lien), et helper `genererJeton()` (`random_bytes(32)` → hexadécimal, avec son haché) | A1 | [x] | [ ] B |
| B2 | B | Gabarit commun des e-mails (texte clair, nom de la boutique, lien, durée de validité, « ignorez ce message si vous n'êtes pas à l'origine de la demande ») utilisé par A2 | A2 | [x] | [ ] A |
| A3 | A | Helper `journaliser($action, $cibleType, $cibleId, $details = [])` : utilisateur en session, IP, date ; **filtre** qui retire toute clé `password`, `token`, `csrf` des détails | A1 | [x] | [ ] B |

---

## Étape 1 — Mot de passe oublié

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A4 | A | Modèle `PasswordResetModel` : créer un jeton (haché, expiration), retrouver un jeton valide, le marquer utilisé, invalider les anciens jetons du même compte | A1, A2 | [x] | [ ] B |
| A5 | A | Contrôleur : `POST /mot-de-passe-oublie` → **même message** que l'adresse existe ou non ; limite de demandes par adresse **et** par session ; envoi du lien via `envoyerEmail()` | A4, B3 | [x] | [ ] B |
| A6 | A | Contrôleur : `POST /reinitialiser/@jeton` → vérifier le jeton (existe, non expiré, non utilisé), hacher le nouveau mot de passe, marquer le jeton utilisé **dans la même transaction**, puis `journaliser('mot_de_passe_reinitialise')` | A4, B4 | [x] | [ ] B |
| B3 | B | Vue `auth/forgot.php` (saisie de l'e-mail, message neutre après envoi) + lien « Mot de passe oublié ? » sur `auth/login.php` | — | [x] | [ ] A |
| B4 | B | Vue `auth/reset.php` (nouveau mot de passe + confirmation, mêmes règles que le profil : 8 caractères minimum), messages clairs pour un jeton expiré ou déjà utilisé, retour vers la connexion | — | [x] | [ ] A |
| B5 | B | Routes `GET/POST /mot-de-passe-oublie` et `GET/POST /reinitialiser/@jeton` dans `routes.php` (accessibles sans connexion), CSRF sur les deux formulaires | A5, A6 | [x] | [ ] A |
| AB1 | A + B | Rédiger ensemble les « Choix à justifier » et l'explication en 3 lignes (pourquoi le jeton expire et ne sert qu'une fois) | A6, B5 | [ ] | — |

---

## Étape 2 — Vérification de l'adresse e-mail

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A7 | A | Modèle `EmailVerificationModel` : jeton à l'inscription, renvoi (en invalidant l'ancien jeton), confirmation qui remplit `email_verified_at` | A1, A2 | [x] | [ ] B |
| A8 | A | `AuthController::inscrire()` : créer le jeton et envoyer le lien après l'inscription ; route `GET /verifier-email/@jeton` | A7 | [x] | [ ] B |
| B6 | B | Restriction d'accès : `exigerEmailVerifie()` dans `helpers.php`, appelée sur les routes bloquées décidées en séance 0 ; bandeau dans `layout.php` avec un bouton « Renvoyer le lien » | A7 | [x] | [ ] A |
| B7 | B | Route + bouton `POST /verifier-email/renvoyer` (CSRF, limite de renvois réutilisant la logique de A5) | A7, A5 | [x] | [ ] A |
| B8 | B | Profil : changement d'adresse → la **nouvelle** adresse est stockée dans `email_verifications.nouvelle_adresse`, l'**ancienne reste active** ; message « confirmez la nouvelle adresse » | A7 | [x] | [ ] A |
| A9 | A | Confirmation du changement d'adresse : remplacement de `users.email` seulement après clic sur le lien, avec contrôle d'unicité au moment du remplacement, puis `journaliser('email_modifie')` | B8 | [x] | [ ] B |
| AB2 | A + B | Rédiger la règle d'accès avant vérification et sa justification | B6 | [ ] | — |

---

## Étape 3 — Journal des actions sensibles

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A10 | A | Appels à `journaliser()` dans **son** code : connexion échouée (e-mail tenté, jamais le mot de passe), connexion réussie, blocage après trop de tentatives, changement de rôle (`AccountController`), annulation de vente, réinitialisation du mot de passe | A3 | [x] | [ ] B |
| B9 | B | Appels à `journaliser()` dans **son** code : suppression logique et restauration (clients, articles), suppression définitive (corbeille), suppression de catégorie, changement de mot de passe depuis le profil, mot de passe d'un client changé par le gestionnaire | A3 | [x] | [ ] A |
| A11 | A | Modèle `AuditLogModel::lister()` : pagination côté serveur, filtres par action, utilisateur et période (requête préparée, liste blanche des actions) | A1 | [x] | [ ] B |
| B10 | B | Droit `journal.voir` réservé à `admin` dans `DROITS`, route `GET /admin/journal`, entrée dans le menu admin seulement | — | [x] | [ ] A |
| B11 | B | Vue `admin/journal.php` : tableau, filtres conservés dans l'URL, pagination, état « aucun résultat », dates lisibles | A11, B10 | [x] | [ ] A |
| AB3 | A + B | Vérifier ensemble dans la base qu'aucune ligne du journal ne contient de mot de passe ni de jeton, et remplir le tableau « action / raison » | A10, B9 | [ ] | — |

---

## Étape 4 — Historique des changements de statut des commandes

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A12 | A | `OrderModel::changerStatut()` : insérer la ligne d'historique (ancien statut, nouveau, utilisateur, date) **dans la même transaction** ; enregistrer aussi le statut initial à la création (`creer()`, y compris les commandes en ligne avec `user_id` NULL) | A1 | [x] | [ ] B |
| A13 | A | `OrderModel::historique($orderId)` : liste chronologique avec le nom de l'utilisateur (une seule requête jointe) | A12 | [x] | [ ] B |
| B12 | B | Vue `ventes/show.php` : frise chronologique de l'historique (date, ancien → nouveau, par qui, « client en ligne » si pas d'utilisateur) ; les boutons de changement de statut n'affichent que les transitions autorisées | A13 | [x] | [ ] A |
| B13 | B | Vérifier que le contrôle reste **côté serveur** : un POST forgé vers `/ventes/@id/statut` par un vendeur est refusé (droit `ventes.statut`), une transition interdite est refusée (`TRANSITIONS`) | A12 | [x] | [ ] A |
| AB4 | A + B | Remplir le tableau des transitions autorisées (départ, suivants, rôle) à partir de `TRANSITIONS` et `DROITS` | B13 | [ ] | — |

---

## Étape 5 — Tests de sécurité (croisés)

Chacun teste la partie écrite par l'autre et note le résultat constaté dans le fichier d'avancement.

| Test | Testé par | Fait |
|---|---|---|
| Jeton de réinitialisation expiré (modifier `expires_at` en base) → refusé avec un message clair | B | [ ] (conforme par script le 11/12 ; à refaire à la main) |
| Jeton de réinitialisation déjà utilisé → refusé | B | [ ] (conforme par script le 11/12 ; à refaire à la main) |
| Adresse inconnue → même message qu'une adresse connue (comparer aussi le temps de réponse) | B | [ ] (conforme par script le 11/12 ; à refaire à la main) |
| Plusieurs demandes rapprochées → limite appliquée | B | [ ] (conforme par script le 11/12 ; à refaire à la main) |
| Accès à `/admin/journal` avec un compte vendeur puis gestionnaire → 403 | A | [ ] (conforme par script le 11/12 ; à refaire à la main) |
| Changement de statut par un vendeur (POST forgé) → refusé | A | [ ] (conforme par script le 11/12 ; à refaire à la main) |
| Transition interdite (annulée → payée) → refusée | A | [ ] (conforme par script le 11/12 ; à refaire à la main) |
| Compte non vérifié → fonctions bloquées, bandeau affiché | A | [ ] (conforme par script le 11/12 ; à refaire à la main) |
| Changement d'adresse : l'ancienne fonctionne tant que la nouvelle n'est pas confirmée | A | [ ] (conforme par script le 11/12 ; à refaire à la main) |
| Journal : rechercher `password`, `token` dans la table `audit_log` → aucun résultat | A + B | [ ] (conforme par script le 11/12 ; à refaire à la main) |

---

## Étape 6 — Jalon de la partie 1 (ensemble)

- [x] A : `README` mis à jour (nouvelles routes, méthode d'envoi des e-mails simulés, où lire `storage/mails.log`, compte non vérifié de démo)
- [x] B : vérifier que `schema.sql`, `migration_002_niveau3.sql` et `seed.sql` recréent tout depuis un clone neuf
- [ ] A + B : clone neuf → `composer install` → config → `php scripts/init_db.php` → `composer start` → dérouler la démo
- [ ] A + B : répétition de la démo, chacun présente la moitié écrite par **l'autre** :
  - [ ] Mot de passe oublié → lien dans `mails.log` → nouveau mot de passe → réutilisation du lien refusée
  - [ ] Inscription → compte bloqué → vérification → accès débloqué
  - [ ] Suppression d'un client + changement de rôle → visibles dans `/admin/journal` avec les filtres
  - [ ] Vente en cours → payée → annulée → frise d'historique dans le détail
- [ ] Fusion `development` → `main`, historique lisible, adresse du dernier commit notée

---

## Fichier d'avancement à remplir

- [ ] Identité du binôme (reprendre celle du niveau 2)
- [ ] Vue d'ensemble : dates réelles, `Terminé` seulement après les tests croisés
- [ ] Colonne « Réalisé par » : `3957`, `4364` ou `les deux`, d'après les identifiants ci-dessus
- [ ] Journal de séance : une ligne par séance (date, durée, réalisé, reste à faire, blocages)
- [ ] Usage de l'IA : une ligne par usage significatif, y compris la fusion des branches et ce to-do ; ce qui a été vérifié et modifié
- [ ] Un exemple où l'IA s'est trompée et comment vous l'avez repéré
- [ ] Bilan : réussites, difficultés, notion de sécurité comprise (avec vos mots), questions pour l'enseignant

## Ordre conseillé des séances

1. **Séance 0 (ensemble)** : clore le niveau 2, prendre les décisions, puis A1 et B1.
2. **Séance 1** : A → A2, A3, A4, A5, A6 · B → B2, B3, B4, B10, puis B5 dès que A5 et A6 sont prêts. Fin de séance : relecture croisée de l'étape 1.
3. **Séance 2** : A → A7, A8, A11, A12, A13 · B → B6, B7, B8, B11, B12. Fin de séance : relecture croisée des étapes 2 et 4.
4. **Séance 3** : A → A9, A10 · B → B9, B13 · ensemble → AB1 à AB4. Fin de séance : relecture croisée de l'étape 3.
5. **Séance 4 (ensemble)** : tests croisés de l'étape 5, jalon, répétition, fichier d'avancement.
