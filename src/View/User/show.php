<main>
    <h1>Mon compte</h1>
    <?php if ($message !== null) : ?>
        <p role="alert"><?= $this->request->escape($message) ?></p>
    <?php else : ?>
        <p>Connecté avec l’adresse <?= $this->request->escape($email) ?>.</p>
        <p><a href="<?= BASE_URI ?>/user/edit">Modifier mon adresse e-mail</a></p>

        <form action="<?= BASE_URI ?>/user/logout" method="post">
            <input type="hidden" name="csrf_token" value="<?= $this->request->escape($csrfToken) ?>">
            <button type="submit">Se déconnecter</button>
        </form>

        <section>
            <h2>Supprimer mon compte</h2>
            <p>Cette action est définitive.</p>
            <form action="<?= BASE_URI ?>/user/delete" method="post">
                <input type="hidden" name="csrf_token" value="<?= $this->request->escape($csrfToken) ?>">
                <label>
                    <input type="checkbox" name="confirm_delete" value="1" required>
                    Je confirme la suppression de mon compte.
                </label>
                <button type="submit">Supprimer mon compte</button>
            </form>
        </section>
    <?php endif; ?>
</main>
