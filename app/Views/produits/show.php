<?php
use App\Support\View;

// Petite fonction pour formater une date
$date = fn ($d) => $d ? date('d/m/Y H:i', strtotime($d)) : null;

$isService = $product['type'] === 'service';

$fields = [
    'Catégorie'  => $product['category_name'],
    'Type'       => $isService ? 'Service' : 'Produit',
    'Prix'       => number_format((int) $product['price'], 0, ',', ' ') . ' Ar',
    'Stock'      => $isService ? 'Non concerné (service)' : (string) (int) $product['stock'],
    'Statut'     => $product['is_active'] ? 'Actif' : 'Inactif',
    'Créé le'    => $date($product['created_at']),
    'Modifié le' => $date($product['updated_at']),
];
?>
<section class="page-header reveal">
  <div>
    <a href="<?= View::e(\App\Support\BackUrl::get('/produits')) ?>" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour à la liste</a>
    <h1 class="page-header__title"><?= View::e($product['name']) ?></h1>
    <p class="page-header__text">
      <span class="badge badge--<?= $isService ? 'service' : 'product' ?>"><?= $isService ? 'Service' : 'Produit' ?></span>
      <span class="badge badge--<?= $product['is_active'] ? 'actif' : 'inactive' ?>"><?= $product['is_active'] ? 'Actif' : 'Inactif' ?></span>
    </p>
  </div>
  <?php if ($canWrite): ?>
  <div class="page-header__actions">
    <a class="btn-ghost btn-ghost--danger glow" href="/produits/<?= (int) $product['id'] ?>/supprimer">
      <svg class="icon"><use href="#i-trash"/></svg> Supprimer
    </a>
    <a class="btn-primary btn-primary--auto glow" href="/produits/<?= (int) $product['id'] ?>/modifier">
      <span>Modifier</span>
      <span class="btn-primary__icon"><svg class="icon"><use href="#i-edit"/></svg></span>
    </a>
  </div>
  <?php endif; ?>
</section>

<section class="panel form-section reveal" style="--d:.08s">
  <header class="form-section__head form-section__head--compact"><div><h2>Informations</h2></div></header>
  <dl class="details">
    <?php foreach ($fields as $label => $value): ?>
      <div>
        <dt><?= View::e($label) ?></dt>
        <dd><?= ($value !== null && $value !== '') ? View::e($value) : '—' ?></dd>
      </div>
    <?php endforeach; ?>
  </dl>
</section>

<section class="panel form-section reveal" style="--d:.14s">
  <header class="form-section__head form-section__head--compact"><div><h2>Description</h2></div></header>
  <p><?= $product['description'] ? nl2br(View::e($product['description'])) : 'Aucune description.' ?></p>
</section>