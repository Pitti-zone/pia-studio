<?php
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-briefcase"/></svg> Catalogue</p>
    <h1 class="page-header__title">Produits <span><?= count($products) ?></span></h1>
    <p class="page-header__text">Les services et produits proposés par le studio.</p>
  </div>
  <?php if ($canWrite): ?>
  <div class="page-header__actions">
    <a class="btn-primary btn-primary--auto glow" href="/produits/nouveau">
      <span>Nouveau produit</span>
      <span class="btn-primary__icon"><svg class="icon"><use href="#i-plus"/></svg></span>
    </a>
  </div>
  <?php endif; ?>
</section>

<section class="panel reveal" style="--d:.08s">
      <nav class="chips filters__chips" aria-label="Filtrer par catégorie">
    <a class="chip<?= $category === null ? ' is-active' : '' ?>" href="/produits"<?= $category === null ? ' aria-current="true"' : '' ?>>Toutes</a>
    <?php foreach ($categories as $c): ?>
      <a class="chip<?= $category === (int) $c['id'] ? ' is-active' : '' ?>" href="/produits?categorie=<?= (int) $c['id'] ?>"<?= $category === (int) $c['id'] ? ' aria-current="true"' : '' ?>><?= View::e($c['name']) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if (!$products): ?>
    <div class="empty">
      <span class="empty__icon"><svg class="icon"><use href="#i-briefcase"/></svg></span>
      <?php if ($category !== null): ?>
        <strong>Aucun produit dans cette catégorie.</strong>
        <p><a class="link" href="/produits">Voir tous les produits</a></p>
      <?php else: ?>
        <strong>Aucun produit pour le moment.</strong>
        <?php if ($canWrite): ?><p><a class="link" href="/produits/nouveau">Créer le premier produit</a></p><?php endif; ?>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Nom</th>
            <th>Catégorie</th>
            <th>Type</th>
            <th class="table__num">Prix</th>
            <th class="table__num">Stock</th>
            <th>Statut</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
          <tr class="glow">
            <td class="table__main">
              <a class="client-cell" href="/produits/<?= (int) $p['id'] ?>">
                <span class="avatar avatar--<?= $p['type'] === 'service' ? 'violet' : 'orange' ?>">
                  <svg class="icon"><use href="#i-<?= $p['type'] === 'service' ? 'pen' : 'briefcase' ?>"/></svg>
                </span>
                <div><strong><?= View::e($p['name']) ?></strong></div>
              </a>
            </td>
            <td data-label="Catégorie"><?= View::e($p['category_name']) ?></td>
            <td data-label="Type"><span class="badge badge--<?= $p['type'] === 'service' ? 'service' : 'product' ?>"><?= $p['type'] === 'service' ? 'Service' : 'Produit' ?></span></td>
            <td data-label="Prix" class="table__num money"><?= $money($p['price']) ?></td>
            <td data-label="Stock" class="table__num"><?= $p['type'] === 'service' ? '—' : (int) $p['stock'] ?></td>
            <td data-label="Statut"><span class="badge badge--<?= $p['is_active'] ? 'actif' : 'inactive' ?>"><?= $p['is_active'] ? 'Actif' : 'Inactif' ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
