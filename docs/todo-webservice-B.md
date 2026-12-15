# TODO webservices : Membre B (Sanda), ressource **Articles**

Prérequis : le socle de `docs/todo-webservice-commun.md` est poussé. Ensuite, rien ici ne dépend de A.
Branche : `etape-1-webservice-sanda`. Un commit par partie. Noter au fur et à mesure les temps, les `curl` et l'usage de l'IA.

## Partie 1 : isoler le modèle
- [x] Sortir la requête SQL de `CartController::contenu()` vers `ProductModel::trouverVendables(array $ids)`
- [x] Vérifier : `/articles` et `/panier` s'affichent comme avant, panier vide compris
- [x] Commit : `SQL panier dans le modele`

## Partie 2 : lecture v1
- [x] `api/v1/ArticleControllerV1.php` (namespace `app\api\v1`) : `lister()` et `lire()`
- [x] Routes `GET /articles` et `GET /articles/@id:[0-9]+` dans le groupe `/api/v1` de `routes_articles.php`
- [x] La v1 n'a pas de pagination : renvoyer **tous** les articles, dans un tableau nu (`lister()` du modèle pagine et renvoie aussi des totaux)
- [x] Vérifier : 200, `Content-Type: application/json`, JSON valide
- [x] Commit : `Lecture articles v1`

## Partie 3 : ressource introuvable
- [x] `GET /api/v1/articles/99999` → 404 JSON
- [x] Commit : `Erreur 404 articles`

## Partie 4 : écriture v1

| Verbe | Corps | Succès | Échecs |
|---|---|---|---|
| POST `/articles` | `nom`, `description`, `prix`, `stock`, `seuil_alerte`, `category_id`, `disponible` | 201 + `Location` | 400 |
| PUT `/articles/@id` | les mêmes champs, tous envoyés | 200 | 400, 404 |
| DELETE `/articles/@id` | aucun | 204 | 404 |

- [x] Réutiliser `creer()`, `modifier()` et `supprimer()` (suppression logique)
- [x] Vérifier l'existence avec `trouver()` avant PUT et DELETE : `modifier()` et `supprimer()` renvoient `true` même si l'article n'existe pas
- [x] `disponible` absent vaut 0 (retiré de la vente) : l'écrire dans `API.md`
- [x] Corps JSON illisible → 400
- [x] Vérifier après chaque appel que la page `/articles` a changé
- [x] Commit : `Ecriture articles v1`

## Partie 5 : validation partagée
- [x] Réutiliser `ProductModel::valider()`, déjà appelée par le formulaire web (qui garde son code 422). Elle renvoie `[donnees, erreurs]` et attend les id de `CategoryModel::ids()`
- [x] Types inattendus (`"nom": []`, `"prix": {}`) → 400, pas 500 : ajouter le contrôle dans `valider()`
- [x] Format v1 : `{ "erreur": "champ : message" }`
- [x] Commit : `Validation articles`

## Partie 6 : exercice (ma moitié)
- [x] Classer les changements **4, 5 et 6** dans le suivi, avec une phrase chacun
- [ ] Relire les réponses de A (1, 2 et 3)

## Partie 7 : version 2
**Avant de toucher au modèle :**
- [x] `tests/v1_articles.sh` : 6 appels au moins (liste, un article, 404, création, validation 400, suppression), corps et codes enregistrés comme référence
- [x] Masquer `created_at` dans la réponse de création, car il change à chaque lancement

**Ensuite :**
- [x] `ArticlePresenterV1` : renvoie l'article tel quel, branché dans le contrôleur v1
- [x] `ArticlePresenterV2` et `ArticleControllerV2` : les six changements

| # | v1 | v2 |
|---|---|---|
| 1 | `[ … ]` | `{ "data": …, "meta": … }` |
| 2 | `created_at` | `date_creation` |
| 3 | `prix: 15000` | `{ "valeur": 15000, "devise": "MGA" }` |
| 4 | tout | `?page=1&limite=10`, `meta` : `page`, `limite`, `total` |
| 5 | aucun filtre | `?disponible=1` ou `0` (un article n'a pas de statut) |
| 6 | message simple | `code`, `message`, `champs` |

- [x] Routes v2 : GET liste, GET un, POST, PUT, DELETE
- [x] Filtre : `en_vente` couvre déjà `disponible=1` ; ajouter le cas `0` dans `construireFiltres()` sans changer les appels existants
- [x] `limite` bornée entre 1 et 100 (`limite=0` provoque une division par zéro dans `lister()`)
- [x] `?disponible=abc` → 400
- [x] `tests/v2_articles.sh`
- [x] `diff` de la v1 avec la référence : aucune différence
- [x] Questions du suivi, partie 7 : nouvelle règle de validation, et changement possible en v1 sans la casser
- [x] Commit : `Articles v2`

## Partie 8 : dépréciation
- [x] `[new DeprecationMiddleware()]` en 3e argument de mon groupe `/api/v1`
- [x] En-têtes présents sur `/api/v1/articles`, absents sur `/api/v2/articles` ; corps v1 inchangé
- [x] Commit : `Depreciation articles v1`

## Partie 9 : documentation
- [x] Section **Articles** de `docs/API.md` : routes v1 et v2, codes de retour, un `curl` et sa réponse par route
- [x] Commit : `Doc API articles`

## Partie 10 : facultatif
- [ ] `docs/openapi.yaml` minimal pour les articles

## Fini quand
- [x] Mes deux scripts de test passent
- [x] Aucun SQL dans `CartController`, `ProductController`, mes contrôleurs d'API et mes routes
- [x] Mes preuves `curl` sont prêtes pour le suivi
- [ ] `etape-1-webservice-sanda` est poussée
