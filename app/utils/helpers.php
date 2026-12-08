<?php

/*
 * Fonctions utilitaires communes à toute l'application.
 * - Session, utilisateur connecté
 * - Droits par rôle (matrice unique utilisée par les routes ET par le menu)
 * - Messages flash, jetons de formulaire (CSRF + anti double envoi)
 * - Rendu des pages et des erreurs (403 / 404) sans détail technique
 */

/**
 * Démarre la session PHP si ce n'est pas déjà fait.
 */
function demarrerSession(): void
{
	if (session_status() === PHP_SESSION_NONE) {
		session_start([
			'cookie_httponly' => true,
			'cookie_samesite' => 'Lax',
			'use_strict_mode' => true,
		]);
	}
}

/**
 * Redirige ET arrête le script.
 * Attention : dans Flight 3, Flight::redirect() envoie la réponse mais ne stoppe
 * pas le code qui suit. Sans exit, un contrôle « si refus alors rediriger » laisse
 * le code continuer (faille trouvée lors du test de sécurité, voir l'avancement).
 */
function rediriger(string $url): never
{
	Flight::redirect($url);
	exit;
}

/**
 * Utilisateur connecté (tableau) ou null.
 */
function utilisateurConnecte(): ?array
{
	demarrerSession();
	return $_SESSION['user'] ?? null;
}

/**
 * Exige d'être connecté, sinon redirige vers /connexion.
 */
function exigerConnexion(): array
{
	$user = utilisateurConnecte();
	if ($user === null) {
		flash('erreur', 'Connectez-vous pour accéder à cette page.');
		rediriger('/connexion');
	}
	return $user;
}

/* ============================================================
 * Droits par rôle
 * Une seule matrice : elle sert à protéger chaque route (GET et POST)
 * et à construire le menu. Le rôle est lu en session (posé à la connexion
 * depuis la base), jamais depuis un champ envoyé par le navigateur.
 * ============================================================ */
const DROITS = [
	'clients.voir'      => ['vendeur', 'gestionnaire', 'admin'],
	'clients.creer'     => ['vendeur', 'gestionnaire', 'admin'],
	'clients.modifier'  => ['vendeur', 'gestionnaire', 'admin'],
	'clients.supprimer' => ['gestionnaire', 'admin'],
	'clients.restaurer' => ['gestionnaire', 'admin'],
	'articles.voir'     => ['vendeur', 'gestionnaire'],
	'articles.gerer'    => ['gestionnaire'],
	'categories.gerer'  => ['gestionnaire'],
	'tableau.voir'      => ['gestionnaire'],
	'profil.modifier'   => ['vendeur', 'gestionnaire', 'admin'],
];

/**
 * L'utilisateur connecté a-t-il le droit $action ?
 */
function peut(string $action, ?array $user = null): bool
{
	$user = $user ?? utilisateurConnecte();
	if ($user === null || !isset(DROITS[$action])) {
		return false;
	}
	return in_array($user['role'], DROITS[$action], true);
}

/**
 * Exige un droit de la matrice. Non connecté → /connexion ; connecté sans droit → 403.
 */
function exigerDroit(string $action): array
{
	$user = exigerConnexion();
	if (!peut($action, $user)) {
		pageErreur(403, 'Votre rôle ne permet pas cette action.');
	}
	return $user;
}

/**
 * Exige un rôle parmi la liste (conservé pour compatibilité ; préférer exigerDroit()).
 */
function exigerRole(array $rolesAutorises): array
{
	$user = exigerConnexion();
	if (!in_array($user['role'], $rolesAutorises, true)) {
		pageErreur(403, 'Votre rôle ne permet pas cette action.');
	}
	return $user;
}

/**
 * Affiche une page d'erreur dans le layout (sans détail technique) et arrête le script.
 */
