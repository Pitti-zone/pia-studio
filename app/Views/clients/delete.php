<?php
use App\Support\Csrf;
use App\Support\View;
?>
<section class="page-header reveal">
  <div>
    <a href="/clients/<?= (int) $customer['id'] ?>" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour à la fiche</a>
    <h1 class="page-header__title">Supprimer <span>ce client ?</span></h1>
  </div>
</section>

<section class="panel form-section reveal" style="--d:.08s">
  <p class="alert alert--error" role="alert">
    <svg class="icon"><use href="#i-alert"/></svg>
    Voulez-vous vraiment supprimer « <strong><?= View::e($customer['name']) ?></strong> » ?
  </p>
  <p>Le client disparaîtra de la liste, mais restera dans la corbeille.</p>

  <form method="POST" action="/clients/<?= (int) $customer['id'] ?>/supprimer" class="page-header__actions">
    <?= Csrf::field() ?>
    <a class="btn-ghost glow" href="/clients/<?= (int) $customer['id'] ?>">Annuler</a>
    <button class="btn-ghost btn-ghost--danger glow" type="submit">
      <svg class="icon"><use href="#i-trash"/></svg> Oui, supprimer
    </button>
  </form>
</section>