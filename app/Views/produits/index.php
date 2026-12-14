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

<?php if ($lowStock): ?>
  <p class="alert alert--warning reveal" role="status">
    <svg class="icon"><use href="#i-alert"/></svg>
    Produits en stock bas : moins de <?= (int) $lowStockThreshold ?> unités.
    <a class="link" href="/produits">Voir tout le catalogue</a>
  </p>
<?php endif; ?>

<section class="panel reveal" style="--d:.08s">
  <form class="filters" method="GET" action="/produits">
    <label class="select select--sm glow">
      <svg class="icon"><use href="#i-filter"/></svg>
      <span class="sr-only">Catégorie</span>
      <select id="categorie" name="categorie" data-auto-submit>
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= View::e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php if ($lowStock): ?><input type="hidden" name="stock" value="bas"><?php endif; ?>
    <a class="chip chip--alert<?= $lowStock ? ' is-active' : '' ?>" href="/produits?<?= View::e(http_build_query(array_filter(['categorie' => $category, 'stock' => $lowStock ? null : 'bas']))) ?>">
      <svg class="icon"><use href="#i-alert"/></svg> Stock bas
    </a>
    <noscript><button class="btn-ghost btn-ghost--sm" type="submit">Filtrer</button></noscript>
  </form>
  <?php if (!$products): ?>
    <div class="empty">
      <span class="empty__icon"><svg class="icon"><use href="#i-briefcase"/></svg></span>
      <?php if ($category !== null || $lowStock): ?>
        <strong><?= $lowStock ? 'Aucun produit en stock bas.' : 'Aucun produit dans cette catégorie.' ?></strong>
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
