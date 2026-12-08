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
	bouton.setAttribute('aria-disabled', 'true');
	bouton.textContent = bouton.getAttribute('data-chargement');
});
