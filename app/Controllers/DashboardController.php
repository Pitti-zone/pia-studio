<?php

namespace App\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Support\Auth;
use App\Support\View;
use Flight;

class DashboardController
{
    // Périodes proposées : clé dans l'adresse => [libellé, nombre de jours]
    public const PERIODS = [
        '7' => ['7 jours', 7],
        '30' => ['30 jours', 30],
        '90' => ['3 mois', 90],
        '365' => ['12 mois', 365],
    ];

    // GET /dashboard?periode=30 (ou ?from=AAAA-MM-JJ&to=AAAA-MM-JJ)
    public function index(): void
    {
        $user = Auth::requireRole('manager', 'administrator');
        $orders = new Order(Flight::db());

        // Période : dates personnalisées si elles sont valides, sinon une période prédéfinie
        // Un bouton de période (?periode=7) l'emporte sur les dates saisies
        $chosen = array_key_exists($_GET['periode'] ?? '', self::PERIODS) ? $_GET['periode'] : null;
        $from = $chosen === null ? $this->dateFromGet('from') : '';
        $to = $chosen === null ? $this->dateFromGet('to') : '';
        $period = $chosen ?? '30';

        if ($from === '' || $to === '' || $from > $to) {
            $days = self::PERIODS[$period][1];
            $to = date('Y-m-d');
            $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        } else {
            $period = ''; // période personnalisée
        }
        $today = date('Y-m-d');

        // Mêmes filtres que la liste /commandes : les totaux sont identiques
        $stats = $orders->stats(['from' => $from, 'to' => $to]);
        $todayStats = $orders->stats(['from' => $today, 'to' => $today]);

        // Graphique : par jour jusqu'à 62 jours, par mois au-delà
        $byMonth = (strtotime($to) - strtotime($from)) / 86400 > 62;
        $chart = $this->fillGaps($orders->revenueByPeriod($from, $to, $byMonth), $from, $to, $byMonth);

        View::render('dashboard', [
            'title' => 'Tableau de bord',
            'user' => $user,
            'periods' => self::PERIODS,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'today' => $today,
            'stats' => $stats,
            'todayStats' => $todayStats,
            'chart' => $chart,
            'byMonth' => $byMonth,
            // Alertes calculées en SQL (indépendantes de la période choisie)
            'lowStock' => (new Product(Flight::db()))->lowStockCount(),
            'lowStockThreshold' => Product::LOW_STOCK,
            'lateOrders' => $orders->lateCount(),
        ]);
    }

    // Ajoute les jours (ou mois) sans vente avec 0, pour un graphique régulier
    private function fillGaps(array $values, string $from, string $to, bool $byMonth): array
    {
        $result = [];
        $current = new \DateTime($byMonth ? substr($from, 0, 7) . '-01' : $from);
        $end = new \DateTime($to);

        while ($current <= $end) {
            $key = $current->format($byMonth ? 'Y-m' : 'Y-m-d');
            $result[$key] = $values[$key] ?? 0;
            $current->modify($byMonth ? '+1 month' : '+1 day');
        }

        return $result;
    }

    // Date AAAA-MM-JJ lue dans l'adresse, ou '' si absente ou invalide
    private function dateFromGet(string $key): string
    {
        $value = trim((string) ($_GET[$key] ?? ''));
        $date = \DateTime::createFromFormat('!Y-m-d', $value);

        return ($date && $date->format('Y-m-d') === $value) ? $value : '';
    }
}
