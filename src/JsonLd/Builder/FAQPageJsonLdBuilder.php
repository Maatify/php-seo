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
        $normalizedQuestions = array_map($this->normalizeQuestion(...), $this->existingNodes('mainEntity'));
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

    /**
     * @param array<array-key, mixed>|JsonLdBuilderInterface $question
     * @return array<array-key, mixed>|JsonLdBuilderInterface
     */
    private function normalizeQuestion(array|JsonLdBuilderInterface $question): array|JsonLdBuilderInterface
    {
        if ($question instanceof JsonLdBuilderInterface) {
            return $question;
        }

        if (!isset($question['@type'])) {
            $question['@type'] = 'Question';
        }

        if (isset($question['acceptedAnswer']) && is_array($question['acceptedAnswer']) && !isset($question['acceptedAnswer']['@type'])) {
            $question['acceptedAnswer']['@type'] = 'Answer';
        }

        return $question;
    }
}
