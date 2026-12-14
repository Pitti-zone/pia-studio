<?php

namespace App\Support;

use App\Models\EmailVerification;
use Flight;

/**
 * E-mails liés au compte (envoi simulé dans storage/mails.log, voir Mailer).
 */
class AccountMail
{
    // Envoie un lien de vérification à $email (adresse du compte, ou nouvelle adresse)
    public static function verification(int $userId, string $name, string $email, bool $isChange = false): void
    {
        $token = (new EmailVerification(Flight::db()))->create($userId, $email);
        $link = Mailer::baseUrl() . '/email/verifier/' . $token;

        $intro = $isChange
            ? "Vous avez demandé à utiliser cette adresse pour votre compte Pia Studio.\nVotre ancienne adresse reste active tant que vous n'avez pas cliqué sur ce lien :"
            : "Bienvenue sur Pia Studio ! Pour activer votre compte, confirmez votre adresse e-mail :";

        Mailer::send(
            $email,
            $isChange ? 'Confirmez votre nouvelle adresse e-mail' : 'Vérifiez votre adresse e-mail',
            "Bonjour {$name},\n\n{$intro}\n{$link}\n\n"
            . 'Ce lien est valable ' . EmailVerification::LIFETIME_HOURS . " heures et ne fonctionne qu'une seule fois."
        );

        Audit::log($isChange ? 'email.change_request' : 'email.verify_sent', 'user', $userId, ['email' => $email], $userId);
    }

    // Prévient l'auteur d'une commande que son statut a changé (s'il a activé les notifications)
    public static function orderStatus(array $owner, array $order, string $newStatusLabel): void
    {
        Mailer::send(
            $owner['email'],
            'Commande ' . $order['order_number'] . ' : ' . $newStatusLabel,
            "Bonjour {$owner['name']},\n\nLa commande {$order['order_number']} ({$order['customer_name']}) "
            . "est maintenant : {$newStatusLabel}.\n\n"
            . 'Voir la commande : ' . Mailer::baseUrl() . '/commandes/' . $order['id'] . "\n\n"
            . "Vous recevez ce message car les notifications sont activées dans votre profil."
        );
    }
}
