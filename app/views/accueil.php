<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - E-commerce</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <header>
        <div class="container">
            <nav>
                <a href="/" class="logo">Trans ITU</a>
                <ul class="menu">
                    <li><a href="/">Accueil</a></li>
                    <li><a href="/insert">inserer donnees</a></li>
                    <li><a href="/produit">Liste des Produits</a></li>
                    <li><a href="/clients">Liste des Clients</a></li>
                    <?php if (!empty($user)): ?>
                        <li><a href="/deconnexion">Déconnexion</a></li>
                    <?php else: ?>
                        <li><a href="/connexion">Connexion</a></li>
                        <li><a href="/inscription">Inscription</a></li>
                    <?php endif; ?>
                    <?php if (isset($categories) && !empty($categories)): ?>
                        <?php foreach ($categories as $category): ?>
                            <li><a href="/categorie/<?= htmlspecialchars($category['id']) ?>"><?= htmlspecialchars($category['nom']) ?></a></li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <?php require __DIR__ . '/_flash.php'; ?>
        <br>
        <h1>Accueil</h1>
    </main>
    <footer>
        <p>&copy; 2025 Trans ITU</p>
    </footer>
</body>

</html>