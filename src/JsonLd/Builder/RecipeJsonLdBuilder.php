<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class RecipeJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Recipe',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    /** @param string|array<int, string>|array<string, mixed>|JsonLdBuilderInterface $image */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $image);
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $author */
    public function setAuthor(string|array|JsonLdBuilderInterface $author): static
    {
        return $this->set('author', $this->normalizeTypedValues($author, 'Person'));
    }
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    public function setPrepTime(string $prepTime): static
    {
        return $this->set('prepTime', $prepTime);
    }
    public function setCookTime(string $cookTime): static
    {
        return $this->set('cookTime', $cookTime);
    }
    public function setTotalTime(string $totalTime): static
    {
        return $this->set('totalTime', $totalTime);
    }
    /** @param string|array<int, string> $recipeYield */
    public function setRecipeYield(string|array $recipeYield): static
    {
        return $this->set('recipeYield', $recipeYield);
    }
    public function setRecipeCategory(string $recipeCategory): static
    {
        return $this->set('recipeCategory', $recipeCategory);
    }
    public function setRecipeCuisine(string $recipeCuisine): static
    {
        return $this->set('recipeCuisine', $recipeCuisine);
    }
    /** @param array<int, string> $ingredients */
    public function setRecipeIngredient(array $ingredients): static
    {
        return $this->set('recipeIngredient', array_values($ingredients));
    }
    public function addRecipeIngredient(string $ingredient): static
    {
        return $this->appendValue('recipeIngredient', $ingredient);
    }
    /** @param array<int, string|array<string, mixed>|JsonLdBuilderInterface> $instructions */
    public function setRecipeInstructions(array $instructions): static
    {
        return $this->set('recipeInstructions', array_map([$this, 'normalizeInstruction'], array_values($instructions)));
    }
    /** @param string|array<string, mixed>|JsonLdBuilderInterface $instruction */
    public function addRecipeInstruction(string|array|JsonLdBuilderInterface $instruction): static
    {
        return $this->appendValue('recipeInstructions', $this->normalizeInstruction($instruction));
    }
    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $nutrition */
    public function setNutrition(array|JsonLdBuilderInterface $nutrition): static
    {
        return $this->set('nutrition', $this->normalizeTypedValues($nutrition, 'NutritionInformation'));
    }
    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    /** Separate the keywords with commas. */
    public function setKeywords(string $keywords): static
    {
        return $this->set('keywords', $keywords);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $video */
    public function setVideo(array|JsonLdBuilderInterface $video): static
    {
        return $this->set('video', $this->normalizeTypedValues($video, 'VideoObject'));
    }

    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $instruction
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    private function normalizeInstruction(string|array|JsonLdBuilderInterface $instruction): array|JsonLdBuilderInterface
    {
        if (is_string($instruction)) {
            return ['@type' => 'HowToStep', 'text' => $instruction];
        }
        return $this->defaultTypedValue($instruction, 'HowToStep');
    }

    private function appendValue(string $key, mixed $value): static
    {
        $values = $this->get($key);
        if (!is_array($values)) {
            $values = [];
        }
        $values[] = $value;
        return $this->set($key, $values);
    }
}
