# TODO final — Niveau 2 : Patte & Compagnie

> Répartition imposée : **A = ETU 3957 (T5ioryy)** · **B = ETU 4364 (sandajune)**
> Objectif : terminer exactement les étapes 1 à 10 du fichier `Flightphp-Avancement-20261208.md`.
> Convention : cocher `[x]` uniquement après test réel et report de la date/résultat dans l’avancement.

## 0. Point de départ validé

- [x] Projet créé et dépôt Git existant.
- [x] PHP/FlightPHP/SQLite/PDO configurés.
- [x] Authentification, rôles, clients, produits, catégories, ventes, tableau de bord et profil implémentés.
- [x] Schéma et données de démonstration présents.
- [x] Vérifier depuis un clone neuf que tout fonctionne encore sur une autre machine.
- [x] Vérifier que tous les fichiers attendus sont suivis par Git et qu’aucun secret, vendor ou base SQLite locale n’est ajouté.

## Membre A — ETU 3957

### A1. Modèle de données et ventes

- [x] Relire `database/schema.sql` et confirmer les contraintes des tables `orders` et `order_lines`.
- [x] Vérifier que `unit_price` est bien copié depuis le prix du produit au moment de la vente.
- [x] Vérifier qu’une création de vente recalcule `total` côté serveur à partir des lignes.
- [x] Tester une vente à plusieurs lignes et vérifier la baisse du stock dans une transaction.
- [x] Tester le refus d’une quantité supérieure au stock disponible.
- [x] Tester les changements de statut : `en_cours`, `payee`, `annulee`.
- [x] Tester qu’une vente annulée remet exactement les articles en stock.
- [x] Tester qu’un utilisateur ne peut consulter que ses propres ventes dans le parcours client.
- [x] Documenter dans l’avancement le calcul du total, le prix figé et les droits.
- [x] Relire `database/schema.sql` et confirmer les contraintes des tables `orders` et `order_lines`.
- [x] Vérifier que `unit_price` est bien copié depuis le prix du produit au moment de la vente.
- [x] Vérifier qu’une création de vente recalcule `total` côté serveur à partir des lignes.
- [x] Tester une vente à plusieurs lignes et vérifier la baisse du stock dans une transaction.
- [x] Tester le refus d’une quantité supérieure au stock disponible.
- [x] Tester les changements de statut : `en_cours`, `payee`, `annulee`.
- [x] Tester qu’une vente annulée remet exactement les articles en stock.
- [x] Tester qu’un utilisateur ne peut consulter que ses propres ventes dans le parcours client.
- [x] Documenter dans l’avancement le calcul du total, le prix figé et les droits.

### A2. Recherche, filtres et tableau de bord

- [x] Vérifier le tri côté serveur sur les listes de ventes, clients et articles.
- [x] Vérifier les filtres de vente : statut, dates, recherche et pagination.
- [x] Vérifier que les paramètres restent présents dans l’adresse lors des changements de page.
- [x] Exécuter un test avec au moins 100 lignes et relever le nombre de lignes et le temps constaté.
- [x] Vérifier dans `app/models/DashboardModel.php` les requêtes des indicateurs.
- [x] Comparer les totaux du tableau de bord avec les listes correspondantes.
- [x] Coller la requête SQL principale du tableau de bord dans l’avancement.
- [x] Vérifier les quatre choix : ventes du jour, chiffre d’affaires, commandes en attente, période.
- [x] Vérifier le tri côté serveur sur les listes de ventes, clients et articles.
- [x] Vérifier les filtres de vente : statut, dates, recherche et pagination.
- [x] Vérifier que les paramètres restent présents dans l’adresse lors des changements de page.
- [x] Exécuter un test avec au moins 100 lignes et relever le nombre de lignes et le temps constaté.
- [x] Vérifier dans `app/models/DashboardModel.php` les requêtes des indicateurs.
- [x] Comparer les totaux du tableau de bord avec les listes correspondantes.
- [x] Coller la requête SQL principale du tableau de bord dans l’avancement.
- [x] Vérifier les quatre choix : ventes du jour, chiffre d’affaires, commandes en attente, période.

### A3. Administration et droits

