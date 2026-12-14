<?php
use App\Support\Csrf;
use App\Support\View;
?>
<section class="page-header reveal">
  <div>
    <a href="/produits/<?= (int) $product['id'] ?>" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour à la fiche</a>
    <h1 class="page-header__title">Supprimer <span>ce produit ?</span></h1>
  </div>
</section>

<section class="panel form-section reveal" style="--d:.08s">
  <p class="alert alert--error" role="alert">
    <svg class="icon"><use href="#i-alert"/></svg>
    Voulez-vous vraiment supprimer « <strong><?= View::e($product['name']) ?></strong> » ?
  </p>
  <p>Le produit disparaîtra de la liste et ne sera plus proposé dans les nouvelles commandes. Les commandes passées gardent leurs lignes (nom et prix copiés).</p>

  <form method="POST" action="/produits/<?= (int) $product['id'] ?>/supprimer" class="page-header__actions">
    <?= Csrf::field() ?>
    <a class="btn-ghost glow" href="/produits/<?= (int) $product['id'] ?>">Annuler</a>
    <button class="btn-ghost btn-ghost--danger glow" type="submit">
      <svg class="icon"><use href="#i-trash"/></svg> Oui, supprimer
    </button>
  </form>
</section>