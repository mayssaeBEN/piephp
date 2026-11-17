<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - PiePHP</title>
</head>
<body>
    <main>
        <h1>Connexion</h1>
        <form action="/index.php" method="post">
            <div>
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" required>
            </div>
            <div>
                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" required>
            </div>
            <button type="submit">Se connecter</button>
        </form>
    </main>
</body>
</html>
