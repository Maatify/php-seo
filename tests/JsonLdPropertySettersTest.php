<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\AggregateRatingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\LocalBusinessJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\VideoObjectJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ImageObjectJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JobPostingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\EventJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\RecipeJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ReviewJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebSiteJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\MovieJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\SoftwareApplicationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProfilePageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductGroupJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\DatasetJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Builder\PersonJsonLdBuilder;

/**
 * Calls each setter on a new builder and compares the property it outputs.
 *
 * @param class-string<JsonLdBuilderInterface> $class
 * @param list<array{0: string, 1: mixed, 2: mixed}> $cases setter, value, expected output
 */
function jsonLdPropertySettersAssertOutput(string $class, array $cases): void
{
    foreach ($cases as [$setter, $value, $expected]) {
        $property = lcfirst(substr($setter, 3));
        $method = new ReflectionMethod($class, $setter);
        $builder = new $class();
        $method->invoke($builder, $value);
        jsonLdPropertySettersAssertSame("{$class}::{$setter}", $expected, $builder->toArray()[$property] ?? null);

        if (str_contains((string) $method->getParameters()[0]->getType(), 'JsonLdBuilderInterface')) {
            $method->invoke($builder, (new PersonJsonLdBuilder())->setName('Jane'));
            jsonLdPropertySettersAssertSame("{$class}::{$setter} with a builder", ['@type' => 'Person', 'name' => 'Jane'], $builder->toArray()[$property] ?? null);
        }
    }
}

function jsonLdPropertySettersAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

