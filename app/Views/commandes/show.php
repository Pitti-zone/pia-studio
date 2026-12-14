<?php
use App\Models\Order;
use App\Support\Csrf;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';
$date = fn ($d) => $d ? date('d/m/Y H:i', strtotime($d)) : '—';
?>
<p><a href="<?= View::e(\App\Support\BackUrl::get('/commandes')) ?>">« Retour à la liste</a></p>

<h1>Commande <?= View::e($order['order_number']) ?></h1>

<dl>
    <dt>Statut</dt>
    <dd><?= View::e(Order::STATUSES[$order['status']] ?? $order['status']) ?></dd>
    <dt>Client</dt>
    <dd><a href="/clients/<?= (int) $order['customer_id'] ?>"><?= View::e($order['customer_name']) ?></a></dd>
    <dt>Date</dt>
    <dd><?= $date($order['order_date']) ?></dd>
    <dt>Créée par</dt>
    <dd><?= View::e($order['user_name'] ?? '—') ?></dd>
    <dt>Notes</dt>
    <dd><?= $order['notes'] ? nl2br(View::e($order['notes'])) : '—' ?></dd>
</dl>

<?php foreach ($nextStatuses as $next): ?>
    <form method="POST" action="/commandes/<?= (int) $order['id'] ?>/statut">
        <?= Csrf::field() ?>
        <input type="hidden" name="status" value="<?= View::e($next) ?>">
        <button type="submit"><?= View::e(Order::ACTIONS[$next]) ?></button>
    </form>
<?php endforeach; ?>


<?php if ($canCancel): ?>
    <form method="POST" action="/commandes/<?= (int) $order['id'] ?>/annuler">
        <?= Csrf::field() ?>
        <button type="submit">Annuler la commande</button>
    </form>
<?php endif; ?>

<h2>Lignes</h2>
<?php if ($editable): ?>
    <p>Commande en brouillon : vous pouvez modifier les lignes, le total est recalculé à chaque changement.</p>
<?php endif; ?>

<?php if (!$lines): ?>
    <p>Aucune ligne dans cette commande.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Désignation</th>
                <th>Quantité</th>
                <th>Prix unitaire</th>
                <th>Sous-total</th>
                <?php if ($editable): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lines as $l): ?>
                <?php $lineUrl = '/commandes/' . (int) $order['id'] . '/lignes/' . (int) $l['id']; ?>
                <tr>
                    <td><?= View::e($l['description']) ?></td>
                    <td>
                        <?php if ($editable): ?>
                            <form method="POST" action="<?= $lineUrl ?>/modifier">
                                <?= Csrf::field() ?>
                                <input type="number" name="quantity" min="1" max="10000" step="1"
                                       value="<?= (int) $l['quantity'] ?>" aria-label="Quantité">
                                <button type="submit">Mettre à jour</button>
                            </form>
                        <?php else: ?>
                            <?= (int) $l['quantity'] ?>
                        <?php endif; ?>
                    </td>
                    <td><?= $money($l['unit_price']) ?></td>
                    <td><?= $money($l['subtotal']) ?></td>
                    <?php if ($editable): ?>
                        <td>
                            <form method="POST" action="<?= $lineUrl ?>/supprimer">
                                <?= Csrf::field() ?>
                                <button type="submit">Retirer</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">Total</th>
                <th><?= $money($order['total']) ?></th>
                <?php if ($editable): ?><th></th><?php endif; ?>
            </tr>
        </tfoot>
    </table>
<?php endif; ?>

<?php if ($editable): ?>
    <h3>Ajouter une ligne</h3>
    <form method="POST" action="/commandes/<?= (int) $order['id'] ?>/lignes">
        <?= Csrf::field() ?>
        <label for="product_id">Produit</label>
        <select id="product_id" name="product_id">
            <option value="">— Choisir —</option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int) $p['id'] ?>">
                    <?= View::e($p['name']) ?> (<?= $money($p['price']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <label for="quantity">Quantité</label>
        <input type="number" id="quantity" name="quantity" min="1" max="10000" step="1" value="1">
        <button type="submit">Ajouter</button>
    </form>
<?php endif; ?>
