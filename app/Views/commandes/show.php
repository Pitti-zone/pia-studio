<?php
use App\Models\Order;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';
$date = fn ($d) => $d ? date('d/m/Y H:i', strtotime($d)) : '—';
?>
<p><a href="/commandes">« Retour à la liste</a></p>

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

<h2>Lignes</h2>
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
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lines as $l): ?>
                <tr>
                    <td><?= View::e($l['description']) ?></td>
                    <td><?= (int) $l['quantity'] ?></td>
                    <td><?= $money($l['unit_price']) ?></td>
                    <td><?= $money($l['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">Total</th>
                <th><?= $money($order['total']) ?></th>
            </tr>
        </tfoot>
    </table>
<?php endif; ?>
