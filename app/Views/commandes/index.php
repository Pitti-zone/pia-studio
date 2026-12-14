<?php
use App\Models\Order;
use App\Support\View;

$money = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' Ar';

// Construit une adresse de la liste en gardant recherche, filtres, tri et page
$url = function (array $changes) use ($search, $status, $from, $to, $late, $sort, $direction, $page): string {
    $params = array_merge(
        [
            'q' => $search, 'status' => $status, 'from' => $from, 'to' => $to, 'retard' => $late ? '1' : '',
            'sort' => $sort, 'dir' => strtolower($direction), 'page' => $page,
        ],
        $changes
    );
    return '/commandes?' . http_build_query(array_filter($params, fn ($v) => $v !== '' && $v !== null));
};

// En-tête cliquable : un clic trie, un second clic inverse
$sortLink = function (string $column, string $label) use ($url, $sort, $direction): string {
    $isCurrent = $sort === $column;
    $nextDir = $isCurrent && $direction === 'ASC' ? 'desc' : 'asc';
    $arrow = $isCurrent ? ($direction === 'ASC' ? ' ▲' : ' ▼') : '';
    return '<a href="' . View::e($url(['sort' => $column, 'dir' => $nextDir, 'page' => 1])) . '">'
        . View::e($label) . $arrow . '</a>';
};

$hasFilters = $search !== '' || $status !== '' || $from !== '' || $to !== '' || $late;

// Pastilles de statut : « En attente » regroupe brouillons et validées
$statusChips = ['' => 'Tous', 'pending' => 'En attente'] + Order::STATUSES;

// Chiffres clés : calculés en SQL sur toutes les commandes filtrées (voir Order::stats)
$revenue = $stats['revenue'];
$pending = $stats['pending'];
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-receipt"/></svg> Ventes</p>
    <h1 class="page-header__title">Commandes <span><?= (int) $total ?></span></h1>
  </div>
  <div class="page-header__actions">
    <a class="btn-primary btn-primary--auto glow" href="/commandes/nouveau">
      <span>Nouvelle commande</span>
      <span class="btn-primary__icon"><svg class="icon"><use href="#i-plus"/></svg></span>
    </a>
  </div>
</section>

<section class="stats stats--3 reveal" style="--d:.06s" aria-label="Chiffres clés">
  <article class="stat stat--featured glow">
    <span class="stat__label">Chiffre d'affaires</span>
    <strong class="stat__value money"><?= $money($revenue) ?></strong>
    <span class="stat__trend">commandes validées et livrées</span>
  </article>
  <article class="stat glow">
    <span class="stat__icon"><svg class="icon"><use href="#i-calendar"/></svg></span>
    <span class="stat__label">À traiter</span>
    <strong class="stat__value"><?= $pending ?></strong>
    <span class="stat__meta">brouillons et validées</span>
  </article>
  <article class="stat glow">
    <span class="stat__icon stat__icon--orange"><svg class="icon"><use href="#i-check"/></svg></span>
    <span class="stat__label">Livrées</span>
    <strong class="stat__value"><?= (int) $stats['delivered'] ?></strong>
    <span class="stat__meta">au total</span>
  </article>
</section>

