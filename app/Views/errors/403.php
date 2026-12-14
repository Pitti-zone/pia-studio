<section class="error reveal">
  <figure class="error__art">
    <img src="/assets/img/403.svg" alt="Illustration : un cadenas fermé entre les chiffres 4 et 3" width="700" height="500">
  </figure>
  <div class="error__body">
    <p class="error__code"><span>403</span> Accès refusé</p>
    <h1 class="error__title">Cet espace est <span>réservé.</span></h1>
    <p class="error__text"><?= isset($message) ? \App\Support\View::e($message) . ' ' : '' ?>Vous n’avez pas le droit d’effectuer cette action. Demandez l’accès à un administrateur du studio.</p>
    <div class="error__actions">
      <a class="btn-primary btn-primary--auto glow" href="/clients">
        <span>Retour aux clients</span>
        <span class="btn-primary__icon"><svg class="icon"><use href="#i-arrow"/></svg></span>
      </a>
    </div>
  </div>
</section>