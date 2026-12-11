<?php
/** @var bool $envoye @var ?string $erreur @var string $email */
?>
<div class="carte carte-connexion">
	<h1>Mot de passe oublié</h1>

	<?php if ($envoye): ?>
		<!-- Message neutre : identique que l'adresse corresponde ou non à un compte -->
		<div class="message message-info" role="status"><span aria-hidden="true">ℹ</span> Si un compte correspond à cette adresse, un lien de réinitialisation vient de lui être envoyé.</div>
		<p class="muted petit">Le lien est valable <?= e(dureeLisible(VALIDITE_REINITIALISATION)) ?> et ne sert qu'une seule fois. Rien reçu ? Vérifiez l'adresse saisie, puis refaites une demande.</p>
		<p class="petit"><a href="/mot-de-passe-oublie">Refaire une demande</a></p>
	<?php else: ?>
		<p class="muted">Saisissez l'e-mail de votre compte de l'équipe : vous recevrez un lien pour choisir un nouveau mot de passe.</p>

		<form method="POST" action="/mot-de-passe-oublie" class="formulaire" novalidate>
			<?= champCsrf() ?>
			<div class="champ">
				<label for="email">E-mail</label>
				<input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email" <?= $erreur !== null ? 'aria-invalid="true" aria-describedby="err-email"' : '' ?>>
				<?php if ($erreur !== null): ?><p class="erreur-champ" id="err-email"><?= e($erreur) ?></p><?php endif; ?>
			</div>
			<button type="submit" class="bouton" data-chargement="Envoi…">Recevoir le lien</button>
		</form>
	<?php endif; ?>

	<p class="petit"><a href="/connexion">← Retour à la connexion</a></p>
</div>
