// Patte & Compagnie — retour visuel à l'envoi d'un formulaire.
// Le bouton est désactivé et affiche « Enregistrement… » : l'utilisateur voit que
// l'action est en cours et ne clique pas deux fois. Ce n'est qu'un confort :
// la vraie protection contre le double envoi est côté serveur (jeton à usage unique).
document.addEventListener('submit', function (evenement) {
	var formulaire = evenement.target;
	var bouton = formulaire.querySelector('button[type="submit"][data-chargement]');
	if (!bouton) {
		return;
	}
	if (formulaire.dataset.envoye === '1') {
		evenement.preventDefault();
		return;
	}
	formulaire.dataset.envoye = '1';
	bouton.dataset.texteInitial = bouton.textContent;
	bouton.setAttribute('aria-disabled', 'true');
	bouton.textContent = bouton.getAttribute('data-chargement');
});

// Retour arrière : le navigateur peut réafficher la page depuis son cache, avec le
// bouton resté sur « Enregistrement… » et le formulaire bloqué. On le remet à neuf.
// (Un nouvel envoi reste sans danger : le serveur refuse un jeton déjà utilisé.)
window.addEventListener('pageshow', function (evenement) {
	if (!evenement.persisted) {
		return;
	}
	document.querySelectorAll('form[data-envoye="1"]').forEach(function (formulaire) {
		delete formulaire.dataset.envoye;
		var bouton = formulaire.querySelector('button[type="submit"][data-chargement]');
		if (bouton && bouton.dataset.texteInitial) {
			bouton.textContent = bouton.dataset.texteInitial;
			bouton.removeAttribute('aria-disabled');
		}
	});
});

// Recherche avec délai de déclenchement : la liste est rechargée 400 ms après la
// dernière frappe (pas une requête par lettre). Le formulaire reste en GET : la
// recherche, les filtres et le tri restent dans l'adresse ; la page repart à 1.
// Sans JavaScript, le bouton « Filtrer / Rechercher » fait la même chose.
var DELAI_RECHERCHE = 400;
document.querySelectorAll('input[data-recherche-auto]').forEach(function (champ) {
	var minuteur = null;
	var valeurInitiale = champ.value.trim();
	champ.addEventListener('input', function () {
		clearTimeout(minuteur);
		minuteur = setTimeout(function () {
			var valeur = champ.value.trim();
			// Rien de nouveau, ou une seule lettre (trop de résultats) : on n'envoie rien
			if (valeur === valeurInitiale || valeur.length === 1) {
				return;
			}
			sessionStorage.setItem('recherche-active', champ.id);
			champ.form.submit();
		}, DELAI_RECHERCHE);
	});
});

// Après le rechargement, le curseur revient à la fin du champ de recherche
(function () {
	var id = sessionStorage.getItem('recherche-active');
	sessionStorage.removeItem('recherche-active');
	var champ = id ? document.getElementById(id) : null;
	if (champ && champ.matches('input[data-recherche-auto]')) {
		champ.focus();
		var fin = champ.value.length;
		champ.setSelectionRange(fin, fin);
	}
})();
