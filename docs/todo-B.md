# TODO personnel — Membre B (ETU 2)

> Projet : « Patte & Compagnie », startup spécialisée dans l'animalerie (accessoires, animaux, soins, nourriture) · binôme.
> Ce fichier ne liste que **mes** tâches (B) et celles faites **avec A**. Pour le détail complet, voir `todo.md`.
> Mon périmètre : **clients (écriture), articles & filtres, profil, maquettes & design, protection des routes par rôle, données de démonstration.**

---

## À faire en premier (avec A)

- [ ] Valider le contexte (startup animalerie) et le nom du projet
- [ ] Écrire le `.gitignore` (`vendor/`, `*.sqlite`) et les règles de travail (branches, messages de commit)
- [ ] Installer PHP + Composer, vérifier `pdo_sqlite` avec `php -m`, comparer mes versions avec celles de A
- [ ] Cloner le projet Flight de A, le lancer chez moi, ajouter une route de test `/bonjour/@nom`
- [ ] Avec A : choisir minimal / squelette, et écrire les 3 lignes « chemin d'une requête »

---

## Étape 4 — Note de recherche (ma part)

Chaque réponse = 3 à 5 lignes + au moins une source fiable. Signaler les points laissés ouverts.

**Pistes « données et écrans » :**
- [ ] Que désigne une route ? Comment traiter une adresse inexistante ?
- [ ] Pagination côté client ou côté serveur ?
- [ ] Comment trier et filtrer sans tout charger ?
- [ ] En quoi consiste le problème N+1 ?
- [ ] Où valider les données ? Comment éviter le double envoi ?
- [ ] Quels indicateurs pour cette startup ? Quel graphique pour quelle donnée ?
- [ ] Quelles modifications demandent une vérification supplémentaire ?
- [ ] Quels états prévoir pour chaque écran ?

**Pistes « design » (section 6 du cahier) :**
- [ ] Persona et parcours utilisateur
- [ ] Organiser un menu ; tri par cartes
- [ ] Contenu d'une charte graphique
- [ ] Grille, échelle d'espacement, hiérarchie typographique
- [ ] Contraste minimal recommandé + taille d'une zone tactile (avec source chiffrée)
- [ ] Que désigne un design system ?
- [ ] États à dessiner pour un composant
- [ ] Outils de maquette + comment tester avec peu d'utilisateurs

---

## Étape 5 — Base de données (ma part)

> A définit la structure exacte des tables et écrit `schema.sql`. Je m'appuie dessus.

- [ ] Dessiner le schéma du modèle (6 entités) et l'ajouter dans `docs/`
- [ ] Écrire `seed.sql` :
  - [ ] 4 comptes, un par rôle (vendeur, gestionnaire, admin, + un compte de test)
  - [ ] 4 catégories : Nourriture, Accessoires, Soins, Animaux
  - [ ] ~20 articles avec un `stock` réaliste (certains à stock bas pour tester l'alerte)
  - [ ] ~10 clients
  - [ ] ~20 ventes réparties sur les 7 derniers jours (pour alimenter le graphique)
- [ ] Écrire le script `init_db` qui recrée la base depuis `schema.sql` + `seed.sql`
- [ ] Avec A : documenter les choix (suppression logique, gestion du stock)

---

## Étape 6 — Clients : création / modification / suppression

> A fait la liste, la pagination, le détail et la 404.

- [ ] Formulaire de **création** avec validation **côté serveur**
  - [ ] Messages d'erreur précis par champ
  - [ ] Saisie conservée après une erreur
  - [ ] Anti double envoi (jeton de formulaire ou redirection après POST)
- [ ] **Modification** (mêmes règles de validation que la création)
- [ ] **Suppression avec confirmation**
  - [ ] Suppression logique (`deleted_at`)
  - [ ] Contrôle du droit **côté serveur** (pas seulement le bouton masqué)
- [ ] Avec A : justifier l'organisation du code et la gestion des erreurs

---

## Étape 7 — Autorisation (ma part)

> A fait l'inscription, la connexion et la déconnexion.

- [ ] Protection des pages selon le rôle (middleware ou fonction `exigerRole()`)
- [ ] Contrôle des droits sur **chaque** route, **y compris les POST** (supprimer, modifier)
- [ ] Menu différent selon le rôle
- [ ] Avec A : test de sécurité (changer l'id dans l'URL, URL interdite, auto-attribution de rôle) et noter le résultat

---

## Étape 8 — Maquettes et design (ma part)

- [ ] Persona : Mialy, vendeuse + parcours « enregistrer une vente »
- [ ] Maquettes des écrans principaux (connexion, liste clients, détail, formulaire, vente, tableau de bord) ajoutées au dépôt
- [ ] Charte graphique de la startup : 2 couleurs, 1 police, logo simple, composants (bouton, champ, tableau, message)
- [ ] Vérifier contraste et taille des zones tactiles (valeurs sourcées dans la note de recherche)
> A fait les messages flash, l'état « liste vide » et le retour après action.

---

## Étape 9 — Jalon de fin (ma part)

- [ ] Vérifier que le dépôt est propre et l'historique de commits lisible
- [ ] Avec A : cloner à neuf et vérifier que tout s'installe, la liste des clients s'affiche depuis la base
> A écrit le `README`.

---

## Niveau 2 (quand le socle est fini)

- [ ] Catégories et articles : liste, détail, formulaire, suppression logique, champ `stock`
- [ ] Tri par colonne (**liste blanche** de colonnes), recherche, filtres (catégorie, stock bas) sur articles et clients
- [ ] Tableau de bord : partie **affichage** et **graphique** (A fournit les requêtes)
- [ ] Profil : modifier ses infos et son mot de passe
  - [ ] Ancien mot de passe exigé
  - [ ] Rôle **non** modifiable depuis le profil

## Niveau 3 (si le temps le permet)

- [ ] Corbeille et restauration des clients et articles supprimés
- [ ] Fiches animaux du client (espèce, vaccins) rattachées au propriétaire
- [ ] Avec A : journal des actions (`AuditLog`)

---

## Mes pièges à surveiller (tirés du support)

- [ ] Jamais de validation côté client seulement → toujours revérifier côté serveur
- [ ] Message d'erreur jamais vague ; saisie jamais perdue après une erreur
- [ ] Tri sur **toute** la liste, pas seulement la page affichée
- [ ] Filtres conservés quand on revient sur la liste
- [ ] Liste vide → un message, pas une page blanche
- [ ] Droits vérifiés côté serveur, le rôle ne vient jamais du client
- [ ] Suppression : confirmation + pas de données orphelines
- [ ] Profil : ne jamais changer le mot de passe sans vérifier l'ancien
- [ ] Jamais la couleur seule pour signaler un état

---

## Pour la démonstration

Je sais présenter les **étapes 4 à 7** (puis on échange avec A à la répétition) :
filtrer une liste · tenter une action interdite et montrer le refus · supprimer avec confirmation · consulter le tableau de bord.
