<?php

use App\Models\BriefTemplate;
use Database\Seeders\BriefTemplateSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The tournament brief asked brand questions (company, competitors, tone). Its questions are rebuilt
 * for tournaments while no brief has been sent with it; answers kept in drafts stay attached.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (BriefTemplate::query()->where('slug', 'tournoi')->get() as $template) {
            if (DB::table('briefs')->where('brief_template_id', $template->id)->where('status', '!=', 'draft')->exists()) {
                continue; // Already sent briefs keep the questions they were answered with.
            }
            DB::transaction(function () use ($template): void {
                $wanted = BriefTemplateSeeder::templates()['tournoi'][3];
                $names = array_column($wanted, 2);
                $obsolete = $template->questions()->whereNotIn('name', $names)->pluck('id');
                DB::table('brief_answers')->whereIn('brief_question_id', $obsolete)->delete();
                DB::table('brief_questions')->whereIn('id', $obsolete)->delete();
                foreach ($wanted as $order => $q) {
                    $template->questions()->updateOrCreate(['name' => $q[2]], BriefTemplateSeeder::attributes($q, $order));
                }
            });
        }
    }

    public function down(): void
    {
        // Content: nothing to undo.
    }
};
