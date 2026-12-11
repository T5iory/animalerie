<?php
/** @var string $action @var ?array $client @var array $erreurs @var array $user @var string $urlListe */
$val = fn(string $champ) => e($client[$champ] ?? '');
$estCreation = $client === null || !isset($client['id']);
$titre = t($estCreation ? 'titre.nouveau_client' : 'titre.modifier_client');
// Attributs d'accessibilité d'un champ en erreur (l'erreur est lue par les lecteurs d'écran)
$aria = fn(string $champ) => !empty($erreurs[$champ]) ? 'aria-invalid="true" aria-describedby="err-' . $champ . '"' : '';
$erreur = fn(string $champ) => !empty($erreurs[$champ])
	? '<p class="erreur-champ" id="err-' . $champ . '">' . e($erreurs[$champ]) . '</p>'
	: '';
?>
<?= filAriane($estCreation ? ['Clients' => $urlListe, 'Nouveau client' => null] : ['Clients' => $urlListe, $client['prenom'] . ' ' . $client['nom'] => '/clients/' . (int)$client['id'], 'Modifier' => null]) ?>
<div class="carte carte-formulaire">
	<h1><?= e($titre) ?></h1>
	<?php if ($erreurs !== []): ?>
		<div class="message message-erreur" role="alert"><?= icone('alerte') ?> Le client n'a pas été enregistré : corrigez le(s) <?= count($erreurs) ?> champ(s) signalé(s) ci-dessous. Votre saisie a été conservée.</div>
	<?php endif; ?>

	<form method="POST" action="<?= e($action) ?>" class="formulaire" novalidate <?= $estCreation ? 'data-envoi-reseau' : '' ?>>
		<?= champCsrf() ?>
		<?= champEnvoiUnique() ?>
		<p class="muted petit">Les champs marqués * sont obligatoires.</p>

		<div class="champ">
			<label for="nom">Nom *</label>
			<input type="text" id="nom" name="nom" value="<?= $val('nom') ?>" required maxlength="100" autocomplete="family-name" <?= $aria('nom') ?>>
			<?= $erreur('nom') ?>
		</div>

		<div class="champ">
			<label for="prenom">Prénom *</label>
			<input type="text" id="prenom" name="prenom" value="<?= $val('prenom') ?>" required maxlength="100" autocomplete="given-name" <?= $aria('prenom') ?>>
			<?= $erreur('prenom') ?>
		</div>

		<div class="champ">
			<label for="telephone">Téléphone *</label>
			<input type="tel" id="telephone" name="telephone" value="<?= $val('telephone') ?>" required maxlength="20" placeholder="034 12 345 67" autocomplete="tel" <?= $aria('telephone') ?>>
			<?= $erreur('telephone') ?>
		</div>

		<div class="champ">
			<label for="email">E-mail</label>
			<input type="email" id="email" name="email" value="<?= $val('email') ?>" maxlength="255" autocomplete="email" <?= $aria('email') ?>>
			<?= $erreur('email') ?>
		</div>

		<div class="champ">
			<label for="adresse">Adresse</label>
			<input type="text" id="adresse" name="adresse" value="<?= $val('adresse') ?>" maxlength="255" autocomplete="street-address" <?= $aria('adresse') ?>>
			<?= $erreur('adresse') ?>
		</div>

		<?php if ($estCreation): ?>
			<div class="alerte">
				<p><strong><?= icone('info') ?> Info :</strong> Vous pouvez créer un mot de passe pour permettre au client de se connecter sur le site web. Laissez vide pour créer un client sans accès web.</p>
			</div>

			<div class="champ">
				<label for="password">Mot de passe (optionnel, 8 à 72 caractères, e-mail obligatoire)</label>
				<input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $aria('password') ?>>
				<?= $erreur('password') ?>
			</div>

			<div class="champ">
				<label for="password_confirm">Confirmer le mot de passe</label>
				<input type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" autocomplete="new-password" <?= $aria('password_confirm') ?>>
				<?= $erreur('password_confirm') ?>
			</div>
		<?php endif; ?>

		<div class="actions-formulaire">
			<button type="submit" class="bouton" data-chargement="<?= e(t('bouton.enregistrement')) ?>"><?= $estCreation ? e(t('bouton.creer_client')) : e(t('bouton.enregistrer')) ?></button>
			<a class="bouton secondaire" href="<?= e($estCreation ? $urlListe : '/clients/' . (int)$client['id']) ?>"><?= e(t('bouton.annuler')) ?></a>
		</div>
	</form>
</div>
