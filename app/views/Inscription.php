<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
</head>
<body>
    <header>
        <nav>
            <a href="/">Accueil</a>
        </nav>
    </header>

    <main>
        <h1>Inscription</h1>

        <?php require __DIR__ . '/_flash.php'; ?>

        <?php if (!empty($success)): ?>
            <p>Votre compte a été créé avec succès.</p>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form action="/inscription" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

            <p>
                <label for="nom">Nom :</label>
                <input type="text" id="nom" name="nom" required value="<?= htmlspecialchars($nom ?? '') ?>">
            </p>

            <p>
                <label for="email">E-mail :</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($email ?? '') ?>">
            </p>

            <p>
                <label for="password">Mot de passe :</label>
                <input type="password" id="password" name="password" required minlength="8">
            </p>

            <p>
                <label for="confirmation">Confirmer le mot de passe :</label>
                <input type="password" id="confirmation" name="confirmation" required minlength="8">
            </p>

            <button type="submit">S’inscrire</button>
        </form>
    </main>
</body>
</html>
