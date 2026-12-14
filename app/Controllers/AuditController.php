<?php

namespace App\Controllers;

use App\Models\AuditLog;
use App\Support\Audit;
use App\Support\Auth;
use App\Support\View;
use Flight;

class AuditController
{
    private const PER_PAGE = 20;

    // GET /admin/journal
    public function index(): void
    {
        Auth::requireRole('administrator');

        $isDate = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        // Filtres lus dans l'adresse, vérifiés avant d'aller en SQL
        $filters = [
            'action' => array_key_exists($_GET['action'] ?? '', Audit::ACTIONS) ? $_GET['action'] : '',
            'user'   => ctype_digit($_GET['user'] ?? '') ? (int) $_GET['user'] : null,
            'from'   => $isDate($_GET['from'] ?? null) ? $_GET['from'] : '',
            'to'     => $isDate($_GET['to'] ?? null) ? $_GET['to'] : '',
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $logs = new AuditLog(Flight::db());
        $result = $logs->paginate($filters, $page, self::PER_PAGE);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        View::render('admin/journal', [
            'title'   => 'Journal',
            'entries' => $result['items'],
            'total'   => $result['total'],
            'filters' => $filters,
            'users'   => $logs->users(),
            'page'    => min($page, $pages),
            'pages'   => $pages,
        ]);
    }
}