# TODO personnel — Membre A (ETU 1)

> Projet : « Patte & Compagnie », startup spécialisée dans l'animalerie (accessoires, animaux, soins, nourriture) · binôme.
> Ce fichier ne liste que **mes** tâches (A) et celles faites **avec B**. Pour le détail complet, voir `todo.md`.
> Mon périmètre : **base de données, sécurité (auth), lecture des clients, ventes + transactions, requêtes du tableau de bord, administration, README.**

---

## À faire en premier (avec B)

- [ ] Valider le contexte (startup animalerie) et le nom du projet
- [ ] Créer le dépôt Git et inviter B
- [ ] Installer PHP + Composer, vérifier `pdo_sqlite` avec `php -m`, comparer mes versions avec celles de B
- [ ] Installer FlightPHP et créer la première route qui répond dans le navigateur
- [ ] Avec B : choisir minimal / squelette, et écrire les 3 lignes « chemin d'une requête »

---

## Étape 4 — Note de recherche (ma part)

Chaque réponse = 3 à 5 lignes + au moins une source fiable. Signaler les points laissés ouverts.

**Pistes « sécurité » :**
- [ ] Comment stocker un mot de passe en sécurité ? (hachage)
- [ ] Session ou jeton (JWT) : quelle différence ? Justifier notre choix de session.
- [ ] Authentification et autorisation : quelle différence ? Où vérifier les droits ?
- [ ] Suppression logique ou définitive ? Que devient une donnée liée ?

- [ ] Rédiger le **tableau des droits par rôle** (voir section 6 de `todo.md`, à valider avec B)

---

## Étape 5 — Base de données (ma part)

- [ ] Définir attributs, types, clés et contraintes pour les 6 entités (User, Customer, Category, Product, Order, OrderLine)
  - [ ] `NOT NULL` sur les champs obligatoires
  - [ ] `UNIQUE` sur l'e-mail du User
  - [ ] `CHECK` : quantité > 0, prix >= 0, stock >= 0
  - [ ] Clés étrangères (ligne → produit, ligne → vente, vente → client)
- [ ] Écrire `schema.sql`
- [ ] Connexion PDO : `PRAGMA foreign_keys = ON`, mode exceptions, requêtes préparées
- [ ] Avec B : documenter les choix (suppression logique, gestion du stock)
> B dessine le schéma, écrit `seed.sql` et le script `init_db`. Je lui fournis la structure exacte des tables.

---

## Étape 6 — Clients : lecture

- [ ] **Liste** des clients avec **pagination côté serveur** (`LIMIT` / `OFFSET`)
  - [ ] Message si la liste est vide
- [ ] **Détail** d'un client avec ses ventes
  - [ ] Éviter le N+1 (une seule requête jointe)
  - [ ] Gérer l'identifiant inexistant
- [ ] **Page 404** pour un identifiant inexistant (message clair + lien de retour)
- [ ] Avec B : justifier l'organisation du code et la gestion des erreurs
> B fait la création, la modification et la suppression des clients.

---

## Étape 7 — Authentification (ma part)

- [ ] **Inscription** : e-mail unique, mot de passe haché (`password_hash`)
- [ ] **Connexion** : `password_verify`, message d'erreur **générique** (jamais « e-mail inconnu »)
  - [ ] Limite simple de tentatives
- [ ] **Déconnexion** : destruction de la session
- [ ] Avec B : test de sécurité (changer l'id dans l'URL, URL interdite, auto-attribution de rôle) et noter le résultat
> B fait la protection des routes par rôle et le menu par rôle.

---

## Étape 8 — Retours visuels (ma part)

- [ ] Messages de succès et d'erreur (messages « flash »)
- [ ] État « liste vide » et retour après action
  - [ ] Pas de message qui disparaît trop vite
  - [ ] Jamais la couleur seule pour signaler
> B fait les personas, maquettes et charte graphique.

---

## Étape 9 — Jalon de fin (ma part)

- [ ] `README` : installation, création de la base, lancement, comptes de démonstration
- [ ] Avec B : cloner à neuf et vérifier que tout s'installe, la liste des clients s'affiche depuis la base
- [ ] Avec B : noter l'adresse du dernier commit dans le fichier d'avancement

---

## Niveau 2 (quand le socle est fini)

- [ ] **Ventes** : création avec plusieurs lignes, prix unitaire figé au moment de la vente, total calculé **côté serveur**
  - [ ] **Transaction PDO** : vente + lignes + baisse du stock ensemble, ou rien
  - [ ] Refus clair si le stock est insuffisant (stock jamais négatif)
- [ ] **Liste des ventes** : filtre par statut et par date, pagination + détail avec ses lignes
- [ ] **Tableau de bord** : écrire les **requêtes** des 3 indicateurs + données du graphique + alerte stock bas (B gère l'affichage)
  - [ ] Vérifier que les totaux correspondent à ceux des listes
- [ ] **Administration** des comptes et des rôles

## Niveau 3 (si le temps le permet)

- [ ] Mot de passe oublié par e-mail (jeton à durée limitée)
- [ ] Avec B : journal des actions (`AuditLog`) : qui a fait quoi et quand

---

## Mes pièges à surveiller (tirés du support)

- [ ] Aucun mot de passe en clair ; secret JWT / config hors du code
- [ ] Message de connexion générique, pas « e-mail inconnu »
- [ ] Jeton (si utilisé) avec date d'expiration
- [ ] Détail : identifiant inexistant géré, pas de requêtes N+1
- [ ] Vente : stock jamais négatif, transaction bien bouclée
- [ ] Tableau de bord : 3 chiffres + 1 graphique, datés, calculs pas trop lourds à chaque ouverture
- [ ] Erreurs techniques jamais affichées telles quelles

---

## Pour la démonstration

Je sais présenter les **étapes 1 à 3** (installation, base, Flight, auth), puis on échange avec B à la répétition :
s'inscrire · créer une vente avec 2 lignes (le stock baisse) · montrer que les totaux du tableau de bord sont justes.