function pageErreur(int $code, string $message, string $lienRetour = '/', string $libelleRetour = 'Retour à l\'accueil'): never
{
	$titres = [403 => 'Accès refusé', 404 => 'Page introuvable', 500 => 'Erreur'];
	$titre = $titres[$code] ?? 'Erreur';
	$contenu = rendreVue('erreur', [
		'code'          => $code,
		'titre'         => $titre,
		'message'       => $message,
		'lienRetour'    => $lienRetour,
		'libelleRetour' => $libelleRetour,
	]);
	ob_start();
	rendrePage($titre, $contenu);
	Flight::halt($code, (string)ob_get_clean());
	exit;
}

/**
 * Message flash (succès / erreur) stocké en session, affiché une seule fois.
 */
function flash(string $type, string $message): void
{
	demarrerSession();
	$_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Récupère et vide les messages flash.
 */
function recupererFlash(): array
{
	demarrerSession();
	$messages = $_SESSION['flash'] ?? [];
	unset($_SESSION['flash']);
	return $messages;
}

/**
 * Jeton CSRF de session (falsification de formulaire).
 */
function jetonCsrf(): string
{
	demarrerSession();
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['csrf_token'];
}

/**
 * Champ caché CSRF à insérer dans chaque formulaire POST.
 */
function champCsrf(): string
{
	return '<input type="hidden" name="csrf_token" value="' . e(jetonCsrf()) . '">';
}

/**
 * Vérifie le jeton CSRF d'une requête POST. Page 403 si invalide.
 */
function verifierCsrf(): void
{
	demarrerSession();
	$token = $_POST['csrf_token'] ?? '';
	if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
		pageErreur(403, 'Le formulaire a expiré. Rechargez la page et réessayez.');
	}
}

/* ============================================================
 * Anti double envoi : jeton à usage unique par formulaire.
 * Un double clic envoie deux POST avec le même jeton ; PHP verrouille le
 * fichier de session, donc les deux requêtes sont traitées l'une après
 * l'autre : la seconde trouve le jeton déjà consommé et n'enregistre rien.
 * ============================================================ */
function champEnvoiUnique(): string
{
	demarrerSession();
	$jeton = bin2hex(random_bytes(16));
	$_SESSION['jetons_envoi'][$jeton] = time();
	// On garde au plus 50 jetons en attente (formulaires ouverts dans plusieurs onglets)
	if (count($_SESSION['jetons_envoi']) > 50) {
		$_SESSION['jetons_envoi'] = array_slice($_SESSION['jetons_envoi'], -50, null, true);
	}
	return '<input type="hidden" name="jeton_envoi" value="' . e($jeton) . '">';
}

/**
 * Le jeton d'envoi est-il encore valable ? (sans le consommer)
 */
function jetonEnvoiValide(): bool
{
	demarrerSession();
	$jeton = $_POST['jeton_envoi'] ?? '';
	return is_string($jeton) && isset($_SESSION['jetons_envoi'][$jeton]);
}

/**
 * Consomme le jeton : à appeler juste avant d'enregistrer.
 */
function consommerJetonEnvoi(): void
{
	$jeton = $_POST['jeton_envoi'] ?? '';
	if (is_string($jeton)) {
		unset($_SESSION['jetons_envoi'][$jeton]);
	}
}

/* ============================================================
 * Filtres conservés : on mémorise l'adresse complète de la dernière
 * liste consultée (page, tri, recherche, filtres) pour y revenir.
 * ============================================================ */
function memoriserListe(string $cle): void
{
	demarrerSession();
	$_SESSION['listes'][$cle] = Flight::request()->url;
}

function urlListe(string $cle, string $defaut): string
{
	demarrerSession();
	$url = $_SESSION['listes'][$cle] ?? $defaut;
	// Sécurité : uniquement un chemin interne (pas de redirection vers un autre site)
	return (is_string($url) && str_starts_with($url, '/') && !str_starts_with($url, '//')) ? $url : $defaut;
}

/**
 * Échappe une valeur pour l'affichage HTML.
 */
function e(null|string|int|float $valeur): string
{
	return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}

/**
 * Montant en ariary, lisible : 25 000 Ar
 */
