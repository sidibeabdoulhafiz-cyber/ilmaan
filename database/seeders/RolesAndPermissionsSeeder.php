<?php

namespace Database\Seeders;

use App\Models\Entity;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** Proposed roles of CDC 3.1, all editable from the admin. */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $role = fn (string $name, string $label, bool $team, bool $all = false) => Role::query()->updateOrCreate(
            ['name' => $name, 'guard_name' => 'web'],
            ['label' => $label, 'is_team' => $team, 'all_entities' => $all],
        );

        $role(Role::ADMIN, 'Administrateur', true, true)->syncPermissions(Permissions::all());
        $role(Role::CLIENT, 'Client', false);
        $role('partner', 'Partenaire', false);

        $contentOnly = Permissions::for(['entities', 'settings'], ['view', 'update', 'publish']);

        foreach (['creative' => 'Responsable ILMAAN Creative', 'academy' => 'Responsable ILMAAN Academy', 'sawa' => 'Responsable ILMAAN Sawa'] as $slug => $label) {
            $manager = $role($slug.'-manager', $label, true);
            $manager->syncPermissions(array_merge(
                $contentOnly,
                Permissions::for(['waitlist'], ['view', 'export']),
                Permissions::for(['packs'], ['view', 'create', 'update', 'publish']),
                Permissions::for(['quotes', 'invoices'], ['view']),
                Permissions::for(['forms'], ['view', 'create', 'update', 'export']),
                Permissions::for(['briefs'], ['view', 'update', 'export']),
            ));
            $manager->entities()->sync(Entity::query()->where('slug', $slug)->pluck('id'));
        }

        $role('finance-manager', 'Gestionnaire finances', true, true)
            ->syncPermissions(Permissions::for(['quotes', 'invoices', 'payments'], Permissions::ACTIONS));
        $role('communication-manager', 'Responsable communication', true, true)
            ->syncPermissions(Permissions::for(['settings'], ['view', 'update', 'publish']));
        $editor = $role('editor', 'Éditeur', true);
        $editor->syncPermissions(Permissions::for(['settings'], ['view', 'update']));
        $editor->entities()->sync(Entity::query()->where('slug', 'creative')->pluck('id'));
    }
}
