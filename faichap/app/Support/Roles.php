<?php

namespace App\Support;

/**
 * Les 7 profils d'accès (cahier des charges, section 7.9).
 */
final class Roles
{
    public const SUPER_ADMIN = 'super_admin';

    public const ADMIN = 'admin';

    public const OPERATIONS = 'responsable_operations';

    public const COMMERCIAL = 'responsable_commercial';

    public const COMPTABLE = 'comptable';

    public const PARTENAIRE = 'partenaire';

    public const LIVREUR = 'livreur';

    /** Profils de l'équipe FaiChap, qui accèdent au panel admin. */
    public const STAFF = [self::SUPER_ADMIN, self::ADMIN, self::OPERATIONS, self::COMMERCIAL, self::COMPTABLE];

    public const LABELS = [
        self::SUPER_ADMIN => 'Super administrateur',
        self::ADMIN => 'Administrateur',
        self::OPERATIONS => 'Responsable des opérations',
        self::COMMERCIAL => 'Responsable commercial',
        self::COMPTABLE => 'Comptable',
        self::PARTENAIRE => 'Partenaire',
        self::LIVREUR => 'Livreur',
    ];

    /**
     * Modules de l'admin et profils autorisés (matrice des permissions de la maquette).
     * Le super administrateur a tous les droits (Gate::before).
     *
     * @var array<string, list<string>>
     */
    public const MODULES = [
        'tableau_de_bord' => [self::ADMIN, self::OPERATIONS, self::COMMERCIAL, self::COMPTABLE],
        'commandes' => [self::ADMIN, self::OPERATIONS, self::COMMERCIAL],
        'courses_manuelles' => [self::ADMIN, self::OPERATIONS],
        'partenaires_catalogues' => [self::ADMIN, self::COMMERCIAL],
        'livreurs' => [self::ADMIN, self::OPERATIONS],
        'finance' => [self::ADMIN, self::COMPTABLE],
        'promotions' => [self::ADMIN, self::COMMERCIAL],
        'utilisateurs_permissions' => [],
        'parametres_integrations' => [self::ADMIN],
    ];

    public const MODULE_LABELS = [
        'tableau_de_bord' => 'Tableau de bord',
        'commandes' => 'Commandes',
        'courses_manuelles' => 'Courses manuelles',
        'partenaires_catalogues' => 'Partenaires & catalogues',
        'livreurs' => 'Livreurs',
        'finance' => 'Finance & règlements',
        'promotions' => 'Promotions',
        'utilisateurs_permissions' => 'Utilisateurs & permissions',
        'parametres_integrations' => 'Paramètres & intégrations',
    ];

    /** Nom de la permission Spatie associée à un module. */
    public static function permission(string $module): string
    {
        return 'module.'.$module;
    }
}