function ariary(float|int|string|null $montant): string
{
	return number_format((float)$montant, 0, ',', "\u{202F}") . "\u{00A0}Ar";
}

/**
 * Date SQLite (AAAA-MM-JJ HH:MM:SS) affichée en JJ/MM/AAAA [HH:MM].
 */
function dateFr(?string $date, bool $avecHeure = false): string
{
	if ($date === null || $date === '') {
		return '';
	}
	$ts = strtotime($date);
	if ($ts === false) {
		return $date;
	}
	return date($avecHeure ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

/**
 * Rend une page complète dans le layout (menu + contenu).
 */
function rendrePage(string $titre, string $contenu, ?array $user = null): void
{
	$user = $user ?? utilisateurConnecte();
	Flight::render('layout', [
		'titre'   => $titre,
		'contenu' => $contenu,
		'user'    => $user,
		'flashs'  => recupererFlash(),
		'nonce'   => (string)Flight::get('csp_nonce'),
	]);
}

/**
 * Rend une vue partielle (sans layout).
 */
function rendreVue(string $vue, array $data = []): string
{
	ob_start();
	extract($data, EXTR_SKIP);
	$chemin = Flight::get('flight.views.path') . DIRECTORY_SEPARATOR . $vue . '.php';
	require $chemin;
	return (string)ob_get_clean();
}

/* ============================================================
 * Panier d'achat (session-based)
 * ============================================================ */

/**
 * Récupère ou initialise le panier en session.
 */
function panier(): array
{
	demarrerSession();
	if (!isset($_SESSION['panier'])) {
		$_SESSION['panier'] = [];
	}
	return $_SESSION['panier'];
}

/**
 * Ajoute un produit au panier.
 */
function ajouterAuPanier(int $productId, int $quantite = 1): void
{
	demarrerSession();
	$panier = panier();
	if (isset($panier[$productId])) {
		$panier[$productId] += $quantite;
	} else {
		$panier[$productId] = $quantite;
	}
	$_SESSION['panier'] = $panier;
}

/**
 * Modifie la quantité d'un produit dans le panier.
 */
function modifierQuantite(int $productId, int $quantite): void
{
	demarrerSession();
	$panier = panier();
	if ($quantite <= 0) {
		unset($panier[$productId]);
	} else {
		$panier[$productId] = $quantite;
	}
	$_SESSION['panier'] = $panier;
}

/**
 * Supprime un produit du panier.
 */
function supprimerDuPanier(int $productId): void
{
	demarrerSession();
	$panier = panier();
	unset($panier[$productId]);
	$_SESSION['panier'] = $panier;
}

/**
 * Vide le panier.
 */
function viderPanier(): void
{
	demarrerSession();
	$_SESSION['panier'] = [];
}

/**
 * Retourne le nombre total d'articles dans le panier.
 */
function nombreArticlesPanier(): int
{
	$panier = panier();
	return array_sum($panier);
}

/* ============================================================
 * Authentification des clients (séparée du staff)
 * ============================================================ */

/**
 * Client connecté (tableau) ou null.
 */
function clientConnecte(): ?array
{
	demarrerSession();
	return $_SESSION['client'] ?? null;
}

/**
 * Vérifie si un client est connecté.
 */
function estClientConnecte(): bool
{
	return clientConnecte() !== null;
}

/**
 * Exige qu'un client soit connecté, sinon redirige vers /client/connexion avec info retour.
 */
function exigerClientConnectePourCommande(): array
{
	$client = clientConnecte();
	if ($client === null) {
		flash('info', 'Connectez-vous ou créez un compte pour passer commande.');
		rediriger('/client/connexion?retour=/panier/checkout');
	}
	return $client;
}

/**
 * Exige qu'un client soit connecté, sinon redirige vers /client/connexion.
 */
function exigerClientConnecte(): array
{
	$client = clientConnecte();
	if ($client === null) {
		flash('erreur', 'Connectez-vous pour accéder à cette page.');
		rediriger('/client/connexion?retour=' . urlencode(Flight::request()->url));
	}
	return $client;
}
