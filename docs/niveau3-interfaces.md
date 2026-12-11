# Niveau 3, partie 1 — Interfaces entre la partie B et la partie A

> **Mise à jour du 11/12/2026 :** les éléments ci-dessous sont livrés pour les deux parties. Ce document reste la description des échanges entre les deux moitiés.

La partie B (écrans, droits, routes) appelle les éléments ci-dessous, écrits dans la partie A.
Les dates sont au format de la base : `datetime('now','localtime')`.

## Fourni par A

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

## Fourni par B, à réutiliser (`app/utils/helpers.php`)

- `gabaritEmail($nom, $demande, $chemin, $validite)` : corps commun des e-mails (A5).
- `envoyerLienVerification($user)` : crée le jeton et envoie le lien ; appelé dans `inscrire()` avec `id`, `nom` et `email`. Retourne `false` si la limite est atteinte.
- `VALIDITE_REINITIALISATION` (30 min), `VALIDITE_VERIFICATION` (24 h), `MAX_LIENS_PAR_HEURE` (3).
- `ACTIONS_JOURNAL` : liste blanche des actions (A11). Noms prévus pour A10, A6 et A9 : `connexion_reussie`, `connexion_echouee`, `connexion_bloquee`, `role_modifie`, `vente_annulee`, `mot_de_passe_reinitialise`, `email_modifie`.

---

# Niveau 3, partie 2 — Interfaces entre la partie B et la partie A

## Fourni par A

| Tâche | Élément | Retour attendu |
|---|---|---|
| A1 | `products.seuil_alerte` (entier, `NOT NULL DEFAULT 5`), `user_preferences`, `submission_tokens` | — |
| A4 | `ProductModel::CONDITION_STOCK_BAS`, `AlerteModel::stockBas()` et `nombreStockBas()` | même nombre que `/articles?stock=bas` |
| A5 | `OrderModel::CONDITION_RETARD`, `AlerteModel::retards()` et `nombreRetards()` ; clé `nb_retards` de `DashboardModel::donnees()` | même nombre que `/ventes?retard=1` |
| A6 | `/ventes?retard=1` : filtre de `OrderModel::lister()`, case dans la liste | c'est le lien de l'alerte |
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

- En cas d'erreur de saisie, le jeton **n'est pas consommé** : la page garde le même et peut renvoyer le formulaire corrigé.
- Le jeton est enregistré avec l'élément créé, dans la même transaction (`SubmissionTokenModel::creerUneFois()`).

## Fourni par B, à réutiliser

- `t('cle', ['nom' => …])` pour tout nouveau texte (clés dans `app/lang/fr.php` et `app/lang/mg.php`), toujours affiché avec `e()`.
- `icone('alerte')` pour toute icône (`app/utils/icones.php`) : **pas d'emoji** à l'écran.
- `data-envoi-reseau` sur un `<form>` : envoi protégé contre la coupure réseau.
