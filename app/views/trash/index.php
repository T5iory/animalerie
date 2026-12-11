<?php
/** @var ?array $clients @var ?array $articles  (résultats paginés : elements + bornes) @var array $user */
$purge = peut('corbeille.purger', $user);
?>
<h1><?= e(t('menu.corbeille')) ?></h1>
<p class="muted">Les éléments supprimés sont masqués de l'application mais conservés en base (suppression logique). Leurs ventes restent intactes.
<?= $purge ? 'L\'administrateur peut les supprimer définitivement s\'ils n\'ont aucune vente.' : 'Vous pouvez les restaurer.' ?></p>

<?php if (($clients['total'] ?? 0) + ($articles['total'] ?? 0) === 0): ?>
	<div class="carte etat-vide">
		<p class="etat-vide-icone" aria-hidden="true"><?= icone('corbeille') ?></p>
		<p><strong>La corbeille est vide.</strong></p>
		<p class="muted">Les clients et les articles supprimés apparaîtront ici et pourront être restaurés.</p>
	</div>
	<?php return; ?>
<?php endif; ?>

<?php if ($clients !== null): ?>
	<section class="carte">
		<h2>Clients supprimés (<?= (int)$clients['total'] ?>)</h2>
		<?php if ($clients['elements'] === []): ?>
			<p class="muted">Aucun client dans la corbeille.</p>
		<?php else: ?>
			<div class="tableau-conteneur"><table class="tableau">
				<thead><tr><th>Client</th><th>Téléphone</th><th>Supprimé le</th><th>Actions</th></tr></thead>
				<tbody>
					<?php foreach ($clients['elements'] as $c): ?>
						<tr>
							<td><?= e($c['prenom'] . ' ' . $c['nom']) ?></td>
							<td><?= e($c['telephone']) ?></td>
							<td><?= e(dateFr($c['deleted_at'], true)) ?></td>
							<td>
								<?php if (peut('clients.restaurer', $user)): ?>
									<form method="POST" action="/clients/<?= (int)$c['id'] ?>/restaurer" class="formulaire-inline">
										<?= champCsrf() ?>
										<button type="submit" class="bouton secondaire petit-bouton"><?= icone('restaurer') ?> <?= e(t('bouton.restaurer')) ?></button>
									</form>
								<?php endif; ?>
								<?php if ($purge): ?>
									<a class="lien lien-danger" href="/corbeille/clients/<?= (int)$c['id'] ?>/supprimer-definitivement"><?= icone('croix') ?> <?= e(t('bouton.supprimer_definitivement')) ?></a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table></div>
			<?= pagination($clients, 'page_clients', 'client(s)') ?>
		<?php endif; ?>
	</section>
<?php endif; ?>

<?php if ($articles !== null): ?>
	<section class="carte">
		<h2>Articles supprimés (<?= (int)$articles['total'] ?>)</h2>
		<?php if ($articles['elements'] === []): ?>
			<p class="muted">Aucun article dans la corbeille.</p>
		<?php else: ?>
			<div class="tableau-conteneur"><table class="tableau">
				<thead><tr><th>Article</th><th>Catégorie</th><th>Supprimé le</th><th>Actions</th></tr></thead>
				<tbody>
					<?php foreach ($articles['elements'] as $a): ?>
						<tr>
							<td><?= e($a['nom']) ?></td>
							<td><?= e($a['categorie']) ?></td>
							<td><?= e(dateFr($a['deleted_at'], true)) ?></td>
							<td>
								<?php if (peut('articles.gerer', $user)): ?>
									<form method="POST" action="/articles/<?= (int)$a['id'] ?>/restaurer" class="formulaire-inline">
										<?= champCsrf() ?>
										<button type="submit" class="bouton secondaire petit-bouton"><?= icone('restaurer') ?> <?= e(t('bouton.restaurer')) ?></button>
									</form>
								<?php endif; ?>
								<?php if ($purge): ?>
									<a class="lien lien-danger" href="/corbeille/articles/<?= (int)$a['id'] ?>/supprimer-definitivement"><?= icone('croix') ?> <?= e(t('bouton.supprimer_definitivement')) ?></a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table></div>
			<?= pagination($articles, 'page_articles', 'article(s)') ?>
		<?php endif; ?>
	</section>
<?php endif; ?>
