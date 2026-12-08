<?php
/** @var array $client @var array $user @var array $erreurs @var string $urlListe */
$erreurs = $erreurs ?? [];
?>
<a class="lien" href="<?= e($urlListe) ?>">← Retour à la liste des clients</a>
<a class="lien" href="/clients/<?= (int)$client['id'] ?>">← Retour au client</a>

<div class="carte carte-formulaire">
	<h2>Modifier le mot de passe de <?= e($client['prenom']) ?> <?= e($client['nom']) ?></h2>

	<div class="alerte">
		<p><strong>⚠ Attention :</strong> Cette action modifie le mot de passe que le client utilise pour se connecter sur le site web.</p>
	</div>

	<form method="POST" action="/clients/<?= (int)$client['id'] ?>/mot-de-passe">
		<?= champCsrf() ?>
		<?= champEnvoiUnique() ?>

		<div class="form-groupe">
			<label for="password">Nouveau mot de passe * (min. 8 caractères)</label>
			<input type="password" id="password" name="password" required minlength="8">
			<?php if (isset($erreurs['password'])): ?>
				<p class="erreur"><?= e($erreurs['password']) ?></p>
			<?php endif; ?>
		</div>

		<div class="form-groupe">
			<label for="password_confirm">Confirmer le mot de passe *</label>
			<input type="password" id="password_confirm" name="password_confirm" required minlength="8">
			<?php if (isset($erreurs['password_confirm'])): ?>
				<p class="erreur"><?= e($erreurs['password_confirm']) ?></p>
			<?php endif; ?>
		</div>

		<div class="actions-formulaire">
			<button type="submit" class="bouton">Mettre à jour le mot de passe</button>
			<a class="bouton secondaire" href="/clients/<?= (int)$client['id'] ?>">Annuler</a>
		</div>
	</form>
</div>
