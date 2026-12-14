<?php use App\Support\View; ?>
<main class="auth auth--single">
  <section class="auth__panel reveal">
    <div class="card glow glow--soft">
      <span class="card__eyebrow"><svg class="icon"><use href="#i-mail"/></svg> Adresse e-mail</span>
      <h1 class="card__title"><?= View::e($title) ?></h1>
      <p class="alert alert--error" role="alert" style="margin-top:1rem">
        <svg class="icon"><use href="#i-alert"/></svg>
        <?= View::e($message) ?>
      </p>
      <p class="card__footer">
        <a class="link" href="/email/a-verifier">Demander un nouveau lien</a> ·
        <a class="link" href="/login">Connexion</a>
      </p>
    </div>
  </section>
</main>
