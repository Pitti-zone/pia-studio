<?php
use App\Support\Auth;
use App\Support\Lang;
use App\Support\View;

$t = fn (string $key): string => View::e(Lang::t($key));

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$isActive = fn (string $prefix): string => str_starts_with($path, $prefix) ? ' is-active' : '';
?>
<!DOCTYPE html>
<html lang="<?= View::e(Lang::locale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= View::e($title) ?> | Pia Studio</title>
    <link rel="icon" href="/assets/img/logo.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<?php // Messages du script réseau (network.js), dans la langue de l'utilisateur
$netMessages = [];
foreach (['offline', 'failed', 'retry', 'back', 'restored'] as $k) {
    $netMessages[$k] = Lang::t('net.' . $k);
} ?>
<body class="<?= $user ? 'is-app' : '' ?>" data-net-messages="<?= View::e(json_encode($netMessages, JSON_UNESCAPED_UNICODE)) ?>">
    <?php require __DIR__ . '/partials/background.php'; ?>
    <?php require __DIR__ . '/partials/icons.php'; ?>

    <?php if ($user): ?>
    <div class="app">
        <aside class="sidebar" id="sidebar" aria-label="Navigation principale">
            <div class="sidebar__head">
                <a href="/clients" class="sidebar__logo" aria-label="Pia Studio">
                    <?php $class = 'logo'; require __DIR__ . '/partials/logo.php'; ?>
                </a>
                <button class="btn-icon sidebar__close" type="button" data-sidebar-close aria-label="<?= $t('nav.close_menu') ?>">
                    <svg class="icon"><use href="#i-x"/></svg>
                </button>
            </div>

            <a href="/clients/nouveau" class="sidebar__cta glow">
                <svg class="icon"><use href="#i-plus"/></svg>
                <?= $t('nav.new_client') ?>
            </a>

            <nav class="nav">
                <p class="nav__title"><?= $t('nav.studio') ?></p>
                <ul>
                    <?php if (Auth::hasRole('administrator')): ?>
                    <li><a href="/admin/journal" class="nav__link glow<?= $isActive('/admin/journal') ?>"><svg class="icon"><use href="#i-lock"/></svg><span><?= $t('nav.journal') ?></span></a></li>
                    <?php endif; ?>
                    <?php if (Auth::hasRole('manager', 'administrator')): ?>
                    <li><a href="/dashboard" class="nav__link glow<?= $isActive('/dashboard') ?>"><svg class="icon"><use href="#i-grid"/></svg><span><?= $t('nav.dashboard') ?></span></a></li>
                    <?php endif; ?>
                    <li><a href="/clients" class="nav__link glow<?= $isActive('/clients') ?>"><svg class="icon"><use href="#i-users"/></svg><span><?= $t('nav.clients') ?></span></a></li>
                    <li><a href="/produits" class="nav__link glow<?= $isActive('/produits') ?>"><svg class="icon"><use href="#i-briefcase"/></svg><span><?= $t('nav.products') ?></span></a></li>
                    <li><a href="/commandes" class="nav__link glow<?= $isActive('/commandes') ?>"><svg class="icon"><use href="#i-receipt"/></svg><span><?= $t('nav.orders') ?></span></a></li>
                </ul>

                <?php if (Auth::hasRole('administrator')): ?>
                <p class="nav__title"><?= $t('nav.admin') ?></p>
                <ul>
                    <li><a href="/admin/utilisateurs" class="nav__link glow<?= $isActive('/admin/utilisateurs') ?>"><svg class="icon"><use href="#i-team"/></svg><span><?= $t('nav.users') ?></span></a></li>
                    <li><a href="/corbeille" class="nav__link glow<?= $isActive('/corbeille') ?>"><svg class="icon"><use href="#i-trash"/></svg><span><?= $t('nav.trash') ?></span></a></li>
                </ul>
                <?php endif; ?>

                <p class="nav__title"><?= $t('nav.account') ?></p>
                <ul>
                    <li><a href="/profil" class="nav__link glow<?= $isActive('/profil') ?>"><svg class="icon"><use href="#i-settings"/></svg><span><?= $t('nav.profile') ?></span></a></li>
                    <li><a href="/logout" class="nav__link glow"><svg class="icon"><use href="#i-logout"/></svg><span><?= $t('nav.logout') ?></span></a></li>
                </ul>
            </nav>

            <div class="sidebar__user">
                <span class="avatar avatar--violet"><?= View::e(mb_strtoupper(mb_substr($user['name'], 0, 2))) ?></span>
                <div>
                    <strong><?= View::e($user['name']) ?></strong>
                    <small><?= $t('role.' . $user['role']) ?></small>
                </div>
            </div>
        </aside>

        <div class="app__main">
            <header class="topbar">
                <button class="btn-icon topbar__menu" type="button" data-sidebar-open aria-label="<?= $t('nav.open_menu') ?>" aria-controls="sidebar">
                    <svg class="icon"><use href="#i-menu"/></svg>
                </button>

                <nav class="breadcrumbs" aria-label="Fil d'Ariane">
                    <a class="link" href="<?= Auth::hasRole('manager', 'administrator') ? '/dashboard' : '/clients' ?>">Studio</a>
                    <?php foreach (\App\Support\Breadcrumbs::fromPath($path, $title) as $crumb): ?>
                        <svg class="icon" aria-hidden="true"><use href="#i-chevron-right"/></svg>
                        <?php if ($crumb['url'] !== null): ?>
                            <a class="link" href="<?= View::e($crumb['url']) ?>"><?= View::e($crumb['label']) ?></a>
                        <?php else: ?>
                            <span aria-current="page"><?= View::e($crumb['label']) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>

                <form class="search glow" method="GET" action="/clients" role="search">
                    <svg class="icon"><use href="#i-search"/></svg>
                    <input type="search" name="q" placeholder="<?= $t('nav.search') ?>" aria-label="<?= $t('nav.search') ?>" data-global-search>
                    <kbd>Ctrl K</kbd>
                </form>

                <div class="topbar__actions">
                    <span class="avatar avatar--violet topbar__avatar"><?= View::e(mb_strtoupper(mb_substr($user['name'], 0, 2))) ?></span>
                </div>
            </header>

            <main class="page" id="main">
                <?php foreach ($flash as $type => $message): ?>
                    <p class="alert alert--<?= View::e($type) ?>" role="status">
                        <svg class="icon"><use href="#i-<?= $type === 'success' ? 'check' : 'alert' ?>"/></svg>
                        <?= View::e($message) ?>
                    </p>
                <?php endforeach; ?>

                <?= $content ?>
            </main>
        </div>
    </div>
    <div class="app__overlay" data-sidebar-close></div>

    <?php else: ?>
        <?= $content ?>
    <?php endif; ?>

    <?php // Message flash affiché en toast sur les pages sans menu (inscription, erreurs…)
    $toast = (!$user && $flash) ? reset($flash) : null; ?>
    <div class="toast<?= $toast ? ' is-visible' : '' ?>" id="toast" role="status" aria-live="polite">
        <span class="toast__icon"><svg class="icon"><use href="#i-check"/></svg></span>
        <span class="toast__text" id="toastText"><?= View::e($toast) ?></span>
    </div>

    <script src="/assets/js/app.js" defer></script>
    <script src="/assets/js/typewriter.js" defer></script>
    <script src="/assets/app.js" defer></script>
    <script src="/assets/js/network.js" defer></script>
</body>
</html>