<?php
use App\Support\Auth;
use App\Support\View;

$guest = Auth::user() === null;
?>
<?php if ($guest): ?><div class="error-layout"><header class="error-layout__header"><a href="/login" class="error-layout__logo"><?php $class = 'logo'; require dirname(__DIR__) . '/partials/logo.php'; ?></a></header><?php endif; ?>

<section class="error reveal">
  <figure class="error__art">
    <img src="/assets/img/500.svg" alt="Illustration : une prise débranchée entre les chiffres 5, 0 et 0" width="700" height="500">
  </figure>
  <div class="error__body">
    <p class="error__code"><span>500</span> Erreur serveur</p>
    <h1 class="error__title">Petit court-circuit <span>en coulisses.</span></h1>
    <p class="error__text">Une erreur inattendue s’est produite. Réessayez dans un instant.</p>
    <div class="error__actions">
      <a class="btn-primary btn-primary--auto glow" href="javascript:location.reload()">
        <span>Réessayer</span>
        <span class="btn-primary__icon"><svg class="icon"><use href="#i-refresh"/></svg></span>
      </a>
      <a class="btn-ghost glow" href="<?= $guest ? '/login' : '/clients' ?>">
        <svg class="icon"><use href="#i-home"/></svg> Retour à l’accueil
      </a>
    </div>
    <?php if (!empty($detail)): ?>
      <p class="error__ref"><span>Détail (visible en local seulement)</span> <code><?= View::e($detail) ?></code></p>
    <?php endif; ?>
  </div>
</section>

<?php if ($guest): ?></div><?php endif; ?>