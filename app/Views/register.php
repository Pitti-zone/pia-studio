<?php
use App\Support\Csrf;
use App\Support\View;

$error = fn (string $f): string => isset($errors[$f])
    ? '<p style="color:#b42318">' . View::e($errors[$f]) . '</p>' : '';
?>
<h1>Créer un compte</h1>

<form method="POST" action="/inscription" novalidate>
    <?= Csrf::field() ?>

    <label for="name">Nom</label>
    <input type="text" id="name" name="name" value="<?= View::e($old['name'] ?? '') ?>">
    <?= $error('name') ?>

    <label for="email">Adresse email</label>
    <input type="email" id="email" name="email" value="<?= View::e($old['email'] ?? '') ?>">
    <?= $error('email') ?>

    <label for="password">Mot de passe (8 caractères minimum)</label>
    <input type="password" id="password" name="password">
    <?= $error('password') ?>

    <label for="password_confirm">Confirmer le mot de passe</label>
    <input type="password" id="password_confirm" name="password_confirm">
    <?= $error('password_confirm') ?>

    <button type="submit">Créer mon compte</button>
</form>

<p>Déjà un compte ? <a href="/login">Se connecter</a></p>