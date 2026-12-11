<div class="carte carte-connexion">
	<h1>Connexion</h1>
	<p class="muted">Connectez-vous pour accéder à l'application.</p>

	<?php if (!empty($erreur)): ?>
		<div class="message message-erreur" role="alert"><?= e($erreur) ?></div>
	<?php endif; ?>

	<form method="POST" action="/connexion" class="formulaire" novalidate>
		<?= champCsrf() ?>

		<label for="email">E-mail</label>
		<input type="email" id="email" name="email" value="<?= e($email ?? '') ?>" required autocomplete="email">

		<label for="password">Mot de passe</label>
		<input type="password" id="password" name="password" required autocomplete="current-password">

		<button type="submit" class="bouton">Se connecter</button>
	</form>

	<p class="petit"><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
	<p class="petit">Pas encore de compte ? <a href="/inscription">S'inscrire</a></p>

	<p class="muted petit">Comptes de démo : <code>mialy@patte.fr</code> / <code>hery@patte.fr</code> / <code>admin@patte.fr</code> — mot de passe : <code>motdepasse</code></p>
</div>
