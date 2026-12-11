<?php
/** @var array $user @var array $saisie @var array $erreursInfos @var array $erreursMdp @var bool $emailVerifie @var ?string $emailEnAttente */
$roles = ['vendeur' => 'Vendeur (utilisateur)', 'gestionnaire' => 'Gestionnaire', 'admin' => 'Administrateur'];
$err = function (array $erreurs, string $champ): string {
	return !empty($erreurs[$champ]) ? '<p class="erreur-champ" id="err-' . $champ . '">' . e($erreurs[$champ]) . '</p>' : '';
};
$aria = fn(array $erreurs, string $champ) => !empty($erreurs[$champ]) ? 'aria-invalid="true" aria-describedby="err-' . $champ . '"' : '';
?>
<h1>Mon profil</h1>

<div class="grille-2">
	<section class="carte">
		<h2>Mes informations</h2>
		<?php if ($erreursInfos !== []): ?>
			<div class="message message-erreur" role="alert">⚠ Informations non enregistrées : corrigez les champs signalés.</div>
		<?php endif; ?>
		<?php if ($emailEnAttente !== null): ?>
			<div class="message message-info">
				<p><span aria-hidden="true">ℹ</span> Confirmez la nouvelle adresse <strong><?= e($emailEnAttente) ?></strong> avec le lien envoyé. Jusque-là, <?= e($user['email']) ?> reste votre adresse de connexion.</p>
				<?php if ($emailVerifie): // sinon le bouton est déjà dans le bandeau ?>
					<form method="POST" action="/verifier-email/renvoyer">
						<?= champCsrf() ?>
						<button type="submit" class="bouton secondaire" data-chargement="Envoi…">Renvoyer le lien</button>
					</form>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<form method="POST" action="/profil" class="formulaire" novalidate>
			<?= champCsrf() ?>
			<div class="champ">
				<label for="nom">Nom *</label>
				<input type="text" id="nom" name="nom" value="<?= e($saisie['nom']) ?>" required maxlength="100" autocomplete="name" <?= $aria($erreursInfos, 'nom') ?>>
				<?= $err($erreursInfos, 'nom') ?>
			</div>
			<div class="champ">
				<label for="email">E-mail de connexion *</label>
				<input type="email" id="email" name="email" value="<?= e($saisie['email']) ?>" required autocomplete="email" <?= $aria($erreursInfos, 'email') ?>>
				<?= $err($erreursInfos, 'email') ?>
			</div>
			<div class="champ">
				<label for="mdp_confirmation_email">Mot de passe actuel <span class="muted">(seulement si vous changez d'e-mail)</span></label>
				<input type="password" id="mdp_confirmation_email" name="mdp_confirmation_email" autocomplete="current-password" <?= $aria($erreursInfos, 'mdp_confirmation_email') ?>>
				<?= $err($erreursInfos, 'mdp_confirmation_email') ?>
			</div>
			<div class="champ">
				<span class="label">Rôle</span>
				<p class="valeur-fixe">🔒 <?= e($roles[$user['role']] ?? $user['role']) ?> <span class="muted petit">— modifiable uniquement par un administrateur</span></p>
			</div>
			<div class="actions-formulaire">
				<button type="submit" class="bouton" data-chargement="Enregistrement…">Enregistrer mes informations</button>
			</div>
		</form>
	</section>

	<section class="carte">
		<h2>Changer de mot de passe</h2>
		<?php if ($erreursMdp !== []): ?>
			<div class="message message-erreur" role="alert">⚠ Mot de passe non modifié : corrigez les champs signalés.</div>
		<?php endif; ?>
		<?php if (!$emailVerifie): ?>
			<p class="muted">Vérifiez d'abord votre adresse e-mail pour pouvoir changer de mot de passe.</p>
		<?php else: ?>
		<form method="POST" action="/profil/mot-de-passe" class="formulaire" novalidate>
			<?= champCsrf() ?>
			<div class="champ">
				<label for="ancien_mdp">Mot de passe actuel *</label>
				<input type="password" id="ancien_mdp" name="ancien_mdp" required autocomplete="current-password" <?= $aria($erreursMdp, 'ancien_mdp') ?>>
				<?= $err($erreursMdp, 'ancien_mdp') ?>
			</div>
			<div class="champ">
				<label for="nouveau_mdp">Nouveau mot de passe * <span class="muted">(8 caractères minimum)</span></label>
				<input type="password" id="nouveau_mdp" name="nouveau_mdp" required minlength="8" autocomplete="new-password" <?= $aria($erreursMdp, 'nouveau_mdp') ?>>
				<?= $err($erreursMdp, 'nouveau_mdp') ?>
			</div>
			<div class="champ">
				<label for="confirmation_mdp">Confirmer le nouveau mot de passe *</label>
				<input type="password" id="confirmation_mdp" name="confirmation_mdp" required autocomplete="new-password" <?= $aria($erreursMdp, 'confirmation_mdp') ?>>
				<?= $err($erreursMdp, 'confirmation_mdp') ?>
			</div>
			<div class="actions-formulaire">
				<button type="submit" class="bouton" data-chargement="Modification…">Changer le mot de passe</button>
			</div>
		</form>
		<?php endif; ?>
	</section>
</div>
