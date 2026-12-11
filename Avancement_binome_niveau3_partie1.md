# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | T5ioryy |
| ETU 1 (numéro étudiant du membre 1) | 3957 |
| Membre 2 (user git) | sandajune |
| ETU 2 (numéro étudiant du membre 2) | 4364 |
| Contexte choisi (gargote, papeterie, autre) | autre : animalerie |
| Nom du projet | Patte & Compagnie |
| Adresse du dépôt Git | https://github.com/T5iory/animalerie |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :**

- Le parcours « prendre une commande » n'a pas encore été testé par une personne extérieure au binôme.
- Les étapes 9 (design) et 10 (jalon) du niveau 2 sont encore « En cours ».

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | En cours | … |
| 2 | Vérification de l'adresse e-mail | En cours | … |
| 3 | Journal des actions sensibles | En cours | … |
| 4 | Historique des changements de statut des commandes | En cours | … |
| 5 | Tests de sécurité de la partie 1 | En cours | … |
| 6 | Jalon de la partie 1 | À faire | … |

**État au 11/12/2026 :** seule la partie de 4364 est remplie ; les lignes de 3957 restent à compléter par 3957. Une case cochée avec `*` veut dire : partie de 4364 écrite, mais la fonction ne marchera qu'après la fusion avec la partie de 3957.

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | 4364 (la page s'affiche déjà) |
| Jeton aléatoire stocké avec une date d'expiration | [ ] | … | … |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [ ] | … | les deux (4364 : texte de l'e-mail prêt ; 3957 : …) |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | 4364 * |
| Jeton à usage unique, invalidé après emploi | [ ] | … | … |
| Message identique que le compte existe ou non | [ ] | … | les deux (4364 : message écrit ; 3957 : …) |
| Limite du nombre de demandes par adresse ou par période | [ ] | … | … |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : **30 minutes**. C'est assez pour ouvrir sa boîte mail et choisir un mot de passe, et assez court pour qu'un vieux lien retrouvé plus tard ne marche plus.
- Jeton stocké en clair ou haché, avec la raison : **haché** (SHA-256). Si quelqu'un lit la base, il ne voit que le haché et ne peut pas fabriquer le lien. Le vrai jeton est seulement dans le lien envoyé. C'est la même idée que pour les mots de passe.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : **envoi simulé**. Chaque message sera écrit dans `storage/mails.log`. On n'a pas besoin d'un serveur de mail, et on peut montrer le lien pendant la démonstration. Ce dossier est dans `.gitignore`, car il contient des liens utilisables.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

1. Le lien permet de changer le mot de passe sans connaître l'ancien : celui qui a le lien peut prendre le compte.
2. S'il expire, une personne qui retrouve l'e-mail plus tard (ordinateur partagé, boîte piratée) ne peut plus l'utiliser.
3. S'il ne sert qu'une fois, on ne peut pas reprendre le même lien dans l'historique du navigateur pour changer encore le mot de passe.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ ] | … | … |
| Lien de vérification envoyé à l'inscription | [ ] | … | les deux (4364 : texte de l'e-mail prêt ; 3957 : …) |
| Renvoi possible du lien | [x] | 11/12/2026 | 4364 (3 liens par heure au maximum) * |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | 4364 (blocage et bandeau) * |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | les deux (4364 : profil prêt ; 3957 : …) |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | 4364 * |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

La personne peut **se connecter et consulter** les pages. Deux actions sont bloquées tant que l'adresse n'est pas vérifiée : **enregistrer une vente** et **changer de mot de passe**. Un bandeau l'explique et propose de renvoyer le lien.

- On ne bloque pas la connexion, sinon la personne ne pourrait pas demander un nouveau lien ni corriger une adresse mal écrite.
- On bloque les ventes, car elles changent le stock et l'argent : il faut savoir qui les a faites.
- On bloque le mot de passe, car « mot de passe oublié » utilise l'adresse : si elle est fausse, le compte serait perdu.

Le contrôle est fait côté serveur avec `exigerEmailVerifie()`. Cacher le bouton ne suffit pas.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ ] | … | … |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | 4364 (appels à `journaliser()` placés) * |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | 4364 * |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | les deux (4364 : écran et filtres prêts ; 3957 : …) |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | … | les deux (à vérifier dans la base) |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion réussie | Savoir qui était connecté et quand |
| Connexion échouée | Voir si quelqu'un essaie de deviner un mot de passe |
| Connexion bloquée après trop d'essais | Signe probable d'une attaque |
| Mot de passe réinitialisé ou modifié | Si le propriétaire dit « ce n'est pas moi », on retrouve la date |
| Mot de passe d'un client modifié par l'équipe | On touche au compte de quelqu'un d'autre |
| Adresse e-mail modifiée | L'adresse sert à se connecter et à récupérer le compte |
| Rôle modifié | Donne ou retire des droits |
| Client ou article mis à la corbeille, ou restauré | Savoir qui l'a fait disparaître ou revenir |
| Client ou article supprimé définitivement | On ne peut pas revenir en arrière : il faut garder une trace |
| Catégorie supprimée | Même raison |
| Vente annulée | Change le stock et le chiffre d'affaires |

