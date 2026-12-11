<?php
/*
 * Page affichée par Tracy en mode production quand une erreur inattendue survient.
 * Volontairement autonome (pas de layout, pas de base de données) : elle doit
 * s'afficher même si c'est justement la base ou une vue qui est en panne.
 * Aucun détail technique : l'erreur complète est écrite dans app/log/.
 */
if (!headers_sent()) {
	http_response_code(500);
	header('Content-Type: text/html; charset=utf-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Erreur — Patte &amp; Compagnie</title>
	<link rel="stylesheet" href="/styles.css">
</head>
<body>
	<main class="conteneur" id="contenu">
		<div class="carte etat-vide">
			<p><img src="/logo.svg" alt="" width="64" height="64"></p>
			<h1>Une erreur est survenue</h1>
			<p>L'action n'a pas pu aboutir. Vos données n'ont pas été modifiées par cette erreur.</p>
			<p class="muted">Réessayez dans un instant. Si le problème continue, prévenez le gestionnaire du magasin.</p>
			<p><a class="bouton" href="/">← Retour à l'accueil</a></p>
		</div>
	</main>
</body>
</html>
