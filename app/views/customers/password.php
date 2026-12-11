<?php
/** @var array $client @var array $user @var array $erreurs @var string $urlListe */
$erreurs ??= [];
$nomClient = $client['prenom'] . ' ' . $client['nom'];
$aria = fn(string $champ) => !empty($erreurs[$champ]) ? 'aria-invalid="true" aria-describedby="err-' . $champ . '"' : '';
$erreur = fn(string $champ) => !empty($erreurs[$champ])
	? '<p class="erreur-champ" id="err-' . $champ . '">' . e($erreurs[$champ]) . '</p>'
	: '';
?>
<?= filAriane(['Clients' => $urlListe, $nomClient => '/clients/' . (int)$client['id'], 'Mot de passe du site' => null]) ?>

<div class="carte carte-formulaire">
	<h1>Mot de passe de <?= e($nomClient) ?></h1>
	<div class="message message-alerte"><?= icone('alerte') ?> Ce mot de passe est celui que le client utilise pour se connecter sur le site (identifiant : <?= e($client['email']) ?>).</div>
	<?php if ($erreurs !== []): ?>
		<div class="message message-erreur" role="alert"><?= icone('alerte') ?> Le mot de passe n'a pas été modifié : corrigez le(s) champ(s) signalé(s).</div>
	<?php endif; ?>

	<form method="POST" action="/clients/<?= (int)$client['id'] ?>/mot-de-passe" class="formulaire" novalidate>
		<?= champCsrf() ?>
		<?= champEnvoiUnique() ?>

		<div class="champ">
			<label for="password">Nouveau mot de passe * (8 à 72 caractères)</label>
			<input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" <?= $aria('password') ?>>
			<?= $erreur('password') ?>
		</div>

		<div class="champ">
			<label for="password_confirm">Confirmer le mot de passe *</label>
			<input type="password" id="password_confirm" name="password_confirm" required minlength="8" maxlength="72" autocomplete="new-password" <?= $aria('password_confirm') ?>>
			<?= $erreur('password_confirm') ?>
		</div>

		<div class="actions-formulaire">
			<button type="submit" class="bouton" data-chargement="<?= e(t('bouton.enregistrement')) ?>">Mettre à jour le mot de passe</button>
			<a class="bouton secondaire" href="/clients/<?= (int)$client['id'] ?>"><?= e(t('bouton.annuler')) ?></a>
		</div>
	</form>
</div>
