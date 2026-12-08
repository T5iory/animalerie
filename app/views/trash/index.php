<?php
/** @var ?array $clients @var ?array $articles  (résultats paginés : elements + bornes) */
?>
<h1>Corbeille</h1>
<p class="muted">Les éléments supprimés sont masqués de l'application mais conservés en base (suppression logique). Leurs ventes restent intactes. Vous pouvez les restaurer.</p>

<?php if ($clients !== null): ?>
	<section class="carte">
		<h2>Clients supprimés (<?= (int)$clients['total'] ?>)</h2>
		<?php if ($clients['elements'] === []): ?>
			<p class="muted">Aucun client dans la corbeille.</p>
		<?php else: ?>
			<table class="tableau">
				<thead><tr><th>Client</th><th>Téléphone</th><th>Supprimé le</th><th>Action</th></tr></thead>
				<tbody>
					<?php foreach ($clients['elements'] as $c): ?>
						<tr>
							<td><?= e($c['prenom'] . ' ' . $c['nom']) ?></td>
							<td><?= e($c['telephone']) ?></td>
							<td><?= e(dateFr($c['deleted_at'], true)) ?></td>
							<td>
								<form method="POST" action="/clients/<?= (int)$c['id'] ?>/restaurer" class="formulaire-inline">
									<?= champCsrf() ?>
									<button type="submit" class="bouton secondaire petit-bouton">↺ Restaurer</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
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
			<table class="tableau">
				<thead><tr><th>Article</th><th>Catégorie</th><th>Supprimé le</th><th>Action</th></tr></thead>
				<tbody>
					<?php foreach ($articles['elements'] as $a): ?>
						<tr>
							<td><?= e($a['nom']) ?></td>
							<td><?= e($a['categorie']) ?></td>
							<td><?= e(dateFr($a['deleted_at'], true)) ?></td>
							<td>
								<form method="POST" action="/articles/<?= (int)$a['id'] ?>/restaurer" class="formulaire-inline">
									<?= champCsrf() ?>
									<button type="submit" class="bouton secondaire petit-bouton">↺ Restaurer</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?= pagination($articles, 'page_articles', 'article(s)') ?>
		<?php endif; ?>
	</section>
<?php endif; ?>
