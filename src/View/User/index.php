<main>
    <h1>Espace utilisateur</h1>
    <?php if ($isLoggedIn) : ?>
        <p><a href="<?= BASE_URI ?>/user/show">Mon compte</a></p>
    <?php else : ?>
        <ul>
            <li><a href="<?= BASE_URI ?>/user/register">Créer un compte</a></li>
            <li><a href="<?= BASE_URI ?>/user/login">Se connecter</a></li>
        </ul>
    <?php endif; ?>
</main>
