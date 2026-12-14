<?php
use App\Models\Order;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';
$date = fn ($d) => $d ? date('d/m/Y H:i', strtotime($d)) : '—';
?>
<section class="page-header reveal">
  <div>
    <a href="/commandes" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour à la liste</a>
    <h1 class="page-header__title">Commande <span><?= View::e($order['order_number']) ?></span></h1>
    <p class="page-header__text">
      <span class="badge badge--<?= View::e($order['status']) ?>"><?= View::e(Order::STATUSES[$order['status']] ?? $order['status']) ?></span>
    </p>
  </div>
</section>

<div class="order-layout">
  <section class="panel form-section reveal" style="--d:.08s">
    <header class="form-section__head form-section__head--compact"><div><h2>Lignes</h2></div></header>
    <?php if (!$lines): ?>
      <div class="empty">
        <span class="empty__icon"><svg class="icon"><use href="#i-receipt"/></svg></span>
        <strong>Aucune ligne dans cette commande.</strong>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Désignation</th>
              <th class="table__num">Quantité</th>
              <th class="table__num">Prix unitaire</th>
              <th class="table__num">Sous-total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lines as $l): ?>
            <tr>
              <td class="table__main"><strong><?= View::e($l['description']) ?></strong></td>
              <td data-label="Quantité" class="table__num"><?= (int) $l['quantity'] ?></td>
              <td data-label="Prix unitaire" class="table__num money"><?= $money($l['unit_price']) ?></td>
              <td data-label="Sous-total" class="table__num money"><?= $money($l['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <th colspan="3">Total</th>
              <th class="money"><?= $money($order['total']) ?></th>
            </tr>
          </tfoot>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <aside class="preview-card glow reveal" style="--d:.14s" aria-label="Informations de la commande">
    <p class="preview-card__eyebrow">Client</p>
    <div class="preview-card__id">
      <span class="avatar avatar--lg avatar--violet"><?= View::e(mb_strtoupper(mb_substr($order['customer_name'], 0, 2))) ?></span>
      <div>
        <strong><a href="/clients/<?= (int) $order['customer_id'] ?>" style="color:inherit"><?= View::e($order['customer_name']) ?></a></strong>
        <small><?= View::e($order['customer_email'] ?? '—') ?></small>
      </div>
    </div>
    <ul class="preview-card__list">
      <li><svg class="icon"><use href="#i-phone"/></svg><span><?= View::e($order['customer_phone'] ?? '—') ?></span></li>
      <li><svg class="icon"><use href="#i-calendar"/></svg><span><?= $date($order['order_date']) ?></span></li>
      <li><svg class="icon"><use href="#i-user"/></svg><span>Créée par <?= View::e($order['user_name'] ?? '—') ?></span></li>
    </ul>
    <p class="preview-card__eyebrow">Notes</p>
    <p style="font-size:.9rem;color:rgba(255,255,255,.8)"><?= $order['notes'] ? nl2br(View::e($order['notes'])) : 'Aucune note.' ?></p>
  </aside>
</div>