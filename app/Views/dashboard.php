<?php
use App\Support\Lang;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';
$frDate = fn (string $d) => date('d/m/Y', strtotime($d));

// Lien vers la liste des commandes avec les mêmes filtres que le tableau de bord
$listUrl = fn (array $extra = []) => '/commandes?' . http_build_query(array_merge(['from' => $from, 'to' => $to], $extra));
$todayUrl = '/commandes?' . http_build_query(['from' => $today, 'to' => $today]);

// Graphique en barres (SVG) : une barre par jour ou par mois
$chartWidth = 720;
$chartHeight = 220;
$max = max(1, max($chart ?: [0]));
$count = max(1, count($chart));
$slot = $chartWidth / $count;
$barWidth = max(2, $slot * 0.7);
$labelEvery = (int) ceil($count / 8); // au plus ~8 étiquettes sous l'axe
$months = ['01' => 'janv.', '02' => 'févr.', '03' => 'mars', '04' => 'avr.', '05' => 'mai', '06' => 'juin',
           '07' => 'juil.', '08' => 'août', '09' => 'sept.', '10' => 'oct.', '11' => 'nov.', '12' => 'déc.'];
$label = fn (string $key) => $byMonth ? $months[substr($key, 5, 2)] . ' ' . substr($key, 2, 2) : substr($key, 8, 2) . '/' . substr($key, 5, 2);
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-grid"/></svg> Tableau de bord</p>
    <h1 class="page-header__title">Bonjour <span><?= View::e($user['name']) ?></span></h1>
    <p class="page-header__text">Période du <?= $frDate($from) ?> au <?= $frDate($to) ?>.</p>
  </div>
</section>

<section class="panel alerts reveal" style="--d:.03s" aria-labelledby="alerts-title">
  <h2 class="alerts__title" id="alerts-title"><svg class="icon"><use href="#i-bell"/></svg> <?= View::e(Lang::t('alerts.title')) ?></h2>
  <?php if ($lowStock === 0 && $lateOrders === 0): ?>
    <p class="alerts__item alerts__item--ok"><svg class="icon"><use href="#i-check"/></svg> <?= View::e(Lang::t('alerts.none')) ?></p>
  <?php else: ?>
  <ul class="alerts__list">
    <?php if ($lowStock > 0): ?>
    <li class="alerts__item alerts__item--warning">
      <svg class="icon" aria-hidden="true"><use href="#i-alert"/></svg>
      <span><?= View::e(Lang::t('alerts.low_stock', ['count' => $lowStock, 'threshold' => $lowStockThreshold])) ?></span>
      <a class="link" href="/produits?stock=bas"><?= View::e(Lang::t('alerts.see')) ?></a>
    </li>
    <?php endif; ?>
    <?php if ($lateOrders > 0): ?>
    <li class="alerts__item alerts__item--danger">
      <svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg>
      <span><?= View::e(Lang::t('alerts.late', ['count' => $lateOrders])) ?></span>
      <a class="link" href="/commandes?retard=1"><?= View::e(Lang::t('alerts.see')) ?></a>
    </li>
    <?php endif; ?>
  </ul>
  <?php endif; ?>
</section>

<form class="toolbar reveal" method="GET" action="/dashboard" aria-label="Choix de la période">
  <div class="chips chips--wrap" role="group" aria-label="Périodes">
    <?php foreach ($periods as $key => [$periodLabel]): ?>
      <button class="chip<?= $period === (string) $key ? ' is-active' : '' ?>" type="submit" name="periode" value="<?= View::e((string) $key) ?>"><?= View::e($periodLabel) ?></button>
    <?php endforeach; ?>
  </div>
  <div class="toolbar__right">
    <div class="date-range glow">
      <svg class="icon"><use href="#i-calendar"/></svg>
      <label class="sr-only" for="from">Du</label>
      <input type="date" id="from" name="from" value="<?= View::e($from) ?>" max="<?= View::e($today) ?>">
      <span aria-hidden="true">→</span>
      <label class="sr-only" for="to">au</label>
      <input type="date" id="to" name="to" value="<?= View::e($to) ?>" max="<?= View::e($today) ?>">
    </div>
    <button class="btn-ghost btn-ghost--sm glow" type="submit">Afficher</button>
  </div>
