<?php
use App\Support\Csrf;
use App\Support\View;
?>
<h1>Supprimer ce client ?</h1>

<p>Voulez-vous vraiment supprimer « <strong><?= View::e($customer['name']) ?></strong> » ?</p>
<p>Le client disparaîtra de la liste, mais restera dans la corbeille.</p>

<form method="POST" action="/clients/<?= (int) $customer['id'] ?>/supprimer">
    <?= Csrf::field() ?>
    <button type="submit">Oui, supprimer</button>
    <a href="/clients/<?= (int) $customer['id'] ?>">Annuler</a>
</form>