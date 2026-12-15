#!/bin/bash
# Tests de la v2 des articles.
#   bash tests/v2_articles.sh                 compare avec la référence
#   bash tests/v2_articles.sh --enregistrer   refait la référence
source "$(dirname "$0")/outils.sh"
MODE=$1
REFERENCE=$RACINE/tests/reference/v2_articles
URL=/api/v2/articles

VALIDE='{"nom":"Harnais","prix":{"valeur":15000,"devise":"MGA"},"stock":4,"seuil_alerte":2,"category_id":2,"disponible":1}'
MODIFIE='{"nom":"Harnais","prix":{"valeur":18000,"devise":"MGA"},"stock":3,"seuil_alerte":2,"category_id":2,"disponible":0}'
INVALIDE='{"nom":"","prix":{"valeur":-5,"devise":"MGA"}}'

debut

# Dans la base neuve, le premier article créé a l'id 23
tester liste            GET    $URL
tester un_article       GET    $URL/1
tester introuvable      GET    $URL/99999
tester creation         POST   $URL "$VALIDE"
tester modification     PUT    $URL/23 "$MODIFIE"
tester retire           GET    "$URL?disponible=0"
tester put_introuvable  PUT    $URL/99999 "$VALIDE"
tester suppression      DELETE $URL/23
tester deja_supprime    DELETE $URL/23
tester validation       POST   $URL "$INVALIDE"
tester json_invalide    POST   $URL "pas du json"
tester type_inattendu   POST   $URL '{"nom":[],"prix":[]}'
tester verbe_interdit   PATCH  $URL/1
tester route_inconnue   GET    /api/v2/inconnu
tester page_2           GET    "$URL?page=2&limite=5"
tester page_trop_grande GET    "$URL?page=999"
tester limite_zero      GET    "$URL?limite=0"
tester disponible       GET    "$URL?disponible=1&limite=100"
tester filtre_invalide  GET    "$URL?disponible=abc"
tester devise_inconnue  POST   $URL '{"nom":"Harnais","prix":{"valeur":1,"devise":"EUR"},"stock":4,"seuil_alerte":2,"category_id":2}'
tester prix_format_v1   POST   $URL '{"nom":"Harnais","prix":15000,"stock":4,"seuil_alerte":2,"category_id":2}'

fin
