<?php
use App\Models\Order;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';

// Construit une adresse de la liste en gardant recherche, tri et page
$url = function (array $changes) use ($search, $sort, $direction, $page): string {
    $params = array_merge(
        ['q' => $search, 'sort' => $sort, 'dir' => strtolower($direction), 'page' => $page],
        $changes
    );
    return '/commandes?' . http_build_query(array_filter($params, fn ($v) => $v !== '' && $v !== null));
};

// En-tête cliquable : un clic trie, un second clic inverse
$sortLink = function (string $column, string $label) use ($url, $sort, $direction): string {
    $isCurrent = $sort === $column;
    $nextDir = $isCurrent && $direction === 'ASC' ? 'desc' : 'asc';
    $arrow = $isCurrent ? ($direction === 'ASC' ? ' ▲' : ' ▼') : '';
    return '<a href="' . View::e($url(['sort' => $column, 'dir' => $nextDir, 'page' => 1])) . '">'
        . View::e($label) . $arrow . '</a>';
};
?>
<h1>Commandes (<?= $total ?>)</h1>
<a href="/commandes/nouveau">+ Nouvelle commande</a>

<form method="GET" action="/commandes">
    <input type="search" name="q" value="<?= View::e($search) ?>"
           placeholder="Numéro ou client…" aria-label="Rechercher une commande" data-auto-search>
    <input type="hidden" name="sort" value="<?= View::e($sort) ?>">
    <input type="hidden" name="dir" value="<?= View::e(strtolower($direction)) ?>">
    <button type="submit">Rechercher</button>
</form>

<?php if (!$orders): ?>
    <?php if ($search !== ''): ?>
        <p>Aucune commande ne correspond à « <?= View::e($search) ?> ».</p>
        <a href="/commandes">Voir toutes les commandes</a>
    <?php else: ?>
        <p>Aucune commande pour le moment.</p>
    <?php endif; ?>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th><?= $sortLink('number', 'Numéro') ?></th>
                <th><?= $sortLink('date', 'Date') ?></th>
                <th><?= $sortLink('customer', 'Client') ?></th>
                <th><?= $sortLink('status', 'Statut') ?></th>
                <th><?= $sortLink('total', 'Total') ?></th>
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

    <?php if ($pages > 1): ?>
        <nav>
            <?php if ($page > 1): ?>
                <a href="<?= View::e($url(['page' => $page - 1])) ?>">« Précédent</a>
            <?php endif; ?>
            Page <?= $page ?> sur <?= $pages ?>
            <?php if ($page < $pages): ?>
                <a href="<?= View::e($url(['page' => $page + 1])) ?>">Suivant »</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
