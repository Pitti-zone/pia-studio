<?php
use App\Support\Csrf;
use App\Support\View;

// Classe et message d'erreur d'un champ
$invalid = fn (string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
$error = fn (string $f): string => '<p class="field__error"><svg class="icon"><use href="#i-alert"/></svg><span class="field__error-text">'
    . View::e($errors[$f] ?? '') . '</span></p>';
$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';
?>
<section class="page-header reveal">
  <div>
    <a href="<?= View::e(\App\Support\BackUrl::get('/commandes')) ?>" class="page-header__back glow"><svg class="icon"><use href="#i-arrow-left"/></svg> Retour à la liste</a>
    <h1 class="page-header__title">Nouvelle <span>commande</span></h1>
    <p class="page-header__text">La commande est créée en brouillon : vous pourrez encore modifier ses lignes.</p>
  </div>
</section>

<?php if ($errors): ?>
  <p class="alert alert--error" role="alert"><svg class="icon"><use href="#i-alert"/></svg> Le formulaire contient des erreurs, vérifiez les champs.</p>
<?php endif; ?>

<?php if (!$customers): ?>
  <section class="panel reveal">
    <div class="empty">
      <span class="empty__icon"><svg class="icon"><use href="#i-users"/></svg></span>
      <strong>Aucun client pour le moment.</strong>
      <p><a class="link" href="/clients/nouveau">Créez d’abord un client</a></p>
    </div>
  </section>
<?php else: ?>
<form class="client-form client-form--single" method="POST" action="/commandes" novalidate data-validate data-min-lines>
  <?= Csrf::field() ?>
  <?= \App\Support\FormToken::field() ?>

  <div class="client-form__main">
    <section class="panel form-section glow glow--soft reveal" style="--d:.06s">
      <header class="form-section__head">
        <span class="form-section__num">01</span>
        <div><h2>Client</h2><p>Pour qui est cette commande ?</p></div>
      </header>
      <div class="field<?= $invalid('customer_id') ?>">
        <label class="field__label" for="customer_id">Client <em>*</em></label>
        <div class="field__control glow">
          <svg class="icon field__icon"><use href="#i-user"/></svg>
          <select class="field__input field__input--soft field__select" id="customer_id" name="customer_id" required>
            <option value="">Choisir…</option>
            <?php foreach ($customers as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === (string) $order['customer_id'] ? 'selected' : '' ?>><?= View::e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?= $error('customer_id') ?>
      </div>
    </section>

    <section class="panel form-section glow glow--soft reveal" style="--d:.12s">
      <header class="form-section__head">
        <span class="form-section__num">02</span>
        <div><h2>Lignes</h2><p>Un produit par ligne. Les lignes laissées vides sont ignorées. Le prix est celui du produit au moment de la commande.</p></div>
      </header>

      <?php if (isset($errors['lines'])): ?><div class="field is-invalid"><?= $error('lines') ?></div><?php endif; ?>

      <div class="lines-editor">
        <div class="lines-editor__head" aria-hidden="true">
          <span>#</span><span>Produit</span><span>Quantité</span>
        </div>
        <?php for ($i = 0; $i < $rows; $i++): ?>
          <?php $line = $order['lines'][$i] ?? ['product_id' => '', 'quantity' => '1']; ?>
          <div class="lines-editor__row">
            <span class="lines-editor__num"><?= $i + 1 ?></span>
            <div class="field__control glow">
              <svg class="icon field__icon"><use href="#i-briefcase"/></svg>
              <select class="field__input field__input--soft field__select" name="product_id[]" aria-label="Produit de la ligne <?= $i + 1 ?>">
                <option value="">—</option>
                <?php foreach ($products as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= (string) $p['id'] === (string) $line['product_id'] ? 'selected' : '' ?>><?= View::e($p['name']) ?> (<?= $money($p['price']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field__control glow">
              <svg class="icon field__icon"><use href="#i-hash"/></svg>
              <input class="field__input field__input--soft" type="number" name="quantity[]" min="1" max="10000" step="1"
                     value="<?= View::e((string) $line['quantity']) ?>" aria-label="Quantité de la ligne <?= $i + 1 ?>">
            </div>
          </div>
        <?php endfor; ?>
      </div>
    </section>

    <section class="panel form-section glow glow--soft reveal" style="--d:.18s">
      <header class="form-section__head">
        <span class="form-section__num">03</span>
        <div><h2>Notes</h2><p>Brief, délais, remarques… (facultatif)</p></div>
      </header>
      <div class="field<?= $invalid('notes') ?>">
        <label class="sr-only" for="notes">Notes</label>
        <textarea class="field__input field__input--soft field__textarea" id="notes" name="notes" rows="3" maxlength="2000"><?= View::e($order['notes']) ?></textarea>
        <?= $error('notes') ?>
      </div>
    </section>
  </div>

  <div class="form-actions">
    <p class="form-actions__hint"><em>*</em> Champ obligatoire</p>
    <div class="form-actions__buttons">
      <a class="btn-ghost glow" href="/commandes">Annuler</a>
      <button class="btn-primary btn-primary--auto glow" type="submit">
        <span class="btn-primary__label">Créer la commande</span>
        <span class="btn-primary__icon">
          <svg class="icon btn-primary__arrow"><use href="#i-arrow"/></svg>
          <span class="btn-primary__spinner"></span>
        </span>
      </button>
    </div>
  </div>
</form>
<?php endif; ?>