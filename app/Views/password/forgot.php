<?php
use App\Support\Csrf;
use App\Support\View;
?>
<main class="auth auth--single">
  <section class="auth__panel reveal">
    <div class="card glow glow--soft">
      <span class="card__eyebrow"><svg class="icon"><use href="#i-lock"/></svg> Espace studio</span>
      <h1 class="card__title">Mot de passe <span>oublié ?</span></h1>
      <p class="card__subtitle">Indiquez votre adresse e-mail : nous vous enverrons un lien pour en choisir un nouveau.</p>

      <form class="form" method="POST" action="/mot-de-passe-oublie" novalidate>
        <?= Csrf::field() ?>

        <div class="field<?= $error ? ' is-invalid' : '' ?>">
          <label class="field__label" for="email">Adresse e-mail</label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-mail"/></svg>
            <input class="field__input" type="email" id="email" name="email" value="<?= View::e($email) ?>"
                   placeholder="vous@piastudio.mg" autocomplete="email" inputmode="email" required>
          </div>
          <p class="field__error"><svg class="icon"><use href="#i-alert"/></svg><span class="field__error-text"><?= View::e($error ?? '') ?></span></p>
        </div>

        <button class="btn-primary glow" type="submit">
          <span class="btn-primary__label">Envoyer le lien</span>
          <span class="btn-primary__icon">
            <svg class="icon btn-primary__arrow"><use href="#i-send"/></svg>
            <span class="btn-primary__spinner"></span>
          </span>
        </button>
      </form>

      <p class="card__footer"><a class="link" href="/login">Retour à la connexion</a></p>
    </div>
  </section>
</main>