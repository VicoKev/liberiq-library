<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

final class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'branches.view' => 'Consulter les succursales et rayons',
            'branches.manage' => 'Créer, modifier et archiver les succursales et rayons',
            'staff.view' => 'Consulter le personnel',
            'staff.manage' => 'Gérer le personnel et ses affectations',
            'kyc.review' => "Examiner et valider les dossiers de vérification d'identité",
            'books.view' => 'Consulter le catalogue (auteurs, éditeurs, collections, catégories, ouvrages)',
            'books.manage' => 'Gérer le catalogue (auteurs, éditeurs, collections, catégories, ouvrages)',
            'copies.manage' => 'Gérer les exemplaires physiques des ouvrages',
            'borrowings.manage' => 'Enregistrer les emprunts, les retours, les prolongations et les réservations',
            'penalties.manage' => 'Encaisser ou remettre les pénalités',
            'memberships.manage' => "Gérer les formules d'abonnement et les souscriptions des membres",
            'audit.view' => "Consulter le journal d'activité",
            'reports.view' => 'Consulter les statistiques et rapports',
            'roles.manage' => 'Gérer les rôles et leurs permissions',
        ];

        foreach ($permissions as $name => $description) {
            Permission::query()->firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $description],
            );
        }

        $roles = [
            'Super Admin' => [],
            'Admin Établissement' => ['branches.view', 'branches.manage', 'staff.view', 'staff.manage', 'kyc.review', 'books.view', 'books.manage', 'copies.manage', 'borrowings.manage', 'penalties.manage', 'memberships.manage', 'audit.view', 'reports.view'],
            'Bibliothécaire' => ['branches.view', 'staff.view', 'kyc.review', 'books.view', 'books.manage', 'copies.manage', 'borrowings.manage', 'penalties.manage', 'memberships.manage', 'reports.view'],
            "Agent d'accueil" => ['branches.view', 'books.view', 'borrowings.manage', 'penalties.manage'],
            'Membre' => ['books.view'],
        ];

        foreach ($roles as $name => $rolePermissions) {
            $role = Role::query()->firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $name],
            );

            $role->syncPermissions($rolePermissions);
        }
    }
}
