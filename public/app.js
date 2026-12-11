// Patte & Compagnie — retour visuel à l'envoi d'un formulaire.
// Le bouton est désactivé et affiche « Enregistrement… » : l'utilisateur voit que
// l'action est en cours et ne clique pas deux fois. Ce n'est qu'un confort :
// la vraie protection contre le double envoi est côté serveur (jeton à usage unique).
var contenusInitiaux = new WeakMap(); // contenu d'origine des boutons (texte et icône)

function bloquerEnvoi(formulaire) {
	var bouton = formulaire.querySelector('button[type="submit"][data-chargement]');
	formulaire.dataset.envoye = '1';
	if (bouton) {
		contenusInitiaux.set(bouton, Array.from(bouton.childNodes));
		bouton.setAttribute('aria-disabled', 'true');
		bouton.textContent = bouton.getAttribute('data-chargement');
	}
}

function debloquerEnvoi(formulaire) {
	var bouton = formulaire.querySelector('button[type="submit"][data-chargement]');
	delete formulaire.dataset.envoye;
	if (bouton && contenusInitiaux.has(bouton)) {
		bouton.replaceChildren.apply(bouton, contenusInitiaux.get(bouton));
		bouton.removeAttribute('aria-disabled');
	}
}

document.addEventListener('submit', function (evenement) {
	var formulaire = evenement.target;
	var parReseau = formulaire.hasAttribute('data-envoi-reseau') && window.fetch && window.DOMParser;
	if (!parReseau && !formulaire.querySelector('button[type="submit"][data-chargement]')) {
		return;
	}
	if (formulaire.dataset.envoye === '1') {
		evenement.preventDefault();
		return;
	}
	bloquerEnvoi(formulaire);
	if (parReseau) {
		evenement.preventDefault();
		envoyerParReseau(formulaire);
	}
});

// Retour arrière : le navigateur peut réafficher la page depuis son cache, avec le
// bouton resté sur « Enregistrement… » et le formulaire bloqué. On le remet à neuf.
// (Un nouvel envoi reste sans danger : le serveur refuse un jeton déjà utilisé.)
window.addEventListener('pageshow', function (evenement) {
	if (evenement.persisted) {
		document.querySelectorAll('form[data-envoye="1"]').forEach(debloquerEnvoi);
	}
});

// ---------- Perte de connexion ----------
// Le bandeau suit l'état signalé par le navigateur. Cet état n'est qu'un indice (on peut
// être relié au Wi-Fi sans Internet) : c'est l'échec de l'envoi qui fait foi, plus bas.
var zoneReseau = document.getElementById('hors-ligne');
function afficherEtatReseau() {
	if (zoneReseau) {
		zoneReseau.querySelector('p').hidden = navigator.onLine;
	}
}
window.addEventListener('online', afficherEtatReseau);
window.addEventListener('offline', afficherEtatReseau);
afficherEtatReseau();

// Formulaires sensibles (attribut data-envoi-reseau : nouvelle vente, nouveau client).
// Envoyés par fetch : si le réseau coupe, la page reste là, avec la saisie. « Réessayer »
// renvoie le formulaire tel quel, donc avec LE MÊME jeton : si le premier envoi était en
// fait arrivé, le serveur reconnaît le jeton et ne crée rien une deuxième fois.
// Sans JavaScript, le formulaire s'envoie normalement.
var DELAI_ENVOI = 20000;

function envoyerParReseau(formulaire) {
	var coupure = new AbortController();
	var minuteur = setTimeout(function () { coupure.abort(); }, DELAI_ENVOI);
	effacerErreurs(formulaire);

	fetch(formulaire.action, {
		method: 'POST',
		body: new URLSearchParams(new FormData(formulaire)),
		headers: { 'Accept': 'application/json, text/html', 'X-Requested-With': 'fetch' },
		signal: coupure.signal
	}).then(function (reponse) {
		var estJson = (reponse.headers.get('Content-Type') || '').indexOf('application/json') === 0;
		// 422 = saisie à corriger. Tout autre code d'erreur, ou session expirée (renvoi vers
		// la page de connexion) : on garde la page et la saisie.
		var sessionExpiree = reponse.redirected && new URL(reponse.url).pathname === '/connexion';
		if ((!reponse.ok && reponse.status !== 422) || sessionExpiree) {
			throw new Error('serveur');
		}
		return estJson
			? reponse.json().then(function (resultat) { traiterJson(formulaire, resultat); })
			: reponse.text().then(function (html) { remplacerPage(html, reponse); });
	}).catch(function (erreur) {
		debloquerEnvoi(formulaire);
		afficherEchec(formulaire, erreur.message === 'serveur' ? zoneReseau.dataset.erreur : zoneReseau.dataset.echec, true);
	}).finally(function () {
		clearTimeout(minuteur);
	});
}

