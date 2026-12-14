<?php

namespace App\Controllers;

use App\Models\Trash;
use App\Support\Audit;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\View;
use Flight;

// Corbeille : réservée à l'administrateur
class TrashController
{
    private function trash(): Trash
    {
        return new Trash(Flight::db());
    }

    // GET /corbeille
    public function index(): void
    {
        Auth::requireRole('administrator');

        View::render('corbeille/index', [
            'title' => 'Corbeille',
            'sections' => [
                'clients' => ['Clients', 'i-users', $this->trash()->customers()],
                'produits' => ['Produits', 'i-briefcase', $this->trash()->products()],
                'commandes' => ['Commandes', 'i-receipt', $this->trash()->orders()],
            ],
        ]);
    }

    // POST /corbeille/@type/@id/restaurer
    public function restore(string $type, string $id): void
    {
        Auth::requireRole('administrator');
        Csrf::check();
        $item = $this->findOr404($type, (int) $id);

        $reason = $this->trash()->restoreBlockingReason($type, $item);
        if ($reason !== null) {
            Flash::set('error', 'Restauration impossible. ' . $reason);
            Flight::redirect('/corbeille');
            return;
        }

        $this->trash()->restore($type, (int) $item['id']);
        Audit::log('restore', Trash::TYPES[$type][2], (int) $item['id'], ['élément' => $item['label']]);

        $note = $type === 'clients' && (int) $item['linked'] > 0
            ? ' Ses commandes éventuellement dans la corbeille n’ont pas été restaurées.' : '';
        Flash::set('success', '« ' . $item['label'] . ' » restauré(e).' . $note);
        Flight::redirect('/corbeille');
    }

    // GET /corbeille/@type/@id/supprimer : confirmation
    public function confirmDelete(string $type, string $id): void
    {
        Auth::requireRole('administrator');
        $item = $this->findOr404($type, (int) $id);

        View::render('corbeille/delete', [
            'title' => 'Supprimer définitivement',
            'type' => $type,
            'typeLabel' => Trash::TYPES[$type][1],
            'item' => $item,
            'blocking' => $this->trash()->blockingReason($type, $item),
        ]);
    }

    // POST /corbeille/@type/@id/supprimer : suppression définitive
    public function destroy(string $type, string $id): void
    {
        Auth::requireRole('administrator');
        Csrf::check();
        $item = $this->findOr404($type, (int) $id);

        $reason = $this->trash()->blockingReason($type, $item);
        if ($reason !== null) {
            Flash::set('error', 'Suppression impossible. ' . $reason);
            Flight::redirect('/corbeille');
            return;
        }

        $this->trash()->hardDelete($type, (int) $item['id']);
        Audit::log('purge', Trash::TYPES[$type][2], (int) $item['id'], ['élément' => $item['label']]);
        Flash::set('success', '« ' . $item['label'] . ' » supprimé(e) définitivement.');
        Flight::redirect('/corbeille');
    }

    private function findOr404(string $type, int $id): array
    {
        $item = array_key_exists($type, Trash::TYPES) ? $this->trash()->find($type, $id) : null;

        if ($item === null) {
            View::render('errors/404', [
                'title' => 'Introuvable',
                'message' => 'Cet élément n’est pas dans la corbeille.',
            ], 404);
            exit;
        }

        return $item;
    }
}
