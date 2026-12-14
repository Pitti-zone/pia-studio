<?php
use App\Support\Audit;
use App\Support\View;

// Adresse de la page en gardant les filtres
$url = function (array $changes) use ($filters, $page): string {
    $params = array_merge($filters + ['page' => $page], $changes);
    return '/admin/journal?' . http_build_query(array_filter($params, fn ($v) => $v !== '' && $v !== null));
};
$hasFilters = $filters['action'] !== '' || $filters['user'] !== null || $filters['from'] !== '' || $filters['to'] !== '';

// Couleur du badge selon le type d'action
$tone = fn (string $action): string => match (true) {
    str_starts_with($action, 'login.failed'), $action === 'purge' => 'cancelled',
    str_ends_with($action, '.delete'), $action === 'order.cancel' => 'prospect',
    str_starts_with($action, 'password'), $action === 'role.change' => 'validated',
    $action === 'restore', str_starts_with($action, 'email.') => 'actif',
    default => 'draft',
};

// Nom lisible du type de cible
$targets = ['user' => 'Compte', 'customer' => 'Client', 'product' => 'Produit', 'order' => 'Commande'];

// Détails JSON => texte lisible « clé : valeur »
$details = function (?string $json): string {
    $data = $json ? json_decode($json, true) : [];
    if (!$data) {
        return '—';
    }
    return implode(' · ', array_map(fn ($k, $v) => $k . ' : ' . (is_scalar($v) ? $v : json_encode($v)), array_keys($data), $data));
};
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-lock"/></svg> Administration</p>
    <h1 class="page-header__title">Journal <span><?= (int) $total ?></span></h1>
    <p class="page-header__text">Actions sensibles enregistrées : connexions échouées, suppressions, réinitialisations de mot de passe…</p>
  </div>
</section>

<section class="panel reveal" style="--d:.08s">
  <form class="filters" method="GET" action="/admin/journal">
    <label class="select select--sm glow">
      <svg class="icon"><use href="#i-filter"/></svg>
      <span class="sr-only">Action</span>
      <select name="action" data-auto-submit>
        <option value="">Toutes les actions</option>
        <?php foreach (Audit::ACTIONS as $value => $label): ?>
        <option value="<?= View::e($value) ?>" <?= $filters['action'] === $value ? 'selected' : '' ?>><?= View::e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="select select--sm glow">
      <svg class="icon"><use href="#i-user"/></svg>
      <span class="sr-only">Utilisateur</span>
      <select name="user" data-auto-submit>
        <option value="">Tous les utilisateurs</option>
        <?php foreach ($users as $u): ?>
        <option value="<?= (int) $u['id'] ?>" <?= $filters['user'] === (int) $u['id'] ? 'selected' : '' ?>><?= View::e($u['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <div class="date-range glow">
      <svg class="icon"><use href="#i-calendar"/></svg>
      <label class="sr-only" for="from">Du</label>
      <input type="date" id="from" name="from" value="<?= View::e($filters['from']) ?>" data-auto-submit>
      <span aria-hidden="true">→</span>
      <label class="sr-only" for="to">au</label>
      <input type="date" id="to" name="to" value="<?= View::e($filters['to']) ?>" data-auto-submit>
    </div>

    <button class="btn-ghost btn-ghost--sm glow" type="submit">Filtrer</button>
    <?php if ($hasFilters): ?>
      <a class="link filters__reset" href="/admin/journal"><svg class="icon"><use href="#i-x"/></svg> Effacer les filtres</a>
    <?php endif; ?>
  </form>

  <?php if (!$entries): ?>
    <div class="empty">
      <span class="empty__icon"><svg class="icon"><use href="#i-search"/></svg></span>
      <strong><?= $hasFilters ? 'Aucune action ne correspond à ces critères.' : 'Aucune action enregistrée pour le moment.' ?></strong>
      <?php if ($hasFilters): ?><p><a class="link" href="/admin/journal">Voir tout le journal</a></p><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Action</th>
            <th>Utilisateur</th>
            <th>Cible</th>
            <th>Détails</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($entries as $e): ?>
          <tr class="glow">
            <td class="table__main table__muted"><?= View::e(date('d/m/Y H:i', strtotime($e['created_at']))) ?></td>
            <td data-label="Action"><span class="badge badge--<?= $tone($e['action']) ?>"><?= View::e(Audit::ACTIONS[$e['action']] ?? $e['action']) ?></span></td>
            <td data-label="Utilisateur"><?= View::e($e['user_name'] ?? 'Anonyme') ?></td>
            <td data-label="Cible"><?= $e['target_id'] ? View::e(($targets[$e['target_type']] ?? $e['target_type']) . ' n° ' . $e['target_id']) : '—' ?></td>
            <td data-label="Détails" class="journal__details"><?= View::e($details($e['details'])) ?></td>
            <td data-label="IP" class="table__muted"><?= View::e($e['ip'] ?? '—') ?></td>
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