# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | ANDRIAMANANTENASOA Tsiory Niry-Avo |
| ETU 1 (numéro étudiant du membre 1) | 3957 |
| Membre 2 (nom, prénom) | RAVELOMANANTSOA Ny Sanda Itokiana |
| ETU 2 (numéro étudiant du membre 2) | 4364 |
| Contexte choisi (gargote, papeterie, autre) | autre : animalerie |
| Nom du projet | Patte & Compagnie |
| Adresse du dépôt Git | https://github.com/T5iory/animalerie |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :**

- Les tests de sécurité de la partie 1 passent par script, mais pas encore à la main : la dernière case reste ouverte.
- La relecture croisée de la partie 1 n'est pas faite.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | En cours | … (code écrit le 11/12/2026) |
| 2 | Alertes du tableau de bord | En cours | … (code écrit le 11/12/2026) |
| 3 | Préférences de l'utilisateur | En cours | … (code écrit le 11/12/2026) |
| 4 | Gestion de la perte de connexion | En cours | … (code écrit le 11/12/2026) |
| 5 | Contrôle qualité final | En cours | … (code écrit le 11/12/2026) |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

**État au 11/12/2026 :** les deux parties sont écrites et fonctionnent ensemble (testé par script). Une case cochée veut dire « la fonction marche ». Les étapes restent « En cours » tant que la relecture croisée et les tests à la main ne sont pas faits. Le code de la partie de 3957 a été généré par l'IA : 3957 doit le relire et savoir l'expliquer.

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11/12/2026 | 4364 |
| Restauration d'un élément | [x] | 09/12/2026 | 4364 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | les deux (4364 : écran ; 3957 : transaction) |
| Restauration et suppression définitive écrites dans le journal | [x] | 11/12/2026 | les deux |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | 4364 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Quand on supprime un client, ses ventes ne sont pas supprimées : elles restent dans la base. Il n'y a donc rien à restaurer en plus, le client retrouve tout son historique. Testé le 11/12/2026 : le client n° 1 a le même nombre de ventes avant et après.

Pour la suppression définitive, on **refuse** si l'élément figure dans une vente. Sinon, la vente n'aurait plus de client ou plus d'article. Un message donne le nombre de ventes concernées.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

