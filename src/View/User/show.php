<main>
    <h1>Mon compte</h1>
    <p>Connecté avec l’adresse <?= $this->request->escape($email) ?>.</p>
    <form action="<?= BASE_URI ?>/user/logout" method="post">
        <input type="hidden" name="csrf_token" value="<?= $this->request->escape($csrfToken) ?>">
        <button type="submit">Se déconnecter</button>
    </form>
</main>
