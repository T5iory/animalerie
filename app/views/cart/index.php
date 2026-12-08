<?php
/** @var array $produits @var float $total */
?>
<section class="section">
	<h2>Mon panier</h2>

	<div class="panier">
		<div class="panier-articles">
			<?php foreach ($produits as $p): ?>
				<div class="carte panier-article slide-up">
					<div>
						<p class="muted petit"><?= e($p['categorie']) ?></p>
						<h3><?= e($p['nom']) ?></h3>
						<p class="muted"><?= e($p['description']) ?></p>
						<p class="article-prix"><?= ariary($p['prix']) ?></p>
					</div>
					<div class="panier-quantite">
						<form method="POST" action="/panier/modifier">
							<?= champCsrf() ?>
							<?= champEnvoiUnique() ?>
							<input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
							<label class="sr-only" for="quantite-<?= (int)$p['id'] ?>">Quantité</label>
							<input type="number" id="quantite-<?= (int)$p['id'] ?>" name="quantite" value="<?= (int)$p['quantite_panier'] ?>" min="1" max="<?= (int)$p['stock'] ?>" class="quantite-input">
							<button type="submit" class="bouton petit">Modifier</button>
						</form>
						<p class="muted petit">Sous-total : <strong><?= ariary($p['sous_total']) ?></strong></p>
					</div>
					<form method="POST" action="/panier/supprimer" class="panier-supprimer">
						<?= champCsrf() ?>
						<?= champEnvoiUnique() ?>
						<input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
						<button type="submit" class="bouton danger petit">✕ Supprimer</button>
					</form>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="panier-recap">
			<h3>Récapitulatif</h3>
			<p class="panier-total">Total : <strong><?= ariary($total) ?></strong></p>
			<?php if (estClientConnecte()): ?>
				<a class="bouton accent" href="/panier/checkout">Passer la commande</a>
			<?php else: ?>
				<button type="button" class="bouton accent" onclick="openAuthModal()">Se connecter pour commander</button>
				<p class="muted petit" style="text-align: center; margin-top: var(--e2);">Connectez-vous ou créez un compte pour passer commande.</p>
			<?php endif; ?>
			<form method="POST" action="/panier/vider">
				<?= champCsrf() ?>
				<?= champEnvoiUnique() ?>
				<button type="submit" class="bouton danger">Vider le panier</button>
			</form>
		</div>
	</div>
</section>

<!-- Modal de connexion/inscription -->
<div class="modal-overlay" id="authModal">
	<div class="modal">
		<div class="modal-header">
			<h2>Continuer votre commande</h2>
			<button type="button" class="modal-close" onclick="closeAuthModal()" aria-label="Fermer">&times;</button>
		</div>
		<div class="modal-tabs">
			<button type="button" class="modal-tab active" data-tab="login" onclick="switchTab('login')">Connexion</button>
			<button type="button" class="modal-tab" data-tab="register" onclick="switchTab('register')">Inscription</button>
		</div>

		<!-- Tab Connexion -->
		<div class="modal-content active" id="loginContent">
			<form method="POST" action="/client/connexion">
				<?= champCsrf() ?>
				<?= champEnvoiUnique() ?>
				<input type="hidden" name="retour" value="/panier/checkout">

				<div class="form-groupe">
					<label for="modal-email">Email</label>
					<input type="email" id="modal-email" name="email" required autocomplete="email">
				</div>

				<div class="form-groupe">
					<label for="modal-password">Mot de passe</label>
					<input type="password" id="modal-password" name="password" required autocomplete="current-password">
				</div>

				<button type="submit" class="bouton accent">Se connecter</button>
			</form>
		</div>

		<!-- Tab Inscription -->
		<div class="modal-content" id="registerContent">
			<form method="POST" action="/client/inscription">
				<?= champCsrf() ?>
				<?= champEnvoiUnique() ?>

				<div class="form-groupe">
					<label for="modal-nom">Nom *</label>
					<input type="text" id="modal-nom" name="nom" required autocomplete="family-name">
				</div>

				<div class="form-groupe">
					<label for="modal-prenom">Prénom *</label>
					<input type="text" id="modal-prenom" name="prenom" required autocomplete="given-name">
				</div>

				<div class="form-groupe">
					<label for="modal-telephone">Téléphone *</label>
					<input type="tel" id="modal-telephone" name="telephone" required autocomplete="tel">
				</div>

				<div class="form-groupe">
					<label for="modal-register-email">Email *</label>
					<input type="email" id="modal-register-email" name="email" required autocomplete="email">
				</div>

				<div class="form-groupe">
					<label for="modal-register-password">Mot de passe * (min. 8 caractères)</label>
					<input type="password" id="modal-register-password" name="password" required minlength="8" autocomplete="new-password">
				</div>

				<div class="form-groupe">
					<label for="modal-password-confirm">Confirmer le mot de passe *</label>
					<input type="password" id="modal-password-confirm" name="password_confirm" required minlength="8" autocomplete="new-password">
				</div>

				<button type="submit" class="bouton accent">Créer mon compte</button>
			</form>
		</div>
	</div>
</div>

<script>
function openAuthModal() {
	document.getElementById('authModal').classList.add('active');
	document.body.style.overflow = 'hidden';
}

function closeAuthModal() {
	document.getElementById('authModal').classList.remove('active');
	document.body.style.overflow = '';
}

function switchTab(tab) {
	// Update tabs
	document.querySelectorAll('.modal-tab').forEach(t => t.classList.remove('active'));
	document.querySelector(`.modal-tab[data-tab="${tab}"]`).classList.add('active');

	// Update content
	document.querySelectorAll('.modal-content').forEach(c => c.classList.remove('active'));
	document.getElementById(tab + 'Content').classList.add('active');
}

// Close modal on escape key
document.addEventListener('keydown', function(e) {
	if (e.key === 'Escape') {
		closeAuthModal();
	}
});

// Close modal when clicking outside
document.getElementById('authModal').addEventListener('click', function(e) {
	if (e.target === this) {
		closeAuthModal();
	}
});
</script>