</form>

<section class="stats reveal" style="--d:.06s" aria-label="Chiffres clés">
  <article class="stat stat--featured glow">
    <span class="stat__label">Chiffre d'affaires</span>
    <strong class="stat__value money"><?= $money($stats['revenue']) ?></strong>
    <span class="stat__trend">commandes validées et livrées</span>
  </article>
  <article class="stat glow">
    <span class="stat__icon"><svg class="icon"><use href="#i-calendar"/></svg></span>
    <span class="stat__label">Commandes du jour</span>
    <strong class="stat__value"><?= (int) $todayStats['orders'] ?></strong>
    <span class="stat__meta"><?= $frDate($today) ?> · <a class="link" href="<?= View::e($todayUrl) ?>">voir la liste</a></span>
  </article>
  <article class="stat glow">
    <span class="stat__icon stat__icon--amber"><svg class="icon"><use href="#i-bell"/></svg></span>
    <span class="stat__label">Commandes en attente</span>
    <strong class="stat__value"><?= (int) $stats['pending'] ?></strong>
    <span class="stat__meta">brouillons et validées · <a class="link" href="<?= View::e($listUrl(['status' => 'pending'])) ?>">voir</a></span>
  </article>
  <article class="stat glow">
    <span class="stat__icon stat__icon--orange"><svg class="icon"><use href="#i-receipt"/></svg></span>
    <span class="stat__label">Commandes sur la période</span>
    <strong class="stat__value"><?= (int) $stats['orders'] ?></strong>
    <span class="stat__meta">dont <?= (int) $stats['delivered'] ?> livrées · <a class="link" href="<?= View::e($listUrl()) ?>">voir</a></span>
  </article>
</section>

<section class="panel form-section reveal" style="--d:.12s">
  <header class="form-section__head form-section__head--compact">
    <div>
      <h2>Évolution du chiffre d'affaires</h2>
      <p>Par <?= $byMonth ? 'mois' : 'jour' ?>, commandes validées et livrées.</p>
    </div>
  </header>

  <?php if (array_sum($chart) === 0): ?>
    <div class="empty">
      <span class="empty__icon"><svg class="icon"><use href="#i-trend-up"/></svg></span>
      <strong>Aucune vente sur cette période.</strong>
      <p>Choisissez une période plus longue ou validez des commandes.</p>
    </div>
  <?php else: ?>
    <svg viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight + 30 ?>" width="100%" role="img"
         aria-label="Chiffre d'affaires par <?= $byMonth ? 'mois' : 'jour' ?>, maximum <?= View::e($money($max)) ?>">
      <line x1="0" y1="<?= $chartHeight ?>" x2="<?= $chartWidth ?>" y2="<?= $chartHeight ?>" stroke="#e3ddeb"/>
      <?php $i = 0; foreach ($chart as $key => $value): ?>
        <?php
        $h = $value > 0 ? max(2, round($value / $max * ($chartHeight - 20))) : 0;
        $x = round($i * $slot + ($slot - $barWidth) / 2, 1);
        ?>
        <rect x="<?= $x ?>" y="<?= $chartHeight - $h ?>" width="<?= round($barWidth, 1) ?>" height="<?= $h ?>" rx="3" fill="#7b2ff7">
          <title><?= View::e($label($key) . ' : ' . $money($value)) ?></title>
        </rect>
        <?php if ($i % $labelEvery === 0): ?>
          <text x="<?= round($i * $slot + $slot / 2, 1) ?>" y="<?= $chartHeight + 20 ?>" font-size="12" text-anchor="middle" fill="#6f6882"><?= View::e($label($key)) ?></text>
        <?php endif; ?>
      <?php $i++; endforeach; ?>
    </svg>
  <?php endif; ?>
</section>
