<?php

namespace App\Support;

use Flight;

/**
 * Journal des actions sensibles.
 * Exemple : Audit::log('client.delete', 'customer', $id, ['name' => $customer['name']]);
 * Ne jamais passer de mot de passe ni de jeton dans $details.
 */
class Audit
{
    // Libellés affichés dans /admin/journal (action => texte)
    public const ACTIONS = [
        'login.failed'          => 'Connexion échouée',
        'login.success'         => 'Connexion réussie',
        'password.reset_request' => 'Demande de réinitialisation',
        'password.reset_done'   => 'Mot de passe réinitialisé',
        'client.delete'         => 'Client supprimé',
        'product.delete'        => 'Produit supprimé',
        'order.delete'          => 'Commande supprimée',
        'order.cancel'          => 'Commande annulée',
        'purge'                 => 'Suppression définitive',
        'restore'               => 'Restauration (corbeille)',
        'role.change'           => 'Changement de rôle',
        'order.status'          => 'Statut de commande modifié',
        'email.verify_sent'     => 'Lien de vérification envoyé',
        'email.verified'        => 'Adresse e-mail vérifiée',
        'email.change_request'  => 'Demande de changement d’e-mail',
        'email.changed'         => 'Adresse e-mail modifiée',
    ];

    // Clés retirées des détails, par sécurité, même si on les passe par erreur
    private const FORBIDDEN = ['password', 'password_confirm', 'token', 'csrf_token'];

    public static function log(string $action, ?string $targetType = null, ?int $targetId = null, array $details = [], ?int $userId = null): void
    {
        foreach (self::FORBIDDEN as $key) {
            unset($details[$key]);
        }

        $stmt = Flight::db()->prepare(
            'INSERT INTO audit_logs (user_id, action, target_type, target_id, details, ip)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId ?? ($_SESSION['user']['id'] ?? null),
            $action,
            $targetType,
            $targetId,
            $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}