- [x] Tester l’accès interdit à `/comptes` avec vendeur et gestionnaire.
- [x] Tester le changement de rôle depuis l’administration avec le compte admin.
- [x] Vérifier qu’il est impossible de retirer le dernier administrateur.
- [x] Tester qu’aucun rôle n’est accepté depuis les formulaires de profil.
- [x] Tester directement une route POST interdite : modification, suppression ou changement de statut.
- [x] Noter les résultats obtenus dans l’étape 7 de l’avancement.
- [x] Tester l’accès interdit à `/comptes` avec vendeur et gestionnaire.
- [x] Tester le changement de rôle depuis l’administration avec le compte admin.
- [x] Vérifier qu’il est impossible de retirer le dernier administrateur.
- [x] Tester qu’aucun rôle n’est accepté depuis les formulaires de profil.
- [x] Tester directement une route POST interdite : modification, suppression ou changement de statut.
- [x] Noter les résultats obtenus dans l’étape 7 de l’avancement.

### A4. Livrables techniques A

- [x] Mettre à jour `README.md` : prérequis, installation, lancement, clone neuf, comptes de démo.
- [x] Vérifier `database/schema.sql` et `database/seed.sql` sur une recréation complète.
- [x] Vérifier que les identifiants de démo restent valides après `php scripts/init_db.php`.
- [x] Mettre à jour `README.md` : prérequis, installation, lancement, clone neuf, comptes de démo.
- [x] Vérifier `database/schema.sql` et `database/seed.sql` sur une recréation complète.
- [x] Vérifier que les identifiants de démo restent valides après `php scripts/init_db.php`.
- [ ] Préparer une courte explication orale des routes, contrôleurs, modèles, PDO et transactions.
- [x] Préparer la requête ou le test utilisé pour montrer les droits des ventes.
- [x] Avec B, saisir l’adresse du dernier commit dans l’avancement.

## Membre B — ETU 4364

### B1. Formulaires et filtrage

- [x] Relire tous les formulaires de produits, catégories, clients et ventes.
- [x] Vérifier les messages d’erreur près de chaque champ concerné.
- [x] Vérifier que les données saisies sont conservées après une erreur 422.
- [x] Vérifier le jeton CSRF et l’anti double envoi sur les formulaires POST.
- [x] Vérifier que chaque validation côté serveur est au moins aussi stricte que l’interface.
- [x] Remplir dans l’avancement le tableau « Formulaire / Règles / Message d’erreur ».
- [x] Vérifier le délai de recherche texte et la conservation des filtres après changement de page.
- [x] Vérifier le tri sur toute la liste avec une liste blanche de colonnes côté serveur.

### B2. Suppression logique et données liées

- [x] Vérifier `deleted_at` sur les clients et les articles.
- [x] Vérifier que la suppression remplit `deleted_at` sans supprimer la ligne.
- [x] Vérifier que les listes normales ignorent les éléments supprimés.
- [x] Vérifier la corbeille, la restauration et les droits gestionnaire/admin.
- [x] Vérifier qu’une suppression définitive, si elle existe, reste réservée à l’admin.
- [x] Démontrer la règle choisie pour les données liées : blocage ou maintien dans l’historique.
- [x] Justifier dans l’avancement que les ventes conservent l’historique grâce au prix figé et à la clé produit.

### B3. Profil et navigation

- [x] Tester la modification du nom et de l’e-mail avec mot de passe de confirmation.
- [x] Tester le changement de mot de passe avec ancien mot de passe correct et incorrect.
- [x] Tester qu’un champ `role` envoyé au profil n’est jamais accepté ni modifié.
- [x] Vérifier le retour arrière et l’actualisation sur listes, formulaires et détails.
- [x] Vérifier les messages flash de succès et d’erreur après chaque action.
- [x] Vérifier l’état vide, les liens de retour et les indications sans couleur seule.
- [x] Vérifier qu’aucun fichier journal ou détail PHP technique n’est affiché à l’écran.

### B4. Design, maquettes et accessibilité

- [x] Finaliser la charte : logo, couleurs principale/accent, police et ton des messages.
- [x] Limiter les composants à quelques niveaux de boutons cohérents.
- [x] Homogénéiser les champs, tableaux, cartes et messages.
- [x] Mesurer le contraste texte/fond avec un outil et relever les valeurs exactes dans l’avancement.
- [x] Vérifier l’affichage sur téléphone : menu, tableaux, formulaires et tableau de bord.
- [x] Ajouter les maquettes et la charte au dépôt.
- [ ] Faire tester le parcours « prendre une commande » à une personne extérieure.
- [ ] Noter ses remarques et les corrections apportées dans l’avancement.

## Tâches communes A + B

### Sécurité et droits

