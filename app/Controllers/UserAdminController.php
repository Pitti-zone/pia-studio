<?php

namespace App\Controllers;

use App\Models\User;
use App\Support\Audit;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\View;
use Flight;

/**
 * Gestion des rôles (administrateur uniquement).
 * Règles : on ne peut pas changer son propre rôle (pas d'auto-rétrogradation),
 * et il reste toujours au moins un administrateur.
 */
class UserAdminController
{
    private function users(): User
    {
        return new User(Flight::db());
    }

    // GET /admin/utilisateurs
    public function index(): void
    {
        $me = Auth::requireRole('administrator');

        View::render('admin/utilisateurs', [
            'title' => 'Utilisateurs',
            'users' => $this->users()->all(),
            'meId' => (int) $me['id'],
        ]);
    }

    // POST /admin/utilisateurs/@id/role
    public function changeRole(string $id): void
    {
        $me = Auth::requireRole('administrator');
        Csrf::check();

        $target = $this->users()->find((int) $id);
        $role = (string) ($_POST['role'] ?? '');

        if ($target === null) {
            Flash::set('error', 'Ce compte n’existe pas.');
        } elseif (!in_array($role, User::ROLES, true)) {
            Flash::set('error', 'Rôle inconnu.');
        } elseif ((int) $target['id'] === (int) $me['id']) {
            Flash::set('error', 'Vous ne pouvez pas modifier votre propre rôle.');
        } elseif ($target['role'] === $role) {
            Flash::set('success', 'Aucun changement : ' . $target['name'] . ' a déjà ce rôle.');
        } elseif ($target['role'] === 'administrator' && $this->users()->countByRole('administrator') <= 1) {
            Flash::set('error', 'Il doit rester au moins un administrateur.');
        } else {
            $this->users()->changeRole((int) $target['id'], $role);
            Audit::log('role.change', 'user', (int) $target['id'], [
                'compte' => $target['email'],
                'ancien rôle' => $target['role'],
                'nouveau rôle' => $role,
            ]);
            Flash::set('success', 'Rôle de ' . $target['name'] . ' modifié.');
        }

        Flight::redirect('/admin/utilisateurs');
    }
}
