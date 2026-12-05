<?php

namespace App\Support;

use App\Enums\FieldType;
use App\Models\Brief;
use App\Models\BriefQuestion;
use Illuminate\Support\Collection;

/**
 * Structured synthesis for the designer (CDC 8.2): answers grouped by section, plus what is still missing.
 * Built without AI; an AI rewrite can be added once a provider is chosen (CDC 20).
 */
final class BriefSummary
{
    /** @return array<string, array<int, array{label: string, value: string}>> */
    public static function sections(Brief $brief): array
    {
        $answers = $brief->answerMap();
        $sections = [];
        foreach (self::visibleQuestions($brief, $answers) as $question) {
            $sections[$question->section][] = [
                'label' => $question->label,
                'value' => DynamicFields::display($question, $answers[$question->name] ?? null),
            ];
        }

        return $sections;
    }

    /**
     * Optional questions left empty, shown before sending ("détecter les oublis").
     *
     * @param  array<string, mixed>  $answers
     * @return array<int, string>
     */
    public static function missing(Brief $brief, array $answers): array
    {
        return self::visibleQuestions($brief, $answers)
            ->filter(fn (BriefQuestion $q): bool => in_array($answers[$q->name] ?? null, [null, '', []], true))
            ->map(fn (BriefQuestion $q): string => $q->label)
            ->values()->all();
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return Collection<int, BriefQuestion>
     */
    public static function visibleQuestions(Brief $brief, array $answers): Collection
    {
        $brief->loadMissing('template.questions');

        // A pack chosen on the site already settles the pack and the budget: they are not asked again.
        $settled = $brief->pack_id !== null ? [FieldType::Pack, FieldType::Budget] : [];

        return $brief->template->questions
            ->reject(fn (BriefQuestion $q): bool => in_array($q->fieldType(), $settled, true))
            ->filter(fn (BriefQuestion $q): bool => DynamicFields::isVisible($q, $answers))
            ->values()
            ->toBase();
    }
}
