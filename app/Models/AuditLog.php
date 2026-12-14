<?php

namespace App\Models;

use PDO;

class AuditLog
{
    public function __construct(private PDO $db) {}

    // Liste paginée, filtrée par action, utilisateur et période (dates au format AAAA-MM-JJ)
    public function paginate(array $filters, int $page, int $perPage): array
    {
        $where = [];
        $params = [];

        if ($filters['action'] !== '') {
            $where[] = 'a.action = :action';
            $params['action'] = $filters['action'];
        }
        if ($filters['user'] !== null) {
            $where[] = 'a.user_id = :user';
            $params['user'] = $filters['user'];
        }
        if ($filters['from'] !== '') {
            $where[] = 'date(a.created_at) >= :from';
            $params['from'] = $filters['from'];
        }
        if ($filters['to'] !== '') {
            $where[] = 'date(a.created_at) <= :to';
            $params['to'] = $filters['to'];
        }

        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare("SELECT COUNT(*) FROM audit_logs a $sqlWhere");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT a.*, u.name AS user_name, u.email AS user_email
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             $sqlWhere
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    // Utilisateurs pour la liste déroulante du filtre
    public function users(): array
    {
        return $this->db->query('SELECT id, name, email FROM users ORDER BY name COLLATE NOCASE')->fetchAll();
    }
}