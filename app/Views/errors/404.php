<?php use App\Support\View; ?>
<h1>Page introuvable</h1>
<p><?= View::e($message ?? 'La page demandée n’existe pas.') ?></p>
<p><a href="/clients">« Retour à la liste des clients</a></p>