<?php use App\Support\View; ?>
<h1>Tableau de bord</h1>
<p>Bonjour <?= View::e($user['name']) ?> (<?= View::e($user['role']) ?>)</p>