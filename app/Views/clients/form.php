<?php
use App\Support\Csrf;
use App\Support\View;

$isEdit = isset($customer['id']);
$cancelUrl = $isEdit ? '/clients/' . (int) $customer['id'] : '/clients';

// Affiche l'erreur d'un champ s'il y en a une
$error = fn (string $field): string => isset($errors[$field])
    ? '<p style="color:#b42318">' . View::e($errors[$field]) . '</p>'
    : '';
?>
<h1><?= $isEdit ? 'Modifier le client' : 'Nouveau client' ?></h1>

<?php if ($errors): ?>
    <p style="color:#b42318">Le formulaire contient des erreurs, vérifiez les champs.</p>
<?php endif; ?>

<form method="POST" action="<?= View::e($action) ?>" novalidate>
    <?= Csrf::field() ?>

    <label for="name">Nom *</label>
    <input type="text" id="name" name="name" value="<?= View::e($customer['name']) ?>">
    <?= $error('name') ?>

    <label for="company">Entreprise</label>
    <input type="text" id="company" name="company" value="<?= View::e($customer['company']) ?>">
    <?= $error('company') ?>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= View::e($customer['email']) ?>">
    <?= $error('email') ?>

    <label for="phone">Téléphone</label>
    <input type="tel" id="phone" name="phone" value="<?= View::e($customer['phone']) ?>">
    <?= $error('phone') ?>

    <label for="address">Adresse</label>
    <input type="text" id="address" name="address" value="<?= View::e($customer['address']) ?>">
    <?= $error('address') ?>

    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" rows="4"><?= View::e($customer['notes']) ?></textarea>
    <?= $error('notes') ?>

    <button type="submit"><?= $isEdit ? 'Enregistrer' : 'Créer le client' ?></button>
    <a href="<?= View::e($cancelUrl) ?>">Annuler</a>
</form>