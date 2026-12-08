<?php
/** @var array $photos  list<array{fichier:string,sujet:string,auteur:string,licence:string,licence_url:string,source:string}> */
?>
<div class="carte">
	<h1>Crédits des photos</h1>
	<p class="muted">Toutes les photos du site sont de vraies photographies issues de <a href="https://commons.wikimedia.org" rel="noopener">Wikimedia Commons</a>, publiées sous licence libre. Elles sont redimensionnées et recadrées à l'affichage. Aucune image n'est générée par intelligence artificielle.</p>
	<ul class="credits-liste">
		<?php foreach ($photos as $p): ?>
			<li>
				<img src="<?= e($p['fichier']) ?>" alt="" width="72" height="54" loading="lazy">
				<div>
					<strong><?= e($p['sujet']) ?></strong><br>
					<?= e($p['auteur'] !== '' ? $p['auteur'] : 'Auteur non indiqué') ?> ·
					<?php if ($p['licence_url'] !== ''): ?><a href="<?= e($p['licence_url']) ?>" rel="noopener"><?= e($p['licence']) ?></a><?php else: ?><?= e($p['licence']) ?><?php endif; ?>
					· <a href="<?= e($p['source']) ?>" rel="noopener">source</a>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
