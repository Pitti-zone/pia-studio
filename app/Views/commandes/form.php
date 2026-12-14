<?php
use App\Support\Csrf;
use App\Support\View;

// Affiche l'erreur d'un champ s'il y en a une
$error = fn (string $field): string => isset($errors[$field])
    ? '<p style="color:#b42318">' . View::e($errors[$field]) . '</p>'
    : '';
?>
<p><a href="<?= View::e(\App\Support\BackUrl::get('/commandes')) ?>">« Retour à la liste</a></p>

<h1>Nouvelle commande</h1>

<?php if ($errors): ?>
    <p style="color:#b42318">Le formulaire contient des erreurs, vérifiez les champs.</p>
<?php endif; ?>

<?php if (!$customers): ?>
    <p>Aucun client : <a href="/clients/nouveau">créez d’abord un client</a>.</p>
<?php else: ?>
<form method="POST" action="/commandes" novalidate>
    <?= Csrf::field() ?>

    <label for="customer_id">Client *</label>
    <select id="customer_id" name="customer_id">
        <option value="">— Choisir —</option>
        <?php foreach ($customers as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === (string) $order['customer_id'] ? 'selected' : '' ?>>
                <?= View::e($c['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?= $error('customer_id') ?>

    <h2>Lignes</h2>
    <p>Choisissez un produit par ligne. Les lignes laissées vides sont ignorées. Le prix est celui du produit au moment de la commande.</p>
    <?= $error('lines') ?>

    <table>
        <thead>
            <tr>
                <th>Produit</th>
                <th>Quantité</th>
            </tr>
        </thead>
        <tbody>
            <?php for ($i = 0; $i < $rows; $i++): ?>
                <?php $line = $order['lines'][$i] ?? ['product_id' => '', 'quantity' => '1']; ?>
                <tr>
                    <td>
                        <select name="product_id[]" aria-label="Produit de la ligne <?= $i + 1 ?>">
                            <option value="">—</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= (int) $p['id'] ?>" <?= (string) $p['id'] === (string) $line['product_id'] ? 'selected' : '' ?>>
                                    <?= View::e($p['name']) ?> (<?= number_format((int) $p['price'], 0, ',', ' ') ?> Ar)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="number" name="quantity[]" min="1" max="10000" step="1"
                               value="<?= View::e((string) $line['quantity']) ?>" aria-label="Quantité de la ligne <?= $i + 1 ?>">
                    </td>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" rows="3"><?= View::e($order['notes']) ?></textarea>
    <?= $error('notes') ?>

    <button type="submit">Créer la commande</button>
    <a href="/commandes">Annuler</a>
</form>
<?php endif; ?>