- [x] Tenter une action interdite avec un vendeur : URL directe, POST direct, suppression ou tableau de bord.
- [x] Vérifier qu’un utilisateur ne peut pas changer l’ID d’une vente client pour voir celle d’un autre.
- [x] Tenter une action interdite avec un vendeur : URL directe, POST direct, suppression ou tableau de bord.
- [x] Vérifier qu’un utilisateur ne peut pas changer l’ID d’une vente client pour voir celle d’un autre.
- [x] Vérifier qu’un champ de rôle envoyé avec un profil ou une création de compte est ignoré.
- [x] Vérifier les requêtes préparées, l’échappement des sorties et la configuration CSP.
- [x] Vérifier que les secrets et mots de passe ne sont pas écrits en clair dans le dépôt.
- [x] Vérifier les requêtes préparées, l’échappement des sorties et la configuration CSP.
- [x] Vérifier que les secrets et mots de passe ne sont pas écrits en clair dans le dépôt.

### Démonstration finale

- [x] S’inscrire puis se connecter.
- [x] Volontairement saisir une erreur dans un formulaire client, observer le message, puis corriger.
- [x] Créer un client.
- [x] Créer une commande ou vente de deux lignes pour ce client.
- [x] Vérifier la diminution du stock et le total recalculé.
- [x] Filtrer puis trier la liste des ventes.
- [x] Ouvrir une vente et contrôler ses lignes.
- [x] Tenter une action interdite avec un vendeur et obtenir un refus clair.
- [x] Supprimer un élément avec confirmation et vérifier son passage en corbeille.
- [x] Restaurer ou expliquer le comportement des données liées.
- [x] Consulter le tableau de bord et comparer les totaux avec les listes.
- [x] Changer le mot de passe en utilisant l’ancien.
- [x] Répéter le scénario deux fois sans erreur technique.

### Git et livrables

- [ ] Créer un historique de commits lisible avec des messages `feat:`, `fix:`, `docs:`.
- [x] Vérifier que `main` ne contient ni secrets, ni `vendor/`, ni base SQLite locale.
- [x] Exécuter une recréation propre : copie du dépôt, Composer, config, script SQL, lancement.
- [x] Vérifier que `schema.sql` et `seed.sql` recréent bien les données de démonstration.
- [x] Vérifier que les maquettes et la charte sont dans le dépôt.
- [x] Compléter la note de recherche : pistes, sources fiables, valeurs sourcées et limites.
- [ ] Compléter le journal de séance avec date, durée, réalisation, reste à faire et blocages.
- [x] Compléter la répartition globale : contributions précises de A ETU 3957 et B ETU 4364.
- [ ] Compléter le bilan du binôme : réussites, difficultés, notions apprises, questions à l’enseignant.
- [ ] Compléter la section « Usage de l’IA » avec chaque usage significatif, la vérification et les modifications faites.
- [x] Ajouter au moins un exemple où une réponse d’IA était fausse ou inadaptée, avec la méthode pour la détecter.
- [ ] Ajouter une notion réellement comprise grâce à l’IA, expliquée avec vos propres mots.

## Sections à renseigner dans `Flightphp-Avancement-20261208.md`

- [x] Prérequis : remplacer les points fragiles restants.
- [x] Étape 1 : choix de modélisation justifiés.
- [x] Étape 2 : cocher toutes les fonctions réellement vérifiées, dates et responsables.
- [x] Étape 2 : explication du total et du prix unitaire.
- [x] Étape 3 : chemin des filtres de l’écran jusqu’à SQL, test de performance.
- [x] Étape 4 : règles de validation détaillées des formulaires.
- [x] Étape 5 : règle des données liées et justification.
- [x] Étape 6 : type de graphique, valeur de chaque indicateur, SQL principal.
- [x] Étape 7 : résultat du test du champ rôle.
- [x] Étape 8 : écrans testés avec retour arrière et rafraîchissement.
- [x] Étape 9 : contraste mesuré, téléphone, test utilisateur externe et corrections.
- [ ] Étape 10 : cocher uniquement les éléments réellement testés et donner l’adresse du dernier commit.
- [x] Vue d’ensemble : mettre les dates réelles et passer chaque étape à `Terminé` uniquement après validation.

## Ordre conseillé des trois dernières séances

1. **Séance 1 — A : ventes, filtres, dashboard, droits.**
   - Vérification des règles métier, comparaisons des totaux, test des droits.
2. **Séance 2 — B : formulaires, suppression, profil, design mobile.**
   - Vérification utilisateur, accessibilité et comportement après retour/rafraîchissement.
3. **Séance 3 — A+B : clone neuf, démonstration, documentation Git et avancement.**
   - Correction finale, répétition du scénario, remplissage complet du Markdown.
