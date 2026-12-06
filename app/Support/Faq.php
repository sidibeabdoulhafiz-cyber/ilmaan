<?php

namespace App\Support;

/** CDC 5, 7: an entity's frequently asked questions, edited in Contenus du site → Sections. */
final class Faq
{
    /** @return array<int, array{question: string, answer: string}> */
    public static function items(EntitySettings $settings): array
    {
        $items = [];
        foreach ($settings->list('faq.items') as $row) {
            $question = is_array($row) ? trim((string) ($row['question'] ?? '')) : '';
            $answer = is_array($row) ? trim((string) ($row['answer'] ?? '')) : '';
            if ($question !== '' && $answer !== '') {
                $items[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $items;
    }

    /**
     * FAQPage structured data, only with real questions and answers.
     *
     * @param  array<int, array{question: string, answer: string}>  $items
     * @return array<string, mixed>
     */
    public static function structuredData(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $items),
        ];
    }
}
