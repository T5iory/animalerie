# Suivi — TP Webservices REST avec versions

**Binôme** : ………………………………………………
**Classe / promotion** : ………………………………………………
**Dépôt Git** : ………………………………………………

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | À faire | | |
| 1 | Isoler le modèle | À faire | | |
| 2 | Première route API v1 | À faire | | |
| 3 | Codes HTTP et erreurs JSON | À faire | | |
| 4 | POST, PUT, DELETE | À faire | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
(commande + réponse)
```

**Articles (B)**

```
$ curl -i http://localhost:8000/api/v1/articles
HTTP/1.1 200 OK
Content-Type: application/json
[{"id":13,"nom":"Antiparasitaire chat","description":"Traitement antiparasitaire","prix":11000,"stock":7, ...
```

### Partie 3 — 404 JSON

```
(commande + réponse)
```

**Articles (B)**

```
$ curl -i http://localhost:8000/api/v1/articles/99999
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Article introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

**Articles (B)**

```
$ curl -i -X POST http://localhost:8000/api/v1/articles -H "Content-Type: application/json" \
  -d '{"nom":"Harnais","description":"Réglable","prix":15000,"stock":4,"seuil_alerte":2,"category_id":2,"disponible":1}'
HTTP/1.1 201 Created
Location: /api/v1/articles/23

$ curl -i -X PUT http://localhost:8000/api/v1/articles/23 ...  (prix 18000)
HTTP/1.1 200 OK

$ curl -i -X DELETE http://localhost:8000/api/v1/articles/23
HTTP/1.1 204 No Content
```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

**Articles (B)**

```
$ curl -i -X POST http://localhost:8000/api/v1/articles -H "Content-Type: application/json" \
  -d '{"nom":"","prix":-5,"stock":4,"seuil_alerte":2,"category_id":2}'
HTTP/1.1 400 Bad Request
{"erreur":"nom : Le nom de l'article est obligatoire."}
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

**Articles (B)**

```
$ curl -i "http://localhost:8000/api/v2/articles?page=1&limite=2&disponible=1"
HTTP/1.1 200 OK
Content-Type: application/json
{"data":[{"id":13,"nom":"Antiparasitaire chat", ... "prix":{"valeur":11000,"devise":"MGA"}, ... }, ...],"meta":{"page":1,"limite":2,"total":21}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

**Articles (B)**

```
$ curl -i http://localhost:8000/api/v1/articles
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/articles>; rel="successor-version"
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Un client qui n'envoie pas ce paramètre reçoit exactement la même réponse qu'avant. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Le client parcourt un tableau à la racine ; il reçoit un objet et ne trouve plus la liste. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Le client qui affichait « aucun résultat » sur un 200 traite maintenant la réponse comme une erreur. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

…

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans un seul fichier, le modèle : pour les articles, `ProductModel::valider()`. Le formulaire web, la v1 et la v2 appellent cette méthode, donc la règle s'applique partout. Seule exception : une règle propre au format d'une version, comme le prix en objet de la v2, qui reste dans le contrôleur de cette version.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre (changement 5) : c'est un paramètre facultatif, sans effet pour ceux qui ne l'envoient pas. La pagination aurait aussi pu l'être, mais seulement sans limite par défaut et sans `meta`. On ne l'a pas fait parce que la v1 va être retirée : on la garde figée pour garantir qu'elle ne change pas, et les nouveautés donnent une raison de passer à la v2.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | Articles : oui | |
| Un élément | Articles : oui | |
| Élément inexistant (404) | Articles : oui | |
| Création | Articles : oui (date masquée) | |
| Validation (400) | Articles : oui | |
| Suppression | Articles : oui | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| Socle, 1 à 5 et 7 à 9 (articles) | Claude Code | Réaliser la partie Articles du TP : modèle, v1, v2, dépréciation, tests et documentation | ……… | Tests `tests/v1_articles.sh` et `tests/v2_articles.sh`, `curl` ; relecture : ……… |
| 6 et questions de la partie 7 (moitié B) | Claude Code | Proposer les réponses | ……… | Relecture : ……… |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


