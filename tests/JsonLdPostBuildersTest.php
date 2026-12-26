<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\DiscussionForumPostingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\QAPageJsonLdBuilder;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function jsonLdPostBuildersAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

/** @param array<string, mixed> $schema */
function jsonLdPostBuildersAssertValid(string $label, array $schema): void
{
    $issues = array_filter(
        SeoMetaValidator::validate(['jsonLd' => [$schema]])->toArray()['issues'],
        static fn(array $issue): bool => str_starts_with((string) $issue['code'], 'json_ld'),
    );
    jsonLdPostBuildersAssertSame("{$label} has no JSON-LD issue", [], $issues);
}

$page = (new QAPageJsonLdBuilder())
    ->setName('How many ounces are there in a pound?')
    ->setUrl('https://example.com/q/1')
    ->setDescription('A question about units')
    ->setIsPartOf('https://example.com/')
    ->setBreadcrumb('#breadcrumb')
    ->setMainEntity([
        'name' => 'How many ounces are there in a pound?',
        'answerCount' => 3,
        'author' => 'Mary Stone',
        'comment' => ['A comment on the question'],
        'acceptedAnswer' => ['text' => '16 ounces', 'author' => ['name' => 'Julius', 'url' => 'https://example.com/u/julius']],
        'suggestedAnswer' => [
            'About 18',
            ['text' => 'Fluid ounces?', 'author' => (new OrganizationJsonLdBuilder())->setName('Lab'), 'comment' => ['text' => 'No', 'author' => ['@id' => '#mary']]],
            ['@id' => '#answer-3'],
        ],
    ])
    ->toArray();
jsonLdPostBuildersAssertSame('QAPage', [
    '@context' => 'https://schema.org',
    '@type' => 'QAPage',
    'name' => 'How many ounces are there in a pound?',
    'url' => 'https://example.com/q/1',
    'description' => 'A question about units',
    'isPartOf' => ['@type' => 'WebSite', 'url' => 'https://example.com/'],
    'breadcrumb' => ['@type' => 'BreadcrumbList', '@id' => '#breadcrumb'],
    'mainEntity' => [
        'name' => 'How many ounces are there in a pound?',
        'answerCount' => 3,
        'author' => ['@type' => 'Person', 'name' => 'Mary Stone'],
        'comment' => [['@type' => 'Comment', 'text' => 'A comment on the question']],
        'acceptedAnswer' => ['text' => '16 ounces', 'author' => ['name' => 'Julius', 'url' => 'https://example.com/u/julius', '@type' => 'Person'], '@type' => 'Answer'],
        'suggestedAnswer' => [
            ['@type' => 'Answer', 'text' => 'About 18'],
            ['text' => 'Fluid ounces?', 'author' => ['@type' => 'Organization', 'name' => 'Lab'], 'comment' => ['text' => 'No', 'author' => ['@id' => '#mary'], '@type' => 'Comment'], '@type' => 'Answer'],
            ['@id' => '#answer-3'],
        ],
        '@type' => 'Question',
    ],
], $page);
jsonLdPostBuildersAssertValid('QAPage', $page);

$question = (new OrganizationJsonLdBuilder())->set('@type', 'Question')->setName('Q');
jsonLdPostBuildersAssertSame('QAPage question from a builder', ['@type' => 'Question', 'name' => 'Q'], (new QAPageJsonLdBuilder())->setMainEntity($question)->toArray()['mainEntity']);
jsonLdPostBuildersAssertSame('QAPage keeps an explicit type and other values', ['@type' => 'Custom', 'acceptedAnswer' => 5, 'author' => null], (new QAPageJsonLdBuilder())->setMainEntity(['@type' => 'Custom', 'acceptedAnswer' => 5, 'author' => null])->toArray()['mainEntity']);

$post = (new DiscussionForumPostingJsonLdBuilder())
    ->setHeadline('Which framework?')
    ->setText('A new project')
    ->setUrl('https://example.com/forum/42')
    ->setMainEntityOfPage('https://example.com/forum/42')
    ->setAuthor('Mary')
    ->setDatePublished('2026-03-01T08:34:34+02:00')
    ->setDateModified('2026-03-02T08:34:34+02:00')
    ->setImage(['https://example.com/a.jpg', ['url' => 'https://example.com/b.jpg']])
    ->setVideo(['name' => 'Clip'])
    ->setComment('First')
    ->addComment(['text' => 'Second', 'author' => 'Joe', 'comment' => [['text' => 'Nested', 'author' => 'Kara']]])
    ->addComment((new OrganizationJsonLdBuilder())->set('@type', 'Comment')->set('text', 'Third'))
    ->setCommentCount(4)
    ->setInteractionStatistic(['interactionType' => 'https://schema.org/LikeAction', 'userInteractionCount' => 0])
    ->setIsPartOf('https://example.com/forum')
    ->setSharedContent('https://example.org/article')
    ->setCreativeWorkStatus('Deleted')
    ->setDigitalSourceType('TrainedAlgorithmicMediaDigitalSource')
    ->toArray();
