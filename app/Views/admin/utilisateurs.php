<?php
use App\Models\User;
use App\Support\Csrf;
use App\Support\Lang;
use App\Support\View;
?>
<section class="page-header reveal">
  <div>
    <p class="page-header__eyebrow"><svg class="icon"><use href="#i-lock"/></svg> Administration</p>
    <h1 class="page-header__title">Utilisateurs <span><?= count($users) ?></span></h1>
    <p class="page-header__text">Changez le rôle d’un compte. Chaque changement est inscrit au journal. Votre propre rôle n’est pas modifiable.</p>
  </div>
</section>

<section class="panel reveal" style="--d:.08s">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Nom</th>
          <th>E-mail</th>
          <th>Adresse</th>
          <th>Rôle</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td class="table__main"><strong><?= View::e($u['name']) ?></strong><?= (int) $u['id'] === $meId ? ' <small class="table__muted">(vous)</small>' : '' ?></td>
          <td data-label="E-mail" class="table__muted"><?= View::e($u['email']) ?></td>
          <td data-label="Adresse">
            <?php if ($u['email_verified_at']): ?>
              <span class="badge badge--actif">Vérifiée</span>
            <?php else: ?>
              <span class="badge badge--pause">Non vérifiée</span>
            <?php endif; ?>
          </td>
          <td data-label="Rôle">
            <?php if ((int) $u['id'] === $meId): ?>
              <span class="badge badge--validated"><?= View::e(Lang::t('role.' . $u['role'])) ?></span>
            <?php else: ?>
              <form class="filters" method="POST" action="/admin/utilisateurs/<?= (int) $u['id'] ?>/role">
                <?= Csrf::field() ?>
                <label class="select select--sm glow">
                  <span class="sr-only">Rôle de <?= View::e($u['name']) ?></span>
                  <select name="role">
                    <?php foreach (User::ROLES as $r): ?>
                    <option value="<?= View::e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= View::e(Lang::t('role.' . $r)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <button class="btn-ghost btn-ghost--sm glow" type="submit"><svg class="icon"><use href="#i-check"/></svg> Appliquer</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
