<?php
    use App\Models\Customer;
    use App\Support\View;

    // Construit une adresse de la liste en gardant recherche, tri et page
    $url = function (array $changes) use ($search, $sort, $direction, $page): string {
        $params = array_merge(
            ['q' => $search, 'sort' => $sort, 'dir' => strtolower($direction), 'page' => $page],
            $changes
        );
        return '/clients?' . http_build_query(array_filter($params, fn ($v) => $v !== '' && $v !== null));
    };

    // En-tête cliquable : un clic trie, un second clic inverse
    $sortLink = function (string $column) use ($url, $sort, $direction): string {
        $isCurrent = $sort === $column;
        $nextDir = $isCurrent && $direction === 'ASC' ? 'desc' : 'asc';
        $arrow = $isCurrent ? ($direction === 'ASC' ? ' ▲' : ' ▼') : '';
        return '<a href="' . View::e($url(['sort' => $column, 'dir' => $nextDir, 'page' => 1])) . '">'
            . View::e(Customer::SORTABLE[$column]) . $arrow . '</a>';
    };
?>
<h1>Clients (<?= $total ?>)</h1>
<a href="/clients/nouveau">+ Nouveau client</a>

<form method="GET" action="/clients">
    <input type="search" name="q" value="<?= View::e($search) ?>" placeholder="Rechercher…" data-auto-search>
    <input type="hidden" name="sort" value="<?= View::e($sort) ?>">
    <input type="hidden" name="dir" value="<?= View::e(strtolower($direction)) ?>">
    <button type="submit">Rechercher</button>
</form>

<?php if (!$customers): ?>
    <?php if ($search !== ''): ?>
        <p>Aucun client ne correspond à « <?= View::e($search) ?> ».</p>
        <a href="/clients">Voir tous les clients</a>
    <?php else: ?>
        <p>Aucun client pour le moment.</p>
    <?php endif; ?>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th><?= $sortLink('name') ?></th>
                <th><?= $sortLink('company') ?></th>
                <th><?= $sortLink('email') ?></th>
                <th>Téléphone</th>
                <th><?= $sortLink('created_at') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><a href="/clients/<?= (int) $c['id'] ?>"><?= View::e($c['name']) ?></a></td>
                    <td><?= View::e($c['company']) ?></td>
                    <td><?= View::e($c['email']) ?></td>
                    <td><?= View::e($c['phone']) ?></td>
                    <td><?= View::e(date('d/m/Y', strtotime($c['created_at']))) ?></td>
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