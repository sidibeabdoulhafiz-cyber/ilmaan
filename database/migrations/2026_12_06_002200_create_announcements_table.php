<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CDC 6: announcements and special banners (top bar, popup, offer banner, sticky bottom bar on mobile).
 * The former top bar of each entity (header.badge setting) becomes a top bar announcement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->nullable()->constrained()->cascadeOnDelete(); // null: every site
            $table->string('kind', 20);
            $table->string('template', 20)->nullable();
            $table->string('title', 120)->nullable();
            $table->string('text', 300)->nullable();
            $table->string('image_path')->nullable();
            $table->string('button_label', 40)->nullable();
            $table->string('button_url', 2048)->nullable();
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('countdown')->default(false);
            $table->string('tone', 20)->default('primary');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->integer('priority')->default(0);
            $table->string('frequency', 20)->default('always');
            $table->string('audience', 20)->default('all');
            $table->string('device', 20)->default('all');
            $table->json('pages')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['is_published', 'kind']);
        });

        foreach (DB::table('app_settings')->where('key', 'header')->whereNotNull('entity_id')->get() as $row) {
            $header = (array) json_decode((string) $row->value, true);
            $badge = $header['badge'] ?? null;
            if (is_array($badge) && filled($badge['text'] ?? null)) {
                DB::table('announcements')->insert([
                    'entity_id' => $row->entity_id, 'kind' => 'top_bar', 'title' => mb_substr((string) $badge['text'], 0, 120),
                    'button_url' => $badge['url'] ?? null, 'tone' => 'dark',
                    'starts_at' => $badge['starts_at'] ?? null, 'ends_at' => $badge['ends_at'] ?? null,
                    'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            if (array_key_exists('badge', $header)) {
                unset($header['badge']);
                DB::table('app_settings')->where('id', $row->id)->update(['value' => json_encode($header), 'updated_at' => now()]);
            }
        }
        Cache::forever('entity-settings:version', (int) Cache::get('entity-settings:version', 1) + 1);
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