<section class="panel reveal" style="--d:.12s">
  <form class="filters" method="GET" action="/commandes" role="search">
    <label class="search search--sm glow filters__search">
      <svg class="icon"><use href="#i-search"/></svg>
      <input type="search" name="q" value="<?= View::e($search) ?>"
             placeholder="Numéro ou client…" aria-label="Rechercher une commande" data-auto-search>
    </label>

    <div class="date-range glow">
      <svg class="icon"><use href="#i-calendar"/></svg>
      <label class="sr-only" for="from">Du</label>
      <input type="date" id="from" name="from" value="<?= View::e($from) ?>" data-auto-submit>
      <span aria-hidden="true">→</span>
      <label class="sr-only" for="to">au</label>
      <input type="date" id="to" name="to" value="<?= View::e($to) ?>" data-auto-submit>
    </div>

    <input type="hidden" name="status" value="<?= View::e($status) ?>">
    <?php if ($late): ?><input type="hidden" name="retard" value="1"><?php endif; ?>
    <input type="hidden" name="sort" value="<?= View::e($sort) ?>">
    <input type="hidden" name="dir" value="<?= View::e(strtolower($direction)) ?>">
    <button class="btn-ghost btn-ghost--sm glow" type="submit">Rechercher</button>
    <?php if ($hasFilters): ?>
      <a class="link filters__reset" href="/commandes"><svg class="icon"><use href="#i-x"/></svg> Effacer les filtres</a>
    <?php endif; ?>
  </form>

  <nav class="chips filters__chips" aria-label="Filtrer par statut">
    <?php foreach ($statusChips as $value => $label): ?>
      <a class="chip<?= $status === $value ? ' is-active' : '' ?>" href="<?= View::e($url(['status' => $value, 'page' => 1])) ?>"<?= $status === $value ? ' aria-current="true"' : '' ?>><?= View::e($label) ?></a>
    <?php endforeach; ?>
    <a class="chip chip--alert<?= $late ? ' is-active' : '' ?>" href="<?= View::e($url(['retard' => $late ? '' : '1', 'page' => 1])) ?>"<?= $late ? ' aria-current="true"' : '' ?>>
      <svg class="icon"><use href="#i-alert"/></svg> En retard
    </a>
  </nav>

  <?php if (!$orders): ?>
    <div class="empty">
      <span class="empty__icon"><svg class="icon"><use href="#i-receipt"/></svg></span>
      <?php if ($hasFilters): ?>
        <strong>Aucune commande ne correspond à ces critères.</strong>
        <p><a class="link" href="/commandes">Voir toutes les commandes</a></p>
      <?php else: ?>
        <strong>Aucune commande pour le moment.</strong>
        <p><a class="link" href="/commandes/nouveau">Créer la première commande</a></p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th><?= $sortLink('number', 'Numéro') ?></th>
            <th><?= $sortLink('customer', 'Client') ?></th>
            <th><?= $sortLink('date', 'Date') ?></th>
            <th><?= $sortLink('status', 'Statut') ?></th>
            <th class="table__num"><?= $sortLink('total', 'Total') ?></th>
            <th>Créée par</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
          <tr class="glow">
            <td class="table__main">
              <a class="client-cell" href="/commandes/<?= (int) $o['id'] ?>">
                <span class="avatar avatar--violet"><svg class="icon"><use href="#i-receipt"/></svg></span>
                <div><strong><?= View::e($o['order_number']) ?></strong></div>
              </a>
            </td>
            <td data-label="Client"><?= View::e($o['customer_name']) ?></td>
            <td data-label="Date" class="table__muted"><?= View::e(date('d/m/Y', strtotime($o['order_date']))) ?></td>
            <td data-label="Statut"><span class="badge badge--<?= View::e($o['status']) ?>"><?= View::e(Order::STATUSES[$o['status']] ?? $o['status']) ?></span></td>
            <td data-label="Total" class="table__num money"><?= $money($o['total']) ?></td>
            <td data-label="Créée par"><?= View::e($o['user_name'] ?? '—') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($pages > 1): ?>
      <footer class="pagination">
        <span class="pagination__info">Page <?= $page ?> sur <?= $pages ?></span>
        <nav class="pagination__pages" aria-label="Pagination">
          <?php if ($page > 1): ?>
            <a class="btn-icon btn-icon--sm" href="<?= View::e($url(['page' => $page - 1])) ?>" aria-label="Page précédente"><svg class="icon"><use href="#i-chevron-left"/></svg></a>
          <?php endif; ?>
          <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
            <a class="pagination__page<?= $p === $page ? ' is-active' : '' ?>" href="<?= View::e($url(['page' => $p])) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
          <?php endfor; ?>
          <?php if ($page < $pages): ?>
            <a class="btn-icon btn-icon--sm" href="<?= View::e($url(['page' => $page + 1])) ?>" aria-label="Page suivante"><svg class="icon"><use href="#i-chevron-right"/></svg></a>
          <?php endif; ?>
        </nav>
      </footer>
    <?php endif; ?>
  <?php endif; ?>
</section>