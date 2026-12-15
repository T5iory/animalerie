#!/bin/bash
# Tests de la v1 des articles.
#   bash tests/v1_articles.sh                 compare avec la référence
#   bash tests/v1_articles.sh --enregistrer   refait la référence
source "$(dirname "$0")/outils.sh"
MODE=$1
REFERENCE=$RACINE/tests/reference/v1_articles
URL=/api/v1/articles

VALIDE='{"nom":"Harnais","prix":15000,"stock":4,"seuil_alerte":2,"category_id":2,"disponible":1}'
MODIFIE='{"nom":"Harnais","prix":18000,"stock":3,"seuil_alerte":2,"category_id":2,"disponible":0}'
INVALIDE='{"nom":"","prix":-5}'

debut

# Dans la base neuve, le premier article créé a l'id 23
tester liste            GET    $URL
tester un_article       GET    $URL/1
tester introuvable      GET    $URL/99999
tester creation         POST   $URL "$VALIDE"
tester modification     PUT    $URL/23 "$MODIFIE"
tester put_introuvable  PUT    $URL/99999 "$VALIDE"
tester suppression      DELETE $URL/23
tester deja_supprime    DELETE $URL/23
tester validation       POST   $URL "$INVALIDE"
tester json_invalide    POST   $URL "pas du json"
tester type_inattendu   POST   $URL '{"nom":[],"prix":[]}'
tester verbe_interdit   PATCH  $URL/1
tester version_inconnue GET    /api/v9/articles

fin