jsonLdPropertySettersAssertOutput(OfferJsonLdBuilder::class, [
    ['setShippingDetails', ['name' => 'one'], ['name' => 'one', '@type' => 'OfferShippingDetails']],
    ['setShippingDetails', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setShippingDetails', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'OfferShippingDetails'], ['name' => 'two', '@type' => 'OfferShippingDetails']]],
    ['setHasMerchantReturnPolicy', ['name' => 'one'], ['name' => 'one', '@type' => 'MerchantReturnPolicy']],
    ['setHasMerchantReturnPolicy', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setHasMerchantReturnPolicy', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'MerchantReturnPolicy'], ['name' => 'two', '@type' => 'MerchantReturnPolicy']]],
    ['setPriceSpecification', ['name' => 'one'], ['name' => 'one', '@type' => 'UnitPriceSpecification']],
    ['setPriceSpecification', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setPriceSpecification', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'UnitPriceSpecification'], ['name' => 'two', '@type' => 'UnitPriceSpecification']]],
    ['setValidThrough', 'text', 'text'],
]);

jsonLdPropertySettersAssertOutput(ArticleJsonLdBuilder::class, [
    ['setIsAccessibleForFree', false, false],
    ['setIsAccessibleForFree', true, true],
    ['setHasPart', ['isAccessibleForFree' => false, 'cssSelector' => '.paywall'], ['isAccessibleForFree' => false, 'cssSelector' => '.paywall', '@type' => 'WebPageElement']],
    ['setHasPart', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setHasPart', [['cssSelector' => '.one'], ['cssSelector' => '.two']], [['cssSelector' => '.one', '@type' => 'WebPageElement'], ['cssSelector' => '.two', '@type' => 'WebPageElement']]],
]);

jsonLdPropertySettersAssertOutput(AggregateRatingJsonLdBuilder::class, [
    ['setItemReviewed', ['@type' => 'Product', 'name' => 'Desk'], ['@type' => 'Product', 'name' => 'Desk']],
]);

jsonLdPropertySettersAssertOutput(LocalBusinessJsonLdBuilder::class, [
    ['setOpeningHoursSpecification', ['name' => 'one'], ['name' => 'one', '@type' => 'OpeningHoursSpecification']],
    ['setOpeningHoursSpecification', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setOpeningHoursSpecification', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'OpeningHoursSpecification'], ['name' => 'two', '@type' => 'OpeningHoursSpecification']]],
    ['setReview', ['name' => 'one'], ['name' => 'one', '@type' => 'Review']],
    ['setReview', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setReview', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Review'], ['name' => 'two', '@type' => 'Review']]],
    ['setDepartment', ['name' => 'one'], ['name' => 'one', '@type' => 'LocalBusiness']],
    ['setDepartment', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setDepartment', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'LocalBusiness'], ['name' => 'two', '@type' => 'LocalBusiness']]],
    ['setMenu', 'text', 'text'],
    ['setServesCuisine', 'one', 'one'],
    ['setServesCuisine', ['one', 'two'], ['one', 'two']],
]);

jsonLdPropertySettersAssertOutput(VideoObjectJsonLdBuilder::class, [
    ['setCreator', ['name' => 'one'], ['name' => 'one', '@type' => 'Person']],
    ['setCreator', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setCreator', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Person'], ['name' => 'two', '@type' => 'Person']]],
    ['setCreator', 'Jane', ['@type' => 'Person', 'name' => 'Jane']],
    ['setExpires', 'text', 'text'],
    ['setHasPart', ['name' => 'one'], ['name' => 'one', '@type' => 'Clip']],
    ['setHasPart', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setHasPart', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Clip'], ['name' => 'two', '@type' => 'Clip']]],
    ['setPotentialAction', ['name' => 'one'], ['name' => 'one', '@type' => 'SeekToAction']],
    ['setPotentialAction', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setPotentialAction', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'SeekToAction'], ['name' => 'two', '@type' => 'SeekToAction']]],
    ['setPublication', ['name' => 'one'], ['name' => 'one', '@type' => 'BroadcastEvent']],
    ['setPublication', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setPublication', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'BroadcastEvent'], ['name' => 'two', '@type' => 'BroadcastEvent']]],
    ['setInteractionStatistic', ['name' => 'one'], ['name' => 'one', '@type' => 'InteractionCounter']],
    ['setInteractionStatistic', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setInteractionStatistic', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'InteractionCounter'], ['name' => 'two', '@type' => 'InteractionCounter']]],
    ['setIneligibleRegion', 'one', 'one'],
    ['setIneligibleRegion', ['one', 'two'], ['one', 'two']],
]);

jsonLdPropertySettersAssertOutput(ImageObjectJsonLdBuilder::class, [
    ['setCreditText', 'text', 'text'],
    ['setCopyrightNotice', 'text', 'text'],
    ['setAcquireLicensePage', 'text', 'text'],
]);

jsonLdPropertySettersAssertOutput(OrganizationJsonLdBuilder::class, [
    ['setAlternateName', 'one', 'one'],
    ['setAlternateName', ['one', 'two'], ['one', 'two']],
    ['setLegalName', 'text', 'text'],
    ['setEmail', 'text', 'text'],
    ['setTelephone', 'text', 'text'],
    ['setFoundingDate', 'text', 'text'],
    ['setNumberOfEmployees', 25, ['@type' => 'QuantitativeValue', 'value' => 25]],
    ['setNumberOfEmployees', ['minValue' => 10, 'maxValue' => 50], ['minValue' => 10, 'maxValue' => 50, '@type' => 'QuantitativeValue']],
    ['setTaxID', 'text', 'text'],
    ['setVatID', 'text', 'text'],
    ['setDuns', 'text', 'text'],
    ['setLeiCode', 'text', 'text'],
    ['setNaics', 'text', 'text'],
    ['setIso6523Code', 'one', 'one'],
    ['setIso6523Code', ['one', 'two'], ['one', 'two']],
    ['setGlobalLocationNumber', 'text', 'text'],
    ['setHasMerchantReturnPolicy', ['name' => 'one'], ['name' => 'one', '@type' => 'MerchantReturnPolicy']],
    ['setHasMerchantReturnPolicy', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setHasMerchantReturnPolicy', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'MerchantReturnPolicy'], ['name' => 'two', '@type' => 'MerchantReturnPolicy']]],
    ['setHasShippingService', ['name' => 'one'], ['name' => 'one', '@type' => 'ShippingService']],
    ['setHasShippingService', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setHasShippingService', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'ShippingService'], ['name' => 'two', '@type' => 'ShippingService']]],
    ['setHasMemberProgram', ['name' => 'one'], ['name' => 'one', '@type' => 'MemberProgram']],
    ['setHasMemberProgram', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setHasMemberProgram', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'MemberProgram'], ['name' => 'two', '@type' => 'MemberProgram']]],
]);

jsonLdPropertySettersAssertOutput(JobPostingJsonLdBuilder::class, [
    ['setIdentifier', ['name' => 'one'], ['name' => 'one', '@type' => 'PropertyValue']],
    ['setIdentifier', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setIdentifier', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'PropertyValue'], ['name' => 'two', '@type' => 'PropertyValue']]],
    ['setIdentifier', 'text', 'text'],
    ['setIdentifier', ['text', ['name' => 'one']], ['text', ['name' => 'one', '@type' => 'PropertyValue']]],
    ['setEducationRequirements', ['name' => 'one'], ['name' => 'one', '@type' => 'EducationalOccupationalCredential']],
    ['setEducationRequirements', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setEducationRequirements', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'EducationalOccupationalCredential'], ['name' => 'two', '@type' => 'EducationalOccupationalCredential']]],
    ['setEducationRequirements', 'text', 'text'],
    ['setEducationRequirements', ['text', ['name' => 'one']], ['text', ['name' => 'one', '@type' => 'EducationalOccupationalCredential']]],
    ['setExperienceRequirements', ['name' => 'one'], ['name' => 'one', '@type' => 'OccupationalExperienceRequirements']],
    ['setExperienceRequirements', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setExperienceRequirements', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'OccupationalExperienceRequirements'], ['name' => 'two', '@type' => 'OccupationalExperienceRequirements']]],
    ['setExperienceRequirements', 'text', 'text'],
    ['setExperienceRequirements', ['text', ['name' => 'one']], ['text', ['name' => 'one', '@type' => 'OccupationalExperienceRequirements']]],
    ['setExperienceInPlaceOfEducation', true, true],
    ['setExperienceInPlaceOfEducation', false, false],
]);

jsonLdPropertySettersAssertOutput(EventJsonLdBuilder::class, [
    ['setPreviousStartDate', 'one', 'one'],
    ['setPreviousStartDate', ['one', 'two'], ['one', 'two']],
]);

jsonLdPropertySettersAssertOutput(RecipeJsonLdBuilder::class, [
    ['setKeywords', 'text', 'text'],
    ['setVideo', ['name' => 'one'], ['name' => 'one', '@type' => 'VideoObject']],
    ['setVideo', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setVideo', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'VideoObject'], ['name' => 'two', '@type' => 'VideoObject']]],
]);

jsonLdPropertySettersAssertOutput(ReviewJsonLdBuilder::class, [
    ['setPositiveNotes', ['name' => 'one'], ['name' => 'one', '@type' => 'ItemList']],
    ['setPositiveNotes', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setPositiveNotes', [['@value' => 'a'], ['@list' => ['a']], ['@set' => ['a']]], ['@type' => 'ItemList', 'itemListElement' => [['@value' => 'a'], ['@list' => ['a']], ['@set' => ['a']]]]],
    ['setPositiveNotes', [['@type' => null, 'name' => 'one']], ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'name' => 'one', 'position' => 1]]]],
    ['setPositiveNotes', ['Good', 5, null], ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'name' => 'Good', 'position' => 1], 5, null]]],
    ['setPositiveNotes', [['@type' => ['ItemList', 'Thing'], 'name' => 'one']], [['@type' => ['ItemList', 'Thing'], 'name' => 'one']]],
    ['setPositiveNotes', [['itemListElement' => []]], [['itemListElement' => [], '@type' => 'ItemList']]],
    ['setPositiveNotes', [['@id' => '#notes']], [['@id' => '#notes']]],
    ['setPositiveNotes', ['Good', 'Cheap'], ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'name' => 'Good', 'position' => 1], ['@type' => 'ListItem', 'name' => 'Cheap', 'position' => 2]]]],
    ['setPositiveNotes', [['name' => 'one'], ['@type' => 'Thing', 'name' => 'two']], ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'name' => 'one', 'position' => 1], ['@type' => 'ListItem', 'position' => 2, 'item' => ['@type' => 'Thing', 'name' => 'two'], 'name' => 'two']]]],
    ['setPositiveNotes', [['@type' => 'ItemList', 'name' => 'one'], ['name' => 'two']], [['@type' => 'ItemList', 'name' => 'one'], ['name' => 'two', '@type' => 'ItemList']]],
    ['setNegativeNotes', ['name' => 'one'], ['name' => 'one', '@type' => 'ItemList']],
    ['setNegativeNotes', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setNegativeNotes', [['@value' => 'a'], ['@list' => ['a']], ['@set' => ['a']]], ['@type' => 'ItemList', 'itemListElement' => [['@value' => 'a'], ['@list' => ['a']], ['@set' => ['a']]]]],
    ['setNegativeNotes', [['@type' => null, 'name' => 'one']], ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'name' => 'one', 'position' => 1]]]],
    ['setNegativeNotes', ['Good', 5, null], ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'name' => 'Good', 'position' => 1], 5, null]]],
    ['setNegativeNotes', [['@type' => ['ItemList', 'Thing'], 'name' => 'one']], [['@type' => ['ItemList', 'Thing'], 'name' => 'one']]],
    ['setNegativeNotes', [['itemListElement' => []]], [['itemListElement' => [], '@type' => 'ItemList']]],
    ['setNegativeNotes', [['@id' => '#notes']], [['@id' => '#notes']]],
    ['setNegativeNotes', ['Good', 'Cheap'], ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'name' => 'Good', 'position' => 1], ['@type' => 'ListItem', 'name' => 'Cheap', 'position' => 2]]]],
    ['setNegativeNotes', [['name' => 'one'], ['@type' => 'Thing', 'name' => 'two']], ['@type' => 'ItemList', 'itemListElement' => [['@type' => 'ListItem', 'name' => 'one', 'position' => 1], ['@type' => 'ListItem', 'position' => 2, 'item' => ['@type' => 'Thing', 'name' => 'two'], 'name' => 'two']]]],
    ['setNegativeNotes', [['@type' => 'ItemList', 'name' => 'one'], ['name' => 'two']], [['@type' => 'ItemList', 'name' => 'one'], ['name' => 'two', '@type' => 'ItemList']]],
]);

