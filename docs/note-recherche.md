# Note de recherche — Patte & Compagnie

> Une réponse courte (3 à 5 lignes) par piste, au moins une source fiable, et ce que nous avons appliqué dans le projet.
> Pistes « sécurité » : **A (ETU 3957)** · pistes « données et écrans » et « design » : **B (ETU 4364)**.
> Sources consultées en décembre 2026 : documentation officielle (PHP, SQLite, FlightPHP, MDN), W3C (WCAG) et OWASP.

---

## 1. Sécurité (A — ETU 3957)

### Comment stocker un mot de passe ?
On ne stocke jamais le mot de passe, seulement un **hachage lent et salé**. `password_hash()` (bcrypt par défaut) ajoute un sel aléatoire et un coût réglable ; `password_verify()` compare sans révéler le hachage. Bcrypt ne prend en compte que les **72 premiers octets** : nous limitons donc les mots de passe à 72 caractères (et 8 au minimum).
- Projet : `password_hash()` à l'inscription et dans le profil, `password_verify()` à la connexion ; seuls des hachages sont dans `seed.sql`.
- Sources : [PHP — password_hash](https://www.php.net/manual/fr/function.password-hash.php) · [OWASP Password Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html)

### Session ou jeton (JWT) ?
La **session** garde l'état côté serveur et ne donne au navigateur qu'un identifiant dans un cookie ; on peut la détruire à tout moment (déconnexion, changement de rôle). Un **JWT** est signé et porte lui-même les informations : utile entre plusieurs serveurs ou pour une API, mais difficile à révoquer avant son expiration. Pour une application web rendue par un seul serveur PHP, la session est plus simple et suffisante.
- Projet : session PHP, cookie `HttpOnly` + `SameSite=Lax`, identifiant régénéré à la connexion, session détruite à la déconnexion, rôle relu en base à chaque requête.
- Sources : [OWASP Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) · [PHP — session_regenerate_id](https://www.php.net/manual/fr/function.session-regenerate-id.php)

### Authentification ou autorisation ? Où vérifier les droits ?
**Authentification** = savoir *qui* est connecté ; **autorisation** = savoir *ce qu'il a le droit de faire*. Les droits se vérifient **côté serveur, sur chaque route (GET et POST)** : masquer un bouton ne protège rien, une requête peut être envoyée directement. Le rôle ne doit jamais venir d'un champ du formulaire.
- Projet : matrice unique `DROITS` + `exigerDroit()` au début de chaque action (`app/utils/helpers.php`) ; testé par des POST directs (403).
- Sources : [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) · [OWASP Top 10 — A01 Broken Access Control](https://owasp.org/Top10/A01_2021-Broken_Access_Control/)

### Suppression logique ou définitive ? Que devient une donnée liée ?
La suppression **logique** (colonne `deleted_at`) cache la ligne sans l'effacer : l'historique reste juste et la restauration est possible. La suppression **définitive** est irréversible ; avec une clé étrangère, la base peut soit **bloquer** l'effacement, soit le **propager** (`ON DELETE CASCADE`). SQLite n'applique les clés étrangères que si `PRAGMA foreign_keys = ON` est exécuté à chaque connexion.
- Projet : logique pour clients et articles ; définitive réservée à l'admin et **bloquée** si l'élément figure dans une vente ; `CASCADE` seulement de la vente vers ses lignes.
- Sources : [SQLite — Foreign Key Support](https://www.sqlite.org/foreignkeys.html)

### Injection SQL et falsification de formulaire (CSRF)
Toute valeur venue du navigateur passe par une **requête préparée** (`?`) ; un nom de colonne (tri) ne peut pas être préparé, il est donc choisi dans une **liste blanche**. Un **jeton CSRF** propre à la session est exigé sur chaque POST.
- Sources : [PHP — PDO::prepare](https://www.php.net/manual/fr/pdo.prepare.php) · [OWASP SQL Injection Prevention](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html) · [OWASP CSRF Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)

---

## 2. Données et écrans (B — ETU 4364)

### Que désigne une route ? Adresse inexistante ?
Une route associe une **méthode HTTP + un chemin** (`GET /clients/@id`) à une fonction du contrôleur. Une adresse qui ne correspond à aucune route, ou un identifiant absent de la base, doit renvoyer une **404** avec une page lisible, sans détail technique.
- Projet : routes dans `app/config/routes.php`, route `*` finale → 404 en français ; `/clients/99999` → 404.
- Sources : [FlightPHP — Routing](https://docs.flightphp.com/learn/routing) · [MDN — 404 Not Found](https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404)

### Pagination côté client ou côté serveur ?
Côté client, toutes les lignes sont envoyées puis découpées par le navigateur : lent dès que la table grossit. Côté serveur, la base ne renvoie que la page demandée (`LIMIT` / `OFFSET`) plus un `COUNT(*)` pour le nombre de pages.
- Projet : 10 lignes par page partout ; test avec 10 020 ventes : 7 à 25 ms par page.
- Sources : [SQLite — SELECT (LIMIT/OFFSET)](https://www.sqlite.org/lang_select.html#limitoffset)

### Trier et filtrer sans tout charger
Le tri (`ORDER BY`) et les filtres (`WHERE`) sont faits **par la base**, avant `LIMIT` : le tri porte donc sur toutes les lignes, pas seulement sur la page affichée. Les paramètres restent dans l'adresse (`?statut=payee&tri=total`) pour survivre au changement de page, au retour arrière et au partage du lien. Un index sur la colonne filtrée (`orders.created_at`) accélère la recherche.
- Sources : [SQLite — CREATE INDEX](https://www.sqlite.org/lang_createindex.html) · [MDN — URLSearchParams](https://developer.mozilla.org/fr/docs/Web/API/URLSearchParams)

### Le problème N+1
Afficher N ventes puis faire **une requête par vente** pour lire ses lignes = N+1 requêtes. On le résout avec **une jointure** (ou une requête `IN (...)`) qui ramène tout en une fois.
- Projet : `OrderModel::trouver()` et la fiche client lisent ventes + lignes + articles en une seule requête jointe.
- Source : [SQLite — Query Planner](https://www.sqlite.org/queryplanner.html)

### Où valider ? Comment éviter le double envoi ?
La validation **côté client** (HTML : `required`, `maxlength`) n'est qu'un confort : elle se contourne. La validation **côté serveur** fait foi et doit être au moins aussi stricte. Contre le double envoi : bouton désactivé après le clic, **jeton à usage unique** dans le formulaire, et redirection après un POST réussi (Post/Redirect/Get).
- Projet : erreurs sous les champs (422), jeton `jeton_envoi`, PRG.
- Sources : [MDN — Validation des formulaires](https://developer.mozilla.org/fr/docs/Learn/Forms/Form_validation) · [OWASP Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html)

### Quels indicateurs, quel graphique ?
Pour une animalerie : chiffre d'affaires du jour et de la période, nombre de ventes, ventes en attente d'encaissement, article le plus vendu, stock bas. Pour **comparer une quantité entre des jours**, un **graphique en barres** avec un axe qui part de 0 (une courbe sert plutôt à une tendance continue, un camembert seulement à des parts d'un tout). Chaque chiffre doit avoir les **mêmes règles que la liste** qui permet de le vérifier.
- Source : [Datavizcatalogue — Bar Chart](https://datavizcatalogue.com/methods/bar_chart.html)

### Quelles modifications demandent une vérification supplémentaire ?
Celles qui sont sensibles ou irréversibles : changement d'e-mail (identifiant de connexion) et de mot de passe → **mot de passe actuel exigé** ; suppression → **page de confirmation** ; suppression définitive → administrateur seul.
- Source : [OWASP Authentication Cheat Sheet — re-authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)

### Quels états prévoir pour chaque écran ?
Chargement, **liste vide** (avec une consigne), aucun résultat pour un filtre, erreur (message sans trace technique), succès (message flash après l'action).
- Source : [GOV.UK Design System — Error message](https://design-system.service.gov.uk/components/error-message/)

---

## 3. Design (B — ETU 4364)

### Persona et parcours
Persona principal : une **vendeuse** au comptoir, sur ordinateur ou téléphone, qui doit enregistrer une vente vite pendant que le client attend. Parcours clé : *chercher le client → nouvelle vente → choisir les articles → valider → voir la vente et le stock mis à jour*.
- Source : [NN/g — Personas](https://www.nngroup.com/articles/persona/)

### Organiser le menu
Le menu suit les tâches de chaque rôle (Ventes, Clients, Articles, Tableau de bord…) et n'affiche que ce que le rôle peut ouvrir (même matrice que les droits). Un tri par cartes aide à nommer et regrouper les entrées.
- Source : [NN/g — Card Sorting](https://www.nngroup.com/articles/card-sorting-definition/)

### Charte, grille et design system
Une couleur principale, une couleur d'accent, une police, des espacements fixes (variables CSS) et peu de composants réutilisés (3 niveaux de boutons) rendent les écrans cohérents. Détail : `docs/charte.md`.
- Source : [MDN — Propriétés personnalisées CSS](https://developer.mozilla.org/fr/docs/Web/CSS/Using_CSS_custom_properties)

### Contraste minimal et zone tactile (valeurs sourcées)
- **Contraste** : au moins **4,5:1** pour le texte normal et **3:1** pour le gros texte (WCAG 2.1, critère 1.4.3, niveau AA). Mesuré dans le projet : minimum **4,59:1**.
- **Zone tactile** : au moins **24 × 24 px** (WCAG 2.2, critère 2.5.8, AA) ; **44 × 44 px** recommandé (critère 2.5.5, AAA).
- Une information ne doit **pas reposer sur la couleur seule** (critère 1.4.1) : nos messages ont toujours un texte et une icône (✔ ⚠ ℹ).
- Sources : [WCAG 2.1 — 1.4.3 Contrast (Minimum)](https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html) · [WCAG 2.2 — 2.5.8 Target Size (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html) · [WCAG 2.1 — 1.4.1 Use of Color](https://www.w3.org/WAI/WCAG21/Understanding/use-of-color.html)

### Outils de maquette
Captures réelles de l'application (ordinateur et téléphone 390 px) dans `docs/maquettes/`, faites avec Chromium ; le contraste a été calculé avec la formule de luminance relative de la WCAG.
- Source : [WCAG 2.1 — relative luminance](https://www.w3.org/TR/WCAG21/#dfn-relative-luminance)

---

## Points laissés ouverts

- Pas de test d'accessibilité avec un vrai lecteur d'écran (seulement `aria-*`, libellés et contraste vérifiés).
- La limite de tentatives de connexion est comptée **par session** : un attaquant qui efface ses cookies repart à zéro. Une limite par compte ou par adresse IP serait plus solide.
- Le test du parcours « prendre une commande » par une personne extérieure au binôme reste à faire.
