#!/bin/bash
# Tests de la v2 des ventes.
#   bash tests/v2_ventes.sh                 compare avec la référence
#   bash tests/v2_ventes.sh --enregistrer   refait la référence
source "$(dirname "$0")/outils.sh"
MODE=$1
REFERENCE=$RACINE/tests/reference/v2_ventes
URL=/api/v2/ventes

# L'article 1 est choisi deux fois : 2 + 1 = 3
VALIDE='{"customer_id":1,"statut":"en_cours","lignes":[{"product_id":1,"quantite":2},{"product_id":2,"quantite":1},{"product_id":1,"quantite":1}]}'

debut

# Dans la base neuve, la première vente créée a l'id 21
tester liste               GET    $URL
tester une_vente           GET    $URL/1
tester introuvable         GET    $URL/99999
tester stock_avant         GET    /api/v2/articles/1
tester creation            POST   $URL "$VALIDE"
tester stock_apres_vente   GET    /api/v2/articles/1
tester payee               PUT    $URL/21 '{"statut":"payee"}'
tester retour_interdit     PUT    $URL/21 '{"statut":"en_cours"}'
tester statut_inconnu      PUT    $URL/21 '{"statut":"abc"}'
tester put_introuvable     PUT    $URL/99999 '{"statut":"payee"}'
tester suppression         DELETE $URL/21
tester deja_supprimee      DELETE $URL/21
tester stock_remis         GET    /api/v2/articles/1
tester validation          POST   $URL '{"customer_id":999,"statut":"abc","lignes":[]}'
tester stock_insuffisant   POST   $URL '{"customer_id":1,"statut":"payee","lignes":[{"product_id":1,"quantite":9000}]}'
tester quantite_invalide   POST   $URL '{"customer_id":1,"statut":"payee","lignes":[{"product_id":1,"quantite":1.5}]}'
tester type_inattendu      POST   $URL '{"customer_id":[],"statut":[],"lignes":"abc"}'
tester json_invalide       POST   $URL "pas du json"
tester verbe_interdit      PATCH  $URL/1
tester page_2              GET    "$URL?page=2&limite=5"
tester page_trop_grande    GET    "$URL?page=999"
tester limite_zero         GET    "$URL?limite=0"
tester filtre_payee        GET    "$URL?statut=payee&limite=100"
tester filtre_invalide     GET    "$URL?statut=abc"

fin
