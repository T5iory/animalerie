# TODO binôme — Niveau 3, partie 2 (confort et robustesse)

> Projet : **Patte & Compagnie** · dépôt `T5iory/animalerie`.
> **A** = T5ioryy (ETU **3957**) · **B** = sandajune (ETU **4364**).
> **État au 11/12/2026 :** les tâches de A et de B sont écrites et testées par script (code généré avec l'IA). Aucune relecture croisée n'est faite : la colonne **Relu** reste à cocher par chacun.
> À cocher au fil de l'eau, puis reporter dans `Avancement_binome_niveau3_partie2.md`.
> Ce fichier suit le même principe que `todo-niveau3-partie1.md` : à relire en séance 0, car il n'a pas été comparé avec l'état actuel de `main`. Une tâche déjà faite se coche simplement après vérification.

## Principe de répartition : personne ne travaille seul

- **A** écrit la partie « moteur » : schéma, requêtes, transactions, journal, règles côté serveur. C'est la suite de son périmètre (base de données, sécurité, ventes, requêtes du tableau de bord, administration, README).
- **B** écrit la partie « écrans et contrôle d'accès » : vues, formulaires, JavaScript du navigateur, droits, menu, traductions, seed. C'est la suite de son périmètre (design, protection des routes, profil, filtres, affichage du tableau de bord, données de démo).
- Chaque fonction est coupée en deux moitiés qui ne marchent pas l'une sans l'autre. La colonne **Attend** indique ce qui doit être fini avant de commencer.
- **Relecture croisée obligatoire** avant chaque fusion dans `development` : celui qui relit coche **Relu**.
- **Tests croisés** : chacun teste la moitié écrite par l'autre.
- En démonstration, chacun doit savoir expliquer **toute** la fonction, pas seulement sa moitié.

---

## Séance 0 — Ensemble (A + B), avant de coder

- [ ] **Clore la partie 1** (prérequis du fichier d'avancement) : les 5 cases cochées, les points fragiles notés
- [ ] **Décider ensemble et noter les choix** (ils servent dans les champs « à justifier ») :
  - [ ] Corbeille : restaurer un client restaure-t-il ses ventes ? (proposition : les ventes ne sont jamais supprimées avec le client, donc il n'y a rien à restaurer ; on vérifie juste que le client restauré retrouve son historique)
  - [ ] Corbeille : vidage automatique après un délai ? (proposition : **non**, vidage manuel par l'admin seulement, car une suppression définitive automatique ne laisse aucune chance de corriger une erreur et casserait l'historique des ventes)
  - [ ] Seuil de stock bas : fixe (par exemple 5) ou **propre à chaque article** (proposition : colonne `seuil_alerte`, 5 par défaut)
  - [ ] Commande en retard : par exemple « statut `en_cours` depuis plus de 48 h »
  - [ ] Langues : **français + malgache**, ou français + anglais
  - [ ] Notifications : lesquelles ? (proposition : alerte de stock bas et commandes en retard, envoyées dans `storage/mails.log` et affichées en bandeau, désactivables)
  - [ ] Organisation des traductions : un fichier PHP par langue (`app/lang/fr.php`, `app/lang/mg.php`) qui renvoie un tableau `clé => texte`
- [ ] Créer les branches de travail à partir de `development` : `n3-corbeille`, `n3-alertes`, `n3-preferences`, `n3-reseau`

---

## Socle commun (à faire en premier)

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A1 | A | `database/migration_003_niveau3_p2.sql` + `schema.sql` : table `user_preferences` (user_id unique, langue, notifications, updated_at), colonne `products.seuil_alerte` (CHECK >= 0), table `submission_tokens` (jeton, user_id, route, resultat_id, created_at) pour éviter les doublons, index utiles (statut + date des ventes, stock des articles) | Séance 0 | [x] | [ ] B |
| B1 | B | `seed.sql` : préférences des comptes de démo (un compte en malgache), `seuil_alerte` réaliste, au moins 3 articles sous le seuil, 2 ventes `en_cours` de plus de 48 h, 1 client et 1 article dans la corbeille ; vérifier que `php scripts/init_db.php` recrée tout | A1 | [x] | [ ] A |

---

## Étape 1 — Corbeille et restauration

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A2 | A | Modèles : `restaurer()` et `supprimerDefinitivement()` pour clients, articles (et catégories si concernées) ; suppression définitive **refusée** si l'élément est lié à des ventes ; tout dans une transaction | — | [x] | [ ] B |
| A3 | A | `journaliser()` sur chaque restauration et chaque suppression définitive (type, id, libellé, sans donnée sensible) | A2 | [x] | [ ] B |
| B2 | B | Écran corbeille : éléments dont `deleted_at` est rempli, groupés par type, date de suppression, état « corbeille vide » | A2 | [x] | [ ] A |
| B3 | B | Boutons « Restaurer » (gestionnaire, admin) et « Supprimer définitivement » (admin seul) avec page de confirmation qui dit ce qui sera perdu ; droits contrôlés **côté serveur** sur les POST | A2 | [x] | [ ] A |
| B4 | B | Message clair quand la suppression définitive est refusée (« figure dans N ventes, reste dans la corbeille ») | A2 | [x] | [ ] A |
| AB1 | A + B | Rédiger la règle des données liées et la réponse sur le vidage automatique | B3 | [ ] | — |

---

## Étape 2 — Alertes du tableau de bord

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A4 | A | Requête SQL « stock bas » : articles non supprimés avec `stock <= seuil_alerte`, triés par manque | A1 | [x] | [ ] B |
| A5 | A | Requête SQL « ventes en retard » : statut `en_cours` et `created_at < datetime('now','-48 hours')` ; compteur et liste | A1 | [x] | [ ] B |
| A6 | A | Filtre `?retard=1` dans `OrderModel::lister()` (réutilise A5) pour que le lien de l'alerte ouvre la liste filtrée | A5 | [x] | [ ] B |
| B5 | B | Filtre `?stock=bas` sur la liste des articles (réutilise A4), conservé dans l'adresse | A4 | [x] | [ ] A |
| B6 | B | Carte « Alertes » du tableau de bord : icône + texte + nombre (jamais la couleur seule), lien vers la liste filtrée, état « aucune alerte » | A4, A5, A6, B5 | [x] | [ ] A |
| B7 | B | Champ `seuil_alerte` dans le formulaire d'article (validation : entier >= 0) | A1 | [x] | [ ] A |
| AB2 | A + B | Vérifier ensemble que le nombre affiché par l'alerte = le nombre de lignes de la liste filtrée ; coller la requête SQL dans l'avancement | B6 | [ ] | — |

---

## Étape 3 — Préférences de l'utilisateur

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A7 | A | `PreferenceModel` : lire (valeurs par défaut si aucune ligne), enregistrer (UPSERT), valeurs autorisées en liste blanche (`fr`, `mg` ; notifications 0/1) | A1 | [x] | [ ] B |
| A8 | A | À la connexion : charger les préférences **depuis la base** dans la session (donc retrouvées depuis un autre navigateur) ; après modification, mettre la session à jour | A7 | [x] | [ ] B |
| A9 | A | Notifications : si activées, écrire l'alerte de stock bas / retard dans `storage/mails.log` (une fois par jour au plus) ; si désactivées, rien | A4, A5, A7 | [x] | [ ] B |
| B8 | B | Fonction `t('cle')` + fichiers `app/lang/fr.php` et `app/lang/mg.php` (repli sur le français si une clé manque) | — | [x] | [ ] A |
| B9 | B | Traduire les libellés principaux : menu, titres des écrans, boutons, messages flash courants, tableau de bord | B8 | [x] | [ ] A |
| B10 | B | Section « Préférences » du profil : langue, notifications ; POST protégé (CSRF, utilisateur connecté, **seulement ses propres** préférences) | A7, B8 | [x] | [ ] A |
| AB3 | A + B | Test : changer la langue, se déconnecter, se reconnecter dans un autre navigateur → la langue est conservée ; noter le résultat | A8, B10 | [ ] | — |

---

## Étape 4 — Gestion de la perte de connexion

| ID | Qui | Tâche | Attend | Fait | Relu |
|---|---|---|---|---|---|
| A10 | A | Protection contre les doublons **côté serveur** : chaque formulaire sensible (nouvelle vente, nouveau client) porte un jeton unique ; au premier envoi, le jeton est enregistré avec l'id créé ; un second envoi du même jeton ne crée rien et renvoie vers l'élément déjà créé | A1 | [x] | [ ] B |
| A11 | A | Réponse JSON propre quand la requête vient de JavaScript (succès, erreur de validation, doublon détecté) pour que B puisse l'afficher | A10 | [x] | [ ] B |
| B11 | B | `public/app.js` : détection `online` / `offline` avec un bandeau « Vous êtes hors ligne » (icône + texte) | — | [x] | [ ] A |
| B12 | B | Envoi des formulaires sensibles par `fetch` : en cas d'échec réseau, message clair, **saisie conservée**, bouton « Réessayer » qui renvoie **le même jeton** | A11 | [x] | [ ] A |
| B13 | B | Bouton désactivé pendant l'envoi (« Enregistrement… »), réactivé après échec | B12 | [x] | [ ] A |
| AB4 | A + B | Test dans les outils du navigateur (onglet Réseau → « Hors ligne ») : envoyer une vente, rétablir, réessayer → **une seule** vente créée ; rédiger les 3 lignes sur le doublon | A10, B12 | [ ] | — |

---

## Étape 5 — Contrôle qualité final (tests croisés)

| Contrôle | Fait par | Fait |
|---|---|---|
| Aucun secret dans le dépôt : `git grep` sur `password`, `secret`, `smtp`, `.env` ; `config.php` ignoré | A | [ ] (rien trouvé par script le 11/12 ; à relire par A) |
| Droits sur **chaque** route, nouvelles comprises (corbeille, journal, préférences, alertes) : tester avec les 3 rôles + non connecté, en GET et en POST forgé | B | [x] 184 cas, par script |
| Base recréée de zéro depuis un clone neuf (`init_db.php`), sans erreur | A | [x] par script |
| Parcours principaux sur téléphone (390 px) : corbeille, alertes, préférences, hors ligne | A | [ ] (aucun débordement par script ; à relire à la main) |
| Parcours principaux sur ordinateur : idem | B | [ ] (aucun débordement par script ; à relire à la main) |
| Liste des fonctions non terminées, avec leur état, dans le `README` | A (rédige) + B (relit) | [x] (rédigée ; à relire par B) |
| (Optionnel) Tests automatisés : réinitialisation du mot de passe, création de vente avec stock, doublon refusé | A + B | [ ] |
| Faiblesses connues rédigées honnêtement dans l'avancement | A + B | [ ] |

---

## Étape 6 — Jalon final et démonstration (ensemble)

- [x] A : `README` à jour (installation, lancement, comptes de démo, e-mails simulés, langues, fonctions non terminées)
- [x] B : `schema.sql`, migrations et `seed.sql` à jour, vérifiés depuis un clone neuf
- [ ] A + B : note de recherche complétée (sources pour les nouvelles notions : idempotence, traduction, hors ligne)
- [x] B : maquettes des nouveaux écrans (corbeille, alertes, préférences, bandeau hors ligne) ajoutées dans `docs/maquettes/`
- [ ] A + B : répétition du scénario complet, chacun présente la moitié écrite par **l'autre** :
  - [ ] Réinitialisation du mot de passe et lien reçu (`mails.log`)
  - [ ] Vérification de l'adresse à l'inscription
  - [ ] Changement de statut d'une vente et historique
  - [ ] Suppression → corbeille → restauration
  - [ ] Alerte de stock bas → lien vers la liste filtrée
  - [ ] Changement de langue conservé après reconnexion
  - [ ] Journal admin : retrouver les actions précédentes
  - [ ] Coupure réseau pendant un envoi → réessai sans doublon
- [ ] Fusion `development` → `main`, historique lisible, adresse du dernier commit notée

---

## Fichier d'avancement à remplir

- [ ] Identité du binôme
- [ ] Vue d'ensemble : dates réelles, `Terminé` seulement après les tests croisés
- [ ] Colonne « Réalisé par » : `3957`, `4364` ou `les deux`, d'après les identifiants ci-dessus
- [ ] Journal de séance : une ligne par séance
- [ ] Usage de l'IA : une ligne par usage significatif, ce qui a été vérifié et modifié
- [ ] Un exemple où l'IA s'est trompée, et une notion comprise grâce à elle (avec vos mots)
- [ ] Bilan final, dont l'évolution de votre façon de travailler avec l'IA entre le niveau 1 et le niveau 3

## Ordre conseillé des séances

1. **Séance 0 (ensemble)** : clore la partie 1, décisions, puis A1 et B1.
2. **Séance 1** : A → A2, A3, A4, A5, A6 · B → B2, B3, B4, B5, B7, B8. Fin : relecture croisée de la corbeille.
3. **Séance 2** : A → A7, A8, A10, A11 · B → B6, B9, B10, B11. Fin : relecture croisée des alertes et des préférences.
4. **Séance 3** : A → A9 · B → B12, B13 · ensemble → AB1 à AB4.
5. **Séance 4 (ensemble)** : contrôle qualité croisé, jalon, répétition, fichier d'avancement.
