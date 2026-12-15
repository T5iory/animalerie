# API REST — Patte & Compagnie

## Présentation

Adresse de base : `http://localhost:8000/api/v1` ou `http://localhost:8000/api/v2`. Réponses en JSON.

**Limite connue** : l'API ne demande pas d'authentification (non prévue par le TP). Toute personne qui y accède peut donc créer, modifier et supprimer. À ne pas mettre en ligne en l'état.

## Ventes

### Routes

| Verbe | Adresse (v1 et v2) | Description | Codes |
|---|---|---|---|
| GET | `/ventes` | Liste, la plus récente d'abord. v1 : toutes. v2 : paginée et filtrable | 200 (v2 : 400 si filtre invalide) |
| GET | `/ventes/{id}` | Une vente avec ses lignes | 200, 404 |
| POST | `/ventes` | Créer ; le stock des articles baisse | 201 + `Location`, 400 |
| PUT | `/ventes/{id}` | Changer **le statut seulement** : lignes et prix sont figés | 200, 400, 404 |
| DELETE | `/ventes/{id}` | Supprimer ; le stock est remis (sauf vente déjà annulée) | 204 sans corps, 404 |

Un autre verbe sur ces adresses donne 405.

### Champs à envoyer

| Verbe | Champ | Règle |
|---|---|---|
| POST | `customer_id` | client existant |
| POST | `statut` | `en_cours` ou `payee` |
| POST | `lignes` | au moins une : `[{"product_id": 1, "quantite": 2}]`, quantité de 1 à 9999 |
| PUT | `statut` | `en_cours` → `payee` ou `annulee` ; `payee` → `annulee` ; tout autre changement donne 400 |

Le total et les prix sont calculés par le serveur. Un stock insuffisant donne 400 et rien n'est enregistré. `vendeur` vaut `null` pour une vente créée par l'API.

### Paramètres de la liste (v2)

`page` (1 par défaut), `limite` (10 par défaut, de 1 à 100), `statut` (`en_cours`, `payee` ou `annulee`).

### Exemples

```bash
curl -i http://localhost:8000/api/v1/ventes
# 200
# [{"id":20,"statut":"annulee","total":37000,"created_at":"2026-12-15 12:44:32","customer_id":10,"client":"Nomena Rasolofo","vendeur":"Visiteur Test"}, ...]

curl -i http://localhost:8000/api/v1/ventes/99999
# 404
# {"erreur":"Vente introuvable"}

curl -i -X POST http://localhost:8000/api/v1/ventes \
  -H "Content-Type: application/json" \
  -d '{"customer_id":1,"statut":"en_cours","lignes":[{"product_id":1,"quantite":3}]}'
# 201, Location: /api/v1/ventes/21 ; la vente avec ses lignes

curl -i -X PUT http://localhost:8000/api/v1/ventes/21 \
  -H "Content-Type: application/json" -d '{"statut":"payee"}'
# 200, la vente avec "statut":"payee"

curl -i -X DELETE http://localhost:8000/api/v1/ventes/21
# 204, sans corps

curl -i "http://localhost:8000/api/v2/ventes?page=1&limite=1&statut=payee"
# 200
# {"data":[{"id":19,"customer_id":9,"client":"Voahangy Randriamihaja","total":{"valeur":49000,"devise":"MGA"},"statut":"payee","vendeur":"Mialy Rabe","date_vente":"2026-12-15 12:44:32"}],"meta":{"page":1,"limite":1,"total":...}}
```

En v2, GET (une vente), POST, PUT et DELETE s'appellent de la même façon sous `/api/v2/ventes` ; la vente est renvoyée dans `{"data": {...}}`. Les codes d'erreur v2 sont ceux décrits pour les articles.

### Ce qui change pour les ventes entre v1 et v2

| Changement | v1 | v2 |
|---|---|---|
| Enveloppe | `[...]` ou `{...}` | `{"data": ..., "meta": ...}` (`meta` sur la liste seulement) |
| Date | `created_at` | `date_vente` |
| `total` et `prix_unitaire` | `15000` | `{"valeur": 15000, "devise": "MGA"}` |
| Pagination | aucune | `page`, `limite` |
| Filtre | aucun | `statut` |
| Erreur | `{"erreur": "..."}` | `{"erreur": {"code", "message", "champs"}}` |

## Articles

### Routes

