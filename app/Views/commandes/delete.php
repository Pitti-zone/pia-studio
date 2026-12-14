<?php
use App\Support\Csrf;
use App\Support\View;
?>
<section class="page-header reveal">
  <div>
    <a href="/commandes/<?= (int) $order['id'] ?>" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour à la fiche</a>
    <h1 class="page-header__title">Supprimer <span>cette commande ?</span></h1>
  </div>
</section>

<section class="panel form-section reveal" style="--d:.08s">
  <p class="alert alert--error" role="alert">
    <svg class="icon"><use href="#i-alert"/></svg>
    Voulez-vous vraiment supprimer « <strong><?= View::e($order['order_number']) ?></strong> » ?
  </p>
  <p>La commande disparaîtra de la liste et des totaux, mais restera dans la corbeille de l’administrateur.</p>

  <form method="POST" action="/commandes/<?= (int) $order['id'] ?>/supprimer" class="page-header__actions">
    <?= Csrf::field() ?>
    <a class="btn-ghost glow" href="/commandes/<?= (int) $order['id'] ?>">Annuler</a>
    <button class="btn-ghost btn-ghost--danger glow" type="submit">
      <svg class="icon"><use href="#i-trash"/></svg> Oui, supprimer
    </button>
  </form>
</section>