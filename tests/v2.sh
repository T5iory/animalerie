#!/bin/bash
# Lance les tests v2 de chaque ressource. Code de sortie 1 si l'un d'eux échoue.
cd "$(dirname "$0")" || exit 1
echec=0
for script in v2_ventes.sh v2_articles.sh; do
	echo "== $script"
	if [ -f "$script" ]; then
		bash "$script" || echec=1
	else
		echo "   pas encore écrit"
	fi
done
exit $echec
