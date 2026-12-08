<?php
$error = $_SESSION['error'] ?? ($_SESSION['flash']['error'] ?? null);
$success = $_SESSION['flash']['success'] ?? null;
unset($_SESSION['flash']);
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | Pia Studio</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f5f3f8;
            font-family: Arial, sans-serif;
        }

        .login {
            width: min(90%, 400px);
            padding: 40px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px #00000010;
        }

        h1 {
            margin: 0 0 8px;
            color: #29212f;
        }

        p {
            color: #777;
            margin-bottom: 30px;
        }

        label {
            display: block;
            margin: 18px 0 8px;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: 0;
            border-radius: 8px;
            background: #29212f;
            color: white;
            font-size: 15px;
            cursor: pointer;
        }

        .error {
            padding: 12px;
            border-radius: 8px;
            background: #ffe9e9;
            color: #b42318;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <main class="login">
        <h1>Pia Studio</h1>
        <p>Connectez-vous à votre espace.</p>
        <?php if ($success): ?>
            <p style="color:#067647"><?= htmlspecialchars($success) ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="/login" method="POST">
            <?= App\Support\Csrf::field() ?>

            <label for="email">Adresse email</label>
            <input
                type="email"
                id="email"
                name="email"
                required
                autocomplete="username"
            >

            <label for="password">Mot de passe</label>
            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password"
            >

            <button type="submit">Se connecter</button>
        </form>
        <p>Pas encore de compte ? <a href="/inscription">Créer un compte</a></p>
    </main>

</body>
</html>
