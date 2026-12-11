<?php
/** @var string $jeton @var string $etat @var array $erreurs */
$messages = [
	'expire'  => 'Ce lien a expiré : il était valable ' . dureeLisible(VALIDITE_REINITIALISATION) . '.',
	'utilise' => 'Ce lien a déjà servi ou a été remplacé par un lien plus récent.',
	'inconnu' => 'Ce lien n\'est pas valide. Vérifiez que vous l\'avez copié en entier.',
];
$champs = [
	'nouveau_mdp'      => 'Nouveau mot de passe (8 caractères minimum)',
	'confirmation_mdp' => 'Confirmer le nouveau mot de passe',
];
?>
<div class="carte carte-connexion">
	<h1>Nouveau mot de passe</h1>

	<?php if ($etat !== 'valide'): ?>
		<div class="message message-erreur" role="alert"><?= icone('alerte') ?> <?= e($messages[$etat] ?? $messages['inconnu']) ?></div>
		<p><a class="bouton" href="/mot-de-passe-oublie">Demander un nouveau lien</a></p>
	<?php else: ?>
		<?php if ($erreurs !== []): ?>
			<div class="message message-erreur" role="alert"><?= icone('alerte') ?> Mot de passe non modifié : corrigez les champs signalés.</div>
		<?php endif; ?>
		<form method="POST" action="/reinitialiser/<?= e($jeton) ?>" class="formulaire" novalidate>
			<?= champCsrf() ?>
			<?php foreach ($champs as $champ => $libelle): ?>
				<div class="champ">
					<label for="<?= $champ ?>"><?= e($libelle) ?></label>
					<input type="password" id="<?= $champ ?>" name="<?= $champ ?>" required minlength="8" maxlength="72" autocomplete="new-password" <?= isset($erreurs[$champ]) ? 'aria-invalid="true" aria-describedby="err-' . $champ . '"' : '' ?>>
					<?php if (isset($erreurs[$champ])): ?><p class="erreur-champ" id="err-<?= $champ ?>"><?= e($erreurs[$champ]) ?></p><?php endif; ?>
				</div>
			<?php endforeach; ?>
			<button type="submit" class="bouton" data-chargement="Enregistrement…">Enregistrer le mot de passe</button>
		</form>
	<?php endif; ?>

	<p class="petit"><a href="/connexion">← Retour à la connexion</a></p>
</div>
