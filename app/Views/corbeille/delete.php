<?php
use App\Support\Csrf;
use App\Support\View;
?>
<section class="page-header reveal">
  <div>
    <a href="/corbeille" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour à la corbeille</a>
    <h1 class="page-header__title">Supprimer <span>définitivement ?</span></h1>
  </div>
</section>

<section class="panel form-section reveal" style="--d:.08s">
  <?php if ($blocking): ?>
    <p class="alert alert--error" role="alert">
      <svg class="icon"><use href="#i-alert"/></svg>
      Impossible de supprimer « <strong><?= View::e($item['label']) ?></strong> » : <?= View::e($blocking) ?>
    </p>
    <div class="page-header__actions">
      <a class="btn-ghost glow" href="/corbeille">Retour à la corbeille</a>
    </div>
  <?php else: ?>
    <p class="alert alert--error" role="alert">
      <svg class="icon"><use href="#i-alert"/></svg>
      Le <?= View::e($typeLabel) ?> « <strong><?= View::e($item['label']) ?></strong> » sera effacé de la base. Cette action est irréversible.
    </p>
    <?php if ($type === 'produits' && (int) $item['linked'] > 0): ?>
      <p><?= (int) $item['linked'] ?> ligne(s) de commande utilisent ce produit : elles gardent leur nom et leur prix (copiés), seul le lien vers le produit disparaît.</p>
    <?php elseif ($type === 'commandes'): ?>
      <p>Ses <?= (int) $item['linked'] ?> ligne(s) seront supprimées avec elle.</p>
    <?php endif; ?>

    <form method="POST" action="/corbeille/<?= View::e($type) ?>/<?= (int) $item['id'] ?>/supprimer" class="page-header__actions">
      <?= Csrf::field() ?>
      <a class="btn-ghost glow" href="/corbeille">Annuler</a>
      <button class="btn-ghost btn-ghost--danger glow" type="submit">
        <svg class="icon"><use href="#i-trash"/></svg> Oui, supprimer définitivement
      </button>
    </form>
  <?php endif; ?>
</section>
