<?php
/** @var array $comptes @var int $page @var int $pages @var int $total @var array $user */
?>
<div class="barre-actions">
	<h1><?= e(t('titre.comptes')) ?> <span class="badge"><?= (int)$total ?></span></h1>
</div>
<p class="muted petit">Les nouveaux comptes créés par la page d'inscription ont le rôle « Vendeur ». Seul l'administrateur peut changer un rôle.</p>

<div class="carte tableau-conteneur">
	<table class="tableau">
		<caption class="sr-only">Comptes de l'équipe et leurs rôles</caption>
		<thead>
			<tr><th>Nom</th><th>E-mail</th><th>Créé le</th><th class="nombre">Ventes saisies</th><th>Rôle</th></tr>
		</thead>
		<tbody>
			<?php foreach ($comptes as $c): ?>
				<tr>
					<td><?= e($c['nom']) ?><?= (int)$c['id'] === (int)$user['id'] ? ' <span class="muted petit">(vous)</span>' : '' ?></td>
					<td><?= e($c['email']) ?></td>
					<td><?= e(dateFr($c['created_at'])) ?></td>
					<td class="nombre"><?= (int)$c['nb_ventes'] ?></td>
					<td>
						<?php if ((int)$c['id'] === (int)$user['id']): ?>
							<?= e(ROLES[$c['role']] ?? $c['role']) ?>
						<?php else: ?>
							<form method="POST" action="/comptes/<?= (int)$c['id'] ?>/role" class="formulaire-inline">
								<?= champCsrf() ?>
								<label class="sr-only" for="role-<?= (int)$c['id'] ?>">Rôle de <?= e($c['nom']) ?></label>
								<select id="role-<?= (int)$c['id'] ?>" name="role">
									<?php foreach (ROLES as $cle => $libelle): ?>
										<option value="<?= e($cle) ?>" <?= $c['role'] === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="bouton secondaire petit"><?= e(t('bouton.enregistrer')) ?></button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?= pagination(['page' => $page, 'pages' => $pages, 'total' => $total], 'page', 'compte(s)') ?>
