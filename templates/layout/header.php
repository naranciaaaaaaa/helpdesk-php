<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - Helpdesk</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">Helpdesk</a>
        <?php if ($user !== null): ?>
            <div class="d-flex align-items-center gap-3">
                <span class="text-white"><?= e($user->getName()) ?> (<?= e($user->getRole()) ?>)</span>
                <a class="btn btn-outline-light btn-sm" href="logout.php">Se déconnecter</a>
            </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
