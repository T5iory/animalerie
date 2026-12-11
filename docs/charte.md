# Charte graphique — Patte & Compagnie

Animalerie à Antananarivo. Deux publics : les **clients** (site public, catalogue, panier) et l'**équipe** (vendeur, gestionnaire, administrateur).
Ton général : chaleureux, simple, rassurant. Le site doit donner envie (photos d'animaux) sans gêner le travail de l'équipe (écrans sobres, tableaux lisibles).

## Logo

- Fichier : `public/logo.svg` (vectoriel, net à toutes les tailles).
- Une patte verte (couleur principale) avec un coussinet ambre (accent), sur un disque blanc.
- Toujours accompagné du nom « Patte & Compagnie » dans l'en-tête. Taille minimale : 32 px.

## Couleurs

| Rôle | Variable CSS | Valeur | Usage | Contraste mesuré |
|---|---|---|---|---|
| Principale | `--primaire` | `#2E7D5B` vert forêt | boutons principaux, liens, en-tête | blanc dessus 5,00:1 · sur fond blanc 5,00:1 |
| Principale foncée | `--primaire-fonce` | `#1B4D3A` | titres, survol, colonne triée | blanc dessus 9,68:1 · sur en-tête de tableau 8,43:1 |
| Accent | `--accent` | `#F2A900` ambre/miel | boutons secondaires, badges, onglet actif | texte foncé dessus 7,86:1 (**jamais de texte blanc** : 2,01:1) |
| Texte | `--texte` | `#1F2328` | texte courant | 15,80:1 sur blanc |
| Texte secondaire | `--muted` | `#5B6168` | aides, dates, compteurs | 6,26:1 sur blanc · 5,95:1 sur le fond |
| Fond | `--fond` | `#FAF9F6` blanc cassé | fond des pages | — |
| Succès | `--succes` | `#1E7E34` | messages de succès, étiquette « En stock » | 4,59:1 sur son fond clair |
| Erreur | `--danger` | `#C62828` | messages d'erreur, bouton Supprimer | 5,62:1 sur blanc · 4,92:1 sur son fond clair |
| Alerte | `--alerte-texte` | `#8A6100` | « Stock bas », « Plus que N » | 5,07:1 sur son fond clair |
| Information | `--info` | `#1565C0` | messages d'information | 5,75:1 sur blanc |

Les valeurs « mesurées » viennent d'un relevé fait dans le navigateur le 09/12/2026 (voir l'étape 9 de l'avancement) : 723 textes sur 17 écrans, minimum relevé **4,59:1**, aucun texte sous le seuil WCAG AA (4,5:1 ; 3:1 pour le gros texte).

## Typographie

- Police : celle du système (`system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", Arial, sans-serif`). Aucun téléchargement, lecture familière sur chaque appareil.
- Échelle : texte 1 rem (16 px), petit texte 0,875 rem, titres h3 1,25 rem · h2 1,56 rem · h1 1,95 rem.
- Titres en gras, couleur principale foncée. Pas de texte en capitales sur plusieurs lignes.

## Composants

### Boutons : trois niveaux

| Niveau | Classe | Aspect | Quand l'utiliser |
|---|---|---|---|
| 1. Principal | `.bouton` | plein vert, texte blanc | l'action attendue de l'écran : « Enregistrer », « + Nouvelle vente » |
| 2. Secondaire | `.bouton.secondaire` (`.accent` est un alias) | plein ambre, texte foncé | actions d'appoint : « Filtrer », « Annuler », « Modifier » |
| 3. Danger | `.bouton.danger` | plein rouge, texte blanc | actions destructrices : « Supprimer », « Annuler la vente » |

- Les actions de ligne dans les tableaux (« Voir », « Modifier », « Supprimer ») sont des **liens texte**, pas des boutons, pour ne pas surcharger les tableaux.
- Sur fond sombre (bannière d'accueil, en-tête public), le bouton secondaire peut prendre une **variante à contour blanc** (`.bouton-principal`, `.bouton-lien`) : c'est le même niveau 2, adapté au fond.
- Zone cliquable minimale : 44 × 44 px. Pendant l'envoi d'un formulaire, le bouton affiche « Enregistrement… » et ne réagit plus.

### Champs de formulaire

- Libellé au-dessus du champ, astérisque `*` pour les champs obligatoires, rappelé en tête de formulaire.
- Contour gris `#7D8590` (3,73:1, au-dessus du minimum de 3:1 pour un composant) ; contour de focus vert foncé.
- En erreur : contour rouge, message **sous le champ**, précédé de l'icône d'alerte, relié au champ (`aria-describedby`) ; résumé en haut du formulaire. La saisie est conservée.

### Tableaux

- En-tête vert très clair, colonne triée en gras, soulignée et marquée ▲ / ▼ (le tri ne repose pas sur la couleur seule).
- Sur téléphone, le tableau défile horizontalement dans sa carte : la page elle-même ne déborde jamais.
- Pagination de 10 lignes, avec « Page X / Y — N élément(s) ».

### Cartes et messages

- Cartes blanches, coins arrondis 12 px, ombre légère.
- Message = icône + texte + couleur : coche pour le succès, triangle pour l'erreur ou l'alerte, « i » pour l'information. Jamais la couleur seule.
- Liste vide : icône, phrase qui explique pourquoi, et un bouton vers l'action utile (« Enregistrer la première vente »).

## Icônes

- **Aucun emoji** à l'écran : leur dessin change selon l'appareil et fait peu professionnel.
- Icônes au trait, en SVG, toutes dans `app/utils/icones.php` et affichées par `icone('alerte')`. Elles sont écrites dans la page : rien à télécharger, elles s'affichent donc aussi hors ligne.
- Elles prennent la couleur et la taille du texte voisin. Elles sont décoratives : le texte à côté porte toujours le sens.

## Ton des messages

- On vouvoie, on parle simplement, sans jargon technique.
- Un message d'erreur dit **ce qui ne va pas** et **comment corriger**, avec un exemple :
  « Numéro de téléphone invalide : 8 à 15 chiffres, espaces et + ( ) . - acceptés (ex. 034 12 345 67). »
- Un message de succès dit ce qui a été fait : « Vente n° 12 enregistrée. Le stock a été mis à jour. »
- Un refus dit pourquoi : « Votre rôle ne permet pas cette action. »
- Jamais de message technique (nom de fichier, requête SQL, trace PHP) à l'écran : les erreurs inattendues affichent « Une erreur est survenue » et sont écrites dans `app/log/`.

## Photos

- Uniquement de vraies photographies sous licence libre (Wikimedia Commons : CC0, domaine public, CC BY, CC BY-SA). Aucune image générée par IA.
- Auteur, licence et source de chaque photo sur la page `/credits-photos`.
