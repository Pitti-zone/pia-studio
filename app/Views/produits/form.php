<?php
use App\Support\Csrf;
use App\Support\View;

$isEdit = isset($product['id']);
$cancelUrl = $isEdit ? '/produits/' . (int) $product['id'] : '/produits';

// Affiche l'erreur d'un champ s'il y en a une
$error = fn (string $field): string => isset($errors[$field])
    ? '<p style="color:#b42318">' . View::e($errors[$field]) . '</p>'
    : '';
?>
<p><a href="<?= View::e($cancelUrl) ?>">« Retour</a></p>

<h1><?= $isEdit ? 'Modifier le produit' : 'Nouveau produit' ?></h1>

<?php if ($errors): ?>
    <p style="color:#b42318">Le formulaire contient des erreurs, vérifiez les champs.</p>
<?php endif; ?>

<form method="POST" action="<?= View::e($action) ?>" novalidate>
    <?= Csrf::field() ?>

    <label for="name">Nom *</label>
    <input type="text" id="name" name="name" maxlength="150" value="<?= View::e($product['name']) ?>">
    <?= $error('name') ?>

    <label for="category_id">Catégorie *</label>
    <select id="category_id" name="category_id">
        <option value="">— Choisir —</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === (string) $product['category_id'] ? 'selected' : '' ?>>
                <?= View::e($c['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?= $error('category_id') ?>

    <label for="type">Type *</label>
    <select id="type" name="type">
        <option value="service" <?= $product['type'] === 'service' ? 'selected' : '' ?>>Service</option>
        <option value="product" <?= $product['type'] === 'product' ? 'selected' : '' ?>>Produit</option>
    </select>
    <?= $error('type') ?>

    <label for="price">Prix (Ar) *</label>
    <input type="number" id="price" name="price" min="0" step="1" value="<?= View::e((string) $product['price']) ?>">
    <?= $error('price') ?>

    <label for="stock">Stock (ignoré pour un service)</label>
    <input type="number" id="stock" name="stock" min="0" step="1" value="<?= View::e((string) $product['stock']) ?>">
    <?= $error('stock') ?>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="4"><?= View::e($product['description']) ?></textarea>
    <?= $error('description') ?>

    <label>
        <input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>>
        Produit actif
    </label>

    <button type="submit"><?= $isEdit ? 'Enregistrer' : 'Créer le produit' ?></button>
    <a href="<?= View::e($cancelUrl) ?>">Annuler</a>
</form>
