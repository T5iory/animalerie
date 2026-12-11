# Niveau 3, partie 1 — Interfaces entre la partie B et la partie A

La partie B (écrans, droits, routes) est écrite. Elle appelle les éléments ci-dessous, à livrer par A.
Respecter ces noms et ces retours suffit pour que tout se branche, sans toucher au code de B.
Les dates sont au format de la base : `datetime('now','localtime')`.

## À livrer par A

| Tâche | Élément | Retour attendu |
|---|---|---|
| A1 | Tables et colonnes exactement comme dans le to-do, **plus `created_at` dans `email_verifications`** (absente du to-do, nécessaire pour limiter les envois par heure) | — |
| A2 | `envoyerEmail(string $destinataire, string $sujet, string $corps): void` | — |
| A3 | `journaliser(string $action, ?string $cibleType, ?int $cibleId, array $details = []): void`, détails en JSON | — |
| A4 | `PasswordResetModel::etat(string $jeton): string` (jeton en clair) | `valide`, `expire`, `utilise` ou `inconnu` |
| A7 | `EmailVerificationModel::creer(int $userId, ?string $nouvelleAdresse = null): string` ; invalide les anciens jetons du compte (`used_at`) | le jeton en clair |
| A7 | `EmailVerificationModel::demandesRecentes(int $userId): int` | nombre de jetons créés depuis une heure |
| A11 | `AuditLogModel::lister(int $page, int $parPage, array $filtres): array` ; filtres `action`, `utilisateur` (id), `du`, `au`, vides si inutilisés | `lignes`, `total`, `pages`, `page` ; chaque ligne : colonnes d'`audit_log` + `utilisateur` (nom ou `null`) |
| A13 | `OrderModel::historique(int $orderId): array`, du plus ancien au plus récent | `ancien_statut` (`null` à la création), `nouveau_statut`, `created_at`, `utilisateur` (nom ou `null`) |

Tous les modèles reçoivent la connexion PDO au constructeur, comme les modèles existants.

## À compléter par A dans un fichier de B

- `PasswordResetController::demander()` (A5) et `reinitialiser()` (A6) : le contrôle CSRF et l'affichage sont faits, le traitement est marqué « À COMPLÉTER PAR A ».
- `app/config/routes.php` : ajouter `GET /verifier-email/@jeton` (A8).

## Fourni par B, à réutiliser (`app/utils/helpers.php`)

- `gabaritEmail($nom, $demande, $chemin, $validite)` : corps commun des e-mails (A5).
- `envoyerLienVerification($user)` : crée le jeton et envoie le lien ; à appeler dans `inscrire()` (A8) avec `id`, `nom` et `email`. Retourne `false` si la limite est atteinte.
- `VALIDITE_REINITIALISATION` (30 min), `VALIDITE_VERIFICATION` (24 h), `MAX_LIENS_PAR_HEURE` (3).
- `ACTIONS_JOURNAL` : liste blanche des actions (A11). Noms prévus pour A10, A6 et A9 : `connexion_reussie`, `connexion_echouee`, `connexion_bloquee`, `role_modifie`, `vente_annulee`, `mot_de_passe_reinitialise`, `email_modifie`.

## En attendant la partie A

L'application fonctionne sans elle : les écrans concernés affichent « Bientôt disponible », rien n'est journalisé, aucun compte n'est bloqué et le changement d'adresse reste immédiat.
`scripts/init_db.php` charge `database/seed_niveau3.sql` dès que `schema.sql` contient les tables du niveau 3.

À la fusion : supprimer la fonction `journaliser()` provisoire en bas de `helpers.php`.

---

# Niveau 3, partie 2 — Interfaces entre la partie B et la partie A

## À livrer par A

| Tâche | Élément | Retour attendu |
|---|---|---|
| A1 | `products.seuil_alerte` (entier, `NOT NULL DEFAULT 5`), `user_preferences`, `submission_tokens` | dès que la colonne existe, le champ du formulaire, le filtre et les étiquettes l'utilisent sans autre changement |
| A4 | `DashboardModel` : remplacer `stock <= SEUIL_STOCK_BAS` par `ProductModel::conditionStockBas($db)` (alias de table `p`) dans les **deux** requêtes | même nombre que `/articles?stock=bas`. À livrer en même temps que A1, sinon les deux chiffres diffèrent |
| A5 | clé `nb_retards` (entier) dans le tableau renvoyé par `DashboardModel::donnees()` | absente : l'alerte n'est pas affichée |
| A6 | `/ventes?retard=1` : filtre dans `OrderModel::lister()` **et** dans `SaleController::index()` (`$filtres`), plus une case dans `ventes/list.php` | c'est le lien de l'alerte |
| A7 | `PreferenceModel::lire(int $userId): array` | `['langue' => 'fr', 'notifications' => 0]`, valeurs par défaut si aucune ligne |
| A7 | `PreferenceModel::enregistrer(int $userId, string $langue, bool $notifications): void` | langues autorisées : `LANGUES` dans `helpers.php` |
| A8 | À la connexion : `$_SESSION['preferences'] = (new PreferenceModel($db))->lire($id)` | après une modification, l'écran du profil met déjà la session à jour |
| A10 | Le champ envoyé reste `jeton_envoi` | « Réessayer » renvoie la même valeur |
| A11 | Réponse JSON quand la requête porte l'en-tête `X-Requested-With: fetch` | voir ci-dessous |

### Réponses JSON (A11)

| Cas | Code | Corps |
|---|---|---|
| Créé | 200 | `{"statut":"ok","url":"/ventes/21"}` |
| Jeton déjà utilisé | 200 | `{"statut":"doublon","url":"/ventes/21"}` |
| Saisie à corriger | 422 | `{"statut":"erreur","message":"…","erreurs":{"customer_id":"…"}}` |

- En cas d'erreur de saisie, **ne pas consommer le jeton** : la page garde le même. Attention, `SaleController::store()` le consomme aujourd'hui avant `creer()`, donc aussi quand le stock est insuffisant.
- Tant que A11 n'est pas livrée, `app.js` affiche la page HTML renvoyée par le serveur : l'envoi fonctionne déjà, sans doublon grâce au jeton de session.

## Fourni par B, à réutiliser

- `t('cle', ['nom' => …])` pour tout nouveau texte (clés dans `app/lang/fr.php` et `app/lang/mg.php`), toujours affiché avec `e()`.
- `icone('alerte')` pour toute icône (`app/utils/icones.php`) : **pas d'emoji** à l'écran.
- `data-envoi-reseau` sur un `<form>` : envoi protégé contre la coupure réseau.
