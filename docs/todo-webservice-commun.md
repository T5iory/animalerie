# TODO webservices : socle commun et assemblage

Énoncé : `TP-Webservice-Versions.md` · Suivi à rendre : `Suivi-TP-Webservice.md`

## Répartition

Chaque membre construit une ressource **de bout en bout, en v1 puis en v2**.

| | Membre A (Tsiory) | Membre B (Sanda) |
|---|---|---|
| Ressource | **Ventes** (`orders`) | **Articles** (`products`) |
| Routes | `/api/v1/ventes`, `/api/v2/ventes` | `/api/v1/articles`, `/api/v2/articles` |
| Modèle | `OrderModel.php` | `ProductModel.php` |
| Contrôleur web à nettoyer | `SaleController.php` | `CartController.php`, `ProductController.php` |
| Fichiers API | `api/routes_ventes.php`, `api/v1/Vente*V1.php`, `api/v2/Vente*V2.php` | `api/routes_articles.php`, `api/v1/Article*V1.php`, `api/v2/Article*V2.php` |
| Tests | `tests/v1_ventes.sh`, `tests/v2_ventes.sh` | `tests/v1_articles.sh`, `tests/v2_articles.sh` |
| Branche | `devTsiory` | `etape-1-webservice-sanda` |
| Détail | `docs/todo-webservice-A.md` | `docs/todo-webservice-B.md` |

**Règle** : après le socle, personne ne modifie un fichier de l'autre ni un fichier du socle sans prévenir. Ainsi, personne n'attend personne.

---

## 1. Socle : à faire ensemble, avant de se séparer

Un seul poste. Le socle est sur `etape-1-webservice-sanda`.

### Partie 0
- [x] Branche `etape-1-webservice`
- [x] Tag `v0`, déjà sur GitHub
- [x] L'application démarre et `curl -i http://localhost:8000/` répond 200

### Fichiers partagés
- [x] `app/api/Reponse.php` (namespace `app\api`)
  - [x] `ok($data, $code = 200)`
  - [x] `vide()` : 204 sans corps
  - [x] `erreurV1($message, $code)` → `{ "erreur": "..." }`
  - [x] `erreurV2($code, $type, $message, $champs = [])` → `{ "erreur": { "code", "message", "champs" } }`
- [x] `app/api/DeprecationMiddleware.php` : en-têtes `Deprecation`, `Sunset`, `Link`. Le créer maintenant, **sans l'appliquer** : chacun le branche en partie 8
- [x] `app/api/routes_ventes.php` et `app/api/routes_articles.php`, vides (`<?php`)
- [x] `app/api/routes.php` : charge les deux fichiers ci-dessus
- [x] `docs/API.md` : titres seulement (Présentation, Ventes, Articles, Différences v1/v2, Calendrier, Migration)
- [x] `tests/v1.sh` et `tests/v2.sh` : lancent chacun les deux scripts `_ventes` et `_articles`

### Erreurs JSON sous `/api` (partie 3)
- [x] Dans `app/config/routes.php`, charger `app/api/routes.php` **hors** du groupe des pages web
- [x] À la fin de `app/api/routes.php` : `/api/v2/*` puis `/api/*` renvoient 404 en JSON (format v2, puis v1)
- [x] Mauvais verbe : dans chaque groupe, après les routes normales, une route sans verbe renvoie 405 (voir `routes_articles.php`)

### Vérification du socle
- [x] `curl -i http://localhost:8000/api/v1/inconnu` → 404 JSON
- [x] `curl -i http://localhost:8000/api/v9/ventes` → 404 JSON
- [x] `curl -i http://localhost:8000/nimporte` → 404 HTML, comme avant
- [x] Commit : `Socle API`
- [ ] Push de `etape-1-webservice-sanda`, puis A récupère le socle : `git checkout devTsiory` et `git merge origin/etape-1-webservice-sanda`

### Décisions à prendre ensemble
- [ ] **Accès** : l'énoncé ne demande pas d'authentification, donc POST, PUT et DELETE seraient ouverts à tous. Proposition : accepter pour le TP et l'écrire dans `docs/API.md` comme limite connue
- [ ] **Date `Sunset`** : proposition, celle de l'énoncé (30 juin 2027)

---

## 2. Base de test (chacun sur son poste)

Créer une vente baisse le stock des articles. `tests/outils.sh` s'en occupe : `debut` crée une base neuve, `tester` compare une réponse à sa référence, `fin` remet votre base. Modèle à suivre : `tests/v1_articles.sh`.

---

## 3. Assemblage : à faire ensemble, à la fin

- [ ] Fusionner `devTsiory` et `etape-1-webservice-sanda` dans `etape-1-webservice` (sans squash, pour garder un commit par partie)
- [ ] Relancer `tests/v1.sh` et `tests/v2.sh` sur le résultat
- [ ] Vérifier que les pages web `/ventes`, `/articles` et `/panier` marchent toujours
- [ ] Relecture croisée : A suit `API.md` pour utiliser les articles, B pour les ventes, sans regarder le code
- [ ] Compléter `docs/API.md` : différences v1/v2, calendrier, migration (5 lignes maximum)
- [ ] Compléter `Suivi-TP-Webservice.md` : sections 1, 8 et 9, et notes de chacun
- [ ] Tag `v1.0-api` puis `git push origin etape-1-webservice v1.0-api`
