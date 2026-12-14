<?php use App\Support\View; ?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-grid"/></svg> Tableau de bord</p>
    <h1 class="page-header__title">Bonjour <span><?= View::e($user['name']) ?></span></h1>
    <p class="page-header__text">Connecté en tant que <?= View::e($user['role']) ?>.</p>
  </div>
  <div class="page-header__actions">
    <a class="btn-primary btn-primary--auto glow" href="/clients">
      <span>Voir les clients</span>
      <span class="btn-primary__icon"><svg class="icon"><use href="#i-arrow"/></svg></span>
    </a>
  </div>
</section>