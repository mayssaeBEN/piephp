<main>
    <h1>Connexion</h1>
    <?php if ($message !== null) : ?>
        <p><?= $this->request->escape($message) ?></p>
    <?php endif; ?>
    <form action="<?= BASE_URI ?>/user/login" method="post">
        <input type="hidden" name="csrf_token" value="<?= $this->request->escape($csrfToken) ?>">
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
