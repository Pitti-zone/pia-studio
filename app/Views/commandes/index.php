<?php
use App\Models\Order;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';

// Construit une adresse de la liste en gardant recherche, filtres, tri et page
$url = function (array $changes) use ($search, $status, $from, $to, $sort, $direction, $page): string {
    $params = array_merge(
        [
            'q' => $search, 'status' => $status, 'from' => $from, 'to' => $to,
            'sort' => $sort, 'dir' => strtolower($direction), 'page' => $page,
        ],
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

    <label for="status">Statut</label>
    <select id="status" name="status" data-auto-submit>
        <option value="">Tous</option>
        <?php foreach (Order::STATUSES as $value => $label): ?>
            <option value="<?= View::e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= View::e($label) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="from">Du</label>
    <input type="date" id="from" name="from" value="<?= View::e($from) ?>" data-auto-submit>
    <label for="to">au</label>
    <input type="date" id="to" name="to" value="<?= View::e($to) ?>" data-auto-submit>
    <input type="hidden" name="sort" value="<?= View::e($sort) ?>">
    <input type="hidden" name="dir" value="<?= View::e(strtolower($direction)) ?>">
    <button type="submit">Rechercher</button>
    <?php if ($search !== '' || $status !== '' || $from !== '' || $to !== ''): ?>
        <a href="/commandes">Effacer les filtres</a>
    <?php endif; ?>
</form>

<?php if (!$orders): ?>
    <?php if ($search !== '' || $status !== '' || $from !== '' || $to !== ''): ?>
        <p>Aucune commande ne correspond à ces critères.</p>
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
