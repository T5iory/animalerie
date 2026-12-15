# TODO webservices : Membre A (Tsiory), ressource **Ventes**

Prérequis : le socle de `docs/todo-webservice-commun.md` est poussé. Ensuite, rien ici ne dépend de B.
Branche : `devTsiory`. Un commit par partie. Noter au fur et à mesure les temps, les `curl` et l'usage de l'IA.

## Partie 1 : isoler le modèle
- [ ] Sortir les deux requêtes SQL de `SaleController::afficherFormulaire()` vers `OrderModel` (`clientsPourVente()`, `articlesVendables()`)
- [ ] Vérifier : `/ventes` et `/ventes/nouvelle` s'affichent comme avant
- [ ] Commit : `SQL vente dans le modele`

## Partie 2 : lecture v1
- [ ] `api/v1/VenteControllerV1.php` (namespace `app\api\v1`) : `lister()` et `lire()`
- [ ] Routes `GET /ventes` et `GET /ventes/@id:[0-9]+` dans le groupe `/api/v1` de `routes_ventes.php`
- [ ] La v1 n'a pas de pagination : renvoyer **toutes** les ventes, dans un tableau nu (`lister()` du modèle pagine et renvoie aussi des totaux)
- [ ] Vérifier : 200, `Content-Type: application/json`, JSON valide
- [ ] Commit : `Lecture ventes v1`

## Partie 3 : ressource introuvable
- [ ] `GET /api/v1/ventes/99999` → 404 JSON
- [ ] Commit : `Erreur 404 ventes`

## Partie 4 : écriture v1

| Verbe | Corps | Succès | Échecs |
|---|---|---|---|
| POST `/ventes` | `customer_id`, `statut`, `lignes: [{product_id, quantite}]` | 201 + `Location` | 400 |
| PUT `/ventes/@id` | `statut` seulement | 200 | 400, 404 |
| DELETE `/ventes/@id` | aucun | 204 | 404 |

- [ ] POST : réutiliser `OrderModel::creer()` avec `userId = null` ; additionner les quantités si un article est répété
- [ ] PUT : réutiliser `changerStatut()`. Les prix et lignes d'une vente sont figés, donc seul le statut change (à écrire dans `API.md`)
- [ ] DELETE : créer `OrderModel::supprimer()`, suppression logique (`deleted_at`). Remettre le stock, sauf si la vente est déjà annulée, dans la même transaction
- [ ] `VenteException` (stock insuffisant, transition interdite) → 400 avec son message
- [ ] Corps JSON illisible → 400
- [ ] Vérifier après chaque appel que la page `/ventes` et le stock ont changé
- [ ] Commit : `Ecriture ventes v1`

## Partie 5 : validation partagée
- [ ] `OrderModel::valider()` : y déplacer les règles de `SaleController::store()` (client existant, statut autorisé, au moins une ligne, quantité entière > 0)
- [ ] L'appeler dans l'API **et** dans le formulaire web (qui garde son code 422)
- [ ] Types inattendus (`"lignes": "abc"`, `"customer_id": []`) → 400, pas 500
- [ ] Format v1 : `{ "erreur": "champ : message" }`
- [ ] Commit : `Validation ventes`

## Partie 6 : exercice (ma moitié)
- [ ] Classer les changements **1, 2 et 3** dans le suivi, avec une phrase chacun
- [ ] Relire les réponses de B (4, 5 et 6)

## Partie 7 : version 2
**Avant de toucher au modèle :**
- [ ] `tests/v1_ventes.sh` : 6 appels au moins (liste, une vente, 404, création, validation 400, suppression), corps et codes enregistrés comme référence
- [ ] Masquer `created_at` dans la réponse de création, car il change à chaque lancement

**Ensuite :**
- [ ] `VentePresenterV1` : renvoie la vente telle quelle, branché dans le contrôleur v1
- [ ] `VentePresenterV2` et `VenteControllerV2` : les six changements

| # | v1 | v2 |
|---|---|---|
| 1 | `[ … ]` | `{ "data": …, "meta": … }` |
| 2 | `created_at` | `date_vente` |
| 3 | `total: 15000` | `{ "valeur": 15000, "devise": "MGA" }`, idem pour `prix_unitaire` des lignes |
| 4 | tout | `?page=1&limite=10`, `meta` : `page`, `limite`, `total` |
| 5 | aucun filtre | `?statut=payee` (`en_cours`, `payee`, `annulee`) |
| 6 | message simple | `code`, `message`, `champs` |

- [ ] Routes v2 : GET liste, GET un, POST, PUT, DELETE
- [ ] `limite` bornée entre 1 et 100 (`limite=0` provoque une division par zéro dans `lister()`)
- [ ] `?statut=inconnu` → 400 (le modèle ignore le filtre et renverrait tout)
- [ ] `tests/v2_ventes.sh`
- [ ] `diff` de la v1 avec la référence : aucune différence
- [ ] Questions du suivi : partie 2 (table vide) et partie 7 (SQL non dupliqué)
- [ ] Commit : `Ventes v2`

## Partie 8 : dépréciation
- [ ] `[new DeprecationMiddleware()]` en 3e argument de mon groupe `/api/v1`
- [ ] En-têtes présents sur `/api/v1/ventes`, absents sur `/api/v2/ventes` ; corps v1 inchangé
- [ ] Commit : `Depreciation ventes v1`

## Partie 9 : documentation
- [ ] Section **Ventes** de `docs/API.md` : routes v1 et v2, codes de retour, un `curl` et sa réponse par route
- [ ] Commit : `Doc API ventes`

## Partie 10 : facultatif
- [ ] Route `GET /api` : versions disponibles et leur état

## Fini quand
- [ ] Mes deux scripts de test passent
- [ ] Aucun SQL dans `SaleController`, mes contrôleurs d'API et mes routes
- [ ] Mes preuves `curl` sont prêtes pour le suivi
- [ ] `devTsiory` est poussée
