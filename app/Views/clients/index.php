<?php
    use App\Models\Customer;
    use App\Support\Auth;
    use App\Support\View;

    // Construit une adresse de la liste en gardant recherche, tri et page
    $url = function (array $changes) use ($search, $sort, $direction, $page): string {
        $params = array_merge(
            ['q' => $search, 'sort' => $sort, 'dir' => strtolower($direction), 'page' => $page],
            $changes
        );
        return '/clients?' . http_build_query(array_filter($params, fn ($v) => $v !== '' && $v !== null));
    };

    // En-tête cliquable : un clic trie, un second clic inverse
    $sortLink = function (string $column) use ($url, $sort, $direction): string {
        $isCurrent = $sort === $column;
        $nextDir = $isCurrent && $direction === 'ASC' ? 'desc' : 'asc';
        $arrow = $isCurrent ? ($direction === 'ASC' ? ' ▲' : ' ▼') : '';
        return '<a href="' . View::e($url(['sort' => $column, 'dir' => $nextDir, 'page' => 1])) . '">'
            . View::e(Customer::SORTABLE[$column]) . $arrow . '</a>';
    };

    // Initiales pour l'avatar, couleur selon l'id
    $initials = fn (string $name): string => mb_strtoupper(implode('', array_map(
        fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($name)), 0, 2)
    )));
    $colors = ['violet', 'orange', 'amber', 'pink'];
    $canDelete = Auth::canDelete();
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-users"/></svg> Carnet d'adresses</p>
    <h1 class="page-header__title">Clients <span><?= $total ?></span></h1>
  </div>
  <div class="page-header__actions">
    <a class="btn-primary btn-primary--auto glow" href="/clients/nouveau">
      <span>Nouveau client</span>
      <span class="btn-primary__icon"><svg class="icon"><use href="#i-plus"/></svg></span>
    </a>
  </div>
</section>

<section class="panel reveal" style="--d:.08s">
  <form class="toolbar" method="GET" action="/clients" role="search">
    <div class="toolbar__right">
      <label class="search search--sm glow">
        <svg class="icon"><use href="#i-search"/></svg>
        <input type="search" name="q" value="<?= View::e($search) ?>" placeholder="Nom, email, téléphone, entreprise…" aria-label="Rechercher">
      </label>
      <input type="hidden" name="sort" value="<?= View::e($sort) ?>">
      <input type="hidden" name="dir" value="<?= View::e(strtolower($direction)) ?>">
      <button class="btn-ghost btn-ghost--sm glow" type="submit">Rechercher</button>
    </div>
  </form>

  <?php if (!$customers): ?>
    <div class="empty">
      <span class="empty__icon"><svg class="icon"><use href="#i-search"/></svg></span>
      <?php if ($search !== ''): ?>
        <strong>Aucun client ne correspond à « <?= View::e($search) ?> ».</strong>
        <p><a class="link" href="/clients">Voir tous les clients</a></p>
      <?php else: ?>
        <strong>Aucun client pour le moment.</strong>
        <p><a class="link" href="/clients/nouveau">Créer le premier client</a></p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th><?= $sortLink('name') ?></th>
            <th><?= $sortLink('company') ?></th>
            <th>Téléphone</th>
            <th><?= $sortLink('created_at') ?></th>
            <th class="table__actions"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($customers as $c): ?>
          <tr class="glow">
            <td class="table__main">
              <a class="client-cell" href="/clients/<?= (int) $c['id'] ?>">
                <span class="avatar avatar--<?= $colors[$c['id'] % 4] ?>"><?= View::e($initials($c['name'])) ?></span>
                <div>
                  <strong><?= View::e($c['name']) ?></strong>
                  <small><?= View::e($c['email'] ?? '—') ?></small>
                </div>
              </a>
            </td>
            <td data-label="Entreprise"><?= View::e($c['company'] ?? '—') ?></td>
            <td data-label="Téléphone"><?= View::e($c['phone'] ?? '—') ?></td>
            <td data-label="Créé le" class="table__muted"><?= View::e(date('d/m/Y', strtotime($c['created_at']))) ?></td>
            <td class="table__actions">
              <div class="dropdown">
                <button class="btn-icon btn-icon--sm" type="button" aria-label="Actions pour <?= View::e($c['name']) ?>" aria-haspopup="menu" aria-expanded="false" data-dropdown-toggle>
                  <svg class="icon"><use href="#i-more"/></svg>
                </button>
                <div class="dropdown__menu" role="menu">
                  <a role="menuitem" href="/clients/<?= (int) $c['id'] ?>"><svg class="icon"><use href="#i-eye"/></svg> Voir la fiche</a>
                  <a role="menuitem" href="/clients/<?= (int) $c['id'] ?>/modifier"><svg class="icon"><use href="#i-edit"/></svg> Modifier</a>
                  <?php if ($canDelete): ?>
                  <hr>
                  <a role="menuitem" class="is-danger" href="/clients/<?= (int) $c['id'] ?>/supprimer"><svg class="icon"><use href="#i-trash"/></svg> Supprimer</a>
                  <?php endif; ?>
                </div>
              </div>
            </td>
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
        <?php for ($p = 1; $p <= $pages; $p++): ?>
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