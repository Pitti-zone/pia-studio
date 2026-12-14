<?php
use App\Support\Csrf;
use App\Support\View;
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-mail"/></svg> Compte</p>
    <h1 class="page-header__title">Vérifiez votre <span>adresse e-mail</span></h1>
    <p class="page-header__text">Un lien a été envoyé à <strong><?= View::e($email) ?></strong>. Cliquez dessus pour activer votre compte.</p>
  </div>
</section>

<section class="panel form-section reveal" style="--d:.08s">
  <p class="alert alert--info" role="status">
    <svg class="icon"><use href="#i-lock"/></svg>
    Tant que votre adresse n’est pas vérifiée, seules cette page et votre profil sont accessibles.
  </p>
  <p>Vous n’avez rien reçu ? Vérifiez vos courriers indésirables, ou demandez un nouveau lien. Si l’adresse est fausse, corrigez-la dans votre profil.</p>

  <div class="page-header__actions">
    <form method="POST" action="/email/renvoyer">
      <?= Csrf::field() ?>
      <button class="btn-primary btn-primary--auto glow" type="submit">
        <span class="btn-primary__label">Renvoyer le lien</span>
        <span class="btn-primary__icon">
          <svg class="icon btn-primary__arrow"><use href="#i-send"/></svg>
          <span class="btn-primary__spinner"></span>
        </span>
      </button>
    </form>
    <a class="btn-ghost glow" href="/profil"><svg class="icon"><use href="#i-settings"/></svg> Mon profil</a>
  </div>
</section>
