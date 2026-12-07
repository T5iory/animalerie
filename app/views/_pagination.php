<?php if (isset($page, $totalPages, $url)): ?>
    <p>
        <?php if ($page > 1): ?>
            <a href="<?= $url ?>?page=<?= $page - 1 ?>">Précédent</a>
        <?php endif; ?>

        Page <?= $page ?> / <?= $totalPages ?>

        <?php if ($page < $totalPages): ?>
            <a href="<?= $url ?>?page=<?= $page + 1 ?>">Suivant</a>
        <?php endif; ?>
    </p>
<?php endif; ?>