jsonLdPropertySettersAssertOutput(WebSiteJsonLdBuilder::class, [
    ['setAlternateName', 'one', 'one'],
    ['setAlternateName', ['one', 'two'], ['one', 'two']],
]);

jsonLdPropertySettersAssertOutput(MovieJsonLdBuilder::class, [
    ['setDateCreated', 'text', 'text'],
    ['setReview', ['name' => 'one'], ['name' => 'one', '@type' => 'Review']],
    ['setReview', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setReview', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Review'], ['name' => 'two', '@type' => 'Review']]],
]);

jsonLdPropertySettersAssertOutput(SoftwareApplicationJsonLdBuilder::class, [
    ['setReview', ['name' => 'one'], ['name' => 'one', '@type' => 'Review']],
    ['setReview', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setReview', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Review'], ['name' => 'two', '@type' => 'Review']]],
]);

jsonLdPropertySettersAssertOutput(ProfilePageJsonLdBuilder::class, [
    ['setDateCreated', 'text', 'text'],
]);

jsonLdPropertySettersAssertOutput(PersonJsonLdBuilder::class, [
    ['setAlternateName', 'one', 'one'],
    ['setAlternateName', ['one', 'two'], ['one', 'two']],
    ['setIdentifier', ['name' => 'one'], ['name' => 'one', '@type' => 'PropertyValue']],
    ['setIdentifier', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setIdentifier', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'PropertyValue'], ['name' => 'two', '@type' => 'PropertyValue']]],
    ['setIdentifier', 'text', 'text'],
    ['setIdentifier', ['text', ['name' => 'one']], ['text', ['name' => 'one', '@type' => 'PropertyValue']]],
    ['setInteractionStatistic', ['name' => 'one'], ['name' => 'one', '@type' => 'InteractionCounter']],
    ['setInteractionStatistic', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setInteractionStatistic', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'InteractionCounter'], ['name' => 'two', '@type' => 'InteractionCounter']]],
    ['setAgentInteractionStatistic', ['name' => 'one'], ['name' => 'one', '@type' => 'InteractionCounter']],
    ['setAgentInteractionStatistic', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setAgentInteractionStatistic', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'InteractionCounter'], ['name' => 'two', '@type' => 'InteractionCounter']]],
]);

jsonLdPropertySettersAssertOutput(ProductJsonLdBuilder::class, [
    ['setCategory', 'text', 'text'],
    ['setCategory', ['inCodeSet' => 'https://example.com/codes', 'codeValue' => '2271'], ['inCodeSet' => 'https://example.com/codes', 'codeValue' => '2271', '@type' => 'CategoryCode']],
    ['setCategory', ['text', ['codeValue' => '2271']], ['text', ['codeValue' => '2271', '@type' => 'CategoryCode']]],
    ['setAudience', ['suggestedGender' => 'Unisex', 'suggestedMinAge' => 13], ['suggestedGender' => 'Unisex', 'suggestedMinAge' => 13, '@type' => 'PeopleAudience']],
    ['setAudience', ['suggestedAge' => ['@type' => 'QuantitativeValue', 'minValue' => 13]], ['suggestedAge' => ['@type' => 'QuantitativeValue', 'minValue' => 13], '@type' => 'PeopleAudience']],
    ['setAudience', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setHasCertification', ['name' => 'one'], ['name' => 'one', '@type' => 'Certification']],
    ['setHasCertification', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Certification'], ['name' => 'two', '@type' => 'Certification']]],
    ['setHasAdultConsideration', 'https://schema.org/SexualContentConsideration', 'https://schema.org/SexualContentConsideration'],
    ['setSubjectOf', 'https://example.com/sofa.gltf', ['encoding' => ['@type' => 'MediaObject', 'contentUrl' => 'https://example.com/sofa.gltf'], '@type' => '3DModel']],
    ['setSubjectOf', [2 => 'https://example.com/sofa.glb', 5 => ['name' => 'one']], [['encoding' => ['@type' => 'MediaObject', 'contentUrl' => 'https://example.com/sofa.glb'], '@type' => '3DModel'], ['name' => 'one', '@type' => '3DModel']]],
    ['setSubjectOf', ['name' => 'one'], ['name' => 'one', '@type' => '3DModel']],
    ['setSubjectOf', ['@type' => 'CreativeWork', 'name' => 'one'], ['@type' => 'CreativeWork', 'name' => 'one']],
]);

jsonLdPropertySettersAssertOutput(ProductGroupJsonLdBuilder::class, [
    ['setAggregateRating', ['name' => 'one'], ['name' => 'one', '@type' => 'AggregateRating']],
    ['setAggregateRating', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setAggregateRating', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'AggregateRating'], ['name' => 'two', '@type' => 'AggregateRating']]],
    ['setReview', ['name' => 'one'], ['name' => 'one', '@type' => 'Review']],
    ['setReview', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setReview', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Review'], ['name' => 'two', '@type' => 'Review']]],
    ['setHasAdultConsideration', 'text', 'text'],
]);

jsonLdPropertySettersAssertOutput(DatasetJsonLdBuilder::class, [
    ['setAlternateName', 'one', 'one'],
    ['setAlternateName', ['one', 'two'], ['one', 'two']],
    ['setCitation', ['name' => 'one'], ['name' => 'one', '@type' => 'CreativeWork']],
    ['setCitation', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setCitation', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'CreativeWork'], ['name' => 'two', '@type' => 'CreativeWork']]],
    ['setCitation', 'text', 'text'],
    ['setCitation', ['text', ['name' => 'one']], ['text', ['name' => 'one', '@type' => 'CreativeWork']]],
    ['setFunder', ['name' => 'one'], ['name' => 'one', '@type' => 'Organization']],
    ['setFunder', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setFunder', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Organization'], ['name' => 'two', '@type' => 'Organization']]],
    ['setFunder', 'Jane', ['@type' => 'Organization', 'name' => 'Jane']],
    ['setHasPart', ['name' => 'one'], ['name' => 'one', '@type' => 'Dataset']],
    ['setHasPart', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setHasPart', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Dataset'], ['name' => 'two', '@type' => 'Dataset']]],
    ['setHasPart', 'text', 'text'],
    ['setHasPart', ['text', ['name' => 'one']], ['text', ['name' => 'one', '@type' => 'Dataset']]],
    ['setIsPartOf', ['name' => 'one'], ['name' => 'one', '@type' => 'Dataset']],
    ['setIsPartOf', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setIsPartOf', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'Dataset'], ['name' => 'two', '@type' => 'Dataset']]],
    ['setIsPartOf', 'text', 'text'],
    ['setIsPartOf', ['text', ['name' => 'one']], ['text', ['name' => 'one', '@type' => 'Dataset']]],
    ['setIdentifier', ['name' => 'one'], ['name' => 'one', '@type' => 'PropertyValue']],
    ['setIdentifier', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setIdentifier', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'PropertyValue'], ['name' => 'two', '@type' => 'PropertyValue']]],
    ['setIdentifier', 'text', 'text'],
    ['setIdentifier', ['text', ['name' => 'one']], ['text', ['name' => 'one', '@type' => 'PropertyValue']]],
    ['setIsAccessibleForFree', true, true],
    ['setIsAccessibleForFree', false, false],
    ['setMeasurementTechnique', 'one', 'one'],
    ['setMeasurementTechnique', ['one', 'two'], ['one', 'two']],
    ['setSameAs', 'one', 'one'],
    ['setSameAs', ['one', 'two'], ['one', 'two']],
    ['setVariableMeasured', ['name' => 'one'], ['name' => 'one', '@type' => 'PropertyValue']],
    ['setVariableMeasured', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setVariableMeasured', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'PropertyValue'], ['name' => 'two', '@type' => 'PropertyValue']]],
    ['setVariableMeasured', 'text', 'text'],
    ['setVariableMeasured', ['text', ['name' => 'one']], ['text', ['name' => 'one', '@type' => 'PropertyValue']]],
    ['setVersion', '1.2', '1.2'],
    ['setVersion', 2, 2],
    ['setIncludedInDataCatalog', ['name' => 'one'], ['name' => 'one', '@type' => 'DataCatalog']],
    ['setIncludedInDataCatalog', ['@type' => 'Custom'], ['@type' => 'Custom']],
    ['setIncludedInDataCatalog', [['name' => 'one'], ['name' => 'two']], [['name' => 'one', '@type' => 'DataCatalog'], ['name' => 'two', '@type' => 'DataCatalog']]],
]);

echo "JSON-LD property setter tests passed.\n";
