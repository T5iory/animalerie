<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trajet Rentable Par Jour - Trans ITU</title>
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
                    <li><a href="/ListevoitureParJ">Liste/j vehicule&chauffeur</a></li>
                    <li><a href="/BeneficeVoiture">total benefice/vehicule</a></li>
                    <li><a href="/BeneficeJour">total benefice/j</a></li>
                    <li><a href="/trajetrentable">trajet le plus rentable/j</a></li>
                     <li><a href="/VoitureDispo">Vehicule disponible</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <br>
        <h1>Trajet rentable par jour</h1>
        <?php if (!empty($trajetR)) { ?>
            <table border="1">
                <tr>
                    <th>jour</th>
                    <th>idTrajet</th>
                    <th>Recette</th>
                    <th>Carburant</th>
                    <th>marge</th>
                </tr>
                <?php foreach ($trajetR as $value) { ?>
                    <tr>
                        <td><?= $value['jour'] ?></td>
                        <td><?= $value['idtrajet'] ?></td>
                        <td><?= $value['MontantRecette'] ?></td>
                        <td><?= $value['MontantCarburant'] ?></td>
                        <td><?= $value['marge'] ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
    </main>
    <footer>
        <p>&copy; 2025 Trans ITU</p>
    </footer>
</body>

</html>