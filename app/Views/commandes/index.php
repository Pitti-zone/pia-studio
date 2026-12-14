<?php
use App\Models\Order;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';

// Chiffres calculés à partir de la liste affichée
$active = array_filter($orders, fn ($o) => $o['status'] !== 'cancelled');
$revenue = array_sum(array_column($active, 'total'));
$pending = count(array_filter($orders, fn ($o) => in_array($o['status'], ['draft', 'validated'], true)));
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-receipt"/></svg> Ventes</p>
    <h1 class="page-header__title">Commandes <span><?= count($orders) ?></span></h1>
  </div>
  <div class="page-header__actions">
    <a class="btn-primary btn-primary--auto glow" href="/commandes/nouveau">
      <span>Nouvelle commande</span>
      <span class="btn-primary__icon"><svg class="icon"><use href="#i-plus"/></svg></span>
    </a>
  </div>
</section>

<section class="stats stats--3 reveal" style="--d:.06s" aria-label="Chiffres clés">
  <article class="stat stat--featured glow">
    <span class="stat__label">Chiffre d'affaires</span>
    <strong class="stat__value money"><?= $money($revenue) ?></strong>
    <span class="stat__trend">hors commandes annulées</span>
  </article>
  <article class="stat glow">
    <span class="stat__icon"><svg class="icon"><use href="#i-calendar"/></svg></span>
    <span class="stat__label">À traiter</span>
    <strong class="stat__value"><?= $pending ?></strong>
    <span class="stat__meta">brouillons et validées</span>
  </article>
  <article class="stat glow">
    <span class="stat__icon stat__icon--orange"><svg class="icon"><use href="#i-check"/></svg></span>
    <span class="stat__label">Livrées</span>
    <strong class="stat__value"><?= count(array_filter($orders, fn ($o) => $o['status'] === 'delivered')) ?></strong>
    <span class="stat__meta">au total</span>
  </article>
</section>

<section class="panel reveal" style="--d:.12s">
  <?php if (!$orders): ?>
    <div class="empty">
      <span class="empty__icon"><svg class="icon"><use href="#i-receipt"/></svg></span>
      <strong>Aucune commande pour le moment.</strong>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Numéro</th>
            <th>Client</th>
            <th>Date</th>
            <th>Statut</th>
            <th class="table__num">Total</th>
            <th>Créée par</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
          <tr class="glow">
            <td class="table__main">
              <a class="client-cell" href="/commandes/<?= (int) $o['id'] ?>">
                <span class="avatar avatar--violet"><svg class="icon"><use href="#i-receipt"/></svg></span>
                <div><strong><?= View::e($o['order_number']) ?></strong></div>
              </a>
            </td>
            <td data-label="Client"><?= View::e($o['customer_name']) ?></td>
            <td data-label="Date" class="table__muted"><?= View::e(date('d/m/Y', strtotime($o['order_date']))) ?></td>
            <td data-label="Statut"><span class="badge badge--<?= View::e($o['status']) ?>"><?= View::e(Order::STATUSES[$o['status']] ?? $o['status']) ?></span></td>
            <td data-label="Total" class="table__num money"><?= $money($o['total']) ?></td>
            <td data-label="Créée par"><?= View::e($o['user_name'] ?? '—') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>