<?php
/** @var array $erreurs @var string $nom @var string $email */
$erreurs = $erreurs ?? [];
?>
<div class="carte carte-connexion">
	<h1>Inscription</h1>
	<p class="muted">Créez votre compte personnel. Le rôle « vendeur » est attribué par défaut ; un administrateur peut le changer.</p>

	<?php if ($erreurs !== []): ?>
		<div class="message message-erreur" role="alert"><?= icone('alerte') ?> Le formulaire contient <?= count($erreurs) ?> erreur(s).</div>
	<?php endif; ?>

	<form method="POST" action="/inscription" class="formulaire" novalidate>
		<?= champCsrf() ?>

		<label for="nom">Nom</label>
		<input type="text" id="nom" name="nom" value="<?= e($nom ?? '') ?>" required autocomplete="name">
		<?php if (isset($erreurs['nom'])): ?><p class="erreur-champ"><?= e($erreurs['nom']) ?></p><?php endif; ?>

		<label for="email">E-mail</label>
		<input type="email" id="email" name="email" value="<?= e($email ?? '') ?>" required autocomplete="email">
		<?php if (isset($erreurs['email'])): ?><p class="erreur-champ"><?= e($erreurs['email']) ?></p><?php endif; ?>

		<label for="password">Mot de passe (8 caractères minimum)</label>
		<input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
		<?php if (isset($erreurs['password'])): ?><p class="erreur-champ"><?= e($erreurs['password']) ?></p><?php endif; ?>

		<label for="confirmation">Confirmer le mot de passe</label>
		<input type="password" id="confirmation" name="confirmation" required minlength="8" maxlength="72" autocomplete="new-password">
		<?php if (isset($erreurs['confirmation'])): ?><p class="erreur-champ"><?= e($erreurs['confirmation']) ?></p><?php endif; ?>

		<button type="submit" class="bouton">S'inscrire</button>
	</form>

	<p class="petit">Déjà un compte ? <a href="/connexion">Se connecter</a></p>
</div>
