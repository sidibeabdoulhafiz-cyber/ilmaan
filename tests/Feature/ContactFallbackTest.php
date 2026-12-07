<?php

use App\Models\AppSetting;
use App\Models\Entity;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Cache;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('shows the group contact details on an entity that has none, so « Contact » never leads nowhere', function () {
    $creative = Entity::where('slug', 'creative')->firstOrFail();
    $portal = Entity::where('is_portal', true)->firstOrFail();
    AppSetting::where('entity_id', $creative->id)->where('key', 'contacts')->delete();
    AppSetting::query()->updateOrCreate(['entity_id' => $portal->id, 'key' => 'contacts'], ['group' => 'contacts', 'value' => ['email' => 'contact@groupe.test']]);
    Cache::flush();

    $this->get('/creative')->assertOk()->assertSee('id="contact"', false)->assertSee('contact@groupe.test');
});
