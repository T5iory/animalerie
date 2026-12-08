<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
</head>
<body>
    <header>
        <nav>
            <a href="/">Accueil</a>
            <a href="/inscription">Inscription</a>
        </nav>
    </header>

    <main>
        <h1>Connexion</h1>

        <?php if (!empty($error)): ?>
            <p><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php require __DIR__ . '/_flash.php'; ?>

        <form action="/connexion" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

            <p>
                <label for="email">E-mail :</label>
                <input type="email" id="email" name="email" required>
            </p>

            <p>
                <label for="password">Mot de passe :</label>
                <input type="password" id="password" name="password" required>
            </p>

            <button type="submit">Se connecter</button>
        </form>
    </main>
</body>
</html>
