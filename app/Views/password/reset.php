<?php
use App\Support\Csrf;
use App\Support\View;

$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$error = fn (string $f): string => '<p class="field__error"><svg class="icon"><use href="#i-alert"/></svg><span class="field__error-text">'
    . View::e($errors[$f] ?? '') . '</span></p>';
?>
<main class="auth auth--single">
  <section class="auth__panel reveal">
    <div class="card glow glow--soft">
      <span class="card__eyebrow"><svg class="icon"><use href="#i-lock"/></svg> Espace studio</span>

      <?php if (!$valid): ?>
        <h1 class="card__title">Lien <span>expiré.</span></h1>
        <p class="alert alert--error" role="alert" style="margin-top:1rem">
          <svg class="icon"><use href="#i-alert"/></svg>
          Ce lien n’est plus valable : il a expiré ou a déjà été utilisé.
        </p>
        <p class="card__footer"><a class="link" href="/mot-de-passe-oublie">Demander un nouveau lien</a></p>
      <?php else: ?>
        <h1 class="card__title">Nouveau <span>mot de passe.</span></h1>
        <p class="card__subtitle">Choisissez un mot de passe d’au moins 8 caractères.</p>

        <form class="form" method="POST" action="/reinitialiser/<?= View::e($token) ?>" novalidate>
          <?= Csrf::field() ?>

          <div class="field<?= $invalid('password') ?>">
            <label class="field__label" for="password">Nouveau mot de passe</label>
            <div class="field__control glow">
              <svg class="icon field__icon"><use href="#i-lock"/></svg>
              <input class="field__input" type="password" id="password" name="password" autocomplete="new-password">
            </div>
            <?= $error('password') ?>
          </div>

          <div class="field<?= $invalid('password_confirm') ?>">
            <label class="field__label" for="password_confirm">Confirmer le mot de passe</label>
            <div class="field__control glow">
              <svg class="icon field__icon"><use href="#i-lock"/></svg>
              <input class="field__input" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">
            </div>
            <?= $error('password_confirm') ?>
          </div>

          <button class="btn-primary glow" type="submit">
            <span class="btn-primary__label">Enregistrer</span>
            <span class="btn-primary__icon">
              <svg class="icon btn-primary__arrow"><use href="#i-check"/></svg>
              <span class="btn-primary__spinner"></span>
            </span>
          </button>
        </form>
      <?php endif; ?>
    </div>
  </section>
</main>