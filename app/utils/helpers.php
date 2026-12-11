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
	if (!isset($_SESSION['user'])) {
		return null;
	}
	// Le rôle est relu en base une fois par requête : un changement de rôle ou une
	// suppression de compte par l'administrateur s'applique immédiatement.
	static $verifie = false;
	if (!$verifie) {
		$verifie = true;
		$stmt = Flight::db()->prepare('SELECT * FROM users WHERE id = ?');
		$stmt->execute([(int)$_SESSION['user']['id']]);
		$compte = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($compte === false) {
			unset($_SESSION['user']);
			return null;
		}
		// Champs choisis un par un : le hachage du mot de passe n'entre jamais en session.
		$_SESSION['user'] = [
			'id'    => (int)$compte['id'],
			'nom'   => $compte['nom'],
			'email' => $compte['email'],
			'role'  => $compte['role'],
			'email_verifie' => $compte['email_verified_at'] !== null,
		];
	}
	return $_SESSION['user'];
}

/**
 * Page d'arrivée d'un membre de l'équipe : le tableau de bord s'il y a droit,
 * sinon la liste des ventes (vendeur).
 */
function accueilEquipe(?array $user = null): string
{
	return peut('tableau.voir', $user) ? '/tableau-de-bord' : '/ventes';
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
	// Suppression définitive depuis la corbeille : administrateur seul (irréversible)
	'corbeille.purger'  => ['admin'],
	// Mot de passe du compte web d'un client : action sensible, pas pour le vendeur
	'clients.mot_de_passe' => ['gestionnaire', 'admin'],
	'articles.voir'     => ['vendeur', 'gestionnaire', 'admin'],
	'articles.gerer'    => ['gestionnaire'],
	'categories.gerer'  => ['gestionnaire'],
	'ventes.voir'       => ['vendeur', 'gestionnaire', 'admin'],
	'ventes.creer'      => ['vendeur', 'gestionnaire'],
	// Changer le statut (payée / annulée) : l'annulation remet le stock
	'ventes.statut'     => ['gestionnaire'],
	'tableau.voir'      => ['gestionnaire', 'admin'],
	'comptes.gerer'     => ['admin'],
	// Journal des actions sensibles : administrateur seul
	'journal.voir'      => ['admin'],
	'profil.modifier'   => ['vendeur', 'gestionnaire', 'admin'],
];

/** Libellés des statuts de vente (une seule source pour toutes les vues). */
const STATUTS_VENTE = ['en_cours' => 'En cours', 'payee' => 'Payée', 'annulee' => 'Annulée'];

/** Libellés des rôles. */
const ROLES = ['vendeur' => 'Vendeur', 'gestionnaire' => 'Gestionnaire', 'admin' => 'Administrateur'];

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
	$titres = [403 => 'Accès refusé', 404 => 'Page introuvable', 500 => 'Erreur', 503 => 'Bientôt disponible'];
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
	return cheminInterne($_SESSION['listes'][$cle] ?? null, $defaut);
}

/**
 * Sécurité : n'accepte qu'un chemin interne au site (« /panier »), jamais une
 * adresse externe (« //site.com », « https://… », « /\\site.com ») : pas de redirection ouverte.
 */
function cheminInterne(mixed $url, string $defaut): string
{
	if (!is_string($url) || !preg_match('#^/(?![/\\\\])#', $url) || preg_match('/[\x00-\x1f]/', $url)) {
		return $defaut;
	}
	return $url;
}

/* ============================================================
 * Pagination : 10 éléments par page sur TOUTES les listes.
 * La base ne renvoie que la page demandée (LIMIT / OFFSET).
 * ============================================================ */
const PAR_PAGE = 10;

/**
 * Bornes d'une page : une page hors limites (?page=99 ou ?page=-3) est ramenée dans [1, pages].
 *
 * @return array{page:int, pages:int, offset:int, total:int}
 */
function bornesPage(int $total, int $page, int $parPage = PAR_PAGE): array
{
	$pages = max(1, (int)ceil($total / $parPage));
	$page = min(max(1, $page), $pages);
	return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $parPage, 'total' => $total];
}

/** Numéro de page lu dans l'adresse (paramètre $param). */
function pageDemandee(string $param = 'page'): int
{
	return max(1, (int)(Flight::request()->query->$param ?? 1));
}

/**
 * Barre de pagination. Garde tous les autres paramètres de l'adresse (filtres, tri),
 * et n'affiche que les numéros proches de la page courante (1 … 4 5 [6] 7 8 … 20).
 */
