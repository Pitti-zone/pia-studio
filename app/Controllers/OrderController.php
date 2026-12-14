<?php

namespace App\Controllers;

use App\Models\Order;
use App\Support\AccountMail;
use App\Support\Audit;
use App\Support\Auth;
use App\Support\BackUrl;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\FormToken;
use App\Support\View;
use Flight;

class OrderController
{
        // Nombre de lignes proposées dans le formulaire
    private const LINE_ROWS = 5;

    
    // Commandes par page dans la liste
    private const PER_PAGE = 20;
    
    // Rôles qui voient et gèrent toutes les commandes
    private const MANAGER_ROLES = ['manager', 'administrator'];

    private function orders(): Order
    {
        return new Order(Flight::db());
    }

    // GET /commandes : liste triée et paginée
    public function index(): void
    {
        $user = Auth::requireLogin();

        // Paramètres lus dans l'adresse : ?q=...&sort=...&dir=...&page=...
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = $_GET['status'] ?? '';
        if ($status !== Order::PENDING && !array_key_exists($status, Order::STATUSES)) {
            $status = '';
        }
        $from = $this->dateFromGet('from');
        $to = $this->dateFromGet('to');
        $late = ($_GET['retard'] ?? '') === '1';
        $sort = array_key_exists($_GET['sort'] ?? '', Order::SORTABLE) ? $_GET['sort'] : 'date';
        $direction = strtolower($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $page = max(1, (int) ($_GET['page'] ?? 1));

        // Un simple utilisateur ne voit que ses commandes
        $filters = [
            'user_id' => Auth::hasRole(...self::MANAGER_ROLES) ? null : (int) $user['id'],
            'q' => $search,
            'status' => $status,
            'from' => $from,
            'to' => $to,
            'late' => $late,
        ];

        $result = $this->orders()->paginate($filters, $sort, $direction, $page, self::PER_PAGE);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        // Page trop grande : on revient à la dernière
        if ($page > $pages) {
            $page = $pages;
            $result = $this->orders()->paginate($filters, $sort, $direction, $page, self::PER_PAGE);
        }

        // Retient l'adresse de la liste pour le lien « Retour à la liste »
        BackUrl::remember('/commandes');

        View::render('commandes/index', [
            'title' => 'Commandes',
            'orders' => $result['items'],
            'total' => $result['total'],
            // Chiffres clés sur toutes les commandes filtrées (mêmes que le tableau de bord)
            'stats' => $this->orders()->stats($filters),
            'search' => $search,
            'status' => $status,
            'from' => $from,
            'to' => $to,
            'late' => $late,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    // GET /commandes/@id : détail d'une commande avec ses lignes
    public function show(string $id): void
    {
        $user = Auth::requireLogin();
        $order = $this->findOr404((int) $id);

        // Seuls les boutons que cet utilisateur a le droit d'utiliser sont affichés
        $nextStatuses = array_values(array_filter(
            Order::TRANSITIONS[$order['status']] ?? [],
            fn (string $to) => Order::canChangeStatus($order, $to, $user)
        ));

        View::render('commandes/show', [
            'title' => 'Commande ' . $order['order_number'],
            'order' => $order,
            'lines' => $this->orders()->lines((int) $order['id']),
            'editable' => $order['status'] === 'draft',
            'nextStatuses' => $nextStatuses,
            'history' => $this->orders()->history((int) $order['id']),
            'canDelete' => Auth::hasRole(...self::MANAGER_ROLES),
            'canCancel' => Auth::hasRole(...self::MANAGER_ROLES)
            && in_array($order['status'], Order::CANCELLABLE, true),
            'products' => $this->orders()->products(),
        ]);
    }

    // Cherche la commande, ou affiche une page 404 si elle n'existe pas
    private function findOr404(int $id): array
    {
        $order = $this->orders()->find($id);

        if ($order === null) {
            View::render('errors/404', [
                'title' => 'Introuvable',
                'message' => 'Cette commande n’existe pas.',
            ], 404);
            exit;
        }

                if (!$this->canAccess($order)) {
            View::render('errors/403', ['title' => 'Accès refusé'], 403);
            exit;
        }


        return $order;
    }

    
    // Vrai si l'utilisateur connecté est l'auteur de la commande, ou gestionnaire
    private function canAccess(array $order): bool
    {
        $user = Auth::user();

        return Auth::hasRole(...self::MANAGER_ROLES)
            || ($user !== null && (int) $order['user_id'] === (int) $user['id']);
    }

        // GET /commandes/nouveau : formulaire vide
    public function create(): void
    {
        Auth::requireLogin();
        $this->renderForm(['customer_id' => '', 'notes' => '', 'lines' => []], []);
    }

    // POST /commandes : enregistre la commande et ses lignes
    public function store(): void
    {
        $user = Auth::requireLogin();
        Csrf::check();

        
        // Double envoi : ce formulaire a déjà été traité
        if (!FormToken::consume()) {
            Flash::set('error', 'Ce formulaire a déjà été envoyé.');
            Flight::redirect('/commandes');
            return;
        }

        $data = $this->input();
        $errors = $this->validate($data);

        if ($errors) {
            $this->renderForm($data, $errors, 422);
            return;
        }

        $id = $this->orders()->create(
            (int) $data['customer_id'],
            (int) $user['id'],
            $data['notes'] === '' ? null : $data['notes'],
            $data['lines']
        );

        Flash::set('success', 'Commande créée (brouillon).');
        Flight::redirect('/commandes/' . $id);
    }

    private function renderForm(array $order, array $errors, int $status = 200): void
    {
        View::render('commandes/form', [
            'title' => 'Nouvelle commande',
            'order' => $order,
            'errors' => $errors,
            'customers' => $this->orders()->customers(),
            'products' => $this->orders()->products(),
            'rows' => self::LINE_ROWS,
        ], $status);
    }

    // Lit le formulaire. Les lignes sans produit sont ignorées.
    private function input(): array
    {
        $productIds = (array) ($_POST['product_id'] ?? []);
        $quantities = (array) ($_POST['quantity'] ?? []);

        $lines = [];
        for ($i = 0; $i < self::LINE_ROWS; $i++) {
            $productId = trim((string) ($productIds[$i] ?? ''));
            $quantity = trim((string) ($quantities[$i] ?? ''));
            if ($productId === '') {
                continue;
            }
            $lines[] = ['product_id' => $productId, 'quantity' => $quantity === '' ? '1' : $quantity];
        }

        return [
            'customer_id' => trim((string) ($_POST['customer_id'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'lines' => $lines,
        ];
    }

    // Validation côté serveur. Convertit les nombres si tout est bon.
    private function validate(array &$data): array
    {
        $errors = [];

        if (!ctype_digit($data['customer_id']) || !$this->orders()->customerExists((int) $data['customer_id'])) {
            $errors['customer_id'] = 'Choisissez un client dans la liste.';
        }

        if (mb_strlen($data['notes']) > 2000) {
            $errors['notes'] = 'Les notes ne doivent pas dépasser 2000 caractères.';
        }

        if (!$data['lines']) {
            $errors['lines'] = 'Ajoutez au moins une ligne (un produit).';
        }

        foreach ($data['lines'] as $line) {
            if (!ctype_digit($line['product_id']) || $this->orders()->findProduct((int) $line['product_id']) === null) {
                $errors['lines'] = 'Une ligne contient un produit inconnu ou inactif.';
                break;
            }
            if (!ctype_digit($line['quantity']) || (int) $line['quantity'] < 1 || (int) $line['quantity'] > 10000) {
                $errors['lines'] = 'Chaque quantité doit être un nombre entier entre 1 et 10 000.';
                break;
            }
        }

        if (!$errors) {
            foreach ($data['lines'] as &$line) {
                $line['product_id'] = (int) $line['product_id'];
                $line['quantity'] = (int) $line['quantity'];
            }
            unset($line);
        }

        return $errors;
    }

        // POST /commandes/@id/lignes : ajoute une ligne
    public function addLine(string $id): void
    {
        Auth::requireLogin();
        Csrf::check();
        $order = $this->findDraftOrFail((int) $id);

        $productId = trim((string) ($_POST['product_id'] ?? ''));
        $quantity = $this->quantityFromPost();

        if (!ctype_digit($productId) || $this->orders()->findProduct((int) $productId) === null) {
            Flash::set('error', 'Choisissez un produit dans la liste.');
        } elseif ($quantity === null) {
            Flash::set('error', 'La quantité doit être un nombre entier entre 1 et 10 000.');
        } else {
            $this->orders()->addProductLine((int) $order['id'], (int) $productId, $quantity);
            Flash::set('success', 'Ligne ajoutée, total recalculé.');
        }

        Flight::redirect('/commandes/' . $order['id']);
    }

    // POST /commandes/@id/lignes/@line/modifier : change la quantité
    public function updateLine(string $id, string $line): void
    {
        Auth::requireLogin();
        Csrf::check();
        $order = $this->findDraftOrFail((int) $id);
        $this->requireLine((int) $order['id'], (int) $line);

        $quantity = $this->quantityFromPost();
        if ($quantity === null) {
            Flash::set('error', 'La quantité doit être un nombre entier entre 1 et 10 000.');
        } else {
            $this->orders()->updateLineQuantity((int) $order['id'], (int) $line, $quantity);
            Flash::set('success', 'Quantité modifiée, total recalculé.');
        }

        Flight::redirect('/commandes/' . $order['id']);
    }

    // POST /commandes/@id/lignes/@line/supprimer : retire une ligne
    public function deleteLine(string $id, string $line): void
    {
        Auth::requireLogin();
        Csrf::check();
        $order = $this->findDraftOrFail((int) $id);
        $this->requireLine((int) $order['id'], (int) $line);

        if (count($this->orders()->lines((int) $order['id'])) <= 1) {
            Flash::set('error', 'Une commande doit garder au moins une ligne.');
        } else {
            $this->orders()->deleteLine((int) $order['id'], (int) $line);
            Flash::set('success', 'Ligne retirée, total recalculé.');
        }

        Flight::redirect('/commandes/' . $order['id']);
    }

    // Seules les commandes en brouillon peuvent changer de lignes
    private function findDraftOrFail(int $id): array
    {
        $order = $this->findOr404($id);

        if ($order['status'] !== 'draft') {
            Flash::set('error', 'Seule une commande en brouillon peut être modifiée.');
            Flight::redirect('/commandes/' . $order['id']);
            exit;
        }

        return $order;
    }

    // 404 si la ligne n'appartient pas à la commande
    private function requireLine(int $orderId, int $lineId): void
    {
        if (!$this->orders()->lineBelongsTo($orderId, $lineId)) {
            View::render('errors/404', ['title' => 'Introuvable', 'message' => 'Cette ligne n’existe pas.'], 404);
            exit;
        }
    }

    // Quantité envoyée par le formulaire, ou null si invalide
    private function quantityFromPost(): ?int
    {
        $quantity = trim((string) ($_POST['quantity'] ?? ''));
        if (!ctype_digit($quantity) || (int) $quantity < 1 || (int) $quantity > 10000) {
            return null;
        }
        return (int) $quantity;
    }

        // POST /commandes/@id/statut : passe la commande au statut suivant
    public function changeStatus(string $id): void
    {
        $user = Auth::requireLogin();
        Csrf::check();
        $order = $this->findOr404((int) $id);

        $to = (string) ($_POST['status'] ?? '');
        $allowed = Order::TRANSITIONS[$order['status']] ?? [];

        if (!in_array($to, $allowed, true)) {
            Flash::set('error', 'Ce changement de statut n’est pas autorisé.');
        } elseif (!Order::canChangeStatus($order, $to, $user)) {
            // Transition existante mais rôle insuffisant (ex. un utilisateur qui marque « livrée »)
            View::render('errors/403', [
                'title' => 'Accès refusé',
                'message' => 'Votre rôle ne permet pas ce changement de statut.',
            ], 403);
            return;
        } elseif (!$this->orders()->changeStatus((int) $order['id'], $order['status'], $to, (int) $user['id'])) {
            Flash::set('error', 'La commande a été modifiée entre-temps, réessayez.');
        } else {
            $this->afterStatusChange($order, $to);
            Flash::set('success', 'Commande passée au statut « ' . Order::STATUSES[$to] . ' ».');
        }

        Flight::redirect('/commandes/' . $order['id']);
    }

    // Journal + e-mail à l'auteur de la commande (si ce n'est pas lui qui agit et s'il l'a activé)
    private function afterStatusChange(array $order, string $to): void
    {
        Audit::log('order.status', 'order', (int) $order['id'], [
            'numéro' => $order['order_number'],
            'de' => $order['status'],
            'vers' => $to,
        ]);
        $this->notifyOwner($order, $to);
    }

    // E-mail (simulé) à l'auteur de la commande, s'il a activé les notifications et n'est pas l'auteur du changement
    private function notifyOwner(array $order, string $to): void
    {
        $owner = $this->orders()->ownerWithPreferences((int) $order['id']);
        $actorId = (int) (Auth::user()['id'] ?? 0);

        if ($owner !== null && (int) $owner['notifications'] === 1 && (int) $owner['id'] !== $actorId) {
            AccountMail::orderStatus($owner, $order, Order::STATUSES[$to]);
        }
    }

        // POST /commandes/@id/annuler : annulation, réservée au gestionnaire
    public function cancel(string $id): void
    {
        $user = Auth::requireRole(...self::MANAGER_ROLES);
        Csrf::check();
        $order = $this->findOr404((int) $id);

        if (!in_array($order['status'], Order::CANCELLABLE, true)) {
            Flash::set('error', 'Une commande livrée ou déjà annulée ne peut pas être annulée.');
        } elseif (!$this->orders()->changeStatus((int) $order['id'], $order['status'], 'cancelled', (int) $user['id'])) {
            Flash::set('error', 'La commande a été modifiée entre-temps, réessayez.');
        } else {
            Audit::log('order.cancel', 'order', (int) $order['id'], ['numéro' => $order['order_number'], 'ancien statut' => $order['status']]);
            $this->notifyOwner($order, 'cancelled');
            Flash::set('success', 'Commande ' . $order['order_number'] . ' annulée.');
        }

        Flight::redirect('/commandes/' . $order['id']);
    }

        // Date AAAA-MM-JJ lue dans l'adresse, ou '' si absente ou invalide
    private function dateFromGet(string $key): string
    {
        $value = trim((string) ($_GET[$key] ?? ''));
        $date = \DateTime::createFromFormat('!Y-m-d', $value);

        return ($date && $date->format('Y-m-d') === $value) ? $value : '';
    }

        // GET /commandes/@id/supprimer : page de confirmation (gestionnaire)
    public function confirmDelete(string $id): void
    {
        Auth::requireRole(...self::MANAGER_ROLES);
        $order = $this->findOr404((int) $id);

        View::render('commandes/delete', [
            'title' => 'Supprimer ' . $order['order_number'],
            'order' => $order,
        ]);
    }

    // POST /commandes/@id/supprimer : suppression logique (gestionnaire)
    public function destroy(string $id): void
    {
        Auth::requireRole(...self::MANAGER_ROLES);
        Csrf::check();
        $order = $this->findOr404((int) $id);

        $this->orders()->softDelete((int) $order['id']);
        Audit::log('order.delete', 'order', (int) $order['id'], ['numéro' => $order['order_number']]);
        Flash::set('success', 'Commande ' . $order['order_number'] . ' supprimée.');
        Flight::redirect('/commandes');
    }
}
