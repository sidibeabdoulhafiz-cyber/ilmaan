<?php

use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * CDC 13 and 13.1: consent per channel with its log, reusable message templates, campaigns sent now,
 * later or repeatedly to a segment, and one line per recipient and run (send log, opens, clicks).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_consent')->default(false)->after('birth_date'); // marketing messages; transactional ones are always sent
            $table->json('topics')->nullable()->after('email_consent'); // entity slugs and "offers", chosen by the client
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20); // email, push, sms
            $table->boolean('granted');
            $table->string('source', 40); // sign-up, preferences, unsubscribe link…
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent(); // append-only log
            $table->index(['user_id', 'channel']);
        });

        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('subject', 190);
            $table->text('body'); // Markdown with {{prenom}} and {{nom}}
            $table->string('button_label', 60)->nullable();
            $table->string('button_url', 2048)->nullable();
            $table->timestamps();
        });

        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('subject', 190);
            $table->text('body');
            $table->string('button_label', 60)->nullable();
            $table->string('button_url', 2048)->nullable();
            $table->string('audience', 20)->default('all'); // all, clients, prospects, partners, manual
            $table->json('entity_ids')->nullable(); // interest: bought from or chose one of these entities
            $table->json('user_ids')->nullable(); // manual selection
            $table->string('status', 20)->default('draft'); // draft, scheduled, sending, sent, cancelled
            $table->timestamp('scheduled_at')->nullable();
            $table->unsignedSmallInteger('repeat_every_days')->nullable();
            $table->unsignedSmallInteger('max_runs')->nullable(); // null: until cancelled
            $table->boolean('stop_when_acted')->default(true); // a contact who clicked or paid gets no further run
            $table->unsignedSmallInteger('run')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('email_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('run')->default(1);
            $table->string('token', 40)->unique(); // open pixel, clicks and unsubscribe
            $table->string('status', 20)->default('queued'); // queued, sent, failed, skipped
            $table->string('skip_reason', 60)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
            $table->unique(['email_campaign_id', 'user_id', 'run']);
            $table->index(['status', 'id']);
            $table->index(['user_id', 'sent_at']);
        });

        // CDC 13: starting drafts for the campaign library, to adapt in the admin (TODO(owner): final texts, Q50).
        $now = now();
        DB::table('message_templates')->insert(array_map(fn (array $t): array => $t + ['created_at' => $now, 'updated_at' => $now], [
            ['name' => 'Newsletter', 'subject' => 'Les nouvelles d’ILMAAN', 'body' => 'Bonjour {{prenom}},

Voici ce qui est nouveau chez ILMAAN ce mois-ci :

- …
- …

À bientôt,
L’équipe ILMAAN', 'button_label' => null, 'button_url' => null],
            ['name' => 'Offre', 'subject' => '{{prenom}}, une offre pour vous', 'body' => 'Bonjour {{prenom}},

Jusqu’au …, profitez de … avec le code **…**.

L’équipe ILMAAN', 'button_label' => 'En profiter', 'button_url' => null],
            ['name' => 'Demande d’avis', 'subject' => 'Votre avis compte, {{prenom}}', 'body' => 'Bonjour {{prenom}},

Merci pour votre confiance. Avez-vous une minute pour nous dire ce que vous avez pensé de notre travail ? Il suffit de répondre à cet email.

L’équipe ILMAAN', 'button_label' => null, 'button_url' => null],
            ['name' => 'Relance', 'subject' => 'On ne vous a pas vu depuis un moment, {{prenom}}', 'body' => 'Bonjour {{prenom}},

Vous aviez un projet en tête ? Nous sommes là pour en parler.

L’équipe ILMAAN', 'button_label' => 'Nous écrire', 'button_url' => null],
        ]));

        if (! DB::table('app_settings')->whereNull('entity_id')->where('key', 'emailing')->exists()) {
            DB::table('app_settings')->insert([
                'entity_id' => null, 'group' => 'global', 'key' => 'emailing',
                // CDC 4: 300 a day on the free plan. Reserve, weekly cap and quiet hours: proposals (Q50).
                'value' => json_encode(['daily_limit' => 300, 'transactional_reserve' => 50, 'weekly_cap' => 2, 'quiet_start' => 21, 'quiet_end' => 8]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Permissions::for(['campaigns'], Permissions::ACTIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        Role::query()->where('name', Role::ADMIN)->first()?->givePermissionTo(Permissions::for(['campaigns'], Permissions::ACTIONS));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('email_recipients');
        Schema::dropIfExists('email_campaigns');
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('consents');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email_consent', 'topics']);
        });
        DB::table('app_settings')->whereNull('entity_id')->where('key', 'emailing')->delete();
        Permission::query()->where('name', 'like', 'campaigns.%')->delete();
    }
};
