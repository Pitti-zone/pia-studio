<?php
use App\Support\Auth;
use App\Support\View;

$guest = Auth::user() === null;
?>
<?php if ($guest): ?><div class="error-layout"><header class="error-layout__header"><a href="/login" class="error-layout__logo"><?php $class = 'logo'; require dirname(__DIR__) . '/partials/logo.php'; ?></a></header><?php endif; ?>

<section class="error reveal">
  <figure class="error__art">
    <img src="/assets/img/404.svg" alt="Illustration : une personne cherche la page avec une loupe" width="700" height="500">
  </figure>
  <div class="error__body">
    <p class="error__code"><span>404</span> Page introuvable</p>
    <h1 class="error__title">Cette page s'est <span>égarée.</span></h1>
    <p class="error__text"><?= View::e($message ?? 'La page demandée n’existe pas ou a été déplacée.') ?></p>
    <div class="error__actions">
      <a class="btn-primary btn-primary--auto glow" href="<?= $guest ? '/login' : '/clients' ?>">
        <span><?= $guest ? 'Se connecter' : 'Retour aux clients' ?></span>
        <span class="btn-primary__icon"><svg class="icon"><use href="#i-arrow"/></svg></span>
      </a>
      <a class="btn-ghost glow" href="javascript:history.back()">
        <svg class="icon"><use href="#i-arrow-left"/></svg> Page précédente
      </a>
    </div>
  </div>
</section>

<?php if ($guest): ?></div><?php endif; ?>