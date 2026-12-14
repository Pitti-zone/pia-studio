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
<section class="page-header reveal">
  <div>
    <a href="<?= View::e(\App\Support\BackUrl::get('/clients')) ?>" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour à la liste</a>
    <h1 class="page-header__title"><?= View::e($customer['name']) ?></h1>
  </div>
  <div class="page-header__actions">
    <?php if ($canDelete): ?>
    <a class="btn-ghost btn-ghost--danger glow" href="/clients/<?= (int) $customer['id'] ?>/supprimer">
      <svg class="icon"><use href="#i-trash"/></svg> Supprimer
    </a>
    <?php endif; ?>
    <a class="btn-primary btn-primary--auto glow" href="/clients/<?= (int) $customer['id'] ?>/modifier">
      <span>Modifier</span>
      <span class="btn-primary__icon"><svg class="icon"><use href="#i-edit"/></svg></span>
    </a>
  </div>
</section>

<section class="panel form-section reveal" style="--d:.08s">
  <header class="form-section__head form-section__head--compact"><div><h2>Informations</h2></div></header>
  <dl class="details">
    <?php foreach ($fields as $label => $value): ?>
      <div>
        <dt><?= View::e($label) ?></dt>
        <dd><?= ($value !== null && $value !== '') ? View::e($value) : '—' ?></dd>
      </div>
    <?php endforeach; ?>
  </dl>
</section>

<section class="panel form-section reveal" style="--d:.14s">
  <header class="form-section__head form-section__head--compact"><div><h2>Notes</h2></div></header>
  <p><?= $customer['notes'] ? nl2br(View::e($customer['notes'])) : 'Aucune note.' ?></p>
</section>