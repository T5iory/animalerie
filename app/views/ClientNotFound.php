<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client introuvable</title>
</head>
<body>
    <main>
        <h1>404 - Client introuvable</h1>
        <p>Le client avec l’identifiant <?= htmlspecialchars((string) $id) ?> n’existe pas.</p>
        <p><a href="/clients">Retourner à la liste des clients</a></p>
    </main>
</body>
</html>
