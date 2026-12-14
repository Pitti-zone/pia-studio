<?php
$error = $_SESSION['error'] ?? ($_SESSION['flash']['error'] ?? null);
$success = $_SESSION['flash']['success'] ?? null;
unset($_SESSION['flash']);
unset($_SESSION['error']);

// Mots qui défilent dans le titre « Le design, avec … »
$words = ['passion', 'éclat', 'audace', 'élégance', 'intention', 'créativité', 'vision', 'émotion',
    'caractère', 'finesse', 'précision', 'authenticité', 'sensibilité', 'harmonie', 'ambition',
    'curiosité', 'liberté', 'imagination', 'conviction', 'originalité', 'simplicité', 'exigence',
    'spontanéité', 'poésie', 'excellence', 'sincérité', 'enthousiasme', 'profondeur', 'humanité', 'inspiration'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Connexion | Pia Studio</title>
  <link rel="icon" href="/assets/img/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>
<?php require __DIR__ . '/partials/background.php'; ?>
<?php require __DIR__ . '/partials/icons.php'; ?>

<main class="auth">

  <!-- ===== Marque ===== -->
  <section class="brand auth__panel" aria-label="Pia Studio">
    <div class="brand__top reveal">
      <?php $class = 'brand__logo'; require __DIR__ . '/partials/logo.php'; ?>

      <span class="brand__tag glow">
        <svg class="icon"><use href="#i-spark"/></svg>
        Maison de design
      </span>
    </div>

    <h1 class="brand__title reveal" style="--d:.1s" aria-label="Le design, avec <?= $words[0] ?>.">
      Le design,
      <span class="typewriter" aria-hidden="true" data-typewriter='<?= htmlspecialchars(json_encode($words, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>'>avec <span class="typewriter__text"><?= $words[0] ?></span><span class="typewriter__caret" aria-hidden="true"></span>.</span>
    </h1>

    <div class="brand__lead reveal" style="--d:.2s">
      <svg class="brand__mark" viewBox="0 0 24 24" aria-hidden="true">
        <path fill="url(#gradBrand)" d="M12 2c0 6 4 10 10 10-6 0-10 4-10 10 0-6-4-10-10-10 6 0 10-4 10-10Z"/>
      </svg>
      <p><strong>Votre studio, au même endroit.</strong><br>
        Projets, clients, briefs et livrables : retrouvez tout l'univers Pia Studio dans un espace pensé pour les créatifs.</p>
    </div>

    <div class="brand__footer reveal" style="--d:.3s">
      <span>© <?= date('Y') ?> Pia Studio — Antananarivo</span>
      <ul>
        <li>Branding</li>
        <li>Digital</li>
        <li>Print</li>
      </ul>
    </div>
  </section>

  <!-- ===== Formulaire ===== -->
  <section class="auth__panel reveal" style="--d:.15s">
    <div class="card glow glow--soft" id="loginCard">
      <span class="card__eyebrow">
        <svg class="icon"><use href="#i-pen"/></svg>
        Espace studio
      </span>
      <h2 class="card__title">Bon retour <span>parmi nous.</span></h2>
      <p class="card__subtitle">Connectez-vous pour reprendre vos projets.</p>

      <form class="form" id="loginForm" action="/login" method="POST" novalidate>
        <?= App\Support\Csrf::field() ?>

        <?php if ($success): ?>
        <p class="alert alert--success" role="status">
          <svg class="icon"><use href="#i-check"/></svg>
          <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </p>
        <?php endif; ?>

        <p class="form__alert" id="formAlert" role="alert" <?= $error ? '' : 'hidden' ?>>
          <svg class="icon"><use href="#i-alert"/></svg>
          <span><?= htmlspecialchars($error ?? '', ENT_QUOTES, 'UTF-8') ?></span>
        </p>

        <!-- E-mail -->
        <div class="field">
          <label class="field__label" for="email">Adresse e-mail</label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-mail"/></svg>
            <input class="field__input" type="email" id="email" name="email"
                   placeholder="vous@piastudio.mg" autocomplete="username" inputmode="email"
                   aria-describedby="email-error" required>
          </div>
          <p class="field__error" id="email-error">
            <svg class="icon"><use href="#i-alert"/></svg>
            <span class="field__error-text"></span>
          </p>
        </div>

        <!-- Mot de passe -->
        <div class="field">
          <label class="field__label" for="password">Mot de passe</label>
          <div class="field__control glow">
            <svg class="icon field__icon"><use href="#i-lock"/></svg>
            <input class="field__input field__input--password" type="password" id="password" name="password"
                   placeholder="••••••••" autocomplete="current-password"
                   aria-describedby="password-error password-caps" required>
            <button class="field__toggle" type="button" id="togglePassword"
                    aria-label="Afficher le mot de passe" aria-pressed="false">
              <svg class="icon icon-eye"><use href="#i-eye"/></svg>
              <svg class="icon icon-eye-off"><use href="#i-eye-off"/></svg>
            </button>
          </div>
          <p class="field__hint" id="password-caps">
            <svg class="icon"><use href="#i-caps"/></svg>
            Verr. Maj est activé
          </p>
          <p class="field__error" id="password-error">
            <svg class="icon"><use href="#i-alert"/></svg>
            <span class="field__error-text"></span>
          </p>
        </div>

        <div class="form__row">
          <label class="checkbox">
            <input type="checkbox" id="remember" name="remember" value="1">
            <span class="checkbox__box"><svg class="icon"><use href="#i-check"/></svg></span>
            Retenir mon e-mail
          </label>
            <a class="link" href="/mot-de-passe-oublie">
              Mot de passe oublié ?
            </a>
        </div>

        <button class="btn-primary glow" type="submit" id="submitBtn">
          <span class="btn-primary__label">Se connecter</span>
          <span class="btn-primary__icon">
            <svg class="icon btn-primary__arrow"><use href="#i-arrow"/></svg>
            <span class="btn-primary__spinner"></span>
            <svg class="icon btn-primary__check"><use href="#i-check"/></svg>
          </span>
        </button>

      </form>

      <p class="card__footer">Pas encore de compte ? <a class="link" href="/inscription">Créer un compte</a></p>
    </div>
  </section>
</main>

<script src="/assets/js/app.js" defer></script>
<script src="/assets/js/typewriter.js" defer></script>
<script src="/assets/js/login.js" defer></script>
<script src="/assets/app.js" defer></script>
</body>
</html>