function pagination(array $bornes, string $param = 'page', string $libelle = 'élément(s)', string $ancre = ''): string
{
	['page' => $page, 'pages' => $pages, 'total' => $total] = $bornes + ['total' => 0];
	if ($pages <= 1) {
		return '';
	}
	$chemin = parse_url(Flight::request()->url, PHP_URL_PATH) ?: '/';
	parse_str((string)parse_url(Flight::request()->url, PHP_URL_QUERY), $query);
	$lien = function (int $p) use ($chemin, $query, $param, $ancre): string {
		$query[$param] = $p;
		return e($chemin . '?' . http_build_query($query) . $ancre);
	};

	$numeros = array_unique(array_merge([1, $pages], range(max(1, $page - 2), min($pages, $page + 2))));
	sort($numeros);

	$html = '<nav class="pagination" aria-label="Pagination">';
	$html .= $page > 1
		? '<a class="page" href="' . $lien($page - 1) . '" rel="prev">‹ Précédent</a>'
		: '<span class="page page-inactive" aria-hidden="true">‹ Précédent</span>';
	$precedent = 0;
	foreach ($numeros as $n) {
		if ($n - $precedent > 1) {
			$html .= '<span class="page-ellipse" aria-hidden="true">…</span>';
		}
		$html .= $n === $page
			? '<a class="page page-active" href="' . $lien($n) . '" aria-current="page">' . $n . '</a>'
			: '<a class="page" href="' . $lien($n) . '" aria-label="Page ' . $n . '">' . $n . '</a>';
		$precedent = $n;
	}
	$html .= $page < $pages
		? '<a class="page" href="' . $lien($page + 1) . '" rel="next">Suivant ›</a>'
		: '<span class="page page-inactive" aria-hidden="true">Suivant ›</span>';
	$html .= '<span class="muted petit">Page ' . $page . ' / ' . $pages . ' — ' . $total . ' ' . e($libelle) . '</span>';
	return $html . '</nav>';
}

/**
 * Fil d'Ariane des écrans de détail et de formulaire.
 * $etapes : [libellé => lien, …] ; la dernière étape (page courante) a un lien null.
 */
function filAriane(array $etapes): string
{
	$morceaux = [];
	foreach ($etapes as $libelle => $lien) {
		$morceaux[] = $lien === null
			? '<span aria-current="page">' . e($libelle) . '</span>'
			: '<a href="' . e($lien) . '">' . e($libelle) . '</a>';
	}
	return '<nav class="fil-ariane" aria-label="Fil d\'Ariane">' . implode(' <span aria-hidden="true">›</span> ', $morceaux) . '</nav>';
}

/**
 * Échappe une valeur pour l'affichage HTML.
 */
function e(null|string|int|float $valeur): string
{
	return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}

/**
 * Icône SVG (voir app/utils/icones.php). Décorative : le sens est toujours donné par le
 * texte voisin, les lecteurs d'écran l'ignorent.
 */
