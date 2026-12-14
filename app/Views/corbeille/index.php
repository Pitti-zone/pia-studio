<?php
use App\Support\Csrf;
use App\Support\View;

$date = fn ($d) => date('d/m/Y H:i', strtotime($d));
$linkedLabel = ['clients' => 'commande(s)', 'produits' => 'ligne(s) de commande', 'commandes' => 'ligne(s)'];
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-trash"/></svg> Administration</p>
    <h1 class="page-header__title">Corbeille</h1>
    <p class="page-header__text">Éléments supprimés : restaurez-les ou supprimez-les définitivement.</p>
  </div>
</section>

<?php foreach ($sections as $type => [$heading, $icon, $items]): ?>
<section class="panel form-section reveal" style="--d:.08s">
  <header class="form-section__head form-section__head--compact">
    <div><h2><?= View::e($heading) ?> (<?= count($items) ?>)</h2></div>
  </header>

  <?php if (!$items): ?>
    <div class="empty">
      <span class="empty__icon"><svg class="icon"><use href="#<?= View::e($icon) ?>"/></svg></span>
      <strong>Aucun élément supprimé.</strong>
      <p>Les <?= View::e(mb_strtolower($heading)) ?> supprimés apparaîtront ici.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Nom</th><th>Supprimé le</th><th>Données liées</th><th class="table__actions">Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
          <tr>
            <td class="table__main"><strong><?= View::e($item['label']) ?></strong></td>
            <td data-label="Supprimé le" class="table__muted"><?= $date($item['deleted_at']) ?></td>
            <td data-label="Données liées"><?= (int) $item['linked'] ?> <?= View::e($linkedLabel[$type]) ?></td>
            <td class="table__actions">
              <div class="page-header__actions">
                <?php if (!empty($item['customer_deleted_at'])): ?>
                  <span class="table__muted" title="Restaurez d’abord le client">
                    <svg class="icon"><use href="#i-alert"/></svg> Client dans la corbeille
                  </span>
                <?php else: ?>
                <form method="POST" action="/corbeille/<?= View::e($type) ?>/<?= (int) $item['id'] ?>/restaurer">
                  <?= Csrf::field() ?>
                  <button class="btn-ghost btn-ghost--sm glow" type="submit"><svg class="icon"><use href="#i-refresh"/></svg> Restaurer</button>
                </form>
                <?php endif; ?>
                <a class="btn-ghost btn-ghost--sm btn-ghost--danger glow" href="/corbeille/<?= View::e($type) ?>/<?= (int) $item['id'] ?>/supprimer">
                  <svg class="icon"><use href="#i-trash"/></svg> Supprimer définitivement
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php endforeach; ?>
