<?php
/** @var array $demoClients @var array $demoStaff */
$retour = Flight::request()->query->retour ?? '/client/mon-compte';
?>
<section class="section">
	<div class="carte formulaire customer-auth-form slide-up">
		<h2>🐾 Connexion client</h2>
		<p class="muted" style="text-align: center; margin-bottom: var(--e5);">Accédez à votre compte pour suivre vos commandes</p>
		<form method="POST" action="/client/connexion">
			<?= champCsrf() ?>
			<?= champEnvoiUnique() ?>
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

		<?php if (!empty($demoClients) || !empty($demoStaff)): ?>
			<div class="demo-accounts">
				<h3>🔑 Comptes de démonstration</h3>
				<p class="muted petit" style="margin-bottom: var(--e3);">Mot de passe par défaut : <strong>demo123</strong></p>
				<?php if (!empty($demoClients)): ?>
					<h4>Clients</h4>
					<ul>
						<?php foreach ($demoClients as $c): ?>
							<li><strong><?= e($c['prenom']) ?> <?= e($c['nom']) ?></strong> : <?= e($c['email']) ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if (!empty($demoStaff)): ?>
					<h4>Staff</h4>
					<ul>
						<?php foreach ($demoStaff as $u): ?>
							<li><strong><?= e($u['role']) ?></strong> : <?= e($u['email']) ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<p class="muted" style="text-align: center; margin-top: var(--e4);">Pas encore de compte ? <a href="/client/inscription" style="font-weight: 600;">Créez-en un</a></p>
		<p style="text-align: center;"><a class="lien" href="/">← Retour à l'accueil</a></p>
	</div>
</section>
