<?php
use App\Support\Csrf;
use App\Support\View;

$roles = ['user' => 'Utilisateur', 'manager' => 'Gestionnaire', 'administrator' => 'Administrateur'];

// Classe et message d'erreur d'un champ ($list = tableau d'erreurs concerné)
$invalid = fn (array $list, string $f): string => isset($list[$f]) ? ' is-invalid' : '';
$error = fn (array $list, string $f): string => '<p class="field__error"><svg class="icon"><use href="#i-alert"/></svg><span class="field__error-text">'
    . View::e($list[$f] ?? '') . '</span></p>';
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-settings"/></svg> Compte</p>
    <h1 class="page-header__title">Mon <span>profil</span></h1>
    <p class="page-header__text">Rôle : <?= View::e($roles[$role] ?? $role) ?> (modifiable seulement par un administrateur).</p>
  </div>
</section>

<?php if ($errors || $passwordErrors): ?>
  <p class="alert alert--error" role="alert"><svg class="icon"><use href="#i-alert"/></svg> Le formulaire contient des erreurs, vérifiez les champs.</p>
<?php endif; ?>

<div class="client-form__main">
  <form class="panel form-section glow glow--soft reveal" style="--d:.06s" method="POST" action="/profil" novalidate data-validate>
    <?= Csrf::field() ?>
    <header class="form-section__head">
      <span class="form-section__num">01</span>
      <div><h2>Informations</h2><p>Votre nom et votre adresse e-mail de connexion.</p></div>
    </header>

    <div class="grid-2">
      <div class="field<?= $invalid($errors, 'name') ?>">
        <label class="field__label" for="name">Nom <em>*</em></label>
        <div class="field__control glow">
          <svg class="icon field__icon"><use href="#i-user"/></svg>
          <input class="field__input field__input--soft" type="text" id="name" name="name" required maxlength="100" value="<?= View::e($profile['name']) ?>" autocomplete="name">
        </div>
        <?= $error($errors, 'name') ?>
      </div>

      <div class="field<?= $invalid($errors, 'email') ?>">
        <label class="field__label" for="email">Adresse e-mail <em>*</em></label>
        <div class="field__control glow">
          <svg class="icon field__icon"><use href="#i-mail"/></svg>
          <input class="field__input field__input--soft" type="email" id="email" name="email" required value="<?= View::e($profile['email']) ?>" autocomplete="email">
        </div>
        <?= $error($errors, 'email') ?>
      </div>
    </div>

    <div class="form-actions">
      <p class="form-actions__hint"><em>*</em> Champs obligatoires</p>
      <div class="form-actions__buttons">
        <button class="btn-primary btn-primary--auto glow" type="submit">
          <span class="btn-primary__label">Enregistrer</span>
          <span class="btn-primary__icon">
            <svg class="icon btn-primary__arrow"><use href="#i-check"/></svg>
            <span class="btn-primary__spinner"></span>
          </span>
        </button>
      </div>
    </div>
  </form>

  <form class="panel form-section glow glow--soft reveal" style="--d:.12s" method="POST" action="/profil/mot-de-passe" novalidate data-validate>
    <?= Csrf::field() ?>
    <header class="form-section__head">
      <span class="form-section__num">02</span>
      <div><h2>Mot de passe</h2><p>Saisissez d'abord votre mot de passe actuel.</p></div>
    </header>

    <div class="grid-2">
      <div class="field field--full<?= $invalid($passwordErrors, 'current_password') ?>">
        <label class="field__label" for="current_password">Mot de passe actuel <em>*</em></label>
        <div class="field__control glow">
          <svg class="icon field__icon"><use href="#i-lock"/></svg>
          <input class="field__input field__input--soft" type="password" id="current_password" name="current_password" required autocomplete="current-password">
        </div>
        <?= $error($passwordErrors, 'current_password') ?>
      </div>

      <div class="field<?= $invalid($passwordErrors, 'new_password') ?>">
        <label class="field__label" for="new_password">Nouveau mot de passe <em>*</em> <small>8 caractères minimum</small></label>
        <div class="field__control glow">
          <svg class="icon field__icon"><use href="#i-lock"/></svg>
          <input class="field__input field__input--soft" type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
        </div>
        <?= $error($passwordErrors, 'new_password') ?>
      </div>

      <div class="field<?= $invalid($passwordErrors, 'new_password_confirm') ?>">
        <label class="field__label" for="new_password_confirm">Confirmer <em>*</em></label>
        <div class="field__control glow">
          <svg class="icon field__icon"><use href="#i-lock"/></svg>
          <input class="field__input field__input--soft" type="password" id="new_password_confirm" name="new_password_confirm" required data-match="new_password" autocomplete="new-password">
        </div>
        <?= $error($passwordErrors, 'new_password_confirm') ?>
      </div>
    </div>

    <div class="form-actions">
      <p class="form-actions__hint">Vous resterez connecté après le changement.</p>
      <div class="form-actions__buttons">
        <button class="btn-primary btn-primary--auto glow" type="submit">
          <span class="btn-primary__label">Changer le mot de passe</span>
          <span class="btn-primary__icon">
            <svg class="icon btn-primary__arrow"><use href="#i-lock"/></svg>
            <span class="btn-primary__spinner"></span>
          </span>
        </button>
      </div>
    </div>
  </form>
</div>