function icone(string $nom): string
{
	static $traces = null;
	$traces ??= require __DIR__ . '/icones.php';
	return '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($traces[$nom] ?? '') . '</svg>';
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
 * Photo d'un article : la sienne si elle existe, sinon celle de sa catégorie.
 * Le nom de fichier est filtré : jamais de chemin fourni tel quel.
 */
function imageArticle(array $article): string
{
	$fichier = basename((string)($article['image'] ?? ''));
	if ($fichier !== '' && is_file(__DIR__ . '/../../public/images/produits/' . $fichier)) {
		return '/images/produits/' . rawurlencode($fichier);
	}
	$parCategorie = ['Nourriture' => 'nourriture', 'Accessoires' => 'accessoires', 'Soins' => 'soins', 'Animaux' => 'animaux'];
	return '/images/' . ($parCategorie[$article['categorie'] ?? ''] ?? 'chiot') . '.jpg';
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
 * Ouvre la session d'un client du site. On ne garde que l'identifiant et le
 * nécessaire à l'affichage : jamais le hachage du mot de passe en session.
 */
function connecterClient(array $client): void
{
	demarrerSession();
	session_regenerate_id(true);
	$_SESSION['client'] = [
		'id'     => (int)$client['id'],
		'nom'    => $client['nom'],
		'prenom' => $client['prenom'],
	];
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

/* ============================================================
 * Niveau 3 — Sécurité du compte (B)
 * ============================================================ */

/** Durées de validité des liens envoyés par e-mail, en secondes. */
const VALIDITE_REINITIALISATION = 30 * 60;
const VALIDITE_VERIFICATION     = 24 * 3600;

/** Nombre maximal de liens envoyés par heure pour un même compte. */
const MAX_LIENS_PAR_HEURE = 3;

/**
 * Exige une adresse e-mail vérifiée. À appeler APRÈS exigerDroit() sur les routes
 * bloquées : création de vente, changement de mot de passe.
 */
function exigerEmailVerifie(): array
{
	$user = exigerConnexion();
	if (!$user['email_verifie']) {
		pageErreur(403, 'Vérifiez d\'abord votre adresse e-mail : ouvrez le lien reçu à l\'inscription, ou demandez-en un nouveau.', '/profil', 'Aller à mon profil');
	}
	return $user;
}

/**
 * Le modèle $classe est-il livré ? Sinon, page « bientôt disponible » au lieu d'une erreur 500.
 */
function exigerModule(string $classe): void
{
	if (!class_exists($classe)) {
		pageErreur(503, 'Cette fonction n\'est pas encore en service.');
	}
}

/**
 * Adresse complète d'une page, pour les e-mails. La base vient de la configuration
 * (« app.url »), JAMAIS de l'en-tête Host : un attaquant pourrait le falsifier et
 * recevoir le jeton de sa victime sur son propre site.
 */
function urlAbsolue(string $chemin): string
{
	return rtrim((string)(Flight::get('app.url') ?? 'http://localhost:8000'), '/') . $chemin;
}

/** Durée lisible : 1800 → « 30 minutes », 86400 → « 24 heures ». */
function dureeLisible(int $secondes): string
{
	[$nombre, $unite] = $secondes >= 3600 ? [intdiv($secondes, 3600), 'heure'] : [intdiv($secondes, 60), 'minute'];
	return $nombre . ' ' . $unite . ($nombre > 1 ? 's' : '');
}

/**
 * Gabarit commun des e-mails contenant un lien (texte brut).
 *
 * @param string $nom       destinataire
 * @param string $demande   phrase qui explique le message (« Vous avez demandé … »)
 * @param string $chemin    chemin interne du lien (« /reinitialiser/abc… »)
 * @param int    $validite  durée de validité du lien, en secondes
 */
function gabaritEmail(string $nom, string $demande, string $chemin, int $validite): string
{
	// Le nom est saisi par l'utilisateur : pas de retour à la ligne dans le message
	$nom = trim((string)preg_replace('/[[:cntrl:]]+/', ' ', $nom));
	return implode("\n", [
		'Bonjour ' . $nom . ',',
		'',
		$demande,
		'Ouvrez ce lien pour continuer :',
		'',
		urlAbsolue($chemin),
		'',
		'Ce lien est valable ' . dureeLisible($validite) . ' et ne peut servir qu\'une seule fois.',
		'Ignorez ce message si vous n\'êtes pas à l\'origine de la demande : rien ne sera modifié.',
		'',
		'L\'équipe Patte & Compagnie',
	]) . "\n";
}

/**
 * Crée un jeton de vérification et envoie le lien. Sert à l'inscription, au renvoi
 * et au changement d'adresse (le lien part alors à la NOUVELLE adresse).
 *
 * @return bool false si la limite d'envois par heure est atteinte (rien n'est envoyé)
 */
function envoyerLienVerification(array $user, ?string $nouvelleAdresse = null): bool
{
	$model = new \app\models\EmailVerificationModel(Flight::db());
	if ($model->demandesRecentes((int)$user['id']) >= MAX_LIENS_PAR_HEURE) {
		return false;
	}
	$jeton = $model->creer((int)$user['id'], $nouvelleAdresse);
	envoyerEmail(
		$nouvelleAdresse ?? $user['email'],
		'Confirmez votre adresse e-mail',
		gabaritEmail(
			$user['nom'],
			$nouvelleAdresse === null
				? 'Confirmez votre adresse e-mail pour activer toutes les fonctions de votre compte.'
				: 'Vous avez demandé à utiliser cette adresse pour vous connecter. L\'ancienne reste active jusqu\'à la confirmation.',
			'/verifier-email/' . $jeton,
			VALIDITE_VERIFICATION
		)
	);
	return true;
}

/**
 * Actions du journal et leur libellé. Liste blanche unique : elle sert au filtre de
 * /admin/journal (B) et à la requête d'AuditLogModel (A).
 */
const ACTIONS_JOURNAL = [
	'connexion_reussie'           => 'Connexion réussie',
	'connexion_echouee'           => 'Connexion échouée',
	'connexion_bloquee'           => 'Connexion bloquée (trop de tentatives)',
	'mot_de_passe_reinitialise'   => 'Mot de passe réinitialisé',
	'mot_de_passe_modifie'        => 'Mot de passe modifié',
	'mot_de_passe_client_modifie' => 'Mot de passe d\'un client modifié',
	'email_modifie'               => 'Adresse e-mail modifiée',
	'role_modifie'                => 'Rôle modifié',
	'client_supprime'             => 'Client mis à la corbeille',
	'client_restaure'             => 'Client restauré',
	'client_purge'                => 'Client supprimé définitivement',
	'article_supprime'            => 'Article mis à la corbeille',
	'article_restaure'            => 'Article restauré',
	'article_purge'               => 'Article supprimé définitivement',
	'categorie_supprimee'         => 'Catégorie supprimée',
	'vente_annulee'               => 'Vente annulée',
];

/* ============================================================
 * Langue de l'interface (B)
 * Un fichier par langue dans app/lang/ (clé => texte). Le français sert de repli.
 * ============================================================ */

/** Langues proposées : liste blanche (le code sert à construire un nom de fichier). */
const LANGUES = ['fr' => 'Français', 'mg' => 'Malagasy'];

/** Langue de l'utilisateur connecté, lue dans ses préférences (chargées de la base à la connexion). */
function langueCourante(): string
{
	demarrerSession();
	$langue = $_SESSION['preferences']['langue'] ?? 'fr';
	return isset(LANGUES[$langue]) ? $langue : 'fr';
}

/**
 * Texte traduit. Clé absente de la langue → texte français ; absente partout → la clé.
 * Le résultat n'est PAS échappé : utiliser e(t('…')) dans une vue.
 *
 * @param array<string,string|int> $valeurs  ['nom' => 'Rabe'] remplace {nom}
 */
function t(string $cle, array $valeurs = []): string
{
	static $textes = [];
	$langue = langueCourante();
	foreach ([$langue, 'fr'] as $code) {
		$textes[$code] ??= require __DIR__ . '/../lang/' . $code . '.php';
	}
	$texte = $textes[$langue][$cle] ?? $textes['fr'][$cle] ?? $cle;
	$remplacements = [];
	foreach ($valeurs as $nom => $valeur) {
		$remplacements['{' . $nom . '}'] = (string)$valeur;
	}
	return strtr($texte, $remplacements);
}

/* ============================================================
 * Niveau 3 — Jetons, e-mails, journal, notifications (A)
 * ============================================================ */

/**
 * Nouveau jeton imprévisible (256 bits) : [jeton en clair pour le lien, haché pour la base].
 *
 * @return array{0:string, 1:string}
 */
function genererJeton(): array
{
	$clair = bin2hex(random_bytes(32));
	return [$clair, hacherJeton($clair)];
}

function hacherJeton(string $jeton): string
{
	return hash('sha256', $jeton);
}

/**
 * Envoi SIMULÉ : le message est ajouté à storage/mails.log (hors de public/, ignoré par Git
 * car il contient des liens utilisables). Pour un envoi réel, seule cette fonction change.
 */
function envoyerEmail(string $destinataire, string $sujet, string $corps): void
{
	$dossier = __DIR__ . '/../../storage';
	if (!is_dir($dossier) && !mkdir($dossier, 0700, true) && !is_dir($dossier)) {
		throw new RuntimeException('Dossier storage/ impossible à créer.');
	}
	// Une ligne par en-tête : un retour à la ligne glissé dans une adresse ne peut pas en ajouter
	$ligne = fn(string $texte): string => trim((string)preg_replace('/[[:cntrl:]]+/', ' ', $texte));
	$message = str_repeat('=', 60) . "\n"
		. 'Date : ' . date('d/m/Y H:i:s') . "\n"
		. 'À : ' . $ligne($destinataire) . "\n"
		. 'Sujet : ' . $ligne($sujet) . "\n\n"
		. $corps . "\n";
	if (file_put_contents($dossier . '/mails.log', $message, FILE_APPEND | LOCK_EX) === false) {
		throw new RuntimeException('Écriture impossible dans storage/mails.log.');
	}
}

/**
 * Retire des détails du journal toute clé qui peut contenir un secret, à tous les niveaux.
 */
function sansSecrets(array $details): array
{
	$propres = [];
	foreach ($details as $cle => $valeur) {
		if (preg_match('/password|mot_de_passe|mdp|token|jeton|csrf/i', (string)$cle)) {
			continue;
		}
		$propres[$cle] = is_array($valeur) ? sansSecrets($valeur) : $valeur;
	}
	return $propres;
}

/**
 * Écrit une action sensible dans le journal : qui (session), quoi, sur quoi, d'où, quand.
 * L'action est déjà faite quand on arrive ici : si l'écriture échoue, l'erreur part dans
 * app/log/ au lieu d'afficher une page d'erreur trompeuse.
 *
 * @param string $action  clé de ACTIONS_JOURNAL
 */
function journaliser(string $action, ?string $cibleType = null, ?int $cibleId = null, array $details = []): void
{
	$details = sansSecrets($details);
	try {
		Flight::db()->prepare(
			'INSERT INTO audit_log (user_id, action, cible_type, cible_id, details, ip) VALUES (?, ?, ?, ?, ?, ?)'
		)->execute([
			utilisateurConnecte()['id'] ?? null,
			$action,
			$cibleType,
			$cibleId,
			$details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
			$_SERVER['REMOTE_ADDR'] ?? null,
		]);
	} catch (PDOException $e) {
		Tracy\Debugger::log($e);
	}
}

/**
 * E-mail d'alertes (stock bas, ventes en retard), envoyé à la connexion : une fois par jour
 * au plus, et seulement si l'utilisateur a activé les notifications.
 */
function envoyerAlertesDuJour(array $user): void
{
	$alertes = new \app\models\AlerteModel(Flight::db());
	$nbStock = $alertes->nombreStockBas();
	$nbRetards = $alertes->nombreRetards();
	if ($nbStock + $nbRetards === 0 || !(new \app\models\PreferenceModel(Flight::db()))->reserverAlerteDuJour((int)$user['id'])) {
		return;
	}
	$lignes = ['Bonjour ' . $user['nom'] . ',', ''];
	if ($nbStock > 0) {
		$lignes[] = $nbStock . ' article(s) en stock bas :';
		foreach ($alertes->stockBas() as $a) {
			$lignes[] = '- ' . $a['nom'] . ' : ' . (int)$a['stock'] . ' en stock (alerte à ' . (int)$a['seuil_alerte'] . ')';
		}
		array_push($lignes, 'Voir la liste : ' . urlAbsolue('/articles?stock=bas'), '');
	}
	if ($nbRetards > 0) {
		$lignes[] = $nbRetards . ' vente(s) « en cours » depuis plus de 48 heures :';
		foreach ($alertes->retards() as $v) {
			$lignes[] = '- Vente n° ' . (int)$v['id'] . ' du ' . dateFr($v['created_at']) . ', ' . $v['client'] . ', ' . ariary($v['total']);
		}
		array_push($lignes, 'Voir la liste : ' . urlAbsolue('/ventes?retard=1'), '');
	}
	$lignes[] = 'Pour ne plus recevoir ce message : ' . urlAbsolue('/profil#preferences');
	envoyerEmail($user['email'], 'Alertes du jour', implode("\n", $lignes) . "\n");
}

/* ============================================================
 * Niveau 3 — Réponses JSON aux formulaires envoyés par app.js (A)
 * ============================================================ */

/** La requête vient-elle de l'envoi par fetch de app.js ? */
function requeteFetch(): bool
{
	return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function repondreJson(array $donnees, int $code = 200): never
{
	Flight::jsonHalt($donnees, $code);
	exit;
}

/**
 * Fin d'une création : redirection normale, ou adresse en JSON pour app.js.
 *
 * @param string $statut  'ok' ou 'doublon' (déjà créé par un premier envoi)
 */
function terminerCreation(string $statut, string $url): never
{
	if (requeteFetch()) {
		repondreJson(['statut' => $statut, 'url' => $url]);
	}
	rediriger($url);
}

/** Jeton « jeton_envoi » du formulaire, ou chaîne vide s'il n'a pas la forme attendue. */
function jetonEnvoiRecu(): string
{
	$jeton = $_POST['jeton_envoi'] ?? '';
	return is_string($jeton) && preg_match('/^[a-f0-9]{32}$/', $jeton) ? $jeton : '';
}
