<?php
use App\Support\View;

// Petite fonction pour formater une date
$date = fn ($d) => $d ? date('d/m/Y H:i', strtotime($d)) : null;

$isService = $product['type'] === 'service';

$fields = [
    'Catégorie'  => $product['category_name'],
    'Type'       => $isService ? 'Service' : 'Produit',
    'Prix'       => number_format((int) $product['price'], 0, ',', ' ') . ' Ar',
    'Stock'      => $isService ? 'Non concerné (service)' : (string) (int) $product['stock'],
    'Statut'     => $product['is_active'] ? 'Actif' : 'Inactif',
    'Créé le'    => $date($product['created_at']),
    'Modifié le' => $date($product['updated_at']),
];
?>
<p><a href="<?= View::e(\App\Support\BackUrl::get('/produits')) ?>">« Retour à la liste</a></p>

<h1><?= View::e($product['name']) ?></h1>
<?php if ($canWrite): ?><a href="/produits/<?= (int) $product['id'] ?>/modifier">Modifier</a><?php endif; ?>

<dl>
    <?php foreach ($fields as $label => $value): ?>
        <dt><?= View::e($label) ?></dt>
        <dd><?= ($value !== null && $value !== '') ? View::e($value) : '—' ?></dd>
    <?php endforeach; ?>
</dl>

<h2>Description</h2>
<p><?= $product['description'] ? nl2br(View::e($product['description'])) : 'Aucune description.' ?></p>
