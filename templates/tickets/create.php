<h1 class="h3 mb-3">Nouveau ticket</h1>

<?php if ($error !== null): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="ticket-create.php" class="card card-body">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

    <div class="mb-3">
        <label class="form-label" for="title">Titre</label>
        <input class="form-control" id="title" name="title" maxlength="180"
               value="<?= e($form['title']) ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control" id="description" name="description" rows="5"
                  minlength="10" maxlength="5000" required><?= e($form['description']) ?></textarea>
        <div class="form-text">10 caractères minimum.</div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="priority">Priorité</label>
        <select class="form-select" id="priority" name="priority">
            <?php foreach (priorities() as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $value === $form['priority'] ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div>
        <button class="btn btn-primary">Créer le ticket</button>
        <a class="btn btn-link" href="index.php">Annuler</a>
    </div>
</form>
