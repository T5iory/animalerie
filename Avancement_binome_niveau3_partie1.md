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
| 1 | Mot de passe oublié | En cours | … (code écrit le 11/12/2026) |
| 2 | Vérification de l'adresse e-mail | En cours | … (code écrit le 11/12/2026) |
| 3 | Journal des actions sensibles | En cours | … (code écrit le 11/12/2026) |
| 4 | Historique des changements de statut des commandes | En cours | … (code écrit le 11/12/2026) |
| 5 | Tests de sécurité de la partie 1 | En cours | … (code écrit le 11/12/2026) |
| 6 | Jalon de la partie 1 | À faire | … |

**État au 11/12/2026 :** les deux parties sont écrites et fonctionnent ensemble (testé par script). Une case cochée veut dire « la fonction marche ». Les étapes restent « En cours » tant que la relecture croisée et les tests à la main ne sont pas faits. Le code de la partie de 3957 a été généré par l'IA : 3957 doit le relire et savoir l'expliquer.

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | 4364 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | les deux (4364 : texte de l'e-mail ; 3957 : code généré par l'IA, à relire) |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | 4364 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | les deux (même texte et même durée de réponse) |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |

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
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/2026 | les deux |
| Renvoi possible du lien | [x] | 11/12/2026 | 4364 (3 liens par heure au maximum) |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | 4364 (blocage et bandeau) |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026 | les deux |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | 4364 |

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
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Connexions échouées enregistrées | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | 4364 |
| Changements de rôle enregistrés | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | 4364 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | les deux (4364 : écran ; 3957 : requête) |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | les deux (vérifié dans la table `audit_log`) |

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
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | 4364 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 09/12/2026 | 3957 |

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
| Jeton de réinitialisation expiré | Refusé avec un message clair | **Conforme** le 11/12/2026 : « Ce lien a expiré : il était valable 30 minutes. » (code 410), en GET et en POST |
| Jeton de réinitialisation déjà utilisé | Refusé | **Conforme** le 11/12/2026 : « Ce lien a déjà servi » (code 410), mot de passe inchangé |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | **Conforme** le 11/12/2026, après correction : même page, et même durée (environ 300 ms). Avant, l'adresse connue répondait en 6 ms et l'inconnue en 2 ms |
| Plusieurs demandes rapprochées | Limite appliquée | **Conforme** le 11/12/2026 : 4e demande refusée avec un message pour une même session ; pour une même adresse, plus aucun e-mail après 3 liens |
| Accès au journal avec un compte non administrateur | Refus (403) | **Conforme** le 11/12/2026 : 403 pour le vendeur et le gestionnaire, et renvoi vers la connexion sans compte |
| Changement de statut non autorisé par un utilisateur | Refus | **Conforme** le 11/12/2026 : requête POST envoyée par un vendeur → 403, statut inchangé dans la base |

**Autres tests réalisés (11/12/2026) :**

- Transition interdite (annulée → payée) : refusée avec un message, statut inchangé.
- Demande de réinitialisation envoyée sans jeton CSRF : refusée (403).
- Droits sur les routes de l'équipe, avec les 3 rôles et sans compte, en GET et en POST : 184 cas, tous conformes.
- Compte non vérifié : vente et changement de mot de passe refusés (403), puis débloqués après le clic sur le lien.
- Changement d'adresse : l'ancienne marche jusqu'à la confirmation, puis la nouvelle. Si un autre compte prend l'adresse entre-temps, le changement est refusé.
- Journal : recherche de `password`, `token`, des mots de passe tapés et des jetons dans `audit_log` → aucun résultat.

Ces tests ont été faits par des scripts écrits et lancés par l'IA (voir « Usage de l'IA »). Il faut encore les refaire à la main, chacun sur la partie de l'autre.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

Reste à faire : relecture croisée, répétition de la démonstration, puis fusion dans `main`.

