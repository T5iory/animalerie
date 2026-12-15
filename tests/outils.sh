#!/bin/bash
# Fonctions communes aux tests de l'API.
# Les tests utilisent une base neuve. La base de travail est remise à la fin.

RACINE=$(cd "$(dirname "$0")/.." && pwd)
SITE=http://localhost:8000
BDD=$RACINE/database/database.sqlite
COPIE=$RACINE/database/copie_avant_test.sqlite
RESULTAT=/tmp/resultat_test.txt
ERREURS=0

# Met la base de travail de côté et crée une base neuve
debut() {
	if ! curl -s -o /dev/null $SITE; then
		echo "Lancez d'abord le serveur : composer start"
		exit 1
	fi
	if [ -f "$COPIE" ]; then
		echo "Un test a été interrompu. Votre base est dans $COPIE : remettez-la d'abord."
		exit 1
	fi
	cp "$BDD" "$COPIE" || exit 1
	php "$RACINE/scripts/init_db.php" > /dev/null
}

# Remet la base de travail
fin() {
	mv "$COPIE" "$BDD"
	rm -f $RESULTAT
	echo "Erreurs : $ERREURS"
	[ $ERREURS -eq 0 ]
}

# tester NOM VERBE ADRESSE [CORPS]
# Compare le corps et le code HTTP avec le fichier tests/reference/.../NOM.txt
# Les dates changent à chaque fois : on les remplace par DATE.
tester() {
	curl -s -X "$2" "$SITE$3" -H "Content-Type: application/json" -d "$4" -w "\n%{http_code}\n" \
		| sed -E 's/[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9:]{8}/DATE/g' > $RESULTAT

	if [ "$MODE" = "--enregistrer" ]; then
		cp $RESULTAT "$REFERENCE/$1.txt"
		echo "enregistre : $1"
	elif diff "$REFERENCE/$1.txt" $RESULTAT; then
		echo "ok : $1"
	else
		echo "ERREUR : $1"
		ERREURS=$((ERREURS + 1))
	fi
}
