<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class FAQPageJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => [],
        ]);
    }

    public function addQuestion(string $name, string $acceptedAnswerText): static
    {
        return $this->addQuestionArray([
            '@type' => 'Question',
            'name' => $name,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $acceptedAnswerText,
            ],
        ]);
    }

    /** @param array<string, mixed>|JsonLdBuilderInterface $question */
    public function addQuestionArray(array|JsonLdBuilderInterface $question): static
    {
        $normalizedQuestions = array_map($this->normalizeQuestion(...), $this->existingValues('mainEntity'));
        $normalizedQuestions[] = $this->normalizeQuestion($question);

        return $this->set('mainEntity', $normalizedQuestions);
    }

    /** @param array<int, array<string, mixed>|JsonLdBuilderInterface> $questions */
    public function setMainEntity(array $questions): static
    {
        $normalizedQuestions = [];
        foreach (array_values($questions) as $question) {
            $normalizedQuestions[] = $this->normalizeQuestion($question);
        }

        return $this->set('mainEntity', $normalizedQuestions);
    }

    public function clearQuestions(): static
    {
        return $this->set('mainEntity', []);
    }

    private function normalizeQuestion(mixed $question): mixed
    {
        if (!is_array($question)) {
            return $question;
        }

        if ($this->isContainer($question)) {
            /** @var array<string, mixed> $question */
            return $this->mapContainer($question, fn(array $item): array => (array) $this->normalizeQuestion($item));
        }

        if (isset($question['acceptedAnswer']) && is_array($question['acceptedAnswer'])) {
            /** @var array<string, mixed>|list<mixed> $answer */
            $answer = $question['acceptedAnswer'];
            $question['acceptedAnswer'] = $this->normalizeTypedValues($answer, 'Answer', 'text');
        }

        /** @var array<string, mixed> $question */
        return $this->defaultTypedValue($question, 'Question');
    }
}
