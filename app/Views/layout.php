<?php use App\Support\View; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= View::e($title) ?> | Pia Studio</title>
</head>
<body>
    <?php if ($user): ?>
        <header>
            <a href="/dashboard">Tableau de bord</a>
            <a href="/clients">Clients</a>
            <?= View::e($user['name']) ?> (<?= View::e($user['role']) ?>)
            <a href="/logout">Se déconnecter</a>
        </header>
    <?php endif; ?>

    <main>
        <?php foreach ($flash as $type => $message): ?>
            <div class="alert alert-<?= View::e($type) ?>"><?= View::e($message) ?></div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>
</body>
</html>