| Verbe | Adresse (v1 et v2) | Description | Codes |
|---|---|---|---|
| GET | `/articles` | Liste. v1 : tous les articles. v2 : paginée et filtrable | 200 (v2 : 400 si filtre invalide) |
| GET | `/articles/{id}` | Un article | 200, 404 |
| POST | `/articles` | Créer. L'en-tête `Location` donne l'adresse du nouvel article | 201, 400 |
| PUT | `/articles/{id}` | Remplacer : envoyer **tous** les champs | 200, 400, 404 |
| DELETE | `/articles/{id}` | Supprimer (l'article part dans la corbeille du site) | 204 sans corps, 404 |

Un autre verbe sur ces adresses donne 405.

### Champs à envoyer (POST et PUT)

| Champ | Règle |
|---|---|
| `nom` | obligatoire, 150 caractères maximum |
| `description` | facultatif, 1000 caractères maximum |
| `prix` | entier positif ou nul, en ariary. v1 : `15000`. v2 : `{"valeur": 15000, "devise": "MGA"}` |
| `stock` | entier positif ou nul |
| `seuil_alerte` | entier positif ou nul : le stock est « bas » à partir de ce nombre |
| `category_id` | 1 Nourriture, 2 Accessoires, 3 Soins, 4 Animaux (données de démonstration) |
| `disponible` | `1` en vente, `0` retiré. **Absent = 0** |

`id`, `image`, `categorie` et la date sont en lecture seule : ils sont ignorés s'ils sont envoyés.

### Paramètres de la liste (v2)

| Paramètre | Défaut | Règle |
|---|---|---|
| `page` | 1 | au-delà de la dernière page, `data` est vide |
| `limite` | 10 | de 1 à 100 ; une valeur hors bornes est ramenée à la borne |
| `disponible` | aucun filtre | `0` ou `1`, sinon 400 |

`meta.total` compte les articles de toute la sélection, pas seulement de la page.

### Exemples v1

Toutes les réponses des routes v1 portent aussi les en-têtes de dépréciation (voir « Calendrier »).

```bash
curl -i http://localhost:8000/api/v1/articles
# 200
# [{"id":13,"nom":"Antiparasitaire chat","description":"Traitement antiparasitaire","prix":11000,"stock":7,"seuil_alerte":5,"disponible":1,"category_id":3,"image":"antiparasitaire-chat.jpg","created_at":"2026-12-15 12:44:32","deleted_at":null,"categorie":"Soins"}, ...]

curl -i http://localhost:8000/api/v1/articles/99999
# 404
# {"erreur":"Article introuvable"}

curl -i -X POST http://localhost:8000/api/v1/articles \
  -H "Content-Type: application/json" \
  -d '{"nom":"Harnais","description":"Réglable","prix":15000,"stock":4,"seuil_alerte":2,"category_id":2,"disponible":1}'
# 201, Location: /api/v1/articles/23
# {"id":23,"nom":"Harnais","description":"Réglable","prix":15000,"stock":4,"seuil_alerte":2,"disponible":1,"category_id":2,"image":null,"created_at":"2026-12-15 12:44:32","deleted_at":null,"categorie":"Accessoires"}

curl -i -X PUT http://localhost:8000/api/v1/articles/23 \
  -H "Content-Type: application/json" \
  -d '{"nom":"Harnais","description":"Réglable","prix":18000,"stock":4,"seuil_alerte":2,"category_id":2,"disponible":1}'
# 200, l'article avec "prix":18000

curl -i -X DELETE http://localhost:8000/api/v1/articles/23
# 204, sans corps
```

`GET /api/v1/articles/{id}` renvoie un seul objet, avec les mêmes champs que la liste.

### Exemples v2

```bash
curl -i "http://localhost:8000/api/v2/articles?page=1&limite=1&disponible=1"
# 200
# {"data":[{"id":13,"nom":"Antiparasitaire chat","description":"Traitement antiparasitaire","prix":{"valeur":11000,"devise":"MGA"},"stock":7,"seuil_alerte":5,"disponible":1,"category_id":3,"categorie":"Soins","image":"antiparasitaire-chat.jpg","date_creation":"2026-12-15 12:44:32"}],"meta":{"page":1,"limite":1,"total":21}}

curl -i http://localhost:8000/api/v2/articles/1
# 200
# {"data":{"id":1,"nom":"Croquettes chien 3kg","description":"Croquettes pour chien adulte","prix":{"valeur":25000,"devise":"MGA"},"stock":12,"seuil_alerte":5,"disponible":1,"category_id":1,"categorie":"Nourriture","image":"croquettes-chien.jpg","date_creation":"2026-12-15 12:44:32"}}

curl -i -X POST http://localhost:8000/api/v2/articles \
  -H "Content-Type: application/json" \
  -d '{"nom":"Harnais","description":"Réglable","prix":{"valeur":15000,"devise":"MGA"},"stock":4,"seuil_alerte":2,"category_id":2,"disponible":1}'
# 201, Location: /api/v2/articles/24
# {"data":{"id":24,"nom":"Harnais", ...}}

curl -i -X PUT http://localhost:8000/api/v2/articles/24 \
  -H "Content-Type: application/json" \
  -d '{"nom":"Harnais","description":"Réglable","prix":{"valeur":18000,"devise":"MGA"},"stock":4,"seuil_alerte":2,"category_id":2,"disponible":1}'
# 200
# {"data":{"id":24, ... "prix":{"valeur":18000,"devise":"MGA"}, ...}}

curl -i -X DELETE http://localhost:8000/api/v2/articles/24
# 204, sans corps
```

### Erreurs v2

```json
{"erreur":{"code":"VALIDATION","message":"Données invalides","champs":{"nom":"Le nom de l'article est obligatoire."}}}
```

| `code` | Statut | Cas |
|---|---|---|
| `VALIDATION` | 400 | champ ou filtre invalide, détaillé dans `champs` |
| `JSON_INVALIDE` | 400 | corps illisible |
| `INTROUVABLE` | 404 | article ou route inexistant |
| `VERBE_NON_AUTORISE` | 405 | verbe non prévu |

### Ce qui change pour les articles entre v1 et v2

| Changement | v1 | v2 |
|---|---|---|
| Enveloppe | `[...]` ou `{...}` | `{"data": ..., "meta": ...}` (`meta` sur la liste seulement) |
| Date | `created_at` | `date_creation` |
| Prix, en lecture et en écriture | `15000` | `{"valeur": 15000, "devise": "MGA"}` |
| Pagination | aucune | `page`, `limite` |
| Filtre | aucun | `disponible` |
| Erreur | `{"erreur": "..."}` | `{"erreur": {"code", "message", "champs"}}` |

De plus, `deleted_at` (toujours `null`) n'est pas repris en v2.

## Différences entre v1 et v2

## Calendrier

## Migration de v1 vers v2