jsonLdPostBuildersAssertSame('DiscussionForumPosting', [
    '@context' => 'https://schema.org',
    '@type' => 'DiscussionForumPosting',
    'headline' => 'Which framework?',
    'text' => 'A new project',
    'url' => 'https://example.com/forum/42',
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => 'https://example.com/forum/42'],
    'author' => ['@type' => 'Person', 'name' => 'Mary'],
    'datePublished' => '2026-03-01T08:34:34+02:00',
    'dateModified' => '2026-03-02T08:34:34+02:00',
    'image' => ['https://example.com/a.jpg', ['url' => 'https://example.com/b.jpg', '@type' => 'ImageObject']],
    'video' => ['name' => 'Clip', '@type' => 'VideoObject'],
    'comment' => [
        ['@type' => 'Comment', 'text' => 'First'],
        ['text' => 'Second', 'author' => ['@type' => 'Person', 'name' => 'Joe'], 'comment' => [['text' => 'Nested', 'author' => ['@type' => 'Person', 'name' => 'Kara'], '@type' => 'Comment']], '@type' => 'Comment'],
        ['@type' => 'Comment', 'text' => 'Third'],
    ],
    'commentCount' => 4,
    'interactionStatistic' => ['interactionType' => 'https://schema.org/LikeAction', 'userInteractionCount' => 0, '@type' => 'InteractionCounter'],
    'isPartOf' => ['@type' => 'WebPage', 'url' => 'https://example.com/forum'],
    'sharedContent' => ['@type' => 'WebPage', 'url' => 'https://example.org/article'],
    'creativeWorkStatus' => 'Deleted',
    'digitalSourceType' => 'TrainedAlgorithmicMediaDigitalSource',
], $post);
jsonLdPostBuildersAssertValid('DiscussionForumPosting', $post);

jsonLdPostBuildersAssertSame('media, statistics, and shared content of a comment', [
    'text' => 'T',
    'image' => ['https://example.com/a.jpg', ['url' => 'https://example.com/b.jpg', '@type' => 'ImageObject']],
    'video' => 'https://example.com/v',
    'interactionStatistic' => [['userInteractionCount' => 1, '@type' => 'InteractionCounter'], ['userInteractionCount' => 2, '@type' => 'InteractionCounter']],
    'sharedContent' => ['@type' => 'WebPage', 'url' => 'https://example.org/'],
    '@type' => 'Comment',
], (new DiscussionForumPostingJsonLdBuilder())->setComment([
    'text' => 'T',
    'image' => ['https://example.com/a.jpg', ['url' => 'https://example.com/b.jpg']],
    'video' => 'https://example.com/v',
    'interactionStatistic' => [['userInteractionCount' => 1], ['userInteractionCount' => 2]],
    'sharedContent' => 'https://example.org/',
])->toArray()['comment']);
jsonLdPostBuildersAssertSame('answers and comments in a container', [
    'suggestedAnswer' => ['@set' => [['text' => 'b', 'author' => ['@type' => 'Person', 'name' => 'Joe'], 'comment' => ['@list' => [['text' => 'c', 'author' => ['@type' => 'Person', 'name' => 'Kara'], '@type' => 'Comment']]], '@type' => 'Answer']]],
    '@type' => 'Question',
], (new QAPageJsonLdBuilder())->setMainEntity(['suggestedAnswer' => ['@set' => [['text' => 'b', 'author' => 'Joe', 'comment' => ['@list' => [['text' => 'c', 'author' => 'Kara']]]]]]])->toArray()['mainEntity']);
jsonLdPostBuildersAssertSame('media of a question and an answer', [
    'image' => ['url' => 'https://example.com/q.jpg', '@type' => 'ImageObject'],
    'acceptedAnswer' => ['video' => ['name' => 'V', '@type' => 'VideoObject'], '@type' => 'Answer'],
    '@type' => 'Question',
], (new QAPageJsonLdBuilder())->setMainEntity(['image' => ['url' => 'https://example.com/q.jpg'], 'acceptedAnswer' => ['video' => ['name' => 'V']]])->toArray()['mainEntity']);

echo "JSON-LD post builder tests passed.\n";
