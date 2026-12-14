<?php
use App\Support\Csrf;
use App\Support\View;

// Classe et message d'erreur d'un champ
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$error = fn (string $f): string => '<p class="field__error"><svg class="icon"><use href="#i-alert"/></svg><span class="field__error-text">'
    . View::e($errors[$f] ?? '') . '</span></p>';
?>
<main class="auth auth--single">
  <section class="auth__panel reveal">
    <div class="card glow glow--soft">
      <span class="card__eyebrow"><svg class="icon"><use href="#i-pen"/></svg> Espace studio</span>
      <h1 class="card__title">Créer <span>un compte.</span></h1>
      <p class="card__subtitle">Quelques informations et vous pourrez vous connecter.</p>

      <form class="form" method="POST" action="/inscription" novalidate data-validate>
        <?= Csrf::field() ?>

        <div class="field<?= $invalid('name') ?>">
          <label class="field__label" for="name">Nom</label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-user"/></svg>
            <input class="field__input" type="text" id="name" name="name" required value="<?= View::e($old['name'] ?? '') ?>" autocomplete="name">
          </div>
          <?= $error('name') ?>
        </div>

        <div class="field<?= $invalid('email') ?>">
          <label class="field__label" for="email">Adresse e-mail</label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-mail"/></svg>
            <input class="field__input" type="email" id="email" name="email" required value="<?= View::e($old['email'] ?? '') ?>" autocomplete="email" inputmode="email">
          </div>
          <?= $error('email') ?>
        </div>

        <div class="field<?= $invalid('password') ?>">
          <label class="field__label" for="password">Mot de passe <small>8 caractères minimum</small></label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-lock"/></svg>
            <input class="field__input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
          </div>
          <?= $error('password') ?>
        </div>

        <div class="field<?= $invalid('password_confirm') ?>">
          <label class="field__label" for="password_confirm">Confirmer le mot de passe</label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-lock"/></svg>
            <input class="field__input" type="password" id="password_confirm" name="password_confirm" required data-match="password" autocomplete="new-password">
          </div>
          <?= $error('password_confirm') ?>
        </div>

        <button class="btn-primary glow" type="submit">
          <span class="btn-primary__label">Créer mon compte</span>
          <span class="btn-primary__icon">
            <svg class="icon btn-primary__arrow"><use href="#i-arrow"/></svg>
            <span class="btn-primary__spinner"></span>
          </span>
        </button>
      </form>

      <p class="card__footer">Déjà un compte ? <a class="link" href="/login">Se connecter</a></p>
    </div>
  </section>
</main>