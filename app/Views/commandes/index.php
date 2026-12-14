<?php
use App\Models\Order;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';
?>
<h1>Commandes (<?= count($orders) ?>)</h1>
<a href="/commandes/nouveau">+ Nouvelle commande</a>

<?php if (!$orders): ?>
    <p>Aucune commande pour le moment.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Numéro</th>
                <th>Date</th>
                <th>Client</th>
                <th>Statut</th>
                <th>Total</th>
                <th>Créée par</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><a href="/commandes/<?= (int) $o['id'] ?>"><?= View::e($o['order_number']) ?></a></td>
                    <td><?= View::e(date('d/m/Y', strtotime($o['order_date']))) ?></td>
                    <td><?= View::e($o['customer_name']) ?></td>
                    <td><?= View::e(Order::STATUSES[$o['status']] ?? $o['status']) ?></td>
                    <td><?= $money($o['total']) ?></td>
                    <td><?= View::e($o['user_name'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
