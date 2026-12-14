<?php
use App\Models\Order;
use App\Support\Csrf;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';
$date = fn ($d) => $d ? date('d/m/Y H:i', strtotime($d)) : '—';
?>
<section class="page-header reveal">
  <div>
    <a href="<?= View::e(\App\Support\BackUrl::get('/commandes')) ?>" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour à la liste</a>
    <h1 class="page-header__title">Commande <span><?= View::e($order['order_number']) ?></span></h1>
    <p class="page-header__text">
      <span class="badge badge--<?= View::e($order['status']) ?>"><?= View::e(Order::STATUSES[$order['status']] ?? $order['status']) ?></span>
    </p>
  </div>

  <?php if ($nextStatuses || $canCancel || $canDelete): ?>
  <div class="page-header__actions">
    <?php if ($canDelete): ?>
    <a class="btn-ghost btn-ghost--danger glow" href="/commandes/<?= (int) $order['id'] ?>/supprimer">
      <svg class="icon"><use href="#i-trash"/></svg> Supprimer
    </a>
    <?php endif; ?>

    <?php if ($canCancel): ?>
    <form method="POST" action="/commandes/<?= (int) $order['id'] ?>/annuler">
      <?= Csrf::field() ?>
      <button class="btn-ghost btn-ghost--danger glow" type="submit">
        <svg class="icon"><use href="#i-x"/></svg> Annuler la commande
      </button>
    </form>
    <?php endif; ?>

    <?php foreach ($nextStatuses as $next): ?>
    <form method="POST" action="/commandes/<?= (int) $order['id'] ?>/statut">
      <?= Csrf::field() ?>
      <input type="hidden" name="status" value="<?= View::e($next) ?>">
      <button class="btn-primary btn-primary--auto glow" type="submit">
        <span class="btn-primary__label"><?= View::e(Order::ACTIONS[$next]) ?></span>
        <span class="btn-primary__icon">
          <svg class="icon btn-primary__arrow"><use href="#i-check"/></svg>
          <span class="btn-primary__spinner"></span>
        </span>
      </button>
    </form>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<div class="order-layout">
  <div class="client-form__main">
    <section class="panel form-section reveal" style="--d:.08s">
      <header class="form-section__head form-section__head--compact">
        <div>
          <h2>Lignes</h2>
          <?php if ($editable): ?><p>Commande en brouillon : vous pouvez modifier les lignes, le total est recalculé à chaque changement.</p><?php endif; ?>
        </div>
      </header>

      <?php if (!$lines): ?>
        <div class="empty">
          <span class="empty__icon"><svg class="icon"><use href="#i-receipt"/></svg></span>
          <strong>Aucune ligne dans cette commande.</strong>
          <?php if ($editable): ?><p>Ajoutez un produit avec le formulaire ci-dessous.</p><?php endif; ?>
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
                <?php if ($editable): ?><th class="table__actions"><span class="sr-only">Actions</span></th><?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($lines as $l): ?>
              <?php $lineUrl = '/commandes/' . (int) $order['id'] . '/lignes/' . (int) $l['id']; ?>
              <tr>
                <td class="table__main"><strong><?= View::e($l['description']) ?></strong></td>
                <td data-label="Quantité" class="table__num">
                  <?php if ($editable): ?>
                    <form class="qty-form" method="POST" action="<?= $lineUrl ?>/modifier">
                      <?= Csrf::field() ?>
                      <input class="field__input field__input--soft" type="number" name="quantity" min="1" max="10000" step="1"
                             value="<?= (int) $l['quantity'] ?>" aria-label="Quantité">
                      <button class="btn-icon btn-icon--sm" type="submit" aria-label="Mettre à jour la quantité" title="Mettre à jour">
                        <svg class="icon"><use href="#i-refresh"/></svg>
                      </button>
                    </form>
                  <?php else: ?>
                    <?= (int) $l['quantity'] ?>
                  <?php endif; ?>
                </td>
                <td data-label="Prix unitaire" class="table__num money"><?= $money($l['unit_price']) ?></td>
                <td data-label="Sous-total" class="table__num money"><?= $money($l['subtotal']) ?></td>
                <?php if ($editable): ?>
                <td class="table__actions">
                  <form method="POST" action="<?= $lineUrl ?>/supprimer">
                    <?= Csrf::field() ?>
                    <button class="btn-icon btn-icon--sm" type="submit" aria-label="Retirer la ligne" title="Retirer">
                      <svg class="icon"><use href="#i-trash"/></svg>
                    </button>
                  </form>
                </td>
                <?php endif; ?>
              </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <th colspan="3">Total</th>
                <th class="money"><?= $money($order['total']) ?></th>
                <?php if ($editable): ?><th></th><?php endif; ?>
              </tr>
            </tfoot>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <?php if ($editable): ?>
    <section class="panel form-section glow glow--soft reveal" style="--d:.12s">
      <header class="form-section__head form-section__head--compact"><div><h2>Ajouter une ligne</h2><p>Le prix est celui du produit au moment de l'ajout.</p></div></header>
      <form class="add-line" method="POST" action="/commandes/<?= (int) $order['id'] ?>/lignes">
        <?= Csrf::field() ?>
        <div class="field">
          <label class="field__label" for="product_id">Produit</label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-briefcase"/></svg>
            <select class="field__input field__input--soft field__select" id="product_id" name="product_id">
              <option value="">Choisir…</option>
              <?php foreach ($products as $p): ?>
              <option value="<?= (int) $p['id'] ?>"><?= View::e($p['name']) ?> (<?= $money($p['price']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="field">
          <label class="field__label" for="quantity">Quantité</label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-hash"/></svg>
            <input class="field__input field__input--soft" type="number" id="quantity" name="quantity" min="1" max="10000" step="1" value="1">
          </div>
        </div>
        <button class="btn-primary btn-primary--auto glow" type="submit">
          <span class="btn-primary__label">Ajouter</span>
          <span class="btn-primary__icon">
            <svg class="icon btn-primary__arrow"><use href="#i-plus"/></svg>
            <span class="btn-primary__spinner"></span>
          </span>
        </button>
      </form>
    </section>
    <?php endif; ?>

    <section class="panel form-section reveal" style="--d:.12s" aria-label="Historique des statuts">
      <header class="form-section__head form-section__head--compact">
        <div><h2>Historique</h2><p>Chaque changement de statut, avec son auteur et sa date.</p></div>
      </header>
      <?php if (!$history): ?>
        <p class="table__muted">Aucun changement enregistré.</p>
      <?php else: ?>
      <ol class="timeline">
        <?php foreach ($history as $h): ?>
        <li class="timeline__item timeline__item--<?= View::e($h['new_status']) ?>">
          <span class="timeline__dot" aria-hidden="true"></span>
          <div>
            <p class="timeline__title">
              <?php if ($h['old_status'] === null): ?>
                Commande créée (<?= View::e(Order::STATUSES[$h['new_status']] ?? $h['new_status']) ?>)
              <?php else: ?>
                <?= View::e(Order::STATUSES[$h['old_status']] ?? $h['old_status']) ?>
                <svg class="icon"><use href="#i-arrow"/></svg>
                <span class="badge badge--<?= View::e($h['new_status']) ?>"><?= View::e(Order::STATUSES[$h['new_status']] ?? $h['new_status']) ?></span>
              <?php endif; ?>
            </p>
            <p class="timeline__meta"><?= $date($h['created_at']) ?> · <?= View::e($h['user_name'] ?? 'Compte supprimé') ?></p>
          </div>
        </li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
    </section>
  </div>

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