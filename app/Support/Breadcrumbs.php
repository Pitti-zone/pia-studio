<?php

namespace App\Support;

/**
 * Fil d'Ariane construit à partir de l'adresse de la page.
 * Exemple : /commandes/12/supprimer => Studio › Commandes › Commande n° 12 › Supprimer
 */
class Breadcrumbs
{
    // Premier segment de l'adresse => [libellé, libellé d'une fiche]
    private const SECTIONS = [
        'dashboard' => ['Tableau de bord', null],
        'clients' => ['Clients', 'Client n° '],
        'produits' => ['Produits & services', 'Produit n° '],
        'commandes' => ['Commandes', 'Commande n° '],
        'corbeille' => ['Corbeille', null],
        'profil' => ['Mon profil', null],
    ];

    private const ACTIONS = [
        'nouveau' => 'Nouveau',
        'modifier' => 'Modifier',
        'supprimer' => 'Supprimer',
        'mot-de-passe' => 'Mot de passe',
    ];

    /**
     * Renvoie la liste des étapes : [['label' => ..., 'url' => ... ou null], ...]
     * La dernière étape (page actuelle) a toujours url = null.
     */
    public static function fromPath(string $path, string $title): array
    {
        $segments = array_values(array_filter(explode('/', $path), 'strlen'));
        $section = self::SECTIONS[$segments[0] ?? ''] ?? null;

        if ($section === null) {
            return [['label' => $title, 'url' => null]];
        }

        $crumbs = [['label' => $section[0], 'url' => '/' . $segments[0]]];
        $url = '/' . $segments[0];

        foreach (array_slice($segments, 1) as $segment) {
            $url .= '/' . $segment;
            if (ctype_digit($segment) && $section[1] !== null) {
                $crumbs[] = ['label' => $section[1] . $segment, 'url' => $url];
            } elseif (isset(self::ACTIONS[$segment])) {
                $crumbs[] = ['label' => self::ACTIONS[$segment], 'url' => $url];
            }
        }

        // Sur une fiche, le titre de la page (nom du client…) est plus parlant que « n° 12 »
        $last = count($crumbs) - 1;
        if ($last > 0 && ctype_digit((string) end($segments))) {
            $crumbs[$last]['label'] = $title;
        }
        $crumbs[$last]['url'] = null;

        return $crumbs;
    }
}
