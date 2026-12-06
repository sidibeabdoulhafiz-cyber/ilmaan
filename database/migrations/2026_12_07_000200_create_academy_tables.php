<?php

use App\Models\Entity;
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
 * CDC 9.3 and 17: Academy courses, dated sessions, enrolments (attendance kept on the enrolment),
 * satisfaction forms and certificates with a verification code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained();
            $table->string('title', 120);
            $table->string('slug', 80);
            $table->string('tagline', 200)->nullable();
            $table->text('description')->nullable();
            $table->json('outcomes')->nullable();
            $table->string('audience', 200)->nullable();
            $table->string('duration_label', 60)->nullable();
            $table->unsignedInteger('price')->nullable(); // FCFA, all included; null = on request
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['entity_id', 'slug']);
        });

        Schema::create('course_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at'); // stored in UTC, shown in the session's time zone
            $table->dateTime('ends_at');
            $table->string('timezone', 40)->default('Africa/Abidjan');
            $table->string('mode', 20)->default('online');
            $table->string('location', 200)->nullable();
            $table->string('meeting_url', 255)->nullable(); // shown to confirmed participants only
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->unsignedInteger('price')->nullable(); // overrides the course price
            $table->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('scheduled');
            $table->json('materials')->nullable(); // private files handed out in the participant space
            $table->timestamp('evaluation_sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_at']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('organization', 120)->nullable();
            $table->unsignedSmallInteger('seats')->default(1);
            $table->string('status', 20)->default('pending');
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('attended_at')->nullable();
            $table->timestamps();
            $table->unique(['course_session_id', 'user_id']);
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1 to 5
            $table->boolean('would_recommend')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('number', 30)->unique();
            $table->string('verification_code', 20)->unique();
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        // New "courses" permissions: the Academy manager runs them, a trainer only sees the sessions assigned to them.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Permissions::for(['courses'], Permissions::ACTIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        Role::query()->where('name', Role::ADMIN)->first()?->givePermissionTo(Permissions::for(['courses'], Permissions::ACTIONS));
        Role::query()->where('name', 'academy-manager')->first()?->givePermissionTo(Permissions::for(['courses'], Permissions::ACTIONS));
        $trainer = Role::query()->firstOrCreate(['name' => 'trainer', 'guard_name' => 'web'], ['label' => 'Formateur', 'is_team' => true, 'all_entities' => false]);
        $trainer->entities()->syncWithoutDetaching(Entity::query()->where('slug', 'academy')->pluck('id'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // The participant space gets its entry in the client menu (editable; at most 5 links).
        $row = DB::table('app_settings')->whereNull('entity_id')->where('key', 'client')->first();
        if ($row !== null) {
            $client = (array) json_decode((string) $row->value, true);
            $nav = (array) ($client['nav'] ?? []);
            if (count($nav) < 5 && ! collect($nav)->contains(fn ($link) => ($link['url'] ?? null) === '/espace/formations')) {
                $nav[] = ['label' => 'Formations', 'url' => '/espace/formations'];
                DB::table('app_settings')->where('id', $row->id)->update(['value' => json_encode([...$client, 'nav' => $nav], JSON_UNESCAPED_UNICODE)]);
                Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('course_sessions');
        Schema::dropIfExists('courses');
        Permission::query()->where('name', 'like', 'courses.%')->delete();
    }
};
