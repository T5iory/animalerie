<?php
/** @var string $retour @var string $email */
?>
<section class="section">
	<div class="carte formulaire customer-auth-form slide-up">
		<h2>🐾 Connexion client</h2>
		<p class="muted" style="text-align: center; margin-bottom: var(--e5);">Accédez à votre compte pour suivre vos commandes</p>
		<form method="POST" action="/client/connexion">
			<?= champCsrf() ?>
			<input type="hidden" name="retour" value="<?= e($retour) ?>">

			<div class="form-groupe">
				<label for="email">Email</label>
				<input type="email" id="email" name="email" required autocomplete="email" placeholder="votre@email.com">
			</div>

			<div class="form-groupe">
				<label for="password">Mot de passe</label>
				<input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
			</div>

			<button type="submit" class="bouton accent">Se connecter</button>
		</form>

		<p class="muted" style="text-align: center; margin-top: var(--e4);">Pas encore de compte ? <a href="/client/inscription" style="font-weight: 600;">Créez-en un</a></p>
		<p class="muted petit" style="text-align: center;">Vous faites partie de l'équipe ? <a href="/connexion">Connexion équipe</a></p>
		<p style="text-align: center;"><a class="lien" href="/">← Retour à l'accueil</a></p>
	</div>
</section>
