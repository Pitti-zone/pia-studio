<?php
use App\Support\View;

// Petite fonction pour formater une date (ou afficher un tiret si vide)
$date = fn ($d) => $d ? date('d/m/Y H:i', strtotime($d)) : null;

$fields = [
    'Entreprise' => $customer['company'],
    'Email'      => $customer['email'],
    'Téléphone'  => $customer['phone'],
    'Adresse'    => $customer['address'],
    'Créé par'   => $customer['created_by_name'],
    'Créé le'    => $date($customer['created_at']),
    'Modifié le' => $date($customer['updated_at']),
];
?>
<p><a href="<?= View::e(\App\Support\BackUrl::get('/clients')) ?>">« Retour à la liste</a></p>

<h1><?= View::e($customer['name']) ?></h1>
<a href="/clients/<?= (int) $customer['id'] ?>/modifier">Modifier</a>
<?php if ($canDelete): ?>
    <a href="/clients/<?= (int) $customer['id'] ?>/supprimer">Supprimer</a>
<?php endif; ?>

<dl>
    <?php foreach ($fields as $label => $value): ?>
        <dt><?= View::e($label) ?></dt>
        <dd><?= ($value !== null && $value !== '') ? View::e($value) : '—' ?></dd>
    <?php endforeach; ?>
</dl>

<h2>Notes</h2>
<p><?= $customer['notes'] ? nl2br(View::e($customer['notes'])) : 'Aucune note.' ?></p>