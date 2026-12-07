# TODO : Application de gestion « Animalerie Patte & Compagnie » (binôme)

> Basé sur le cahier des charges (déc. 2026), le support « Besoins fondamentaux » et le fichier de suivi `Avancement`.
> **Membre A = ETU 1** · **Membre B = ETU 2**. Cocher `[x]` au fil du projet et reporter le résultat dans le fichier d'avancement.

---

## 1. Contexte choisi : l'animalerie « Patte & Compagnie »

**Pourquoi ce contexte (facile mais utile) :**
- Très concret : un client achète de la nourriture, des accessoires et des soins pour son animal.
- Peu de données : environ 20 articles, une dizaine de clients habitués.
- Les trois entités du cahier des charges sont naturelles : un client passe plusieurs commandes (ventes), une commande contient plusieurs lignes (1 sac de croquettes, 2 jouets), chaque ligne concerne un produit.
- Utile : remplace le cahier papier de l'animalerie (ventes, stock de croquettes, clients fidèles, articles les plus vendus).

**Adaptation des libellés :**

| Cahier des charges | Dans l'animalerie |
|---|---|
| Customer | Client (propriétaire d'animal, avec téléphone) |
| Category | Catégorie : Nourriture, Accessoires, Soins, Animaux |
| Product | Article (nom, prix en Ar, **stock**, disponible oui/non) |
| Order | Vente (date, statut : en cours / payée / annulée) |
| OrderLine | Ligne : produit, quantité, prix unitaire figé au moment de la vente |
| Visiteur | Personne non connectée (voit seulement la page d'accueil) |
| Utilisateur | Vendeur / vendeuse : saisit les ventes |
| Gestionnaire | Responsable du magasin : articles, prix, stock, tableau de bord |
| Administrateur | Gère les comptes et les droits |

**Règle de stock (simple, pour rester facile) :**
- Chaque article a un champ `stock` (nombre entier).
- À la validation d'une vente, le stock de chaque produit baisse de la quantité vendue (dans une transaction PDO).
- On refuse une ligne si la quantité demandée dépasse le stock (message clair, pas d'erreur technique).
- Les animaux (catégorie « Animaux ») sont des pièces uniques : stock = 1, quantité toujours 1.
- Suivi des animaux du client (espèce, vaccins) : **hors périmètre**, réservé au niveau 3 si le temps le permet.

**Indicateurs du tableau de bord (3 chiffres + 1 graphique, pas plus) :**
1. Chiffre d'affaires du jour (Ar)
2. Nombre de ventes du jour
3. Article le plus vendu de la semaine
- Graphique : barres des ventes par catégorie sur les 7 derniers jours (barres, car on compare des quantités par catégorie).
- Alerte simple : articles dont le stock est bas (ex. stock ≤ 3).
- Chaque chiffre porte sa date, et les totaux doivent être identiques à ceux des listes (piège cité dans le support).

---

## 2. Choix techniques de départ (à justifier dans la note de recherche)

- **PHP + FlightPHP** (choix : squelette ou minimal, à décider ensemble à l'étape 3).
- **SQLite** + **PDO** avec requêtes préparées.
- **Mots de passe** : `password_hash` / `password_verify`.
- **Session PHP** (plutôt que JWT : plus simple, suffisant pour une application web classique). À justifier avec une source.
- **Pagination, tri, filtres côté serveur** (`LIMIT` / `OFFSET`, `ORDER BY` sur une liste blanche de colonnes).
- **Suppression** : logique (colonne `deleted_at`) pour clients et produits, afin de ne pas casser les ventes liées.
- **Vente = transaction PDO** : la vente, ses lignes et la baisse du stock sont enregistrées ensemble, ou rien.
- **Contrôle des droits côté serveur sur chaque route** (jamais seulement un bouton masqué).

---

## 3. Règles de travail du binôme (étape 1)

- [ ] Branche `main` protégée par convention : on ne pousse jamais dessus directement.
- [ ] Une branche par tâche : `feat/a-auth`, `feat/b-liste-clients`, etc.
- [ ] Messages de commit : `type: description courte` (`feat:`, `fix:`, `docs:`).
- [ ] Revue croisée : chacun relit et fusionne la branche de l'autre (garantit que **chacun sait présenter l'ensemble**).
- [ ] Point de 10 minutes au début et à la fin de chaque séance, avec une ligne dans le journal de séance.
- [ ] `.gitignore` : `vendor/`, `*.sqlite` (la base est recréée par script).

---

## 4. Répartition des tâches

Légende : **A** = ETU 1, **B** = ETU 2, **A+B** = ensemble.

### Étape 1 : Organisation du binôme (A+B)
- [ ] **A+B** : valider le contexte (animalerie) et choisir le nom du projet
- [ ] **A** : créer le dépôt Git et inviter B
- [ ] **B** : écrire le `.gitignore` et les règles de travail (section 3)
- [ ] **A+B** : remplir l'identité du binôme dans le fichier d'avancement

### Étape 2 : Environnement (chacun sur sa machine)
- [ ] **A** : installer PHP, Composer, vérifier `pdo_sqlite` avec `php -m`
- [ ] **B** : idem, puis comparer les versions avec A (environnement comparable)
- [ ] **A+B** : noter les difficultés et les solutions

### Étape 3 : Premier « Hello » avec Flight
- [ ] **A** : installer FlightPHP, créer la première route
- [ ] **B** : cloner, lancer chez soi, ajouter une deuxième route `/bonjour/@nom`
- [ ] **A+B** : choisir minimal ou squelette, comprendre le rôle de chaque dossier
- [ ] **A+B** : rédiger les 3 lignes « chemin d'une requête : navigateur, route, réponse »

### Étape 4 : Cahier des charges et note de recherche
- [ ] **A+B** : lire le cahier des charges et le support « Besoins fondamentaux »
- [ ] **A** : tableau des droits par rôle (voir proposition en section 6)
- [ ] **A** : pistes **sécurité** : stockage du mot de passe, session ou jeton, authentification ou autorisation, où vérifier les droits, suppression logique ou définitive, que devient une donnée liée
- [ ] **B** : pistes **données et écrans** : route et adresse inexistante, pagination côté client ou serveur, tri et filtres sans tout charger, problème N+1, où valider, double envoi, indicateurs et graphique, modifications demandant une vérification, états par écran
- [ ] **B** : pistes **design** (8 lignes de la section 6 du cahier : persona, parcours, menu, charte, grille, contraste minimal et zone tactile, design system, états, outils de maquette)
- [ ] **A+B** : chaque piste = 3 à 5 lignes + au moins une source fiable ; toute valeur chiffrée (contraste, taille) est sourcée ; signaler les points laissés ouverts

### Étape 5 : Modèle de données et base SQLite
- [ ] **A** : attributs, types, clés et contraintes (`NOT NULL`, `UNIQUE` sur e-mail, `CHECK` sur quantité > 0, prix >= 0 et stock >= 0, clés étrangères)
- [ ] **A** : écrire `schema.sql` (User, Customer, Category, Product, Order, OrderLine)
- [ ] **A** : connexion PDO (`PRAGMA foreign_keys = ON`, mode exceptions)
- [ ] **B** : dessiner le schéma du modèle (image ou fichier dans `docs/`)
- [ ] **B** : écrire `seed.sql` (4 comptes un par rôle, 4 catégories, ~20 articles avec stock, ~10 clients, ~20 ventes réparties sur 7 jours pour alimenter le graphique)
- [ ] **B** : script `init_db` qui crée la base à partir des deux fichiers SQL
- [ ] **A+B** : documenter les choix (clés, contraintes, suppression logique ou non, gestion du stock)

### Étape 6 : Clients de bout en bout (Niveau 1)

| Fonction | Responsable | Pièges à éviter (support) |
|---|---|---|
| Liste + pagination | **A** | Ne pas tout charger ; message si liste vide |
| Détail d'un client (avec ses ventes) | **A** | Identifiant inexistant géré ; éviter le N+1 (une seule requête jointe) |
| Page 404 pour identifiant inexistant | **A** | Message clair, lien de retour |
| Formulaire de création + validation serveur | **B** | Messages précis, saisie conservée après erreur, anti double envoi |
| Modification | **B** | Mêmes règles de validation que la création |
| Suppression avec confirmation | **B** | Confirmation, suppression logique, contrôle du droit côté serveur |

- [ ] **A** : liste, pagination, détail, 404
- [ ] **B** : création, modification, suppression avec confirmation
- [ ] **A+B** : justifier l'organisation du code (routes, accès base, validation) et la gestion des erreurs

### Étape 7 : Authentification et rôles (Niveau 1)
- [ ] **A** : inscription (e-mail unique, mot de passe haché)
- [ ] **A** : connexion (message d'erreur **générique**, jamais « e-mail inconnu »), limite de tentatives simple
- [ ] **A** : déconnexion (destruction de la session)
- [ ] **B** : protection des pages selon le rôle (middleware ou fonction `exigerRole()`)
- [ ] **B** : contrôle des droits sur **chaque** route, y compris les routes POST (supprimer, modifier)
- [ ] **B** : menu différent selon le rôle
- [ ] **A+B** : test de sécurité : changer l'identifiant dans l'adresse, appeler directement une URL de suppression sans droit, tenter de s'attribuer un rôle ; noter le résultat

### Étape 8 : Maquettes et retours visuels
- [ ] **B** : persona (ex. : Mialy, vendeuse) et parcours « enregistrer une vente »
- [ ] **B** : croquis ou maquettes des écrans principaux (connexion, liste clients, détail, formulaire, vente, tableau de bord), ajoutés au dépôt
- [ ] **B** : charte graphique : 2 couleurs, 1 police, composants (bouton, champ, tableau, message), contraste et zones tactiles sourcés
- [ ] **A** : messages de succès et d'erreur (messages « flash »)
- [ ] **A** : état « liste vide » et retour après action (pas de message qui disparaît trop vite, pas la couleur seule pour signaler)

### Étape 9 : Jalon de fin de séance
- [ ] **A** : `README` (installation, création de la base, lancement, comptes de démonstration)
- [ ] **B** : vérifier le dépôt propre et l'historique de commits lisible
- [ ] **A+B** : repartir d'un clone neuf pour vérifier que tout s'installe ; la liste des clients s'affiche depuis la base
- [ ] **A+B** : noter l'adresse du dernier commit dans le fichier d'avancement

---

## 5. Niveau 2 : complet

| Fonction | Responsable |
|---|---|
| Catégories et articles (liste, détail, formulaire, suppression logique, champ stock) | **B** |
| Tri par colonne (liste blanche), recherche, filtres sur articles (catégorie, stock bas) et clients | **B** |
| Ventes : création avec plusieurs lignes, prix unitaire figé, total calculé côté serveur, baisse du stock | **A** |
| Liste des ventes (filtre par statut et par date, pagination) + détail avec lignes | **A** |
| Transaction PDO à la création d'une vente (vente + lignes + stock ensemble) | **A** |
| Tableau de bord (3 indicateurs + 1 graphique + alerte stock bas, période choisie) | **A** (requêtes) + **B** (affichage et graphique) |
| Profil : modifier ses infos et son mot de passe (ancien mot de passe exigé, rôle non modifiable) | **B** |
| Administration des comptes et des rôles | **A** |

- [ ] Tous les totaux du tableau de bord correspondent à ceux des listes
- [ ] États prévus sur chaque écran : chargement, vide, erreur, succès

## 6. Droits par rôle (proposition à valider)

| Action | Visiteur | Utilisateur (vendeur) | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir l'accueil | oui | oui | oui | oui |
| S'inscrire / se connecter | oui | oui | oui | oui |
| Voir et créer des clients | non | oui | oui | oui |
| Modifier un client | non | oui | oui | oui |
| Supprimer un client | non | non | oui | oui |
| Créer une vente | non | oui | oui | non |
| Voir ses propres ventes | non | oui | oui | non |
| Voir toutes les ventes | non | non | oui | non |
| Gérer articles, catégories et stock | non | non | oui | non |
| Tableau de bord | non | non | oui | non |
| Gérer comptes et rôles | non | non | non | oui |
| Modifier son profil | non | oui | oui | oui |

> À débattre : « Trop de rôles à maintenir » est un piège cité dans le support ; ces 4 rôles sont imposés, mais on évite d'en ajouter.

## 7. Niveau 3 : avancé (si le temps le permet)

- [ ] **A** : mot de passe oublié par e-mail (jeton à durée limitée)
- [ ] **B** : corbeille et restauration des clients et articles supprimés
- [ ] **B** : fiches animaux du client (espèce, vaccins) rattachées au propriétaire
- [ ] **A+B** : journal des actions (`AuditLog`) : qui a fait quoi et quand

---

## 8. Check-list « pièges » du support, à relire avant la démonstration

- [ ] Aucun mot de passe en clair ; secrets hors du code
- [ ] Message de connexion générique
- [ ] Droits vérifiés côté serveur sur chaque route (pas seulement un bouton masqué)
- [ ] Le rôle n'est jamais envoyé par le client
- [ ] Un utilisateur ne peut pas lire les données d'autrui en changeant l'id
- [ ] Menu adapté au rôle ; page 404 ; pas de lien mort
- [ ] Liste paginée côté serveur ; tri sur toute la liste, pas sur la page seule ; message si vide
- [ ] Détail : id inexistant géré, pas de N+1
- [ ] Validation serveur, saisie conservée, anti double envoi
- [ ] Vente : stock jamais négatif ; refus clair si stock insuffisant
- [ ] Suppression avec confirmation, sans orphelins ni cascade non voulue
- [ ] Tableau de bord limité à 3 chiffres + 1 graphique, datés
- [ ] Profil : ancien mot de passe exigé, rôle non modifiable
- [ ] Erreurs techniques jamais affichées telles quelles

## 9. Livrables finaux

- [ ] Dépôt Git avec `README`
- [ ] `schema.sql` et `seed.sql`
- [ ] Maquettes de l'interface
- [ ] Application fonctionnelle
- [ ] Note de recherche (une réponse courte par piste, avec sources)
- [ ] Fichier d'avancement complété (journal de séance, répartition globale, bilan)

## 10. Scénario de démonstration (les deux membres savent le présenter)

1. S'inscrire
2. Créer un client
3. Créer une vente avec 2 lignes (le stock baisse)
4. Filtrer une liste (ex. ventes « payées », ou articles à stock bas)
5. Tenter une action interdite (ex. vendeur qui supprime un client, ou accès direct à l'URL du tableau de bord) et montrer le refus
6. Supprimer avec confirmation
7. Consulter le tableau de bord

> Pour la démonstration, A présente les étapes 1 à 3 et B les étapes 4 à 7, puis on échange les rôles lors de la répétition.