Pour un client, on écrit seulement son numéro, pas son nom : sinon son nom resterait dans le journal après une suppression définitive.

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | … |
| Enregistrement automatique à chaque changement de statut | [ ] | … | … |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | 4364 * |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ ] | … | … |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| En cours | Payée, Annulée | Gestionnaire |
| Payée | Annulée | Gestionnaire |
| Annulée | Aucun (état final) | — |

Les transitions sont dans `OrderModel::TRANSITIONS` et le droit dans `DROITS` (`ventes.statut`). Une vente annulée ne revient pas en arrière, car ses articles ont déjà été remis en stock.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | À tester quand la partie de 3957 sera livrée (le message « Ce lien a expiré » est déjà écrit) |
| Jeton de réinitialisation déjà utilisé | Refusé | À tester quand la partie de 3957 sera livrée |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | À tester quand la partie de 3957 sera livrée |
| Plusieurs demandes rapprochées | Limite appliquée | À tester quand la partie de 3957 sera livrée |
| Accès au journal avec un compte non administrateur | Refus (403) | **Conforme** le 11/12/2026 : 403 pour le vendeur et le gestionnaire, et renvoi vers la connexion sans compte |
| Changement de statut non autorisé par un utilisateur | Refus | **Conforme** le 11/12/2026 : requête POST envoyée par un vendeur → 403, statut inchangé dans la base |

**Autres tests réalisés (11/12/2026) :**

- Transition interdite (annulée → payée) : refusée avec un message, statut inchangé.
- Demande de réinitialisation envoyée sans jeton CSRF : refusée (403).
- Droits sur les routes de l'équipe, avec les 3 rôles et sans compte, en GET et en POST : 180 cas, tous conformes.

Ces tests ont été faits par des scripts écrits et lancés par l'IA (voir « Usage de l'IA »). Les écrans en attente ont aussi été essayés avec une version **simulée** de la partie de 3957. Cela ne remplace pas le vrai test : il faudra les refaire à la main, chacun sur la partie de l'autre.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

Reste à faire : fusionner la partie de 3957, compléter le `README` (e-mails simulés, compte non vérifié) et `schema.sql`, puis fusionner dans `main`.

**Adresse du dernier commit :** https://github.com/T5iory/animalerie/commit/b6bb755 (branche `Dev-Sanda`, provisoire : à remplacer après la fusion dans `main`)

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 | Claude Code | Bloquer certaines actions avant vérification de l'adresse, et garder l'ancienne adresse jusqu'à la confirmation | Essayé avec une version simulée de la partie de 3957 | … |
| 5 | Claude Code | Écrire et lancer les tests des droits (3 rôles, GET et POST) | Résultats notés à l'étape 5 | … |
| 1, 3, 4 et documents | Claude Code | Générer le reste de la partie de 4364 : écrans, routes, données de démo, commits et ce fichier | Pages ouvertes, accès testés avec les 3 rôles | Menu refait à la demande de 4364 |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

En ajoutant « Journal » au menu de l'administrateur, l'IA a fait passer le menu à la ligne. Elle a vérifié que plus rien n'était coupé et a considéré que c'était bon. Mais en ouvrant la page dans le navigateur, 4364 a vu que « Corbeille » se retrouvait seule sur une deuxième ligne : ça marchait, mais ce n'était pas présentable. Le menu a été refait sur deux étages (logo et compte en haut, menu en dessous). Un test automatique ne voit pas tout : il faut regarder l'écran soi-même.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | … | Partie de 4364 : écrans des étapes 1 à 4, droits, routes, données de démo ; tests des droits ; fiche `docs/niveau3-interfaces.md` pour 3957 | Partie de 3957 (tables, jetons, e-mails, journal, historique), relecture croisée, tests de l'étape 5, `README` | La moitié de 4364 ne peut pas être testée pour de vrai sans celle de 3957 |
| … | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 3957) | … |
| Membre 2 (ETU 4364) | Écrans (mot de passe oublié, journal, historique), blocage avant vérification, changement d'adresse, droit `journal.voir`, routes, données de démo. Code écrit avec l'aide de l'IA |

---

## Bilan de la partie 1

**Points réussis :**

- Le journal est réservé à l'administrateur et un vendeur ne peut pas changer un statut, même en envoyant la requête à la main.
- Le travail est coupé en deux parties claires : la fiche `docs/niveau3-interfaces.md` dit ce que chacun doit fournir à l'autre.

**Difficultés principales :**

- Les deux moitiés dépendent l'une de l'autre : les écrans sont prêts, mais on ne peut pas encore les essayer avec de vrais jetons.
- … (à compléter par le binôme)

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** … (à écrire vous-mêmes, par exemple : pourquoi hacher un jeton, ou pourquoi cacher un bouton ne suffit pas)

**Points à reprendre avec l'enseignant :** … (à compléter par le binôme)
