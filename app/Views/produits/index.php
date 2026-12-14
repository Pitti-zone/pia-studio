<?php use App\Support\View; ?>
<h1>Produits (<?= count($products) ?>)</h1>
<?php if ($canWrite): ?><a href="/produits/nouveau">+ Nouveau produit</a><?php endif; ?>

<form method="GET" action="/produits">
    <label for="categorie">Catégorie</label>
    <select id="categorie" name="categorie" data-auto-submit>
        <option value="">Toutes</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= View::e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
</form>

<?php if (!$products): ?>
    <?php if ($category !== null): ?>
        <p>Aucun produit dans cette catégorie.</p>
        <a href="/produits">Voir tous les produits</a>
    <?php else: ?>
        <p>Aucun produit pour le moment.</p>
    <?php endif; ?>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Catégorie</th>
                <th>Type</th>
                <th>Prix</th>
                <th>Stock</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><a href="/produits/<?= (int) $p['id'] ?>"><?= View::e($p['name']) ?></a></td>
                    <td><?= View::e($p['category_name']) ?></td>
                    <td><?= $p['type'] === 'service' ? 'Service' : 'Produit' ?></td>
                    <td><?= number_format((int) $p['price'], 0, ',', ' ') ?> Ar</td>
                    <td><?= $p['type'] === 'service' ? '—' : (int) $p['stock'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
