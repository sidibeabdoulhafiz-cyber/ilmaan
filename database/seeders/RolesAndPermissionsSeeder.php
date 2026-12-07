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

        foreach (['creative' => 'Responsable ILMAAN Creative', 'academy' => 'Responsable ILMAAN Academy', 'sawa' => 'Responsable ILMAAN Sawa', 'soft' => 'Responsable ILMAAN Soft'] as $slug => $label) {
            $manager = $role($slug.'-manager', $label, true);
            $manager->syncPermissions(array_merge(
                $contentOnly,
                Permissions::for(['waitlist'], ['view', 'export']),
                Permissions::for(['packs'], ['view', 'create', 'update', 'publish']),
                Permissions::for(['quotes', 'invoices'], ['view']),
                Permissions::for(['forms'], ['view', 'create', 'update', 'export']),
                Permissions::for(['briefs'], ['view', 'update', 'export']),
                Permissions::for(['projects'], ['view']),
                Permissions::for(['portfolio'], ['view', 'create', 'update', 'delete', 'publish', 'export']),
                Permissions::for(['legal'], ['view', 'create', 'update']), // entity additions only (policy)
                Permissions::for(['posts'], ['view', 'create', 'update', 'delete', 'publish']),
            ));
            $manager->entities()->sync(Entity::query()->where('slug', $slug)->pluck('id'));
        }

        // CDC 9.3: the Academy manager runs courses and sessions; a trainer only reaches the sessions assigned to them.
        Role::query()->where('name', 'academy-manager')->firstOrFail()->givePermissionTo(Permissions::for(['courses', 'products'], Permissions::ACTIONS));
        // CDC 9.4: the Sawa manager runs spaces and bookings and writes the event quote.
        Role::query()->where('name', 'sawa-manager')->firstOrFail()->givePermissionTo(array_merge(
            Permissions::for(['bookings'], Permissions::ACTIONS),
            Permissions::for(['quotes'], ['view', 'create', 'update']),
        ));
        $role('trainer', 'Formateur', true)->entities()->sync(Entity::query()->where('slug', 'academy')->pluck('id'));

        // CDC 3.1: the chief designer receives requests, assigns work and records client decisions.
        $chief = $role('chief-designer', 'Chef designer', true);
        $chief->syncPermissions(array_merge(
            Permissions::for(['projects'], ['view', 'create', 'update', 'export']),
            Permissions::for(['briefs'], ['view', 'update']),
        ));
        $chief->entities()->sync(Entity::query()->where('slug', 'creative')->pluck('id'));
        // A designer has no projects.view permission: they only reach the projects assigned to them.
        $role('designer', 'Designer', true)->entities()->sync(Entity::query()->where('slug', 'creative')->pluck('id'));

        $role('finance-manager', 'Gestionnaire finances', true, true)
            ->syncPermissions(Permissions::for(['quotes', 'invoices', 'payments'], Permissions::ACTIONS));
        $role('communication-manager', 'Responsable communication', true, true)
            ->syncPermissions(array_merge(
                Permissions::for(['settings'], ['view', 'update', 'publish']),
                Permissions::for(['legal'], ['view', 'create', 'update', 'publish']),
                Permissions::for(['seo'], ['view', 'create', 'update', 'delete']),
                Permissions::for(['posts'], ['view', 'create', 'update', 'delete', 'publish']),
                Permissions::for(['campaigns'], Permissions::ACTIONS), // CDC 13.1: the communication manager sends messages
            ));
        $editor = $role('editor', 'Éditeur', true);
        $editor->syncPermissions(array_merge(Permissions::for(['settings'], ['view', 'update']), Permissions::for(['portfolio'], ['view', 'update']), Permissions::for(['posts'], ['view', 'create', 'update'])));
        $editor->entities()->sync(Entity::query()->where('slug', 'creative')->pluck('id'));
    }
}
