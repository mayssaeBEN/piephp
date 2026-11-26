<main>
    <h1>Modifier mon adresse e-mail</h1>
    <?php if ($message !== null) : ?>
        <p role="alert"><?= $this->request->escape($message) ?></p>
    <?php endif; ?>

    <form action="<?= BASE_URI ?>/user/edit" method="post">
        <input type="hidden" name="csrf_token" value="<?= $this->request->escape($csrfToken) ?>">
        <div>
            <label for="email">Nouvelle adresse e-mail</label>
            <input id="email" name="email" type="email"
                   value="<?= $this->request->escape($email) ?>" maxlength="255" required>
        </div>
        <button type="submit">Enregistrer</button>
    </form>
    <p><a href="<?= BASE_URI ?>/user/show">Annuler et revenir à mon compte</a></p>
</main>