**Adresse du dernier commit :** https://github.com/T5iory/animalerie/commit/b6bb755 (branche `Dev-Sanda`, provisoire : à remplacer après la fusion dans `main`)

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 | Claude Code | Bloquer certaines actions avant vérification de l'adresse, et garder l'ancienne adresse jusqu'à la confirmation | Parcours complet testé par script | Aucune pour l'instant |
| 5 | Claude Code | Écrire et lancer les tests des droits (3 rôles, GET et POST) | Résultats notés à l'étape 5 | Aucune pour l'instant |
| 1, 3, 4 et documents | Claude Code | Générer le reste de la partie de 4364 : écrans, routes, données de démo, commits et ce fichier | Pages ouvertes, accès testés avec les 3 rôles | Menu refait à la demande de 4364 |
| 1 à 4 | Claude Code | Écrire la partie de 3957 : tables et migration, jetons, e-mails simulés, journal, historique des statuts | Parcours complet testé par script ; migration essayée sur une copie de la base | Ligne en double dans `OrderModel.php` retirée à la main avant la reprise |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

En ajoutant « Journal » au menu de l'administrateur, l'IA a fait passer le menu à la ligne. Elle a vérifié que plus rien n'était coupé et a considéré que c'était bon. Mais en ouvrant la page dans le navigateur, 4364 a vu que « Corbeille » se retrouvait seule sur une deuxième ligne : ça marchait, mais ce n'était pas présentable. Le menu a été refait sur deux étages (logo et compte en haut, menu en dessous). Un test automatique ne voit pas tout : il faut regarder l'écran soi-même.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Environ 3 h, parties 1 et 2 ensemble (8 h 40 à 11 h 35) | Partie de 3957 : tables, jetons, e-mails simulés, journal, historique. Partie de 4364 : écrans des étapes 1 à 4, droits, routes, données de démo ; tests des droits ; fiche `docs/niveau3-interfaces.md` pour 3957 | Relecture croisée, tests à la main, répétition de la démonstration, fusion dans `main` | La fusion de 10:57 sur `devTsiory` avait laissé une erreur de syntaxe dans `OrderModel.php` (corrigée) |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 3957) | Transitions de statut côté serveur (niveau 2), fusion des branches. Partie prévue pour 3957 : tables, jetons, e-mails simulés, journal, historique, `README` ; code écrit avec l'aide de l'IA |
| Membre 2 (ETU 4364) | Écrans (mot de passe oublié, journal, historique), blocage avant vérification, changement d'adresse, droit `journal.voir`, routes, données de démo. Code écrit avec l'aide de l'IA |

---

## Bilan de la partie 1

**Points réussis :**

- Le journal est réservé à l'administrateur et un vendeur ne peut pas changer un statut, même en envoyant la requête à la main.
- Le travail est coupé en deux parties claires : la fiche `docs/niveau3-interfaces.md` dit ce que chacun doit fournir à l'autre.

**Difficultés principales :**

- Les deux moitiés dépendent l'une de l'autre : les écrans ne pouvaient pas être essayés pour de vrai avant l'arrivée des tables et des jetons.
- Un message identique ne suffit pas : le temps de réponse montrait encore si une adresse avait un compte. Il a fallu fixer la durée de la réponse.
- Il faut comprendre du code que l'on n'a pas écrit soi-même : la relecture des deux parties reste à faire avant la démonstration.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :**

*Brouillon à reformuler avec vos mots :* cacher un bouton ne protège rien. Un vendeur ne voit pas le bouton « Annuler la vente », mais il peut envoyer la même requête sans passer par la page. C'est donc le serveur qui doit vérifier le rôle à chaque requête. Si le rôle ne convient pas, il répond 403 et la base ne change pas.

**Points à reprendre avec l'enseignant :**

- Après une réinitialisation du mot de passe, faut-il fermer les sessions déjà ouvertes sur les autres appareils, et comment faire simplement ?
- Combien de temps faut-il garder les lignes du journal, qui contiennent des adresses IP ?
- Dans un vrai projet, comment envoyer de vrais e-mails sans mettre le mot de passe de la messagerie dans le dépôt ?
