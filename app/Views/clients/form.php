<?php
use App\Support\Csrf;
use App\Support\View;

$isEdit = isset($customer['id']);
$cancelUrl = $isEdit ? '/clients/' . (int) $customer['id'] : '/clients';

// Affiche un champ avec son icône et son erreur
// $rules : règles de validation côté client (les mêmes que celles du serveur)
$field = function (string $name, string $label, string $icon, string $type = 'text', bool $required = false, string $rules = '') use ($customer, $errors): string {
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    return '<div class="field' . $invalid . '">'
        . '<label class="field__label" for="' . $name . '">' . View::e($label) . ($required ? ' <em>*</em>' : '') . '</label>'
        . '<div class="field__control glow"><svg class="icon field__icon"><use href="#i-' . $icon . '"/></svg>'
        . '<input class="field__input field__input--soft" type="' . $type . '" id="' . $name . '" name="' . $name . '" value="' . View::e($customer[$name]) . '"' . ($required ? ' required' : '') . ($rules ? ' ' . $rules : '') . '></div>'
        . '<p class="field__error"><svg class="icon"><use href="#i-alert"/></svg><span class="field__error-text">' . View::e($errors[$name] ?? '') . '</span></p>'
        . '</div>';
};
?>
<section class="page-header reveal">
  <div>
    <a href="<?= View::e($cancelUrl) ?>" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour</a>
    <h1 class="page-header__title"><?= $isEdit ? 'Modifier <span>le client</span>' : 'Nouveau <span>client</span>' ?></h1>
  </div>
</section>

<?php if ($errors): ?>
  <p class="alert alert--error" role="alert"><svg class="icon"><use href="#i-alert"/></svg> Le formulaire contient des erreurs, vérifiez les champs.</p>
<?php endif; ?>

<form class="client-form client-form--single" method="POST" action="<?= View::e($action) ?>" novalidate data-validate>
  <?= Csrf::field() ?>
  <?= \App\Support\FormToken::field() ?>

  <div class="client-form__main">
    <section class="panel form-section glow glow--soft reveal" style="--d:.06s">
      <header class="form-section__head">
        <span class="form-section__num">01</span>
        <div><h2>Identité</h2><p>Qui est ce client ?</p></div>
      </header>
      <div class="grid-2">
        <?= $field('name', 'Nom', 'user', 'text', true, 'maxlength="150"') ?>
        <?= $field('company', 'Entreprise', 'building', 'text', false, 'maxlength="150"') ?>
      </div>
    </section>

    <section class="panel form-section glow glow--soft reveal" style="--d:.12s">
      <header class="form-section__head">
        <span class="form-section__num">02</span>
        <div><h2>Coordonnées</h2><p>Comment le joindre.</p></div>
      </header>
      <div class="grid-2">
        <?= $field('email', 'E-mail', 'mail', 'email') ?>
        <?= $field('phone', 'Téléphone', 'phone', 'tel', false, 'pattern="\+?[0-9 .\-]{7,20}" data-error="Téléphone invalide (7 à 20 chiffres, espaces, + . -)."') ?>
        <div class="field--full"><?= $field('address', 'Adresse', 'map-pin', 'text', false, 'maxlength="255"') ?></div>
        <div class="field field--full<?= isset($errors['notes']) ? ' is-invalid' : '' ?>">
          <label class="field__label" for="notes">Notes</label>
          <textarea class="field__input field__input--soft field__textarea" id="notes" name="notes" rows="4" maxlength="2000"><?= View::e($customer['notes']) ?></textarea>
          <p class="field__error"><svg class="icon"><use href="#i-alert"/></svg><span class="field__error-text"><?= View::e($errors['notes'] ?? '') ?></span></p>
        </div>
      </div>
    </section>
  </div>

  <div class="form-actions">
    <p class="form-actions__hint"><em>*</em> Champ obligatoire</p>
    <div class="form-actions__buttons">
      <a class="btn-ghost glow" href="<?= View::e($cancelUrl) ?>">Annuler</a>
      <button class="btn-primary btn-primary--auto glow" type="submit">
        <span class="btn-primary__label"><?= $isEdit ? 'Enregistrer' : 'Créer le client' ?></span>
        <span class="btn-primary__icon">
          <svg class="icon btn-primary__arrow"><use href="#i-arrow"/></svg>
          <span class="btn-primary__spinner"></span>
        </span>
      </button>
    </div>
  </div>
</form>