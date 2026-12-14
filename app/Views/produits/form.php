<?php
use App\Support\Csrf;
use App\Support\View;

$isEdit = isset($product['id']);
$cancelUrl = $isEdit ? '/produits/' . (int) $product['id'] : '/produits';

// Classe et message d'erreur d'un champ
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$error = fn (string $f): string => '<p class="field__error"><svg class="icon"><use href="#i-alert"/></svg><span class="field__error-text">'
    . View::e($errors[$f] ?? '') . '</span></p>';
?>
<section class="page-header reveal">
  <div>
    <a href="<?= View::e($cancelUrl) ?>" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour</a>
    <h1 class="page-header__title"><?= $isEdit ? 'Modifier <span>le produit</span>' : 'Nouveau <span>produit</span>' ?></h1>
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
        <div><h2>Identité</h2><p>Ce que le studio vend.</p></div>
      </header>

      <div class="segmented" role="radiogroup" aria-label="Type">
        <label class="segmented__item glow">
          <input type="radio" name="type" value="service" required <?= $product['type'] === 'service' ? 'checked' : '' ?>>
          <span><svg class="icon"><use href="#i-pen"/></svg> Service</span>
        </label>
        <label class="segmented__item glow">
          <input type="radio" name="type" value="product" <?= $product['type'] === 'product' ? 'checked' : '' ?>>
          <span><svg class="icon"><use href="#i-briefcase"/></svg> Produit</span>
        </label>
      </div>
      <?php if (isset($errors['type'])): ?><div class="field is-invalid"><?= $error('type') ?></div><?php endif; ?>

      <div class="grid-2">
        <div class="field<?= $invalid('name') ?>">
          <label class="field__label" for="name">Nom <em>*</em></label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-spark"/></svg>
            <input class="field__input field__input--soft" type="text" id="name" name="name" required maxlength="150" value="<?= View::e($product['name']) ?>">
          </div>
          <?= $error('name') ?>
        </div>

        <div class="field<?= $invalid('category_id') ?>">
          <label class="field__label" for="category_id">Catégorie <em>*</em></label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-folder"/></svg>
            <select class="field__input field__input--soft field__select" id="category_id" name="category_id" required>
              <option value="">Choisir…</option>
              <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === (string) $product['category_id'] ? 'selected' : '' ?>><?= View::e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?= $error('category_id') ?>
        </div>
      </div>
    </section>

    <section class="panel form-section glow glow--soft reveal" style="--d:.12s">
      <header class="form-section__head">
        <span class="form-section__num">02</span>
        <div><h2>Prix et stock</h2><p>Le stock ne concerne que les produits.</p></div>
      </header>

      <div class="grid-2">
        <div class="field<?= $invalid('price') ?>">
          <label class="field__label" for="price">Prix <em>*</em> <small>en Ariary</small></label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-receipt"/></svg>
            <input class="field__input field__input--soft" type="number" id="price" name="price" required min="0" max="100000000" step="1" inputmode="numeric" value="<?= View::e((string) $product['price']) ?>">
          </div>
          <?= $error('price') ?>
        </div>

        <div class="field<?= $invalid('stock') ?>" data-stock-field>
          <label class="field__label" for="stock">Stock</label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-grid"/></svg>
            <input class="field__input field__input--soft" type="number" id="stock" name="stock" min="0" step="1" inputmode="numeric" value="<?= View::e((string) $product['stock']) ?>">
          </div>
          <?= $error('stock') ?>
        </div>

        <div class="field field--full<?= $invalid('description') ?>">
          <label class="field__label" for="description">Description</label>
          <textarea class="field__input field__input--soft field__textarea" id="description" name="description" rows="4" maxlength="2000"><?= View::e($product['description']) ?></textarea>
          <?= $error('description') ?>
        </div>

        <label class="checkbox field--full">
          <input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>>
          <span class="checkbox__box"><svg class="icon"><use href="#i-check"/></svg></span>
          Produit actif (proposé dans les commandes)
        </label>
      </div>
    </section>
  </div>

  <div class="form-actions">
    <p class="form-actions__hint"><em>*</em> Champs obligatoires</p>
    <div class="form-actions__buttons">
      <a class="btn-ghost glow" href="<?= View::e($cancelUrl) ?>">Annuler</a>
      <button class="btn-primary btn-primary--auto glow" type="submit">
        <span class="btn-primary__label"><?= $isEdit ? 'Enregistrer' : 'Créer le produit' ?></span>
        <span class="btn-primary__icon">
          <svg class="icon btn-primary__arrow"><use href="#i-arrow"/></svg>
          <span class="btn-primary__spinner"></span>
        </span>
      </button>
    </div>
  </div>
</form>