// Réponse JSON : { statut: 'ok' | 'doublon', url } ou { statut: 'erreur', message, erreurs: { champ: texte } }
function traiterJson(formulaire, resultat) {
	if (resultat.statut === 'ok' || resultat.statut === 'doublon') {
		window.location.assign(resultat.url);
		return;
	}
	debloquerEnvoi(formulaire);
	var erreurs = resultat.erreurs || {};
	var orphelines = [];
	Object.keys(erreurs).forEach(function (nom) {
		var champ = formulaire.elements[nom];
		if (!champ || !champ.closest) {
			orphelines.push(erreurs[nom]); // « lignes » : concerne plusieurs champs à la fois
			return;
		}
		var texte = document.createElement('p');
		texte.className = 'erreur-champ';
		texte.id = 'err-' + nom;
		texte.textContent = erreurs[nom];
		champ.setAttribute('aria-invalid', 'true');
		champ.setAttribute('aria-describedby', texte.id);
		champ.insertAdjacentElement('afterend', texte);
	});
	afficherEchec(formulaire, [resultat.message || zoneReseau.dataset.champs].concat(orphelines).join(' '), false);
}

// Réponse HTML (page d'arrivée après redirection, ou formulaire avec ses erreurs) :
// seul le contenu principal est remplacé, ce qui garde les messages envoyés par le serveur.
function remplacerPage(html, reponse) {
	var page = new DOMParser().parseFromString(html, 'text/html');
	var contenu = document.getElementById('contenu');
	contenu.replaceChildren.apply(contenu, Array.from(page.getElementById('contenu').childNodes));
	document.title = page.title;
	if (reponse.redirected) {
		history.pushState(null, '', reponse.url);
	}
	activerRecherche();
	window.scrollTo(0, 0);
	contenu.focus({ preventScroll: true });
}

// L'adresse a été changée sans charger de page : au retour arrière, on recharge la bonne.
window.addEventListener('popstate', function () {
	window.location.reload();
});

function effacerErreurs(formulaire) {
	formulaire.querySelectorAll('.echec-envoi, .erreur-champ').forEach(function (element) { element.remove(); });
	formulaire.querySelectorAll('[aria-invalid]').forEach(function (champ) {
		champ.removeAttribute('aria-invalid');
		champ.removeAttribute('aria-describedby');
	});
}

function afficherEchec(formulaire, texte, avecReessai) {
	// Le modèle (icône, bouton, textes traduits) est dans layout.php
	var boite = document.getElementById('modele-echec').content.firstElementChild.cloneNode(true);
	boite.querySelector('.echec-texte').textContent = texte; // textContent : jamais de HTML venu d'une réponse
	var bouton = boite.querySelector('button');
	if (avecReessai) {
		bouton.addEventListener('click', function () { formulaire.requestSubmit(); });
	} else {
		bouton.remove();
	}
	formulaire.prepend(boite);
	boite.focus();
	boite.scrollIntoView({ block: 'center' });
}

// Recherche avec délai de déclenchement : la liste est rechargée 400 ms après la
// dernière frappe (pas une requête par lettre). Le formulaire reste en GET : la
// recherche, les filtres et le tri restent dans l'adresse ; la page repart à 1.
// Sans JavaScript, le bouton « Filtrer / Rechercher » fait la même chose.
var DELAI_RECHERCHE = 400;
function activerRecherche() {
	document.querySelectorAll('input[data-recherche-auto]').forEach(activerChampRecherche);
}
function activerChampRecherche(champ) {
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
}
activerRecherche();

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