**Non.** Une suppression définitive ne peut pas être annulée. Si elle est automatique, une erreur découverte trop tard ne peut plus être corrigée. L'administrateur vide donc la corbeille lui-même, élément par élément, après une page de confirmation. L'inconvénient : la corbeille peut grossir si personne ne s'en occupe.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | les deux (4364 : carte et champ « seuil » ; 3957 : requête) |
| Alerte de commandes en retard | [x] | 11/12/2026 | les deux (4364 : carte ; 3957 : requête) |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | 4364 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | les deux |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : **propre à chaque article**, 5 par défaut. Avoir 5 sacs de croquettes est peu, mais avoir un seul chiot est normal. Le gestionnaire le règle dans le formulaire de l'article (colonne `products.seuil_alerte`).
- Critère d'une commande en retard : statut « en cours » depuis plus de **48 heures**.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT p.id, p.nom, p.stock, p.seuil_alerte
FROM products p
WHERE p.deleted_at IS NULL AND p.stock <= p.seuil_alerte
ORDER BY p.seuil_alerte - p.stock DESC, p.nom ASC
LIMIT 10;
```

Vérifié le 11/12/2026 : le tableau de bord affiche 4 articles en stock bas et 2 ventes en retard ; les listes `/articles?stock=bas` et `/ventes?retard=1` en contiennent autant.

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 11/12/2026 | 4364 (français et malgache) |
| Activation et désactivation des notifications | [x] | 11/12/2026 | les deux |
| Préférences enregistrées côté serveur | [x] | 11/12/2026 | 3957 (code généré par l'IA, à relire) |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 11/12/2026 | les deux (testé avec deux sessions séparées) |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Un fichier PHP par langue : `app/lang/fr.php` et `app/lang/mg.php`. Chaque fichier contient un tableau `clé => texte`, et la fonction `t('clé')` va chercher le bon texte.

- C'est simple : pas de bibliothèque à installer.
- Les textes d'une langue sont tous au même endroit, donc faciles à relire.
- S'il manque une traduction, le texte français s'affiche.

Seuls les textes principaux sont traduits (menu, titres, boutons, messages, tableau de bord). Les libellés des formulaires restent en français.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 11/12/2026 | 4364 |
| Saisie du formulaire conservée après l'échec | [x] | 11/12/2026 | 4364 |
| Bouton pour réessayer | [x] | 11/12/2026 | 4364 |
| Détection de l'état en ligne ou hors ligne | [x] | 11/12/2026 | 4364 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11/12/2026 | les deux (4364 : bouton « Réessayer » ; 3957 : jeton en base) |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Test du 11/12/2026, par un script qui pilote le navigateur Chromium et coupe le réseau :

| Situation | Résultat |
|---|---|
| Envoi d'une vente hors ligne | Message clair, saisie conservée, rien n'est créé |
| Réseau rétabli, puis « Réessayer » | Une seule vente créée |
| Vente enregistrée mais réponse perdue, puis « Réessayer » | Toujours une seule vente, stock baissé une seule fois |
| Double clic sur le bouton | Une seule vente |

À refaire à la main par le binôme avec l'onglet Réseau du navigateur (« Hors ligne »).

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

1. Le réseau peut couper **après** l'enregistrement : la vente existe, mais le navigateur n'a pas reçu la réponse et croit que tout a échoué.
2. Si l'utilisateur renvoie le formulaire, le serveur reçoit une deuxième demande identique et peut créer une deuxième vente.
3. Pour l'éviter, le formulaire contient un jeton unique et « Réessayer » renvoie le même : le serveur voit que le jeton a déjà servi et ne crée rien.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

Détail au 11/12/2026 :

- **Secrets :** recherche par script dans les fichiers du projet, rien trouvé. `config.php` et `storage/` sont ignorés par Git. L'ancien historique Git n'a pas été fouillé.
- **Droits :** 184 cas testés par script (3 rôles et sans compte, en GET et en POST), tous conformes.
- **Base :** `php scripts/init_db.php` recrée tout. Les deux migrations ont été essayées sur une copie d'une base du niveau 2 : aucune vente ni aucun client perdu.

**Faiblesses connues du projet, expliquées honnêtement :**

- Les e-mails sont simulés dans un fichier : personne ne les reçoit vraiment.
- « Mot de passe oublié » marche pour l'équipe, pas pour les clients du site.
- Après une réinitialisation du mot de passe, les sessions déjà ouvertes ailleurs ne sont pas fermées.
- La limite de tentatives de connexion est gardée en session : en effaçant ses cookies, on repart de zéro.
- La traduction en malgache est partielle et doit être relue.
- Les tests ont été faits par des scripts, pas encore à la main par le binôme.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

Reste à faire : relecture croisée, note de recherche (doublons, traduction, hors ligne), puis fusion dans `main`.

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

À jouer ensemble, à la main. Chaque point a déjà marché par script ; on coche quand le binôme l'a fait lui-même.

**Adresse du dernier commit :** … (à noter après la fusion dans `main`)

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 4 | Claude Code | Envoyer les formulaires sans perdre la saisie ni créer de doublon quand le réseau coupe | Coupure simulée dans Chromium, nombre de ventes vérifié dans la base | Aucune pour l'instant |
| 3 | Claude Code | Faire la fonction `t()` et les textes en français et en malgache | Langue gardée après reconnexion dans une autre session | Aucune pour l'instant |
| 1, 2, 5 et documents | Claude Code | Générer le reste de la partie de 4364 : corbeille, alertes, icônes, données de démo, maquettes, tests, commits et ce fichier | Nombres comparés avec les listes, droits testés avec les 3 rôles | Emojis retirés et menu refait à la demande de 4364 |
| 2, 3, 4 | Claude Code | Écrire la partie de 3957 : tables et migration, alertes, préférences, notifications, jeton en base, réponses JSON, `README` | Parcours complet et coupure de réseau testés par script | Aucune pour l'instant |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA avait mis des emojis partout dans les pages (menu, messages, bandeau hors ligne). Le code marchait, mais en regardant l'écran, 4364 a trouvé que ce n'était pas professionnel. Ils ont été remplacés par des icônes dessinées en SVG dans le code, qui s'affichent aussi sans Internet. La règle « aucun emoji » a été ajoutée à la charte.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

*Brouillon à reformuler avec vos mots :* quand le réseau coupe, on ne sait pas si le serveur a reçu la demande. Le jeton unique est comme un numéro de ticket : si le même numéro revient, le serveur sait que c'est la même demande et montre la vente déjà créée au lieu d'en faire une autre. On dit que l'opération est « idempotente ».

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Environ 3 h, parties 1 et 2 ensemble (8 h 40 à 11 h 35) | Partie de 3957 : tables, alertes, préférences, notifications, jeton en base, JSON, `README`. Partie de 4364 : corbeille, alertes, traductions, préférences (écran), perte de connexion, icônes, menu, maquettes ; fusion des branches dans `devTsiory` par 3957 | Relecture croisée, tests à la main, note de recherche, répétition, fusion dans `main` | La fusion des branches avait cassé la liste des ventes (corrigé) |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 3957) | Fusion des branches. Partie prévue pour 3957 : tables, requêtes des alertes, préférences, notifications, jeton en base, réponses JSON, `README` ; code écrit avec l'aide de l'IA |
| Membre 2 (ETU 4364) | Corbeille, carte « Alertes », filtre de stock bas, traductions, écran des préférences, perte de connexion, icônes, menu, maquettes. Code écrit avec l'aide de l'IA |

---

## Bilan final du projet

**Points réussis :**

- Une coupure de réseau ne fait plus perdre la saisie et ne crée pas de doublon.
- Le nombre affiché dans l'alerte de stock est le même que dans la liste.
- Les deux moitiés du travail se branchent l'une sur l'autre grâce à une fiche commune (`docs/niveau3-interfaces.md`).

**Difficultés principales du projet :**

- Travailler à deux sur les mêmes fichiers : la fusion des branches a cassé la liste des ventes.
- Les écrans dépendaient des tables : il a fallu attendre les deux moitiés pour tester pour de vrai.
- Le projet contient maintenant beaucoup de code généré par l'IA : il faut le relire pour pouvoir l'expliquer.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**

*Brouillon à reformuler avec vos mots :*

- **Routes :** une route relie une adresse et une méthode à une fonction. Par exemple, `GET /ventes/nouvelle` affiche le formulaire et `POST /ventes` enregistre la vente.
- **Données envoyées :** on ne fait jamais confiance au navigateur. Le serveur revérifie le rôle, les quantités et les prix, et un jeton CSRF prouve que le formulaire vient bien de notre site.
- **Accès à la base :** les requêtes préparées évitent l'injection SQL. Une transaction enregistre tout ou rien : la vente, ses lignes, le stock et l'historique.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :**

- **Niveau 1 :** … (à écrire par le binôme)
- **Niveau 2 :** des demandes précises, par exemple le tri des ventes, deux indicateurs et un test de charge.
- **Niveau 3 :** un to-do détaillé et réparti entre nous, puis l'IA a écrit la plus grande partie du code. Notre rôle a été de donner les consignes, de regarder le résultat à l'écran et de demander des corrections (emojis, menu). Le risque est de ne pas comprendre tout le code : la relecture est l'étape qui nous reste.

**Points à reprendre avec l'enseignant :**

- Comment envoyer des alertes tous les jours à heure fixe, et pas seulement à la connexion ?
- Comment écrire de vrais tests automatisés pour une application FlightPHP ?
- Comment mieux organiser les branches Git pour éviter une fusion qui casse l'application ?
