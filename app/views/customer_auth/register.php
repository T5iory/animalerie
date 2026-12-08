<?php
/** @var array $donnees @var array $erreurs */
$donnees = $donnees ?? [];
$erreurs = $erreurs ?? [];
?>
<section class="section">
	<div class="carte formulaire customer-auth-form slide-up">
		<h2>🐾 Créer votre compte</h2>
		<p class="muted" style="text-align: center; margin-bottom: var(--e5);">Rejoignez Patte & Compagnie pour suivre vos commandes et profiter de nos offres</p>
		<form method="POST" action="/client/inscription">
			<?= champCsrf() ?>
			<?= champEnvoiUnique() ?>

			<div class="grille-champs">
				<div class="form-groupe">
					<label for="nom">Nom *</label>
					<input type="text" id="nom" name="nom" value="<?= e($donnees['nom'] ?? '') ?>" required autocomplete="family-name" placeholder="Votre nom">
					<?php if (isset($erreurs['nom'])): ?>
						<p class="erreur-champ"><?= e($erreurs['nom']) ?></p>
					<?php endif; ?>
				</div>

				<div class="form-groupe">
					<label for="prenom">Prénom *</label>
					<input type="text" id="prenom" name="prenom" value="<?= e($donnees['prenom'] ?? '') ?>" required autocomplete="given-name" placeholder="Votre prénom">
					<?php if (isset($erreurs['prenom'])): ?>
						<p class="erreur-champ"><?= e($erreurs['prenom']) ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="grille-champs">
				<div class="form-groupe">
					<label for="telephone">Téléphone *</label>
					<input type="tel" id="telephone" name="telephone" value="<?= e($donnees['telephone'] ?? '') ?>" required autocomplete="tel" placeholder="034 XX XXX XX">
					<?php if (isset($erreurs['telephone'])): ?>
						<p class="erreur-champ"><?= e($erreurs['telephone']) ?></p>
					<?php endif; ?>
				</div>

				<div class="form-groupe">
					<label for="email">Email *</label>
					<input type="email" id="email" name="email" value="<?= e($donnees['email'] ?? '') ?>" required autocomplete="email" placeholder="votre@email.com">
					<?php if (isset($erreurs['email'])): ?>
						<p class="erreur-champ"><?= e($erreurs['email']) ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="form-groupe">
				<label for="adresse">Adresse</label>
				<textarea id="adresse" name="adresse" rows="3" autocomplete="street-address" placeholder="Votre adresse de livraison (optionnel)"><?= e($donnees['adresse'] ?? '') ?></textarea>
				<?php if (isset($erreurs['adresse'])): ?>
					<p class="erreur-champ"><?= e($erreurs['adresse']) ?></p>
				<?php endif; ?>
			</div>

			<div class="grille-champs">
				<div class="form-groupe">
					<label for="password">Mot de passe * (min. 8 caractères)</label>
					<input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="••••••••">
					<?php if (isset($erreurs['password'])): ?>
						<p class="erreur-champ"><?= e($erreurs['password']) ?></p>
					<?php endif; ?>
				</div>

				<div class="form-groupe">
					<label for="password_confirm">Confirmer le mot de passe *</label>
					<input type="password" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="••••••••">
					<?php if (isset($erreurs['password_confirm'])): ?>
						<p class="erreur-champ"><?= e($erreurs['password_confirm']) ?></p>
					<?php endif; ?>
				</div>
			</div>

			<button type="submit" class="bouton accent">Créer mon compte</button>
		</form>

		<p class="muted" style="text-align: center; margin-top: var(--e4);">Déjà inscrit ? <a href="/client/connexion" style="font-weight: 600;">Connectez-vous</a></p>
		<p style="text-align: center;"><a class="lien" href="/">← Retour à l'accueil</a></p>
	</div>
</section>
