<?php use App\Support\View; ?>
<h1>Clients (<?= $total ?>)</h1>

<?php if (!$customers): ?>
    <p>Aucun client pour le moment.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Entreprise</th>
                <th>Email</th>
                <th>Téléphone</th>
                <th>Créé le</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><?= View::e($c['name']) ?></td>
                    <td><?= View::e($c['company']) ?></td>
                    <td><?= View::e($c['email']) ?></td>
                    <td><?= View::e($c['phone']) ?></td>
                    <td><?= View::e(date('d/m/Y', strtotime($c['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>