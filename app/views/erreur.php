<?php
/** @var int $code @var string $titre @var string $message @var string $lienRetour @var string $libelleRetour */
?>
<div class="carte carte-alerte etat-erreur">
	<p class="code-erreur" aria-hidden="true"><?= (int)$code ?></p>
	<h1><?= e($titre) ?></h1>
	<p><?= e($message) ?></p>
	<p><a class="bouton secondaire" href="<?= e($lienRetour) ?>">← <?= e($libelleRetour) ?></a></p>
</div>
