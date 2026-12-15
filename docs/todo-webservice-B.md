# TODO webservices : Membre B (Sanda), ressource **Articles**

Prérequis : le socle de `docs/todo-webservice-commun.md` est poussé. Ensuite, rien ici ne dépend de A.
Branche : `api-articles`. Un commit par partie. Noter au fur et à mesure les temps, les `curl` et l'usage de l'IA.

## Partie 1 : isoler le modèle
- [ ] Sortir la requête SQL de `CartController::contenu()` vers `ProductModel::trouverVendables(array $ids)`
- [ ] Vérifier : `/articles` et `/panier` s'affichent comme avant, panier vide compris
- [ ] Commit : `Requête du panier déplacée dans le modèle`

## Partie 2 : lecture v1
- [ ] `api/v1/ArticleControllerV1.php` (namespace `app\api\v1`) : `lister()` et `lire()`
- [ ] Routes `GET /articles` et `GET /articles/@id:[0-9]+` dans le groupe `/api/v1` de `routes_articles.php`
- [ ] La v1 n'a pas de pagination : renvoyer **tous** les articles, dans un tableau nu (`lister()` du modèle pagine et renvoie aussi des totaux)
- [ ] Vérifier : 200, `Content-Type: application/json`, JSON valide
- [ ] Commit : `API v1 : lecture des articles`

## Partie 3 : ressource introuvable
- [ ] `GET /api/v1/articles/99999` → 404 JSON
- [ ] Commit : `API v1 : article introuvable en JSON`

## Partie 4 : écriture v1

| Verbe | Corps | Succès | Échecs |
|---|---|---|---|
| POST `/articles` | `nom`, `description`, `prix`, `stock`, `seuil_alerte`, `category_id`, `disponible` | 201 + `Location` | 400 |
| PUT `/articles/@id` | les mêmes champs, tous envoyés | 200 | 400, 404 |
| DELETE `/articles/@id` | aucun | 204 | 404 |

- [ ] Réutiliser `creer()`, `modifier()` et `supprimer()` (suppression logique)
- [ ] Vérifier l'existence avec `trouver()` avant PUT et DELETE : `modifier()` et `supprimer()` renvoient `true` même si l'article n'existe pas
- [ ] `disponible` absent vaut 0 (retiré de la vente) : l'écrire dans `API.md`
- [ ] Corps JSON illisible → 400
- [ ] Vérifier après chaque appel que la page `/articles` a changé
- [ ] Commit : `API v1 : création, modification et suppression des articles`

## Partie 5 : validation partagée
- [ ] Réutiliser `ProductModel::valider()`, déjà appelée par le formulaire web (qui garde son code 422). Elle renvoie `[donnees, erreurs]` et attend les id de `CategoryModel::ids()`
- [ ] Types inattendus (`"nom": []`, `"prix": {}`) → 400, pas 500 : ajouter le contrôle dans `valider()`
- [ ] Format v1 : `{ "erreur": "champ : message" }`
- [ ] Commit : `Validation des articles partagée entre le site et l'API`

## Partie 6 : exercice (ma moitié)
- [ ] Classer les changements **4, 5 et 6** dans le suivi, avec une phrase chacun
- [ ] Relire les réponses de A (1, 2 et 3)

## Partie 7 : version 2
**Avant de toucher au modèle :**
- [ ] `tests/v1_articles.sh` : 6 appels au moins (liste, un article, 404, création, validation 400, suppression), corps et codes enregistrés comme référence
- [ ] Masquer `created_at` dans la réponse de création, car il change à chaque lancement

**Ensuite :**
- [ ] `ArticlePresenterV1` : renvoie l'article tel quel, branché dans le contrôleur v1
- [ ] `ArticlePresenterV2` et `ArticleControllerV2` : les six changements

| # | v1 | v2 |
|---|---|---|
| 1 | `[ … ]` | `{ "data": …, "meta": … }` |
| 2 | `created_at` | `date_creation` |
| 3 | `prix: 15000` | `{ "valeur": 15000, "devise": "MGA" }` |
| 4 | tout | `?page=1&limite=10`, `meta` : `page`, `limite`, `total` |
| 5 | aucun filtre | `?disponible=1` ou `0` (un article n'a pas de statut) |
| 6 | message simple | `code`, `message`, `champs` |

- [ ] Routes v2 : GET liste, GET un, POST, PUT, DELETE
- [ ] Filtre : `en_vente` couvre déjà `disponible=1` ; ajouter le cas `0` dans `construireFiltres()` sans changer les appels existants
- [ ] `limite` bornée entre 1 et 100 (`limite=0` provoque une division par zéro dans `lister()`)
- [ ] `?disponible=abc` → 400
- [ ] `tests/v2_articles.sh`
- [ ] `diff` de la v1 avec la référence : aucune différence
- [ ] Questions du suivi, partie 7 : nouvelle règle de validation, et changement possible en v1 sans la casser
- [ ] Commit : `API v2 : articles`

## Partie 8 : dépréciation
- [ ] `[new DeprecationMiddleware()]` en 3e argument de mon groupe `/api/v1`
- [ ] En-têtes présents sur `/api/v1/articles`, absents sur `/api/v2/articles` ; corps v1 inchangé
- [ ] Commit : `Dépréciation de la v1 des articles`

## Partie 9 : documentation
- [ ] Section **Articles** de `docs/API.md` : routes v1 et v2, codes de retour, un `curl` et sa réponse par route
- [ ] Commit : `Documentation de l'API des articles`

## Partie 10 : facultatif
- [ ] `docs/openapi.yaml` minimal pour les articles

## Fini quand
- [ ] Mes deux scripts de test passent
- [ ] Aucun SQL dans `CartController`, `ProductController`, mes contrôleurs d'API et mes routes
- [ ] Mes preuves `curl` sont prêtes pour le suivi
- [ ] `api-articles` est poussée
