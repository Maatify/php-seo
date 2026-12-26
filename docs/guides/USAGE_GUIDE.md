# Maatify SEO Library Usage Guide

## 1. Overview

The Maatify SEO library provides framework-agnostic tools for SEO metadata, schema generation (JSON-LD), redirects, and sitemaps.

For the current package contract and public runtime inventory, see the
[canonical Package Reference](../../SEO_PACKAGE_REFERENCE.md).

The Host owns entity URLs and slug generation, normalization, uniqueness, current values, history, and old-slug lookup. SEO requires no Slug library. A Host-provided slug may be passed only as an optional URL-generation input through the SEO-owned `HostUrlGeneratorInterface`; any integration with a separate Slug library belongs to the Host or an adapter.

**What it provides:**
*   Value Objects/DTOs for SEO data structures (e.g., `MetaTagsDTO`, `JsonLdSchemaDTO`).
*   Core logic for schema generation, resolving redirects, and generating in-memory sitemaps.
*   Optional rendering helpers to convert DTOs into plain HTML/XML strings.
*   Admin services and DTOs for overriding SEO metadata and managing redirects.

**What it does NOT provide:**
*   It does **not** handle HTTP requests or responses.
*   It does **not** provide framework routing, controllers, or middlewares.
*   It does **not** couple to any specific templating engine (like Twig or Blade).
*   It does **not** enforce ORM patterns. The Host supplies PDO; persistence uses package-provided PDO repositories and shipped schemas.

**Host Application Responsibility:**
The host application is strictly responsible for managing all HTTP interactions (requests, responses, controllers, routes), utilizing preferred template engines, and providing implementations for the necessary host contracts (like `HostEntityProviderInterface` and `HostUrlGeneratorInterface`). You integrate the SEO library by using its builders and renderers within your existing architecture to get the SEO output, and then you send that output in your own responses.

## Capability decision map

Use this map to find the smallest API surface for the task. The links lead to a
runnable example or the guide section that explains the returned data. The
[canonical Package Reference](../../SEO_PACKAGE_REFERENCE.md) remains the
package-level contract; this guide is practical usage guidance.

| If you need to… | Start here | Runnable example |
| --- | --- | --- |
| render a complete HTML `<head>` | [Basic head rendering](#2-basic-seo-head-rendering-example) | [`basic-head-render.php`](../../examples/basic-head-render.php) |
| keep metadata as reusable DTO data or render separate head sections | [Rendered output DTO](#3-rendered-output-dto-example) | [`basic-head-render.php`](../../examples/basic-head-render.php) |
| build metadata fluently | [Fluent builder](#4-fluentseobuilder-example) | [`observable-output-showcase.php`](../../examples/observable-output-showcase.php) |
| resolve defaults, SEO overrides, and a Host-generated canonical | [Meta generation](#metadata-orchestration-with-metageneratorservice) | [`seo-override-meta-generation.php`](../../examples/seo-override-meta-generation.php) |
| generate JSON-LD or Product/Offer/variant structures | [JSON-LD](#5-json-ld-examples), [advanced product data](#6-advanced-product-structured-data) | [`jsonld-builders.php`](../../examples/jsonld-builders.php), [`advanced-product-structured-data.php`](../../examples/advanced-product-structured-data.php) |
| adapt optional Spatie schema objects | [Spatie adapter](#7-optional-spatie-schema-adapter-example) | [`schema-output.php`](../../examples/schema-output.php) |
| render sitemap URL-set XML with extensions | [Sitemap URL-set](#8-sitemap-xml-string-example) | [`sitemap-output.php`](../../examples/sitemap-output.php) |
| render sitemap index XML | [Sitemap index](#9-sitemap-index-xml-string-example) | [`sitemap-output.php`](../../examples/sitemap-output.php) |
| produce `robots.txt` or a robots meta directive | [Robots output](#10-robotstxt-string-output-example), [robots meta](#meta-robots-directives) | [`robots-output.php`](../../examples/robots-output.php), [`meta-robots-canonical.php`](../../examples/meta-robots-canonical.php) |
| build canonical URLs | [Canonical and hreflang](#canonical-urls-and-hreflang) | [`meta-robots-canonical.php`](../../examples/meta-robots-canonical.php) |
| compose hreflang links | [Hreflang generation](#canonical-urls-and-hreflang) | [`hreflang-generation.php`](../../examples/hreflang-generation.php) |
| render Open Graph and Twitter-compatible tags | [Social metadata](#social-metadata) | [`social-builders.php`](../../examples/social-builders.php) |
| compose common page metadata and schemas | [Page presets](#page-presets) | [`seo-page-presets.php`](../../examples/seo-page-presets.php) |
| compose one page payload and then render it | [Page rendering](#page-rendering-orchestration) | [`seo-page-render.php`](../../examples/seo-page-render.php) |
| manage or resolve redirects and SEO overrides | [Admin-domain utilities](#admin-domain-utilities) | [`redirect-management.php`](../../examples/redirect-management.php), [`seo-override-meta-generation.php`](../../examples/seo-override-meta-generation.php) |
| build search-result or social preview data | [Admin previews](#admin-domain-utilities) | [`admin-previews.php`](../../examples/admin-previews.php) |
| import or export package metadata | [Metadata import/export](#admin-domain-utilities) | [`import-export.php`](../../examples/import-export.php) |
| validate, score, or report on metadata | [Validation](#11-seo-metadata-validation-example) | [`seo-validation.php`](../../examples/seo-validation.php), [`product-seo-audit.php`](../../examples/product-seo-audit.php) |
| run protocol/provider companion diagnostics | [Companion diagnostics](#companion-protocol-and-provider-profile-diagnostics) | [`protocol-provider-diagnostics.php`](../../examples/protocol-provider-diagnostics.php) |
| map Search Console inspection evidence | [Search Console](#15-optional-search-console-indexed-result-verification) | [`search-console-response-mapping.php`](../../examples/search-console-response-mapping.php) |
| map Merchant Center product diagnostics | [Merchant Center](#16-optional-merchant-center-eligibility-diagnostics) | [`merchant-center-diagnostics.php`](../../examples/merchant-center-diagnostics.php) |

The examples are self-contained illustrations. Samples returned from provider
fixtures below demonstrate mapping shape only; they are not live provider
responses or evidence about a real site/account.

Each walkthrough identifies the consumer input and public call, shows an
observed result, and states the package guarantee, boundary/Host next step,
and representative failure or diagnostic behavior when that affects fit.

---

## 2. Basic SEO Head Rendering Example

You can generate SEO head tags by creating a `MetaTagsDTO` and rendering it with the `SeoHeadHtmlRenderer`. This helper outputs standard HTML strings.

```php
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

// 1. Prepare your data
$metaTags = new MetaTagsDTO(
    title: 'My Basic Webpage - Example.com',
    description: 'This is a basic example of rendering SEO head tags.',
    canonicalUrl: 'https://example.com/basic-page',
    robots: 'index,follow',
    openGraphTitle: 'My Basic Webpage',
    openGraphDescription: 'This is a basic example of rendering SEO head tags via OpenGraph.',
    openGraphUrl: 'https://example.com/basic-page',
    openGraphType: 'website',
    openGraphImage: 'https://example.com/images/basic-page.jpg',
    twitterCard: 'summary_large_image',
    twitterTitle: 'My Basic Webpage',
    twitterDescription: 'This is a basic example of rendering SEO head tags.',
    twitterImage: 'https://example.com/images/basic-page.jpg'
);

$schemas = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => 'My Basic Webpage',
        'description' => 'This is a basic example of rendering SEO head tags.',
    ]
];

// 2. Render to a full HTML string
$renderer = new SeoHeadHtmlRenderer();
$headHtml = $renderer->render($metaTags, $schemas);

// 3. Inject $headHtml into your template (e.g., in `<head>`)
echo $headHtml;
```

The inputs above match [`basic-head-render.php`](../../examples/basic-head-render.php).
Running that fixture produces the following tags. The renderer escapes HTML
attribute/text values; line breaks and attribute ordering are not an API
contract.

```html
<title>My Basic Webpage - Example.com</title>
<meta name="description" content="This is a basic example of rendering SEO head tags.">
<link rel="canonical" href="https://example.com/basic-page">
<meta name="robots" content="index,follow">
<meta property="og:title" content="My Basic Webpage">
<meta property="og:description" content="This is a basic example of rendering SEO head tags via OpenGraph.">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.com/basic-page">
<meta property="og:image" content="https://example.com/images/basic-page.jpg">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="My Basic Webpage">
<meta name="twitter:description" content="This is a basic example of rendering SEO head tags.">
<meta name="twitter:image" content="https://example.com/images/basic-page.jpg">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"WebPage","name":"My Basic Webpage","description":"This is a basic example of rendering SEO head tags."}</script>
```

The renderer returns a string. Put it in the Host template and let the Host
send the final HTTP response; it does not write to the response itself.

---

## 3. Rendered Output DTO Example

If you prefer to inject individual sections of the SEO markup into different parts of your template layout, you can use the `renderDto()` method to obtain a `SeoHeadHtmlDTO`.

The complete serialized `SeoHeadHtmlDTO` has five keys: `meta_html`,
`open_graph_html`, `twitter_card_html`, `json_ld_html`, and `full_html`. The
JSON output below is a selected view of the four individual sections for the
basic-head fixture; `full_html` is the concatenation shown in section 2.

```php
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

$renderer = new SeoHeadHtmlRenderer();

// Assuming $metaTags and $schemas are already created:
$dto = $renderer->renderDto($metaTags, $schemas);

// The DTO provides access to specific sections:
echo $dto->metaHtml;         // Outputs <title>, <meta name="description">, <link rel="canonical">, <meta name="robots">
echo $dto->openGraphHtml;    // Outputs the rendered Open Graph section
echo $dto->twitterCardHtml;  // Outputs the rendered Twitter compatibility section
echo $dto->jsonLdHtml;       // Outputs the rendered JSON-LD script section
echo $dto->fullHtml;         // Output the concatenated complete head HTML
```

These selected individual section values use the exact inputs from the
preceding basic-head snippet and the runnable
[`basic-head-render.php`](../../examples/basic-head-render.php) fixture:

```json
{
  "meta_html": "<title>My Basic Webpage - Example.com</title>\n<meta name=\"description\" content=\"This is a basic example of rendering SEO head tags.\">\n<link rel=\"canonical\" href=\"https://example.com/basic-page\">\n<meta name=\"robots\" content=\"index,follow\">",
  "open_graph_html": "<meta property=\"og:title\" content=\"My Basic Webpage\">\n<meta property=\"og:description\" content=\"This is a basic example of rendering SEO head tags via OpenGraph.\">\n<meta property=\"og:type\" content=\"website\">\n<meta property=\"og:url\" content=\"https://example.com/basic-page\">\n<meta property=\"og:image\" content=\"https://example.com/images/basic-page.jpg\">",
  "twitter_card_html": "<meta name=\"twitter:card\" content=\"summary_large_image\">\n<meta name=\"twitter:title\" content=\"My Basic Webpage\">\n<meta name=\"twitter:description\" content=\"This is a basic example of rendering SEO head tags.\">\n<meta name=\"twitter:image\" content=\"https://example.com/images/basic-page.jpg\">",
  "json_ld_html": "<script type=\"application/ld+json\">{\"@context\":\"https://schema.org\",\"@type\":\"WebPage\",\"name\":\"My Basic Webpage\",\"description\":\"This is a basic example of rendering SEO head tags.\"}</script>"
}
```

`fullHtml` is the complete concatenated HTML string shown in section 2. Use this
DTO when the Host template places sections independently;
use `render()` when the Host wants one complete head string. The runnable
example prints the complete field values.

> **Twitter/X compatibility boundary:** Twitter Card builders and rendering remain
> available for compatibility. The architecture audit source-verified Open Graph
> behavior but did not source-verify Twitter/X provider conformance; this guide does
> not make a stronger provider claim.

## Social metadata

Use `OpenGraphBuilder`, `TwitterCardBuilder`, or `SocialPreviewBuilder` when the
Host wants social fields without composing them into the complete HTML head.
Inputs are page title, description, URL, image, and optional site/type/card
values. The builders return plain DTO-shaped values or rendered tag strings;
they do not submit metadata to a social platform or prove platform-specific
card acceptance.

The following inputs from [`social-builders.php`](../../examples/social-builders.php)
produce the selected Open Graph and Twitter-compatible tags shown below. The
console section labels and the fixture's separate `SocialPreviewBuilder`
output are omitted here:

```php
use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\Builder\TwitterCardBuilder;

$og = new OpenGraphBuilder();
$og->setTitle('Independent OpenGraph Title')
   ->setDescription('Independent description.')
   ->setType('article')
   ->setUrl('https://example.com/article')
   ->setImage('https://example.com/og-image.jpg')
   ->setSiteName('My Awesome Blog');

$tc = new TwitterCardBuilder();
$tc->setCard('summary_large_image')
   ->setTitle('Independent Twitter Title')
   ->setDescription('Twitter specific description.')
   ->setImage('https://example.com/twitter-image.jpg')
   ->setSite('@my_twitter_handle');

echo $og->toHtml();
echo $tc->toHtml();
```

**Open Graph output:**

```html
<meta property="og:title" content="Independent OpenGraph Title">
<meta property="og:description" content="Independent description.">
<meta property="og:type" content="article">
<meta property="og:url" content="https://example.com/article">
<meta property="og:site_name" content="My Awesome Blog">
<meta property="og:image" content="https://example.com/og-image.jpg">
```

**Twitter Card output:**

```html
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@my_twitter_handle">
<meta name="twitter:title" content="Independent Twitter Title">
<meta name="twitter:description" content="Twitter specific description.">
<meta name="twitter:image" content="https://example.com/twitter-image.jpg">
```

For the `article` type, `OpenGraphBuilder` also has `setArticlePublishedTime()`,
`setArticleModifiedTime()`, `setArticleExpirationTime()`, `setArticleAuthors()`,
`setArticleSection()`, and `setArticleTags()`. Dates use ISO 8601. Authors are
the URLs of their profile pages, not their names. The article page presets fill
the published time, modified time, and section from the article data.

`setAlternateLocales()` writes one `og:locale:alternate` tag for each other locale
of the page, such as `fr_FR`.

`addVideo()` and `addAudio()` accept several files. Pass a `SocialVideo` or
`SocialAudio` instead of a URL to add the secure URL and the type, and
for a video also the size and the alt text:

```php
use Maatify\Seo\Social\ValueObject\SocialVideo;

$og->addVideo(new SocialVideo('https://example.com/a.mp4', type: 'video/mp4', width: 1280, height: 720, alt: 'A tailor cuts a blue shirt'));
```

These are generated compatibility tags. In particular, the package does not
claim verified Twitter/X provider conformance.

---

## 4. FluentSeoBuilder Example

The `FluentSeoBuilder` provides a convenient, chainable API for constructing your SEO data without needing to instantiate DTOs manually upfront.

```php
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

$schemaDto = new JsonLdSchemaDTO([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'Maatify SEO',
]);

$builder = (new FluentSeoBuilder())
    ->title('Builder Output Showcase')
    ->description('Built through FluentSeoBuilder.')
    ->canonical('https://example.test/builder')
    ->robots('index,follow')
    ->openGraphTitle('Builder OG title')
    ->openGraphDescription('Builder OG description')
    ->openGraphType('website')
    ->openGraphUrl('https://example.test/builder')
    ->openGraphImage('https://cdn.example.test/builder-og.png')
    ->twitterCard('summary_large_image')
    ->twitterTitle('Builder Twitter title')
    ->twitterDescription('Builder Twitter description')
    ->twitterImage('https://cdn.example.test/builder-twitter.png');

$builder->schema($schemaDto)->render();
$fullHtml = $builder->schemas([[
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'name' => 'Builder breadcrumbs',
]])->render();

// $fullHtml is the observable result below.
```

The code above uses the same metadata and schema values as the executed
[`observable-output-showcase.php`](../../examples/observable-output-showcase.php)
fixture; its second render produces:

```html
<title>Builder Output Showcase</title>
<meta name="description" content="Built through FluentSeoBuilder.">
<link rel="canonical" href="https://example.test/builder">
<meta name="robots" content="index,follow">
<meta property="og:title" content="Builder OG title">
<meta property="og:description" content="Builder OG description">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.test/builder">
<meta property="og:image" content="https://cdn.example.test/builder-og.png">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Builder Twitter title">
<meta name="twitter:description" content="Builder Twitter description">
<meta name="twitter:image" content="https://cdn.example.test/builder-twitter.png">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":"Maatify SEO"}</script>
<script type="application/ld+json">{"@context":"https://schema.org","@type":"BreadcrumbList","name":"Builder breadcrumbs"}</script>
```

Use `FluentSeoBuilder` when one call site owns a compact per-page chain. Use a
`MetaTagsDTO` and individual renderers when the Host already has DTO data or
needs to place head sections separately.

The builder also exposes `renderDto()` when the Host needs individual output
sections.

### Homepage SEO Example

The following end-to-end example uses the current public builders to prepare a
homepage's metadata, social tags, and JSON-LD. Run it from the project root after
installing dependencies; the host application remains responsible for placing the
rendered string in the document `<head>` and returning the HTTP response.

```php
<?php

declare(strict_types=1);

require getcwd() . '/vendor/autoload.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebSiteJsonLdBuilder;

$organizationSchema = (new OrganizationJsonLdBuilder())
    ->setName('Maatify SEO')
    ->setUrl('https://example.com')
    ->toArray();

$websiteSchema = (new WebSiteJsonLdBuilder())
    ->setName('Example Homepage')
    ->setUrl('https://example.com')
    ->setSearchAction('https://example.com/search?q={search_term_string}')
    ->toArray();

$homepageSeo = (new FluentSeoBuilder())
    ->title('Example Homepage')
    ->description('Discover the latest updates from Example.')
    ->canonical('https://example.com')
    ->robots('index,follow')
    ->openGraphTitle('Example Homepage')
    ->openGraphDescription('Discover the latest updates from Example.')
    ->openGraphType('website')
    ->openGraphUrl('https://example.com')
    ->openGraphImage('https://example.com/images/homepage.jpg')
    ->twitterCard('summary_large_image')
    ->twitterTitle('Example Homepage')
    ->twitterDescription('Discover the latest updates from Example.')
    ->twitterImage('https://example.com/images/homepage.jpg')
    ->schemas([$websiteSchema, $organizationSchema]);

$headHtml = $homepageSeo->render();

// The host template places $headHtml inside <head>.
// The host controller/framework sends the final HTTP response.
echo $headHtml;
```

---

## 5. JSON-LD Examples

The library can generate structured data script tags using either raw associative arrays or the strictly typed `JsonLdSchemaDTO`.

### Using JSON-LD Builders (Recommended):

The library provides fluent builders for common schema types (e.g., `Article`, `Product`, `Organization`, `WebSite`).

`ArticleJsonLdBuilder` and `OrganizationJsonLdBuilder` cover several types, such as `NewsArticle` and `OnlineStore`. The constructor and `setType()` throw `SeoInvalidArgumentException` for any other type. To write another subtype, such as `NGO`, use `set('@type', 'NGO')`.

The executed [`jsonld-builders.php`](../../examples/jsonld-builders.php)
fixture uses these Product-builder inputs and emits the following script:

```php
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$productBuilder = new ProductJsonLdBuilder();
$productBuilder
    ->setName('Maatify Demo Product')
    ->setDescription('A demo product showcasing the JSON-LD Builder.')
    ->setSku('DEMO-PROD-01')
    ->setBrand('Maatify')
    ->setImage('https://example.com/images/product.jpg')
    ->setCategory('Software')
    ->setUrl('https://example.com/products/demo-product')
    ->setCurrency('USD')
    ->setPrice('29.99')
    ->setAvailability('https://schema.org/InStock')
    ->setCondition('https://schema.org/NewCondition')
    ->setAggregateRating(4.9, 150);

$renderer = new JsonLdScriptRenderer();
echo $renderer->render($productBuilder->toArray());
```

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Maatify Demo Product","description":"A demo product showcasing the JSON-LD Builder.","sku":"DEMO-PROD-01","brand":{"@type":"Brand","name":"Maatify"},"image":"https://example.com/images/product.jpg","category":"Software","url":"https://example.com/products/demo-product","offers":{"@type":"Offer","priceCurrency":"USD","price":"29.99","availability":"https://schema.org/InStock","itemCondition":"https://schema.org/NewCondition"},"aggregateRating":{"@type":"AggregateRating","ratingValue":4.9,"reviewCount":150}}</script>
```

### Shipping and loyalty policies of a store:

`OrganizationJsonLdBuilder` holds the policies that apply to the whole store: `setHasMerchantReturnPolicy()`, `setHasShippingService()`, and `setHasMemberProgram()`. Each accepts one policy or a list, and adds the type of the policy when it is missing. Write the `@type` of every object inside the policy:

```php
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;

$store = OrganizationJsonLdBuilder::onlineStore()
    ->setName('Example Store')
    ->setHasShippingService([
        'name' => 'Standard shipping',
        'shippingConditions' => [
            '@type' => 'ShippingConditions',
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'EG'],
            'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => '50', 'currency' => 'EGP'],
        ],
    ])
    ->setHasMemberProgram([
        'name' => 'Example Plus',
        'description' => 'Points on every order.',
        'hasTiers' => [
            '@type' => 'MemberProgramTier',
            '@id' => '#plus',
            'name' => 'Plus',
            'hasTierBenefit' => 'https://schema.org/TierBenefitLoyaltyPoints',
            'membershipPointsEarned' => 5,
        ],
    ]);
```

Google lists the properties it reads in its [shipping policy](https://developers.google.com/search/docs/appearance/structured-data/shipping-policy) and [loyalty program](https://developers.google.com/search/docs/appearance/structured-data/loyalty-program) pages. The package does not check them.

### Questions and answers from users:

Use `QAPageJsonLdBuilder` for a page about one question that users can answer. It adds the missing types of the question, its answers, comments, and authors:

```php
use Maatify\Seo\JsonLd\Builder\QAPageJsonLdBuilder;

$page = (new QAPageJsonLdBuilder())->setMainEntity([
    'name' => 'How many ounces are there in a pound?',
    'answerCount' => 2,
    'acceptedAnswer' => [
        'text' => '1 pound is equal to 16 ounces.',
        'url' => 'https://example.com/question1#answer1',
        'upvoteCount' => 12,
        'author' => ['name' => 'Julius Fernandez', 'url' => 'https://example.com/profiles/julius'],
    ],
    'suggestedAnswer' => [
        ['text' => 'I think it is 18.', 'url' => 'https://example.com/question1#answer2'],
    ],
]);
```

Google shows the rich result only when the question has an answer ([Q&A page](https://developers.google.com/search/docs/appearance/structured-data/qapage)). For the site's own FAQ, where users cannot add answers, use `FAQPageJsonLdBuilder`.

### Forum discussions:

Use `DiscussionForumPostingJsonLdBuilder` for the first post of a discussion. The replies go in `comment`, and a reply can hold its own replies:

```php
use Maatify\Seo\JsonLd\Builder\DiscussionForumPostingJsonLdBuilder;

$post = (new DiscussionForumPostingJsonLdBuilder())
    ->setHeadline('Which framework do you use?')
    ->setText('I am starting a new project.')
    ->setUrl('https://example.com/forum/42')
    ->setAuthor(['name' => 'Mary Stone', 'url' => 'https://example.com/profiles/mary'])
    ->setDatePublished('2026-03-01T08:34:34+02:00')
    ->addComment([
        'text' => 'None, plain PHP.',
        'author' => 'Joe Cobb',
        'datePublished' => '2026-03-01T09:46:02+02:00',
        'comment' => [
            ['text' => 'Same here.', 'author' => 'Kara Weber', 'datePublished' => '2026-03-01T09:50:25+02:00'],
        ],
    ]);
```

Google requires `author`, `datePublished`, and one of `text`, `image`, or `video` for the post and for each comment. A post that lives on another page, and has its `url`, can omit the content ([discussion forum](https://developers.google.com/search/docs/appearance/structured-data/discussion-forum)). The package does not check this.

### Paid articles:

When an article needs a subscription or a registration, tell Google which parts are paid, so that it does not take the difference for cloaking ([paywalled content](https://developers.google.com/search/docs/appearance/structured-data/paywalled-content)). Each `cssSelector` is a class selector for a section in the HTML of the page, such as `.section1`. Do not put one paid section inside another:

```php
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;

$article = ArticleJsonLdBuilder::newsArticle()
    ->setHeadline('A report for subscribers')
    ->setIsAccessibleForFree(false)
    ->setHasPart([
        ['isAccessibleForFree' => false, 'cssSelector' => '.section1'],
        ['isAccessibleForFree' => false, 'cssSelector' => '.section2'],
    ]);
```

### Using a raw associative array:

```php
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$renderer = new JsonLdScriptRenderer();

$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => 'Understanding JSON-LD',
];

echo $renderer->render($schema);
```

### Using `JsonLdSchemaDTO`:

```php
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$renderer = new JsonLdScriptRenderer();

$schemaDto = new JsonLdSchemaDTO([
    '@context' => 'https://schema.org',
    '@type' => 'WebPage',
    'name' => 'Homepage',
]);

echo $renderer->render($schemaDto);
```

The renderer returns a `<script type="application/ld+json">` string. Builders
produce schema-shaped data; `toArray()` exposes that data,
`JsonLdSchemaDTO` is the package's serializable wrapper, and
`JsonLdScriptRenderer` encodes and HTML-safe renders it. Generation and the
package's scoped structural/property-range checks do not establish Google Rich
Results eligibility or Merchant Center status.

---

## 6. Advanced Product Structured Data

Product structured data supports both scalar offer setters for simple cases and explicit offer composition for more complex e-commerce schemas.

### Scalar Offers and Explicit Offers API

Setting price and currency directly on `ProductJsonLdBuilder` (for example, `setPrice('10.00')`) maintains an implicit `Offer` array and remains supported.

However, if you need typed `Offer` objects, multiple offers, or an `AggregateOffer`, use the **Explicit Offers API**: `setOffers()` and `addOffer()`.

*Warning: Passing a non-empty value to `setOffers()` or using `addOffer()` places the builder into explicit state. Once in explicit state, calling legacy implicit offer methods (like `setPrice()`) will immediately throw a `JsonLdBuildException`. (Note: `setOffers()` with no arguments or an empty array `[]` is a no-op and does not trigger explicit state).*

### Product with Explicit Offer

Using `setOffers()` allows you to inject fully typed builders:

```php
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$seller = (new OrganizationJsonLdBuilder())->setName('My Awesome Store');
$offer = (new OfferJsonLdBuilder())
    ->setPrice('29.99')
    ->setPriceCurrency('USD')
    ->setAvailability('https://schema.org/InStock')
    ->setSeller($seller);

$product = (new ProductJsonLdBuilder())
    ->setName('Premium Widget')
    ->setDescription('A very nice widget.')
    ->setGtin('0123456789012')
    ->setMpn('PW-01')
    ->setOffers($offer);

echo (new JsonLdScriptRenderer())->render($product->toArray());
```

The runnable [`advanced-product-structured-data.php`](../../examples/advanced-product-structured-data.php)
fixture returns this Product + Offer script for those inputs:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Premium Widget","description":"A very nice widget.","gtin":"0123456789012","mpn":"PW-01","offers":{"@type":"Offer","price":"29.99","priceCurrency":"USD","availability":"https://schema.org/InStock","seller":{"@type":"Organization","name":"My Awesome Store"}}}</script>
```

### Product with AggregateOffer

To indicate a price range, use the `AggregateOfferJsonLdBuilder`:

```php
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\AggregateOfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$aggregateOffer = (new AggregateOfferJsonLdBuilder())
    ->setLowPrice('10.00')
    ->setHighPrice('50.00')
    ->setPriceCurrency('USD')
    ->setOfferCount(15)
    ->setOffers(
        (new OfferJsonLdBuilder())->setPrice('29.99')->setPriceCurrency('USD'),
        (new OfferJsonLdBuilder())->setPrice('34.99')->setPriceCurrency('CAD'),
    );

$product = (new ProductJsonLdBuilder())
    ->setName('Widget Collection')
    ->setOffers($aggregateOffer);

echo (new JsonLdScriptRenderer())->render($product->toArray());
```

The same fixture emits this AggregateOffer when given the input above:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Widget Collection","offers":{"@type":"AggregateOffer","lowPrice":"10.00","highPrice":"50.00","priceCurrency":"USD","offerCount":15,"offers":[{"@type":"Offer","price":"29.99","priceCurrency":"USD"},{"@type":"Offer","price":"34.99","priceCurrency":"CAD"}]}}</script>
```

### Multiple Offers

You can use `addOffer()` to build a list, or pass variadic arguments/arrays to `setOffers()`:

```php
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$offer1 = (new OfferJsonLdBuilder())->setPrice('29.99')->setPriceCurrency('USD');
$offer2 = (new OfferJsonLdBuilder())->setPrice('34.99')->setPriceCurrency('CAD');

$product = (new ProductJsonLdBuilder())
    ->setName('International Widget')
    ->addOffer($offer1)
    ->addOffer($offer2)
    ->addOffer(['@type' => 'Offer', 'price' => '24.99', 'priceCurrency' => 'EUR']);

echo (new JsonLdScriptRenderer())->render($product->toArray());
```

This exact `addOffer()` sequence in the runnable fixture returns:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"International Widget","offers":[{"@type":"Offer","price":"29.99","priceCurrency":"USD"},{"@type":"Offer","price":"34.99","priceCurrency":"CAD"},{"@type":"Offer","price":"24.99","priceCurrency":"EUR"}]}</script>
```

### ProductGroup and Product Variants

To represent a parent product containing multiple variants, use `ProductGroupJsonLdBuilder` and link `ProductJsonLdBuilder` variants.

```php
use Maatify\Seo\JsonLd\Builder\ProductGroupJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$redVariant = (new ProductJsonLdBuilder())
    ->setSku('TS-RED-L')
    ->setColor('Red')
    ->setSize('L');

$blueVariant = (new ProductJsonLdBuilder())
    ->setSku('TS-BLU-M')
    ->setColor('Blue')
    ->setSize('M');

$productGroup = (new ProductGroupJsonLdBuilder())
    ->setName('Classic T-Shirt Line')
    ->setProductGroupID('TSHIRT-BASE')
    ->setBrand('Maatify Apparel')
    ->setVariesBy(['https://schema.org/color', 'https://schema.org/size'])
    ->setHasVariant($redVariant, $blueVariant);

echo (new JsonLdScriptRenderer())->render($productGroup->toArray());
```

The fixture renders this ProductGroup for those exact inputs:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"ProductGroup","name":"Classic T-Shirt Line","productGroupID":"TSHIRT-BASE","brand":{"@type":"Brand","name":"Maatify Apparel"},"variesBy":["https://schema.org/color","https://schema.org/size"],"hasVariant":[{"@type":"Product","sku":"TS-RED-L","color":"Red","size":"L"},{"@type":"Product","sku":"TS-BLU-M","color":"Blue","size":"M"}]}</script>
```

### Linking Child to Parent (Variant Relationship)

If you are rendering the child `Product` schema page, you can declare its relationship back to the parent `ProductGroup` using the `setIsVariantOf()` and `setInProductGroupWithID()` APIs:

```php
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$childProduct = (new ProductJsonLdBuilder())
    ->setSku('TS-RED-L')
    ->setColor('Red')
    ->setSize('L')
    ->setIsVariantOf('TSHIRT-BASE');

echo (new JsonLdScriptRenderer())->render($childProduct->toArray());
```

That exact child-variant input returns this JSON-LD script:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","sku":"TS-RED-L","color":"Red","size":"L","isVariantOf":{"@type":"ProductGroup","productGroupID":"TSHIRT-BASE"}}</script>
```

*Note: The builders ensure that nested `@context` tags are automatically stripped from typed builders during output, while the root builder retains its context. Raw array contexts are not touched. Builders and `SchemaGeneratorService` provide generic Schema.org generation; they are independent of Google Rich Results and Merchant eligibility. The current validation boundary is scoped structural and property-range semantic validation for selected types, not complete provider eligibility proof.*

These outputs are the complete script strings printed by the runnable fixture;
they are not hand-built JSON projections. See
[`advanced-product-structured-data.php`](../../examples/advanced-product-structured-data.php)
for the corresponding executable scenarios.

---

## 7. Optional Spatie Schema Adapter Example

If your project utilizes the popular `spatie/schema-org` package, the SEO library provides an optional adapter (`SpatieSchemaAdapter`) to convert Spatie schema objects into native `JsonLdSchemaDTO` objects.

**Note:** The `spatie/schema-org` dependency is strictly optional and not required by the Maatify SEO library. It is provided via `composer suggest`.

```php
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\JsonLd\Adapter\Spatie\SpatieSchemaAdapter;

// Same local toArray() fixture values as schema-output.php.
$localSchemaObject = new class {
    public function toArray(): array {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => 'John Doe'
        ];
    }
};

$adapter = new SpatieSchemaAdapter();
$adaptedSchema = $adapter->toJsonLdSchemaDTO($localSchemaObject);
$html = (new JsonLdScriptRenderer())->render($adaptedSchema);

echo $html;
```

The adapter converts a supported Spatie object to the package's native
`JsonLdSchemaDTO`; the normal package renderer then returns the same kind of
JSON-LD script string as for package builders. The runnable
[`schema-output.php`](../../examples/schema-output.php) uses a local fake object
with `toArray()` so it remains runnable without installing Spatie; an
application that passes an actual Spatie object must install the optional
dependency itself. The code above uses the same local `toArray()` values as
[`schema-output.php`](../../examples/schema-output.php) and renders this script:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Person","name":"John Doe"}</script>
```

---

## 8. Sitemap XML String Example

To easily render sitemap entries to XML strings without modifying core services, the library provides the `SitemapXmlStringRenderer`. It supports rendering basic URLs, alternate hreflang tags for multi-language indexing, Google image sitemap definitions, Google video sitemap definitions, and Google news sitemap definitions.

`renderUrlSet([])` throws `SeoInvalidArgumentException`, because the Sitemap schema requires at least one URL and Search Console reports an empty Sitemap as an error. When a section of the site has no URLs, do not write its Sitemap, and leave it out of the index.

```php
use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapNewsDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

$extendedDto = new SitemapUrlDTO(
    loc: 'https://example.com/en/article',
    lastmod: '2026-07-01T10:00:00+00:00',
    changefreq: 'weekly',
    priority: 0.7,
    alternates: [
        new SitemapAlternateUrlDTO('en', 'https://example.com/en/article'),
        new SitemapAlternateUrlDTO('x-default', 'https://example.com/article'),
    ],
    images: [
        new SitemapImageDTO(loc: 'https://cdn.example.com/article.jpg'),
    ],
    videos: [
        new SitemapVideoDTO(
            thumbnailLoc: 'https://cdn.example.com/article-video.jpg',
            title: 'Article video',
            description: 'A representative article video',
            contentLoc: 'https://cdn.example.com/article-video.mp4',
            duration: 120,
            publicationDate: '2026-07-01',
        ),
    ],
    news: [
        new SitemapNewsDTO(
            publicationName: 'Example Daily',
            publicationLanguage: 'en',
            publicationDate: '2026-07-01',
            title: 'Example article',
        ),
    ],
);

$renderer = new SitemapXmlStringRenderer();
echo $renderer->renderUrlEntry($extendedDto);
```

This input is the extended DTO in the runnable
[`sitemap-output.php`](../../examples/sitemap-output.php) fixture. The resulting
single URL entry is:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<url xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"><loc>https://example.com/en/article</loc><lastmod>2026-07-01T10:00:00+00:00</lastmod><changefreq>weekly</changefreq><priority>0.7</priority><xhtml:link rel="alternate" hreflang="en" href="https://example.com/en/article"/><xhtml:link rel="alternate" hreflang="x-default" href="https://example.com/article"/><image:image><image:loc>https://cdn.example.com/article.jpg</image:loc></image:image><video:video><video:thumbnail_loc>https://cdn.example.com/article-video.jpg</video:thumbnail_loc><video:title>Article video</video:title><video:description>A representative article video</video:description><video:content_loc>https://cdn.example.com/article-video.mp4</video:content_loc><video:duration>120</video:duration><video:publication_date>2026-07-01</video:publication_date></video:video><news:news><news:publication><news:name>Example Daily</news:name><news:language>en</news:language></news:publication><news:publication_date>2026-07-01</news:publication_date><news:title>Example article</news:title></news:news></url>
```

For a two-entry URL set, the runnable fixture uses these exact core values:

```php
$urlDto = new SitemapUrlDTO('https://example.com/page-1', '2023-11-01', 'daily', 1.0);
$arrayEntry = [
    'loc' => 'https://example.com/page-2',
    'lastmod' => '2023-11-02',
    'changefreq' => 'weekly',
    'priority' => '0.8',
];

echo $renderer->renderUrlSet([$urlDto, $arrayEntry]);
```

It returns this URL-set:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/page-1</loc><lastmod>2023-11-01</lastmod><changefreq>daily</changefreq><priority>1.0</priority></url><url><loc>https://example.com/page-2</loc><lastmod>2023-11-02</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url></urlset>
```

> **Note:** The `xmlns:xhtml="http://www.w3.org/1999/xhtml"` namespace is dynamically added to the root `<urlset>` (or `<url>` if rendering a single entry) only when `alternates` are present. Similarly, `xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"` is added only when `images` exist, `xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"` is added only when `videos` exist, and `xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"` is added only when `news` exists. They are included together when alternate URLs, images, videos, and news exist together. If none are supplied, the sitemap output remains clean and unchanged.
>
> **URLs:** Every sitemap URL must be an absolute HTTP or HTTPS URL. The renderer percent-encodes non-ASCII characters in the path, query, and fragment, as the Sitemaps protocol requires. It does not convert host names: give a non-ASCII host in its Punycode form (`xn--…`), for example with `idn_to_ascii()`. A Unicode host throws `SeoInvalidArgumentException`.

> **News Fields Handling:** When using `SitemapNewsDTO`, the `publicationDate` is accepted as-is and rendered exactly as provided. Required fields are trimmed, and providing empty required values throws a `SeoInvalidArgumentException`. Optional empty strings are normalized to `null` and are entirely omitted from the XML output. `XMLWriter` escapes markup in all text values. Text that is not valid UTF-8, or that contains a character XML 1.0 forbids, throws a `SeoInvalidArgumentException` naming the element; for example, truncating Arabic text with `substr()` can split a character.
>
> The optional `access`, `genres`, `keywords`, and `stockTickers` fields are not in Google's current [news sitemap reference](https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap). They are still rendered when you supply them.

> **Google Image compatibility:** `SitemapImageDTO` still accepts and renders `title`, `caption`, `geoLocation`, and `license` for public/output compatibility. Google-deprecates these fields; they are not presented here as current indexing/search enhancements and have no Stack 4 runtime diagnostic. Current examples therefore use `loc` only.

> **Optional video tags:** `SitemapVideoDTO` and raw video arrays also accept `expirationDate`, `rating` (0.0 to 5.0), `viewCount`, `familyFriendly`, `requiresSubscription`, `live`, `uploader` with `uploaderInfo`, and up to 32 `tags`. `countries` with `countryRelationship` renders `video:restriction`, and `platforms` with `platformRelationship` renders `video:platform`; each relationship is `allow` (the default) or `deny`. Google requires `uploaderInfo` to be on the same domain as the page URL, and the package does not check that.

> **URL validation:** `SitemapUrlDTO::isValidLastmod()` and the Web URL/Index rendering contracts accept `YYYY-MM-DD`, full-seconds date-times, and fractional-seconds date-times with a required `Z` or numeric offset up to `14:00`, while rejecting invalid calendar/time values and zone-less or partial date-times. Strict `SitemapVideoDTO` and raw-video `publicationDate` remain limited to `YYYY-MM-DD` and full-seconds date-times; fractional seconds are rejected there. News `publicationDate` intentionally remains an emitted-as-provided, non-empty string. Stack 4 candidate validators separately apply the fixed provider lexical forms and caller-supplied evidence to Sitemap/Google extension inputs; they do not alter rendering output or infer remote facts.

This is XML generation from supplied DTOs. The Host serves it from a route or
file and handles HTTP headers, sitemap discovery, and provider submission.

---

## 9. Sitemap Index XML String Example

To render a sitemap index directly to an XML string, use the `SitemapIndexXmlStringRenderer`. `renderIndex([])` throws `SeoInvalidArgumentException`, because an index needs at least one Sitemap.

```php
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;

$renderer = new SitemapIndexXmlStringRenderer();

// These are the same two entries as sitemap-output.php.
$dto = new SitemapIndexEntryDTO('https://example.com/sitemap-pages.xml', '2026-07-01');
echo $renderer->renderEntry($dto);

// Example with associative array
$arrayEntry = [
    'loc' => 'https://example.com/sitemap-news.xml',
    'lastmod' => '2026-07-02',
];
echo $renderer->renderEntry($arrayEntry);

// Render the full index
echo $renderer->renderIndex([$dto, $arrayEntry]);
```

The exact entries in [`sitemap-output.php`](../../examples/sitemap-output.php)
produce this complete sitemap index. This shows the final `renderIndex()`
result; the two separate `renderEntry()` results are omitted:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>https://example.com/sitemap-pages.xml</loc><lastmod>2026-07-01</lastmod></sitemap><sitemap><loc>https://example.com/sitemap-news.xml</loc><lastmod>2026-07-02</lastmod></sitemap></sitemapindex>
```

The renderer serializes the entries it receives. It does not fetch the files,
publish the index, or confirm that any search engine has processed it.

---

## 10. Robots.txt String Output Example

To quickly render a `robots.txt` string dynamically, you can use the `RobotsTxtRenderer`.

```php
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;

$renderer = new RobotsTxtRenderer();

$txt = new RobotsTxtDTO(
    rules: [
        new RobotsRuleDTO(
            userAgent: '*',
            allow: ['/public/'],
            disallow: ['/admin/', '/private/'],
            crawlDelay: 2, // Non-standard crawler extension; not RFC core or Google-supported.
            comments: ['Crawler access rules for the public site']
        )
    ],
    sitemaps: ['https://example.com/sitemap.xml'],
    comments: ['Generated by the Maatify SEO robots.txt example']
);

// Returns a correctly formatted robots.txt plain string.
// You must output this string and set the Content-Type: text/plain
// header in your host application controller.
echo $renderer->render($txt);
```

Those exact rule, delay, and comment inputs match
[`robots-output.php`](../../examples/robots-output.php) and produce this text:

```text
# Generated by the Maatify SEO robots.txt example

# Crawler access rules for the public site
User-agent: *
Crawl-delay: 2
Allow: /public/
Disallow: /admin/
Disallow: /private/

Sitemap: https://example.com/sitemap.xml
```

A rule without `allow` or `disallow` paths is rendered with an empty `Disallow:`,
which restricts nothing. Without that line, crawlers would apply the next group's
rules to this user agent as well. Pass `disallow: ['']` to state it explicitly.

To give several crawlers the same rules, pass the others as
`additionalUserAgents: ['Bingbot', 'Applebot']`. The group then has one
`User-agent:` line for each crawler.

A `#` in an `allow` or `disallow` path is rendered as `%23`, because crawlers
read an unencoded `#` as the start of a comment. URL fragments never reach the
server, so a rule such as `/#/admin` cannot block a client-side route.

`Crawl-delay` is emitted as supplied for compatibility. It is not part of the
RFC 9309 core rules or Google's supported robots directives. The separate RFC
and Google candidate validators report their own profile diagnostics; rendering
does not claim that either profile accepts every emitted line.

### Robots validation profiles

Robots validation uses raw candidate input, so malformed or provider-specific values can be diagnosed without weakening the strict generation DTOs:

```php
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\Service\GoogleRobotsTxtValidator;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;

$candidate = new RobotsTxtValidationInputDTO($robotsTxtContent);
$rfc = (new Rfc9309RobotsValidator())->validate($candidate);
$google = (new GoogleRobotsTxtValidator())->validate($candidate);
```

Both validators return `SeoCompanionValidationResultDTO`. RFC 9309 protocol outcomes and Google provider outcomes remain separate, and companion diagnostics do not enter the legacy validation result or score. `RobotsTxtDTO` accepts absolute HTTP or HTTPS Sitemap URLs, including non-ASCII ones, and keeps its generation/render compatibility behaviors; Stack 2 intentionally adds hard structured-input rejection for control-character injection. The Google profile accepts valid raw Unicode absolute `Sitemap:` URLs and rejects relative, malformed, or `data:` values. An unencoded `#` starts a comment, so a fragment is not part of the URL. `crawl-delay` remains a non-standard compatibility extension rather than RFC or Google behavior.

### Meta robots directives

Use `MetaRobotsBuilder` to compose the comma-separated robots content value or
an escaped `<meta>` element. It keeps `index`/`noindex` and
`follow`/`nofollow` mutually exclusive and deduplicates exact directives.
`add('none')` and `add('all')` replace those four rules, and a later call such as
`index()` splits them: `add('none')->index()` gives `nofollow, index`.
`add()` ignores the case of known rules and splits its text at commas. All text
after `unavailable_after:` belongs to its date, so give that rule last.
`unavailableAfter()` prefixes the supplied string with `unavailable_after:`;
the builder does not validate or normalize a date format. A separate Google
robots-meta diagnostic can report whether the caller supplied evidence that the
directive is recognized.

```php
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;

$noIndexHtml = (new MetaRobotsBuilder())
    ->noIndex()
    ->noFollow()
    ->noArchive()
    ->maxSnippet(50)
    ->toHtml();
echo $noIndexHtml;
```

This input is the restricted-page case in
[`meta-robots-canonical.php`](../../examples/meta-robots-canonical.php). Its
executed HTML output is:

```html
<meta name="robots" content="noindex, nofollow, noarchive, max-snippet:50">
```

The `content` attribute is `noindex, nofollow, noarchive, max-snippet:50`.
Google no longer uses `noarchive`, but other search engines may.

For rules that only one crawler should follow, pass its name. Google reads
`googlebot` and `googlebot-news`. For example, `->toHtml('googlebot-news')` gives
`<meta name="googlebot-news" content="…">`. Such a tag adds to the general `robots`
tag and does not replace it: Google applies the restrictive rules of both, so
`noindex` in `robots` still applies when the `googlebot` tag has `index`.

The same fixture also runs this distinct compatibility call:

```php
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;

$unavailableAfter = (new MetaRobotsBuilder())
    ->noIndex()
    ->noFollow()
    ->maxSnippet(50)
    ->unavailableAfter('31-Dec-2026 23:59:59 GMT');
echo $unavailableAfter->build();
```

It returns `noindex, nofollow, max-snippet:50, unavailable_after:31-Dec-2026
23:59:59 GMT`. The caller chooses a value understood by the target crawler;
the builder prefixes the supplied string without validating or normalizing its
date format.

---

## 11. SEO Metadata Validation Example

The `SeoMetaValidator` allows you to audit generated SEO metadata (arrays or objects) to verify that essential tags and formats are correctly configured. It does not output HTML or throw exceptions for bad SEO data; instead, it returns an aggregated `SeoValidationResultDTO`. This is extremely useful for pre-flight checks, automated tests, or admin dashboard warnings.

The validator natively covers:
* **Title:** Presence, minimum length, maximum length, in characters.
* **Description:** Presence, minimum length, maximum length, in characters.
* **Canonical:** Presence (optional), and absolute HTTP or HTTPS URL format. Non-ASCII URLs are accepted.
* **Robots Conflicts:** Checks if both `index` and `noindex` (or `follow` and `nofollow`) are concurrently set.
* **OpenGraph Missing Fields:** Validates `og:title`, `og:description`, and `og:image` are provided when an OpenGraph context is requested.
* **Twitter Missing Fields:** Validates `card`, `title`, and `description` are provided when a Twitter context is requested.
* **JSON-LD structural validation:** Checks JSON-LD nodes and numeric node lists,
  including `@graph` wrappers and recursive graph nodes, while preserving
  deterministic issue fields.
* **JSON-LD scoped validation:** Performs scoped structural and property-range semantic
  validation only for `Product`, `Offer`, `AggregateOffer`, and `ProductGroup`.
  `ProductGroup` also gets the checks of `Product`, and `AggregateOffer` those of `Offer`.
  JSON-LD can be supplied through the existing `jsonLd`, `json_ld`, `schema`, or
  `schemas` aliases.

The validator does not provide complete Schema.org semantic or lexical proof. In the
current property-range boundaries, non-empty strings shaped as `URL`, `Date`,
`DateTime`, `ItemAvailability`, or `OfferItemCondition` remain accepted
representations; URL/date grammar, enumeration membership, provider-vocabulary
lookup, reachability, and DNS/network checks are not performed. Google
required/recommended properties are not implemented as an eligibility profile, and
Merchant eligibility remains a separate provider boundary.

> **Note:** The validator expects data in an array or object format, typically generated before final HTML string rendering. Invalid `$options` configuration (such as passing a string where an integer is expected) will throw a `SeoInvalidArgumentException`. Normal SEO warnings and errors *do not* throw exceptions.

### Basic Validation

```php
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;
use Maatify\Seo\Validation\Mapper\SeoValidationReportExporter;

$pageMetadata = [
    'title' => 'SEO Validation Example Page',
    'description' => 'Short example description.',
    'canonical' => 'https://example.com/guides/seo-validation',
    'robots' => 'index,follow',
    'openGraph' => [
        'title' => 'SEO Validation Example Page',
        'description' => 'A representative OpenGraph description for this example page.',
        'image' => 'https://cdn.example.com/images/seo-validation.jpg',
    ],
    'twitter' => [
        'card' => 'summary_large_image',
        'title' => 'SEO Validation Example Page',
        'description' => 'A representative Twitter description for this example page.',
    ],
];

$report = SeoValidationReportBuilder::build(
    meta: $pageMetadata,
    context: [
        'page' => 'https://example.com/guides/seo-validation',
        'source' => 'standalone usage example',
    ],
);
$markdown = SeoValidationReportExporter::toMarkdown($report);
echo $markdown;
```

The executed [`seo-validation.php`](../../examples/seo-validation.php) prints
a longer Markdown report. This selected summary is taken from that output:

```text
status=warning  valid=true  score=95  grade=A  warnings=1  errors=0
description_too_short (warning, field: description), deduction: -5
```

### Calculating a Validation Score

Once you have a `SeoValidationResultDTO` from `SeoMetaValidator::validate()`, you can calculate a score from 0 to 100 using the `SeoValidationScoreCalculator`. The score helper does not mutate the original validation result, and does not change the `SeoMetaValidator` behavior.

The default scoring works as follows:
- Starts at 100.
- `error` issues deduct 25 points each.
- `warning` issues deduct 5 points each.
- `info` issues deduct 0 points each.
- The score is clamped to always remain between 0 and 100.

The calculator assigns a letter grade based on the score:
- **A**: 90–100
- **B**: 80–89
- **C**: 70–79
- **D**: 60–69
- **F**: below 60

It also computes an `isHealthy` boolean (defaulting to true if the score is $\ge$ 80), and maps the deductions directly into an array of arrays (`code`, `severity`, `field`, `points`).

```php
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Service\SeoValidationScoreCalculator;

$metaData = [
    'title' => 'Missing Description',
];

// 1. Get the validation result
$result = SeoMetaValidator::validate($metaData);

// 2. Compute the score
$scoreDto = SeoValidationScoreCalculator::score($result);

// 3. Read the score attributes
echo "Score: {$scoreDto->score}\n";           // e.g. 95 (100 - 5 points for missing description warning)
echo "Grade: {$scoreDto->grade}\n";           // e.g. A
echo "Healthy: {$scoreDto->isHealthy}\n";     // true

echo "Errors: {$scoreDto->errorCount}\n";
echo "Warnings: {$scoreDto->warningCount}\n";
echo "Info: {$scoreDto->infoCount}\n";

// Inspect point deductions
foreach ($scoreDto->deductions as $deduction) {
    echo "- Lost {$deduction['points']} points for {$deduction['code']} ({$deduction['severity']}) on field: {$deduction['field']}\n";
}
```

### Validation and Score Presets

Instead of manually building options arrays, you can use the `SeoValidationPreset` helper which provides ready-made options for both validation and scoring. Invalid preset names throw `SeoInvalidArgumentException`. The presets do not mutate external state or use static mutable cache.

* `minimal()`: Does not require canonical. Uses default scoring (errorPenalty 25, warningPenalty 5, infoPenalty 0, healthyMinimumScore 80).
* `standard()`: Requires canonical. Title limits 10-60. Description limits 50-160. Uses default scoring.
* `strict()`: Requires canonical. Title limits 20-60. Description limits 80-155. errorPenalty 30, warningPenalty 10, healthyMinimumScore 90.

```php
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Service\SeoValidationScoreCalculator;
use Maatify\Seo\Validation\Config\SeoValidationPreset;

$metaData = [
    'title' => 'Title Here',
    'description' => 'Description Here',
];

// Returns an independent plain array with 'validationOptions' and 'scoreOptions'
$preset = SeoValidationPreset::standard();
// Or dynamically: $preset = SeoValidationPreset::for('standard');

$result = SeoMetaValidator::validate(
    meta: $metaData,
    options: $preset['validationOptions']
);

$score = SeoValidationScoreCalculator::score(
    result: $result,
    options: $preset['scoreOptions']
);
```

### Validation and Score Options

You can also customize the validator rules by passing an `$options` array as the second argument. Invalid configurations (e.g. non-integers for lengths) will throw a `SeoInvalidArgumentException`.

```php
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Service\SeoValidationScoreCalculator;

$metaData = [
    'title' => 'Perfect Title Length Here',
    'description' => 'This description is long enough to pass the custom validation threshold we set.',
];

$options = [
    'requireCanonical' => true,      // Defaults to false
    'titleMinLength' => 15,          // Defaults to 10
    'titleMaxLength' => 60,          // Defaults to 60
    'descriptionMinLength' => 50,    // Defaults to 50
    'descriptionMaxLength' => 160,   // Defaults to 160
];

$result = SeoMetaValidator::validate($metaData, $options);

// Because 'canonical' is missing and requireCanonical is true,
// a 'missing_canonical' warning will be generated.

// Calculate score with customized penalties:
$scoreOptions = [
    'errorPenalty' => 50,         // Custom: Errors cost 50 points
    'warningPenalty' => 10,       // Custom: Warnings cost 10 points
    'infoPenalty' => 0,           // Custom: Info costs 0 points
    'healthyMinimumScore' => 90,  // Custom: Must score at least 90 to be isHealthy
];

$customScoreDto = SeoValidationScoreCalculator::score($result, $scoreOptions);
```

> **Note:** Providing invalid options (like a string instead of an integer penalty, or a penalty below 0) to `SeoValidationScoreCalculator::score()` will throw a `SeoInvalidArgumentException`. The score helper is strictly framework-neutral and emits no headers, responses, routes, or controllers.

The [`product-seo-audit.php`](../../examples/product-seo-audit.php) fixture
uses this metadata and Product JSON-LD input. The malformed `offers.price`
value is deliberate so the scoped validator can report the bad nested shape:

```php
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\JsonLd\DTO\ProductSchemaDTO;
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;
use Maatify\Seo\Validation\Mapper\SeoValidationReportExporter;

$metaTags = new MetaTagsDTO(
    title: 'Super Widget Pro - Product SEO Audit',
    description: 'A representative product page used to demonstrate the Product SEO audit pipeline.',
    canonicalUrl: 'https://example.com/products/super-widget-pro',
    robots: 'index,follow',
    openGraphTitle: 'Super Widget Pro',
    openGraphDescription: 'The Super Widget Pro is a representative product for this audit.',
    openGraphUrl: 'https://example.com/products/super-widget-pro',
    openGraphType: 'product',
    openGraphImage: 'https://cdn.example.com/images/super-widget-pro.jpg',
    twitterCard: 'summary_large_image',
    twitterTitle: 'Super Widget Pro',
    twitterDescription: 'Product SEO audit example for the Super Widget Pro.',
    twitterImage: 'https://cdn.example.com/images/super-widget-pro-twitter.jpg',
);
$productSchema = new ProductSchemaDTO(
    name: 'Super Widget Pro',
    description: 'The Super Widget Pro is a representative product for SEO auditing.',
    sku: 'WIDGET-PRO-100',
    brandName: 'WidgetCorp',
    additionalProperties: [
        'image' => 'https://cdn.example.com/images/super-widget-pro.jpg',
        'category' => 'Widgets',
        'offers' => [
            '@type' => 'Offer',
            'price' => ['unexpected' => 'shape'],
            'priceCurrency' => 'USD',
            'availability' => 'https://schema.org/InStock',
        ],
    ],
);
$auditInput = $metaTags->jsonSerialize();
$auditInput['jsonLd'] = [$productSchema->jsonSerialize()];
$report = SeoValidationReportBuilder::build(
    meta: $auditInput,
    context: [
        'page' => 'https://example.com/products/super-widget-pro',
        'audit' => 'Product SEO',
        'structuredData' => 'Product JSON-LD',
        'validationPipeline' => 'SeoValidationReportBuilder -> SeoMetaValidator',
    ],
);
$reportData = SeoValidationReportExporter::toArray($report);
$structuredDataFindings = array_filter(
    $reportData['issues'],
    static fn (array $issue): bool => is_string($issue['field']) && str_starts_with($issue['field'], 'jsonLd'),
);
$markdown = SeoValidationReportExporter::toMarkdown($report);
echo $markdown;
```

This selected summary comes from the executed report output:

```text
status=fail  valid=false  score=75  grade=C  warnings=0  errors=1
json_ld_missing_type (error, field: jsonLd.0.offers.price.@type), deduction: -25
```

`isValid` answers whether errors exist; warnings can coexist with a valid
result. The score is a separate configurable calculation. Companion/provider
diagnostics are separate again and do not mutate either value.

### Companion protocol and provider-profile diagnostics

`SeoMetaValidator` handles the package's generic metadata and scoped structured-data checks. Protocol and provider-profile checks are separate calls that return `SeoCompanionValidationResultDTO`; they do not silently change the generic result or score. `SeoMetaValidator::validateWithCompanion()` does not run every profile validator, so select the profiles that match the input and evidence you have.

| Concern | Current profile entry points |
| --- | --- |
| Robots | `Rfc9309RobotsValidator`, `GoogleRobotsTxtValidator`, `GoogleRobotsMetaValidator` |
| Sitemap | `SitemapProtocolValidator`, `GoogleSitemapValidator`, `GoogleImageSitemapValidator`, `GoogleVideoSitemapValidator`, `GoogleNewsSitemapValidator` |
| Canonical and hreflang | `GoogleCanonicalValidator`, `GoogleHreflangClusterValidator` |
| Open Graph | `OpenGraphProtocolValidator` |

Use the matching raw-input or cluster DTO for each profile. Results identify their diagnostic origin/profile and remain distinct from core validation and scoring. These checks are scoped protocol/profile diagnostics; they do not imply remote inspection, complete standards-registry membership, or provider eligibility.

[`protocol-provider-diagnostics.php`](../../examples/protocol-provider-diagnostics.php)
runs representative checks and prints each diagnostic's `code`, `severity`,
`origin`, `profile`, `field`, and `evidence_state`. These exact candidate inputs
and selected validator calls are used by that fixture:

```php
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;
use Maatify\Seo\Validation\DTO\RobotsMetaValidationInputDTO;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\DTO\SitemapImageValidationInputDTO;
use Maatify\Seo\Validation\DTO\SitemapValidationDocumentDTO;
use Maatify\Seo\Validation\DTO\SitemapUrlValidationInputDTO;
use Maatify\Seo\Validation\Service\GoogleCanonicalValidator;
use Maatify\Seo\Validation\Service\GoogleRobotsMetaValidator;
use Maatify\Seo\Validation\Service\GoogleRobotsTxtValidator;
use Maatify\Seo\Validation\Service\GoogleSitemapValidator;
use Maatify\Seo\Validation\Service\OpenGraphProtocolValidator;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;

$context = new SeoValidationContextDTO([
    'robots_meta.unavailable_after_recognizability' => 'unknown',
    'google_sitemap.host_verification' => 'unknown',
]);
$recognizedContext = new SeoValidationContextDTO([
    'robots_meta.unavailable_after_recognizability' => 'recognized',
]);
$unrecognizedContext = new SeoValidationContextDTO([
    'robots_meta.unavailable_after_recognizability' => 'unrecognized',
]);
$robotsInput = new RobotsTxtValidationInputDTO("User-agent: *\nDisallow: *\nCrawl-delay: 2\n");
$robotsMetaInput = new RobotsMetaValidationInputDTO(['unavailable_after:31-Dec-2026 23:59:59 GMT']);
$sitemapDocument = new SitemapValidationDocumentDTO('urlset', [
    new SitemapUrlValidationInputDTO(
        loc: 'https://example.com/guides/seo',
        images: [new SitemapImageValidationInputDTO(loc: 'https://cdn.example.com/images/seo.png')],
    ),
]);

$results = [
    'rfc9309_robots' => (new Rfc9309RobotsValidator())->validate($robotsInput, $context),
    'google_robots_txt' => (new GoogleRobotsTxtValidator())->validate($robotsInput, $context),
    'google_robots_meta_recognized' => (new GoogleRobotsMetaValidator())->validate($robotsMetaInput, $recognizedContext),
    'google_robots_meta_unrecognized' => (new GoogleRobotsMetaValidator())->validate($robotsMetaInput, $unrecognizedContext),
    'google_robots_meta_unknown' => (new GoogleRobotsMetaValidator())->validate($robotsMetaInput, $context),
    'google_sitemap' => (new GoogleSitemapValidator())->validate($sitemapDocument, $context),
    'google_canonical' => (new GoogleCanonicalValidator())->validate('/guides/seo', $context),
    'open_graph' => (new OpenGraphProtocolValidator())->validate([
        'openGraph' => ['title' => 'SEO guide'],
    ], context: $context),
];
```

The table is a selected projection of those fixture results; the same fixture
also executes sitemap-protocol, image-sitemap, and hreflang checks, omitted
from this compact view:

| Input/profile | Returned diagnostic |
| --- | --- |
| RFC 9309 robots, `Disallow: *` | `robots_rfc9309_leading_wildcard_compatibility` / warning / protocol / `rfc9309` |
| Google robots, same raw text | `robots_google_present_path_leading_slash` / warning / provider / `google` |
| `unavailable_after` evidence `recognized` | `robots_meta_unavailable_after_recognizability` / info / evidence state `recognized` |
| `unavailable_after` evidence `unrecognized` | same diagnostic / warning / evidence state `unrecognized` |
| `unavailable_after` evidence `unknown` | same diagnostic / info / evidence state `unknown` |
| Google sitemap host evidence `unknown` | `google_sitemap_host_context` / info / evidence state `unknown` |
| Relative canonical candidate | `canonical_relative_provider_best_practice` / warning |
| Canonical such as `ftp://x/a`, `mailto:a@b.c`, or `https:/example.com`, or with an invalid host or a raw space | `canonical_invalid_url` / warning |
| Open Graph with title only | warnings for missing `og:description`, `og:image`, `og:type`, and `og:url` |

An `openGraph` or `og` array or object, or any of `openGraphTitle`,
`openGraphDescription`, `openGraphImage`, `openGraphType`, and `openGraphUrl`,
starts the Open Graph checks. They then report the missing title, description,
image, type, and URL.

A relative `og:url` or `og:image`, one that is not HTTP or HTTPS, or one that is
not valid, such as one with a raw space, gives `invalid_og_url` or
`invalid_og_image` / warning. The Open Graph protocol defines a URL as a valid URL
that uses `http://` or `https://`.

Each robots.txt validator stops after 1,000 line diagnostics and adds
`robots_google_diagnostics_limit_reached` or
`robots_rfc9309_diagnostics_limit_reached` / info when lines were left unchecked.
Its message names the first unchecked line. The result is then incomplete: the
other lines can hold errors, even when the list has only warnings.

An Open Graph image without alt text gives `missing_og_image_alt` / info. Give the
alt text as `['url' => …, 'alt' => …]`, `og:image:alt`, or `openGraphImageAlt`.
The last two describe one image, so several images need the first form.
`MetaTagsDTO` has no alt text, so its image always gives this diagnostic; to
output the tag, use `OpenGraphBuilder` with `SocialImage::setAlt()`.

`GoogleRobotsMetaValidator` also checks each directive and their combination:

| Directives | Returned diagnostic |
| --- | --- |
| A rule that Google does not document | `robots_meta_unknown_rule` / warning |
| `max-snippet`, `max-video-preview`, or `max-image-preview` without a value that Google accepts | `robots_meta_invalid_value` / warning |
| Rules that conflict, such as `index` with `noindex`, or two different `max-snippet` values | `robots_meta_conflicting_rules` / warning |
| A rule that Google does not use, such as `noarchive` | `robots_meta_rule_unused_by_google` / info |
| `indexifembedded` without `noindex` | `robots_meta_indexifembedded_without_noindex` / warning |
| `unavailable_after` without a value | `robots_meta_unavailable_after_missing` / warning |

Pass one rule per directive. `noindex, nofollow` in one directive gives
`robots_meta_unknown_rule`. Text after the colon of a rule with a value is read as
part of that value, so `unavailable_after: 2030-01-01, noindex` does not count as
`noindex`. It gives `robots_meta_rule_inside_unavailable_after` / warning.

`RobotsMetaValidationInputDTO` also accepts `canonicalUrl` and `pageUrl`. With
both, `noindex` and a canonical URL of another page on the same host give
`robots_meta_noindex_with_other_canonical` / warning, because Google does not
recommend `noindex` as a way to choose the canonical page within one site. A
canonical URL on another host, including a subdomain, gives no warning. Only
absolute URLs are compared. Equivalent spellings of one URL count as the same page:
a different case of the scheme or host, a default port, `.` and `..` segments,
percent-encoding, and user data before the host. A different scheme, trailing slash, query, or fragment does not.

Evidence is supplied by the caller, not discovered by these validators. For
`unavailable_after_recognizability`, allowed values are `recognized`,
`unrecognized`, and `unknown`; `unknown` means evidence is missing and is an
informational diagnostic, not an invented pass or failure. The sitemap sample
has no `SitemapProtocolValidator` diagnostics for its selected candidate; the
Google profile still reports that host verification evidence is unknown. A
profile result is limited to that input and the defined checks for that profile.

The package exposes Google image, video, and news sitemap diagnostics through
`GoogleImageSitemapValidator`, `GoogleVideoSitemapValidator`, and
`GoogleNewsSitemapValidator`. The runnable sample includes the image profile;
the complete entry-point matrix is listed above. Supply the matching candidate
DTOs and evidence when using video/news profiles.

To check that news articles are at most two days old, pass the current time as
evidence, for example `'google_news.reference_time' => date(DATE_ATOM)`. The
validators do not read the clock. The result is the evidence state of
`google_news_freshness_evidence`: `within_window`, `outside_window` / warning, or
`unknown`. It is `unknown` without the reference time, for a missing or invalid
date, and for a date in the future. A date without a time covers the day in every
time zone: it is in the future only before the day starts anywhere, and
`outside_window` only when the day is too old everywhere. `google_news.freshness`
evidence for one article takes precedence, unless it is `unknown`; then the
validator uses the reference time.

---

## 12. Existing SitemapGeneratorService Example

The core `SitemapGeneratorService` remains available. It is responsible for orchestrating sitemap generation logic and returning structured DTOs (`SitemapGenerationResultDTO`), which represents a structural abstraction over the XML data.

The core service outputs objects intended for further processing or structured output handling, while the `SitemapXmlStringRenderer` (demonstrated above) is specifically a presentation-layer helper designed to quickly output standard XML strings for web consumption.

`generateUrlSitemap()` accepts strict `SitemapUrlDTO` entries and preserves their alternates, images, videos, and news children. For the same DTO URL entries, its `result->xml` uses the same canonical serialization and matches `SitemapXmlStringRenderer` output; the generator remains typed-DTO-only while the Web renderer also supports raw associative URL entries. `generateSitemapIndex()` likewise remains limited to shared sitemap-index DTOs.

```php
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;

$generator = new SitemapGeneratorService();

$urls = [
    new SitemapUrlDTO('https://example.com/generated-1'),
    new SitemapUrlDTO('https://example.com/generated-2'),
];

// Returns a SitemapGenerationResultDTO containing structured XML content.
$result = $generator->generateUrlSitemap($urls);

// You must take the result output and stream it or respond with it in your host application controller.
// The service itself does not emit an HTTP response.
$xmlContent = $result->xml;
echo $xmlContent;
```

For those two entries, the executed service's `result->xml` is:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/generated-1</loc></url><url><loc>https://example.com/generated-2</loc></url></urlset>
```

---

## 13. Recommended Host Application Usage

The Maatify SEO library is designed to integrate cleanly into any PHP framework without introducing hard dependencies on the framework itself.

### Plain PHP
Use the provided builders or renderers directly within your PHP views.

```php
<?php
// my-page.php
require 'vendor/autoload.php';
$builder = (new \Maatify\Seo\Page\Builder\FluentSeoBuilder())->title('Plain PHP');
?>
<!DOCTYPE html>
<html>
<head>
    <?= $builder->render() ?>
</head>
<body>
    <h1>Hello World</h1>
</body>
</html>
```

### Slim Framework
Instantiate a builder within your route handler and pass the rendered string to your template.

```php
$app->get('/products/{id}', function ($request, $response, $args) {
    // 1. Fetch product data
    // 2. Build SEO output
    $seoHtml = (new \Maatify\Seo\Page\Builder\FluentSeoBuilder())
        ->title('Slim Product')
        ->render();

    // 3. Render template
    // This assumes a generic template rendering engine integration
    return $this->get('view')->render($response, 'product.twig', [
        'seoHtml' => $seoHtml
    ]);
});
```

### Laravel
Construct the SEO logic in your controllers or dedicated view composers and pass the resulting string to Blade.

```php
class ProductController extends Controller {
    public function show($id) {
        $builder = (new \Maatify\Seo\Page\Builder\FluentSeoBuilder())
            ->title('Laravel Product');

        return view('product', ['seoHtml' => $builder->render()]);
    }
}
```

In your Blade layout (`product.blade.php`):
```blade
<head>
    {!! $seoHtml !!}
</head>
```

### Template Rendering Tips
Always pass the pre-rendered HTML string (or the `SeoHeadHtmlDTO`) to your templating engine (like Twig, Blade, or Smarty) for output, avoiding calling the builder methods directly within the template files whenever possible. Keep the construction logic in the controller.

### Metadata orchestration with `MetaGeneratorService`

`MetaGeneratorService` turns Host-supplied page defaults and the active SEO override for an entity/language into a `MetaTagsDTO`. Missing active overrides leave the defaults in place. When configured with a Host implementation of `HostUrlGeneratorInterface`, it can use the Host-generated entity URL if the command has no non-blank explicit canonical. The Host owns route and URL policy; the service contract documents exact precedence, fallback, exception, and output semantics.

This input is the override-present case in
[`seo-override-meta-generation.php`](../../examples/seo-override-meta-generation.php).
The runnable fixture configures in-memory override services and a Host URL
generator before executing it; here those configured services are represented
by `$overrideCommandService` and `$metaGeneratorService`.

```php
use Maatify\Seo\Metadata\Command\GenerateMetaTagsCommand;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;

$hostProduct = [
    'id' => '42',
    'name' => 'Super Widget Pro',
    'description' => 'Default product description loaded from the Host product record.',
    'slug' => 'super-widget-pro',
];

$overrideCommandService->create(new CreateSeoOverrideCommand(
    entityType: 'product',
    entityId: '42',
    languageId: 1,
    metaTitle: 'Manual Product Title | Example Store',
    metaDescription: 'Manual product description supplied by the SEO override workflow.',
));

$metaTags = $metaGeneratorService->generate(new GenerateMetaTagsCommand(
    entityType: 'product',
    entityId: $hostProduct['id'],
    languageId: 1,
    defaultTitle: $hostProduct['name'],
    defaultDescription: $hostProduct['description'],
    slug: $hostProduct['slug'],
    canonicalUrl: 'https://example.com/products/super-widget-pro',
));
$selectedMeta = array_intersect_key(
    $metaTags->jsonSerialize(),
    array_flip(['title', 'description', 'canonical_url', 'robots', 'open_graph_title', 'twitter_title']),
);
echo json_encode($selectedMeta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

// $metaTags is a MetaTagsDTO ready for a package renderer or Host template.
```

These are selected fields from the serialized `MetaTagsDTO` returned for that
input; the fixture prints the complete DTO:

```json
{
  "title": "Manual Product Title | Example Store",
  "description": "Manual product description supplied by the SEO override workflow.",
  "canonical_url": "https://example.com/products/super-widget-pro",
  "robots": "index,follow",
  "open_graph_title": "Manual Product Title | Example Store",
  "twitter_title": "Manual Product Title | Example Store"
}
```

The Host first loads the product through its own repository/service; the
`$hostProduct` fixture stands in for that already-loaded record. The package
does not perform this entity lookup. It receives the Host's defaults and slug,
queries the active override, and uses the explicit canonical supplied in the
command. See the maintained [MetaGeneratorService contract](../SEO/library/META_GENERATOR_SERVICE_CONTRACT.md)
for complete precedence, fallback, exception, and output semantics and the
[SEO_PACKAGE_REFERENCE.md](../../SEO_PACKAGE_REFERENCE.md) for the package-level
contract.

With no active override, the example keeps `Default Article Title` and
`Default article description used by the fallback path.` and obtains
`https://example.com/en/article/seo-library-integration` from the Host URL
generator. The executed fallback call uses these exact values:

```php
$fallbackMeta = $metaGeneratorService->generate(new GenerateMetaTagsCommand(
    entityType: 'article',
    entityId: '99',
    languageId: 1,
    defaultTitle: 'Default Article Title',
    defaultDescription: 'Default article description used by the fallback path.',
    slug: 'seo-library-integration',
));
$selectedFallback = array_intersect_key(
    $fallbackMeta->jsonSerialize(),
    array_flip(['title', 'description', 'canonical_url', 'robots']),
);
echo json_encode($selectedFallback, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

Its selected serialized result is:

```json
{
  "title": "Default Article Title",
  "description": "Default article description used by the fallback path.",
  "canonical_url": "https://example.com/en/article/seo-library-integration",
  "robots": "index,follow"
}
```

Only `SeoNotFoundException` from the override lookup is treated as absence;
other failures propagate. See the narrower maintained contract for exact trim,
blank, fallback, and exception rules.

### Page presets

Page preset factories are package-provided composition helpers. They combine metadata, canonical/robots values, social tags, JSON-LD schemas, and ready-to-render head HTML into a `SeoPagePresetOutputDTO`; they do not choose Host routes or own business lifecycle policy.

```php
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;

$preset = EcommerceSeoPresetFactory::productDetail(
    'Super Cool T-Shirt - MySite',
    'Buy this super cool t-shirt.',
    [
        'name' => 'Super Cool T-Shirt',
        'image' => ['https://example.com/tshirt.png'],
        'description' => 'A very nice t-shirt.',
        'sku' => 'TSHIRT-001',
        'price' => '19.99',
        'currency' => 'USD',
        'availability' => 'https://schema.org/InStock',
    ],
    [
        'canonicalUrl' => 'https://example.com/product/tshirt',
        'imageUrl' => 'https://example.com/tshirt.png',
        'siteName' => 'MySite',
    ],
);

$metaTags = $preset->metaTags;
$schemas = $preset->schemas;
$headHtml = $preset->html;
```

`SeoPagePresetOutputDTO` serializes these top-level fields: `meta_tags`,
`canonical_url`, `robots`, `social_tags`, `social_html`, `schemas`, and `html`.
The following selected serialized values are flattened from the exact input
above; the runnable example prints the full nested DTO:

```json
{
  "meta_tags": {
    "title": "Super Cool T-Shirt - MySite",
    "description": "Buy this super cool t-shirt.",
    "canonical_url": "https://example.com/product/tshirt",
    "robots": "index, follow",
    "open_graph_type": "product",
    "open_graph_image": "https://example.com/tshirt.png",
    "twitter_card": "summary_large_image",
    "twitter_image": "https://example.com/tshirt.png"
  },
  "canonical_url": "https://example.com/product/tshirt",
  "robots": "index, follow",
  "social_tags[0]": {"name":"og:title","content":"Super Cool T-Shirt - MySite","attribute":"property"},
  "social_tags[9]": {"name":"twitter:image","content":"https://example.com/tshirt.png","attribute":"name"},
  "schemas[0]": {
    "@context":"https://schema.org",
    "@type":"Product",
    "name":"Super Cool T-Shirt",
    "description":"Buy this super cool t-shirt.",
    "url":"https://example.com/product/tshirt",
    "sku":"TSHIRT-001",
    "offers":{"@type":"Offer","priceCurrency":"USD","price":"19.99","availability":"https://schema.org/InStock"},
    "image":["https://example.com/tshirt.png"]
  }
}
```

`SeoPagePresetFactory` also provides generic, product, category, article, home,
and breadcrumb composition. `ContentSeoPresetFactory` covers article,
blog-post, news-article, tag, and author pages; `LocalBusinessSeoPresetFactory`
covers business-home, location, service, and contact pages. Ecommerce presets
include product detail, category listing, search results, brand, and offer
pages. Presets accept package options for canonical, robots, social metadata,
breadcrumbs, and extra schemas. The last breadcrumb may have a `null` `url`, which
omits its `item`; Google then uses the URL of the page.

The `type` of an article preset is `Article`, `BlogPosting`, or `NewsArticle`, and any other
type throws `SeoInvalidArgumentException`. For another type, such as `TechArticle`, use
`SeoPagePresetFactory::generic()` and pass your own schema in `extraSchemas`.

Product presets set `og:type` to `product`. The [Open Graph protocol](https://ogp.me/#types)
does not define this type, but Pinterest [requires](https://developers.pinterest.com/docs/web-features/product-rich-pins/)
`product` or `og:product` when product Rich Pins use Open Graph. To use only types from the protocol, pass
`'openGraphType' => 'website'`.

`social_html` and `html` are newline-separated rendered strings. The runnable
[`seo-page-presets.php`](../../examples/seo-page-presets.php) prints their full
values along with the complete `social_tags` list. The preset composes from
Host-supplied page data; the Host chooses the route and delivers the result.

### Page rendering orchestration

Use `SeoPageRenderService` when a Host wants a single service call to combine `MetaGeneratorService` output with supplied JSON-LD schemas and optional breadcrumb data. A `RenderSeoPageCommand` carries Host entity identifiers and defaults plus those inputs. `render()` returns a `SeoPagePayloadDTO` containing `MetaTagsDTO` and generated schema DTOs; it does not return an HTTP response or write template output. A `SeoHeadHtmlRenderer` can render that payload after composition.

`RenderSeoPageCommand::$schemas` accepts values that implement `JsonSerializable`. A `JsonLdBuilderInterface` builder does not implement `JsonSerializable` and cannot be passed directly; materialize its array and wrap it in a `JsonLdSchemaDTO` before passing it to the command.

The executed fixture constructs `$seoPageRenderService` with an empty in-memory
override repository, `SchemaGeneratorService`, and a Host URL generator that
maps this page to `https://example.com/en/page/about`.

```php
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\DTO\WebPageSchemaDTO;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;

$productSchemaBuilder = (new ProductJsonLdBuilder())->setName('Example Product');
$productSchema = new JsonLdSchemaDTO($productSchemaBuilder->toArray());
// A single serializable schema can be passed as schemas: [$productSchema].

$payload = $seoPageRenderService->render(new RenderSeoPageCommand(
    entityType: 'page',
    entityId: '42',
    languageId: 1,
    defaultTitle: 'About Example.com',
    defaultDescription: 'Learn how Example.com helps teams publish discoverable content.',
    slug: 'about',
    robots: 'index,follow',
    schemas: [
        $productSchema,
        new WebPageSchemaDTO(
            name: 'About Example.com',
            url: 'https://example.com/en/page/about',
            description: 'Learn how Example.com helps teams publish discoverable content.',
        ),
    ],
));

$headHtml = (new SeoHeadHtmlRenderer())->renderPayload($payload);
echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

The executed [`seo-page-render.php`](../../examples/seo-page-render.php) returns
this serialized payload for the exact command above:

```json
{
  "meta_tags": {
    "title": "About Example.com",
    "description": "Learn how Example.com helps teams publish discoverable content.",
    "canonical_url": "https://example.com/en/page/about",
    "robots": "index,follow",
    "open_graph_title": "About Example.com",
    "open_graph_description": "Learn how Example.com helps teams publish discoverable content.",
    "open_graph_url": "https://example.com/en/page/about",
    "twitter_title": "About Example.com",
    "twitter_description": "Learn how Example.com helps teams publish discoverable content.",
    "open_graph_type": null,
    "open_graph_image": null,
    "twitter_card": null,
    "twitter_image": null
  },
  "schemas": [
    {
      "@context": "https://schema.org",
      "@graph": [
        {"@type":"Product","name":"Example Product"},
        {"@type":"WebPage","name":"About Example.com","url":"https://example.com/en/page/about","description":"Learn how Example.com helps teams publish discoverable content."}
      ]
    }
  ],
  "redirect_decision": null,
  "sitemap_xml": null
}
```

The Product builder is materialized as
`new JsonLdSchemaDTO($productSchemaBuilder->toArray())` before it enters
`RenderSeoPageCommand::$schemas`, which accepts `JsonSerializable` values.
`JsonLdBuilderInterface` builders themselves are not `JsonSerializable` and
cannot be passed directly. The service composes the package payload; the Host
renders/places it and sends the HTTP response.

The renderer is a presentation step over the service payload. Use the lower-level builders and renderers directly when the Host needs a custom composition. Optional redirect resolution returns a domain redirect decision for the Host to apply; the Host still delivers the HTTP response.

### Canonical URLs and hreflang

`CanonicalUrlBuilder` assembles a URL from an optional base, path, and query parameters and can render a canonical link tag. `HreflangLinkBuilder` composes alternate links and `HreflangLinkRenderer` renders them as HTML. These are generation helpers; use separate validation profiles when checking a canonical candidate or a supplied hreflang cluster.

The canonical input below is the filtered-query case from
[`meta-robots-canonical.php`](../../examples/meta-robots-canonical.php); the
hreflang inputs match [`hreflang-generation.php`](../../examples/hreflang-generation.php).

```php
use Maatify\Seo\Hreflang\Builder\HreflangLinkBuilder;
use Maatify\Seo\Hreflang\Mapper\HreflangLinkRenderer;
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;

$canonical = (new CanonicalUrlBuilder('https://example.com'))
    ->setPath('/blog')
    ->setQueryParams(['page' => 3, 'sort' => 'recent', 'session_id' => '123456'])
    ->preserveQueryParams(['page', 'sort'])
    ->toHtml();

$builder = new HreflangLinkBuilder();
$builder->add('en', 'https://example.com/en/page');
$builder->add('en-US', 'https://example.com/en-us/page');
$builder->add('en-GB', 'https://example.com/en-gb/page');
$builder->add('fr', 'https://example.com/fr/page');
$builder->xDefault('https://example.com/en/page');

$links = $builder->all();
$hreflangHtml = (new HreflangLinkRenderer())->render($links);
echo $canonical;
echo $hreflangHtml;
```

The filtered canonical call returns this escaped link:

```html
<link rel="canonical" href="https://example.com/blog?page=3&amp;sort=recent">
```

The hreflang renderer returns these links for the exact inputs above:

```html
<link rel="alternate" hreflang="en" href="https://example.com/en/page">
<link rel="alternate" hreflang="en-US" href="https://example.com/en-us/page">
<link rel="alternate" hreflang="en-GB" href="https://example.com/en-gb/page">
<link rel="alternate" hreflang="fr" href="https://example.com/fr/page">
<link rel="alternate" hreflang="x-default" href="https://example.com/en/page">
```

`CanonicalUrlBuilder` joins the optional base and path, removes null query
values, and emits a canonical link tag with the query value HTML-escaped.
`HreflangLinkBuilder` exposes normalized `HreflangLinkDTO` objects, and
`HreflangLinkRenderer` renders them. `GoogleCanonicalValidator` and
`GoogleHreflangClusterValidator` return separate companion diagnostics. The
hreflang profile checks its defined lexical, URL, self-reference, reciprocity,
and alternate-set boundaries; it does not establish ISO registry membership.
Syntactically valid tags with a three-letter language, such as `fil`, or a numeric
region, such as `es-419`, give `hreflang_tag_unsupported_by_google`, because
Google supports only two-letter codes. The reserved regions `EU`, `UN`, and `UK`
give `hreflang_region_ignored_by_google`; the United Kingdom is `GB`. The builder
still generates all of these tags.
Generation alone does not assert that a cluster passes validation.

A file without HTML, such as a PDF, needs these links in the HTTP `Link` header.
`toLinkHeader()` on both builders returns the value, and the Host sends it:

```php
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;

$value = (new CanonicalUrlBuilder('https://www.example.com/downloads/white-paper.pdf'))->toLinkHeader();
// <https://www.example.com/downloads/white-paper.pdf>; rel="canonical"
```

It percent-encodes non-ASCII characters, `<`, `>`, and `"` after the host. It
throws `SeoInvalidArgumentException` for an invalid URL, such as one that is not
absolute HTTP or HTTPS or has a space or control character, and for a host that is
not ASCII (Punycode).

URL generation is not semantic selection or validation: the Host chooses which
page URL is canonical. The separate profiles diagnose the supplied candidate
or cluster, and neither profile proves ISO registry membership or guarantees a
search engine will honor the declarations.

### Admin-domain utilities

The package's Admin types are domain operations and data helpers, not an Admin application. `AdminRedirectCommandService` and `AdminRedirectQueryService` create, update, retrieve, list, and delete redirect records; `AdminSeoOverrideCommandService` and `AdminSeoOverrideQueryService` provide corresponding override operations. Redirect decisions and configured status values are domain data for the Host to apply to its HTTP response. Redirect records are independent of slug lifecycle; the Host decides when a route change should create a redirect.

`SerpPreviewFactory` and `SocialPreviewFactory` can consume a preset or `MetaTagsDTO` and return preview DTOs with missing-field warnings. `SeoMetadataExporter` serializes override and redirect data; `SeoMetadataImporter` validates JSON/array payloads and supports dry runs. The executable preview and import/export walkthroughs below show the exact fixture inputs beside selected output.

Supply the package repository implementations only when the importer is intended to write those sections; an unconfigured importer can still validate and run a dry run.

The Host owns Admin UI, routes, controllers, authentication, permissions, and workflow. It chooses which service results to display, when to invoke writes, and how to map domain outcomes to HTTP behavior.

#### Admin CRUD calls and returned values

The Admin services accept Admin command DTOs and return identifiers, `void`, Admin DTOs, or lists of Admin DTOs. Their repository wiring is shown in [Admin-domain integration](INTEGRATION_GUIDE.md#124-admin-domain-integration); the calls below use those `Admin*Service` APIs directly.

```php
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\UpdateAdminRedirectCommand;

$redirectId = $adminRedirectCommands->create(new CreateAdminRedirectCommand(
    entityType: 'admin-example',
    languageId: 1,
    requestedSlug: '/admin-old-path',
    targetEntityType: 'product',
    targetEntityId: '42',
)); // int

$adminRedirectCommands->update(new UpdateAdminRedirectCommand(
    id: $redirectId,
    targetEntityType: 'product',
    targetEntityId: '43',
    httpStatus: 301,
)); // void

$redirect = $adminRedirectQueries->getActiveByRequestedSlug('admin-example', 1, '/admin-old-path'); // AdminRedirectDTO
$redirects = $adminRedirectQueries->listByEntity('admin-example', 1); // list<AdminRedirectDTO>
$adminRedirectCommands->softDelete($redirectId); // void
$deleted = $adminRedirectQueries->getById($redirectId); // DTO remains queryable; isDeleted is true
$adminRedirectCommands->hardDelete($redirectId); // void; physical deletion
```

`httpStatus` accepts these values:

| Status | Use |
|---|---|
| `301` (default) | The page moved permanently. |
| `302` | The page moved for a limited time. The old URL can stay in search results. |
| `307` | Like `302`, but the client must repeat the request with the same method, such as `POST`. |
| `410` | The page is gone. It needs no target. |

Google treats `307` like `302`, and `308` like `301` ([HTTP status codes](https://developers.google.com/crawling/docs/troubleshooting/http-status-codes)). The package rejects `303`, `308`, and every other status with `SeoInvalidArgumentException`. `RedirectManagerService` has `recordPermanentRedirect()`, `recordTemporaryRedirect()`, and `recordGoneRedirect()`.

The serialized `AdminRedirectDTO` after the update has this shape; the runnable example assigns ID `2` because its deterministic in-memory fixture already created one redirect:

```json
{
  "id": 2,
  "entity_type": "admin-example",
  "language_id": 1,
  "requested_slug": "/admin-old-path",
  "target_entity_type": "product",
  "target_entity_id": "43",
  "http_status": 301,
  "is_deleted": false,
  "created_at": "2026-09-08T12:00:00+00:00",
  "deleted_at": null
}
```

`listByEntity()` defaults to active rows; pass `includeDeleted: true` to include soft-deleted redirects. `getById()` can still return a soft-deleted record and reports `isDeleted: true`. Both delete calls return `void`, but their failure cases differ: `softDelete()` throws `SeoNotFoundException` for a missing or already soft-deleted redirect, while `hardDelete()` physically deletes either an active or soft-deleted redirect and throws only when the row is missing or already hard-deleted. `update()` on a soft-deleted redirect also throws `SeoNotFoundException`. After `hardDelete()`, `getById()` throws `SeoNotFoundException`. A duplicate identity is a persistence conflict and, with the PDO adapter, the repository maps the database integrity error to `SeoCodeAlreadyExistsException`. The Host decides whether these outcomes become an Admin validation message, API response, or another UI state. The runnable [`redirect-management.php`](../../examples/redirect-management.php) uses an in-memory fixture for Admin method behavior; it is not evidence of PDO persistence, which is verified separately in the integration guide.

For SEO overrides, `AdminSeoOverrideCommandService::create(SeoOverride\Management\Command\CreateSeoOverrideCommand)` returns an integer ID, `AdminSeoOverrideQueryService::getActiveForEntity()` returns `AdminSeoOverrideDTO`, and `update(SeoOverride\Management\Command\UpdateSeoOverrideCommand)` returns `void`; query again to observe the updated fields:

```php
use Maatify\Seo\SeoOverride\Management\Command\CreateSeoOverrideCommand as AdminCreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Command\UpdateSeoOverrideCommand as AdminUpdateSeoOverrideCommand;

$overrideId = $adminOverrideCommandService->create(new AdminCreateSeoOverrideCommand(
    entityType: 'product',
    entityId: '42',
    languageId: 1,
    metaTitle: 'Manual Product Title | Example Store',
    metaDescription: 'Manual product description supplied by the SEO override workflow.',
)); // int
$override = $adminOverrideQueryService->getActiveForEntity('product', '42', 1); // AdminSeoOverrideDTO
$adminOverrideCommandService->update(new AdminUpdateSeoOverrideCommand(
    id: $overrideId,
    metaTitle: 'Updated Product Title | Example Store',
    metaDescription: 'Updated product description supplied by the Admin SEO override workflow.',
)); // void
$updatedOverride = $adminOverrideQueryService->getById($overrideId);
```

The updated Admin DTO is:

```json
{
  "id": 1,
  "entity_type": "product",
  "entity_id": "42",
  "language_id": 1,
  "meta_title": "Updated Product Title | Example Store",
  "meta_description": "Updated product description supplied by the Admin SEO override workflow.",
  "is_deleted": false,
  "created_at": "2026-09-08T12:00:00+00:00",
  "updated_at": "2026-09-08T12:05:00+00:00",
  "deleted_at": null
}
```

`isDeleted` is derived from `deletedAt !== null`. `MetaGeneratorService` does not consume this Admin DTO: it later queries the active stored row through `SeoOverrideQueryService` and combines it with Host-supplied metadata. The [`seo-override-meta-generation.php`](../../examples/seo-override-meta-generation.php) example runs Admin create/query/update and then shows the Shared metadata-generation result.

#### Redirect resolution

`RedirectManagerService` resolves redirect records independently of entity slug changes. The Host supplies the route values for the current request; SEO returns a `RedirectDecisionDTO` for the Host to apply. SEO does not generate slugs, keep their history, or infer redirects from slug changes. A target URL is returned only when the Host URL generator is configured.

```php
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;

$decision = $redirectManagerService->resolve(new ResolveRedirectCommand(
    entityType: 'product',
    languageId: 1,
    requestedSlug: 'widget-pro',
    requestedPath: '/products/widget-pro',
));

echo json_encode($decision, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

The Host owns entity and route lifecycle, decides when to create a redirect record, and sends the returned HTTP status and `Location` response. The runnable [`redirect-management.php`](../../examples/redirect-management.php) demonstrates Redirect CRUD and resolution without slug lifecycle storage.

#### SEO override DTO and resolution

The override command/query services create and retrieve values such as this
serialized `SeoOverrideDTO` from the runnable fixture:

The fixture's in-memory repository assigns id `1` and the fixed
`2026-09-08T12:00:00+00:00` created/updated timestamps shown in the result.

```php
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;

$overrideId = $overrideCommandService->create(new CreateSeoOverrideCommand(
    entityType: 'product',
    entityId: '42',
    languageId: 1,
    metaTitle: 'Manual Product Title | Example Store',
    metaDescription: 'Manual product description supplied by the SEO override workflow.',
));
$activeOverride = $overrideQueryService->getActiveForEntity('product', '42', 1);
echo json_encode($activeOverride, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

```json
{
  "id": 1,
  "entity_type": "product",
  "entity_id": "42",
  "language_id": 1,
  "meta_title": "Manual Product Title | Example Store",
  "meta_description": "Manual product description supplied by the SEO override workflow.",
  "created_at": "2026-09-08T12:00:00+00:00",
  "updated_at": "2026-09-08T12:00:00+00:00",
  "deleted_at": null
}
```

`MetaGeneratorService` queries the active override for the same entity and
language and combines it with Host-supplied defaults. Its full resulting
`MetaTagsDTO` is shown under [metadata orchestration](#metadata-orchestration-with-metageneratorservice).

#### Admin previews

`SerpPreviewFactory` and `SocialPreviewFactory` take a metadata array, DTO, or
preset and return `SerpPreviewDTO` / `SocialPreviewDTO` data. The following
inputs are copied from the runnable [`admin-previews.php`](../../examples/admin-previews.php)
fixture. Its two separately printed DTOs are combined below only to place the
selected fields side by side:

```php
use Maatify\Seo\Preview\Factory\SerpPreviewFactory;
use Maatify\Seo\Preview\Factory\SocialPreviewFactory;

$serpPreview = SerpPreviewFactory::fromArray([
    'title' => 'My Page Title - Example',
    'description' => 'This is the description that will show up in search engine results.',
    'url' => 'https://example.com/my-page',
    'robots' => 'index, follow',
]);
$serpData = $serpPreview->toArray();

$socialPreview = SocialPreviewFactory::fromArray([
    'title' => 'My Social Media Title',
    'description' => 'A catchy description for Facebook, LinkedIn, etc.',
    'url' => 'https://example.com/my-page',
    'image_url' => 'https://example.com/social-share.jpg',
    'site_name' => 'My Example Site',
    'twitter_card' => 'summary_large_image',
]);
$socialData = $socialPreview->toArray();
echo json_encode([
    'serp_preview' => $serpData,
    'social_preview' => $socialData,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

```json
{
  "serp_preview": {
    "title": "My Page Title - Example",
    "description": "This is the description that will show up in search engine results.",
    "url": "https://example.com/my-page",
    "display_url": "example.com/my-page",
    "robots": "index, follow",
    "warnings": [],
    "score": null,
    "status": null
  },
  "social_preview": {
    "title": "My Social Media Title",
    "description": "A catchy description for Facebook, LinkedIn, etc.",
    "image_url": "https://example.com/social-share.jpg",
    "url": "https://example.com/my-page",
    "type": "website",
    "site_name": "My Example Site",
    "twitter_card": "summary_large_image",
    "warnings": []
  }
}
```

These are preview data and warnings for a Host Admin screen to present. They
are not a framework UI, a live search result, or a promise about how an
external service displays the page.

#### Metadata import/export

`SeoMetadataExporter` emits a versioned JSON-compatible DTO with `schema_version`,
`exported_at`, and a `data` object containing `seo_overrides`, `redirects`, and
only those SEO-owned sections. The executable [`import-export.php`](../../examples/import-export.php)
uses these exact inputs and passes the emitted JSON to the importer. No CSV
format is exposed by this example.

```php
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataExporter;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataImporter;

$seoOverrides = [[
    'entity_type' => 'product',
    'entity_id' => '123',
    'language_id' => 1,
    'meta_title' => 'Custom Product Title',
    'meta_description' => 'A custom description for product 123.',
]];
$redirects = [[
    'entity_type' => 'product',
    'language_id' => 1,
    'requested_slug' => 'old-product-page',
    'target_entity_type' => 'product',
    'target_entity_id' => '123',
    'http_status' => 301,
]];

$exporter = new SeoMetadataExporter();
$exportDto = $exporter->export($seoOverrides, $redirects);
$exportJson = json_encode($exportDto->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
$importer = new SeoMetadataImporter(null, null);
$importResult = $importer->importJson($exportJson, true);
echo $exportJson;
echo json_encode($importResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
```

The stable data portion of the executed example's export is:

```json
{
  "schema_version": "2.0",
  "data": {
    "seo_overrides": [{
      "entity_type": "product",
      "entity_id": "123",
      "language_id": 1,
      "meta_title": "Custom Product Title",
      "meta_description": "A custom description for product 123."
    }],
    "redirects": [{
      "entity_type": "product",
      "language_id": 1,
      "requested_slug": "old-product-page",
      "target_entity_type": "product",
      "target_entity_id": "123",
      "http_status": 301
    }]
  }
}
```

`exported_at` is generated at runtime, so its timestamp varies. The same
execution returns this dry-run summary and serialized result:

```text
Dry Run Status: Enabled
Created Items: 2
Updated Items: 0
Failed Items: 0
Errors Count: 0
```

```json
{
  "created": 2,
  "updated": 0,
  "skipped": 0,
  "failed": 0,
  "errors": [],
  "dry_run": true
}
```

A dry run validates and counts but does not persist. For writes, supply the
package repositories; the Host still decides when to invoke the import and how
to expose its result.

---

## 14. Common Mistakes

When implementing the Maatify SEO library, ensure you adhere strictly to the following guidelines:

*   **Do not output HTTP responses directly from the library.** All SEO services and helpers return strings or DTOs. The host application must format the final HTTP response (e.g., managing the `Content-Type: application/xml` header for sitemaps).
*   **Do not embed routing or controller logic.** Route mapping belongs exclusively within the host app.
*   **Do not hardcode framework dependencies.** Do not attempt to use `Illuminate\Support` or `Symfony\Component\HttpFoundation` inside the core library. Ensure integration points use standard PHP functionality or provided contracts.
*   **Do not commit `composer.lock`.** As a library package, `composer.lock` should not be tracked to allow proper dependency resolution in host environments.
*   **Do not rely on the `spatie/schema-org` package unless installed.** The library does not enforce this package as a required dependency. The provided adapter checks for class existence before relying on the object methods, allowing the host application to opt-in independently.

### Single validation report

`SeoValidationReportBuilder::build()` runs the existing metadata validator and score calculator and returns `SeoValidationReportDTO`. This exact input is used by the runnable [`seo-validation.php`](../../examples/seo-validation.php) example:

```php
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;

$report = SeoValidationReportBuilder::build(
    meta: ['title' => '', 'description' => 'Short'],
    context: [
        'url' => 'https://example.com/products/42',
        'entityType' => 'product',
        'entityId' => 42,
        'source' => 'admin-audit',
    ],
);
```

The DTO's exact JSON serialization follows. The keys are snake_case because `SeoValidationReportDTO::jsonSerialize()` delegates to `toArray()`:

```json
{
  "is_valid": false,
  "is_healthy": false,
  "score": 70,
  "grade": "C",
  "error_count": 1,
  "warning_count": 1,
  "info_count": 0,
  "issues": [
    {"code": "missing_title", "severity": "error", "message": "Meta title is required.", "field": "title"},
    {"code": "description_too_short", "severity": "warning", "message": "Description is shorter than the recommended length.", "field": "description"}
  ],
  "errors": [
    {"code": "missing_title", "severity": "error", "message": "Meta title is required.", "field": "title"}
  ],
  "warnings": [
    {"code": "description_too_short", "severity": "warning", "message": "Description is shorter than the recommended length.", "field": "description"}
  ],
  "info": [],
  "deductions": [
    {"code": "missing_title", "severity": "error", "field": "title", "points": 25},
    {"code": "description_too_short", "severity": "warning", "field": "description", "points": 5}
  ],
  "context": {
    "url": "https://example.com/products/42",
    "entityType": "product",
    "entityId": 42,
    "source": "admin-audit"
  },
  "summary": {"status": "fail", "message": "SEO validation failed."}
}
```

Here `isValid` is false because one error exists; `isHealthy` is false because the score is below the default healthy threshold. The warning remains a returned diagnostic and contributes a five-point deduction; it does not throw. `context` is carried through as provided. `toArray()` returns this same snake_case shape, and `SeoValidationReportExporter::toJson($report)` JSON-encodes the same DTO data using pretty, unescaped slash/Unicode defaults. It is the JSON representation above, not a separate report schema.

`toSummaryArray()` deliberately uses camelCase keys and omits issue detail:

```json
{
  "isValid": false,
  "isHealthy": false,
  "score": 70,
  "grade": "C",
  "errorCount": 1,
  "warningCount": 1,
  "infoCount": 0,
  "status": "fail",
  "message": "SEO validation failed."
}
```

`toMarkdown()` returns the following executed text for that same report:

```markdown
# SEO Validation Report

## Summary
- Status: fail
- Message: SEO validation failed.
- Score: 70
- Grade: C
- Valid: false
- Healthy: false
- Errors: 1
- Warnings: 1
- Info: 0

## Issues

### Errors
- missing_title (field: title): Meta title is required.

### Warnings
- description_too_short (field: description): Description is shorter than the recommended length.

### Info
- None

## Deductions
- missing_title (error, field: title): -25 points
- description_too_short (warning, field: description): -5 points

## Context
- url: https://example.com/products/42
- entityType: product
- entityId: 42
- source: admin-audit
```

Invalid `validationOptions` or `scoreOptions` throw `SeoInvalidArgumentException`; ordinary missing/short content returns issue records. The builder does not mutate input metadata or emit HTTP output. JSON encoding failure from the exporter also throws `SeoInvalidArgumentException`.

### Batch report

`SeoValidationBatchReportBuilder::build()` requires a non-empty list of associative items; each item must contain `meta` as an array or object and can carry its own `context`. The builder merges `sharedContext` first and item context second, so item values override shared values:

```php
use Maatify\Seo\Validation\Builder\SeoValidationBatchReportBuilder;

$batch = SeoValidationBatchReportBuilder::build(
    items: [
        [
            'meta' => [
                'title' => 'A useful product page title',
                'description' => 'This useful product page description is long enough for ordinary search result snippets.',
                'canonical' => 'https://example.com/products/useful',
                'robots' => 'index,follow',
            ],
            'context' => ['url' => 'https://example.com/products/useful', 'entityType' => 'product', 'entityId' => 42],
        ],
        [
            'meta' => ['title' => 'A useful product page title'],
            'context' => ['url' => 'https://example.com/products/missing-description', 'entityType' => 'product', 'entityId' => 43],
        ],
    ],
    sharedContext: ['language' => 'en', 'source' => 'admin-audit'],
);
```

This two-item case has one passing item and one item with a missing-description warning. The complete `SeoValidationBatchReportDTO` serialization, including both full per-report shapes, is:

```json
{
  "is_valid": true,
  "is_healthy": false,
  "total_count": 2,
  "valid_count": 2,
  "invalid_count": 0,
  "healthy_count": 2,
  "unhealthy_count": 0,
  "error_count": 0,
  "warning_count": 1,
  "info_count": 0,
  "average_score": 97.5,
  "min_score": 95,
  "max_score": 100,
  "reports": [
    {
      "is_valid": true,
      "is_healthy": true,
      "score": 100,
      "grade": "A",
      "error_count": 0,
      "warning_count": 0,
      "info_count": 0,
      "issues": [],
      "errors": [],
      "warnings": [],
      "info": [],
      "deductions": [],
      "context": {"language": "en", "source": "admin-audit", "url": "https://example.com/products/useful", "entityType": "product", "entityId": 42},
      "summary": {"status": "pass", "message": "SEO validation passed."}
    },
    {
      "is_valid": true,
      "is_healthy": true,
      "score": 95,
      "grade": "A",
      "error_count": 0,
      "warning_count": 1,
      "info_count": 0,
      "issues": [
        {"code": "missing_description", "severity": "warning", "message": "Meta description is recommended.", "field": "description"}
      ],
      "errors": [],
      "warnings": [
        {"code": "missing_description", "severity": "warning", "message": "Meta description is recommended.", "field": "description"}
      ],
      "info": [],
      "deductions": [
        {"code": "missing_description", "severity": "warning", "field": "description", "points": 5}
      ],
      "context": {"language": "en", "source": "admin-audit", "url": "https://example.com/products/missing-description", "entityType": "product", "entityId": 43},
      "summary": {"status": "warning", "message": "SEO validation completed with warnings."}
    }
  ],
  "summary": {"status": "warning", "message": "SEO batch validation completed with warnings."}
}
```

The aggregate counts are `totalCount=2`, `validCount=2`, `invalidCount=0`, `healthyCount=2`, `unhealthyCount=0`, `errorCount=0`, `warningCount=1`, and `infoCount=0`; score statistics are average `97.5`, min `95`, max `100`. At batch level `isHealthy` is false when warnings exist, even though both per-item reports are individually healthy. The summary status is `warning` because the batch contains a warning.

The compact `toSummaryArray()` result is:

```json
{
  "isValid": true,
  "isHealthy": false,
  "totalCount": 2,
  "validCount": 2,
  "invalidCount": 0,
  "healthyCount": 2,
  "unhealthyCount": 0,
  "errorCount": 0,
  "warningCount": 1,
  "infoCount": 0,
  "averageScore": 97.5,
  "minScore": 95,
  "maxScore": 100,
  "status": "warning",
  "message": "SEO batch validation completed with warnings."
}
```

`SeoValidationBatchReportExporter::toJson($batch)` JSON-encodes the same complete nested DTO serialization shown above; it is not the compact summary. `toMarkdown()` returns a plain-text summary with per-report results and context:

```markdown
# SEO Validation Batch Report

## Summary
- Status: warning
- Message: SEO batch validation completed with warnings.
- Valid: true
- Healthy: false
- Total: 2
- Valid Count: 2
- Invalid Count: 0
- Healthy Count: 2
- Unhealthy Count: 0
- Errors: 0
- Warnings: 1
- Info: 0
- Average Score: 97.5
- Min Score: 95
- Max Score: 100

## Reports

### Report 1
- Status: pass
- Message: SEO validation passed.
- Score: 100
- Grade: A
- Valid: true
- Healthy: true
- Errors: 0
- Warnings: 0
- Info: 0
- Context:
  - language: en
  - source: admin-audit
  - url: https://example.com/products/useful
  - entityType: product
  - entityId: 42

### Report 2
- Status: warning
- Message: SEO validation completed with warnings.
- Score: 95
- Grade: A
- Valid: true
- Healthy: true
- Errors: 0
- Warnings: 1
- Info: 0
- Context:
  - language: en
  - source: admin-audit
  - url: https://example.com/products/missing-description
  - entityType: product
  - entityId: 43
```

For a dashboard or CI gate, use the summary counts/status to choose the Host action and inspect `reports` for item-level details. `fail` means at least one report is invalid; `warning` means all are valid but the batch is unhealthy or has warnings; `pass` means all are valid and healthy and there are no warnings. Empty/non-list batches, missing `meta`, invalid `meta` types, or non-array context throw `SeoInvalidArgumentException`; content warnings/errors remain diagnostics inside each report. The batch builder and exporters do not send HTTP output or mutate the input.

All report and batch outputs above are execution-verified by [`examples/seo-validation.php`](../../examples/seo-validation.php) and covered by maintained report-builder and exporter tests.

## 15. Optional Search Console Indexed-Result Verification

The optional Search Console boundary inspects Google's indexed version of a URL
through the URL Inspection API. The library does not perform HTTP, OAuth, or
credential handling. A host application supplies a transport implementation and
keeps the resulting `SearchConsoleInspectionResultDTO` separate from core SEO
validation and scoring.

The following is an illustrative Host integration shape only; no output below
is attributed to this request. `HostSearchConsoleGateway` represents a
host-owned adapter around the host's configured HTTP and OAuth facilities:

```php
use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionRequestDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;
use Maatify\Seo\SearchConsole\Service\SearchConsoleInspectionService;
use Maatify\Seo\SearchConsole\Contract\SearchConsoleTransportInterface;

final readonly class HostSearchConsoleTransport implements SearchConsoleTransportInterface
{
    public function __construct(private HostSearchConsoleGateway $gateway)
    {
    }

    public function inspect(SearchConsoleInspectionRequestDTO $request): SearchConsoleTransportResponseDTO
    {
        $response = $this->gateway->inspect(
            $request->inspectionUrl,
            $request->siteUrl,
            $request->languageCode,
        );

        return new SearchConsoleTransportResponseDTO(
            httpStatus: $response->httpStatus,
            decodedBody: $response->decodedBody,
        );
    }
}

$service = new SearchConsoleInspectionService(
    new HostSearchConsoleTransport($hostSearchConsoleGateway),
    new SearchConsoleResponseMapper(),
);

$result = $service->inspect(new SearchConsoleInspectionRequestDTO(
    inspectionUrl: 'https://example.com/articles/seo/',
    siteUrl: 'https://example.com/',
    languageCode: 'en-US',
));
```

`HostSearchConsoleGateway` is intentionally not implemented by the library: it
owns the Google request, OAuth credentials, and the recommended
`webmasters.readonly` scope. The mapped result reports provider/index evidence
only; it does not alter `SeoMetaValidator`, scoring, summaries, batch reports, or
existing exporters. A missing provider `richResultsResult` remains `null` rather
than being treated as a pass, and this API is not a live Rich Results Test.

The mapper does not map `ampResult` or `mobileUsabilityResult`. Google deprecated
the second one. To use the AMP result, read it from the decoded body in the Host
transport.

[`search-console-response-mapping.php`](../../examples/search-console-response-mapping.php)
uses a local sample transport to demonstrate request → response mapping. Its
fixture is a **sample provider payload**, not a captured response or proof of
the state of a real URL. This is the exact PHP array used as the fixture's
sample provider payload:

```php
$sampleProviderPayload = [
    'inspectionResult' => [
        'inspectionResultLink' => 'https://search.google.com/search-console/inspect?resource_id=https%3A%2F%2Fexample.com%2F',
        'indexStatusResult' => [
            'verdict' => 'PASS',
            'coverageState' => 'Submitted and indexed',
            'robotsTxtState' => 'ALLOWED',
            'indexingState' => 'INDEXING_ALLOWED',
            'lastCrawlTime' => '2026-09-08T12:00:00Z',
            'pageFetchState' => 'SUCCESSFUL',
            'googleCanonical' => 'https://example.com/guides/seo',
            'userCanonical' => 'https://example.com/guides/seo',
            'crawledAs' => 'MOBILE',
            'sitemap' => ['https://example.com/sitemap.xml'],
            'referringUrls' => ['https://example.com/'],
        ],
        'richResultsResult' => [
            'verdict' => 'PASS',
            'detectedItems' => [[
                'richResultType' => 'Article',
                'items' => [[
                    'name' => 'SEO guide',
                    'issues' => [],
                ]],
            ]],
        ],
    ],
];
```

In the executed fixture, `SampleSearchConsoleTransport` returns that payload
with HTTP status `200`. The request and service call producing the mapped result
are:

```php
use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionRequestDTO;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;
use Maatify\Seo\SearchConsole\Service\SearchConsoleInspectionService;

$service = new SearchConsoleInspectionService(
    new SampleSearchConsoleTransport($sampleProviderPayload),
    new SearchConsoleResponseMapper(),
);
$result = $service->inspect(new SearchConsoleInspectionRequestDTO(
    inspectionUrl: 'https://example.com/guides/seo',
    siteUrl: 'https://example.com/',
    languageCode: 'en-US',
));
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
```

The mapper returns this selected serialization for that exact fixture request:

```json
{
  "provider_identity": "Google Search Console",
  "inspection_result_link": "https://search.google.com/search-console/inspect?resource_id=https%3A%2F%2Fexample.com%2F",
  "index_status_result": {
    "verdict": "PASS",
    "coverage_state": "Submitted and indexed",
    "robots_txt_state": "ALLOWED",
    "indexing_state": "INDEXING_ALLOWED",
    "last_crawl_time": "2026-09-08T12:00:00Z",
    "page_fetch_state": "SUCCESSFUL",
    "google_canonical": "https://example.com/guides/seo",
    "user_canonical": "https://example.com/guides/seo",
    "crawled_as": "MOBILE",
    "sitemap": ["https://example.com/sitemap.xml"],
    "referring_urls": ["https://example.com/"]
  },
  "rich_results_result": {
    "verdict": "PASS",
    "detected_items": [{
      "rich_result_type": "Article",
      "items": [{"name":"SEO guide","issues":[]}]
    }]
  }
}
```

The request DTO carries `inspectionUrl`, `siteUrl`, and optional `languageCode`.
The service percent-encodes non-ASCII characters in `inspectionUrl`, whose host
must be ASCII (Punycode). It sends `siteUrl` as given, because it must match the
property as Search Console defines it. Google does not document which form of a
non-ASCII `siteUrl` its API accepts, and the package has not tested it.
Google requires `inspectionUrl` to be under the property, so the service rejects
a URL outside it: a URL-prefix property covers one protocol, host, port, and
path prefix, and a domain property covers all its subdomains and protocols. A
URL-prefix `siteUrl` with a non-ASCII host is not checked, because the package
cannot compare that host with the Punycode form of `inspectionUrl`. A non-ASCII
`sc-domain:` property is rejected; give its Punycode form. Google does not say
whether a host with a final dot, such as `example.com.`, belongs to the property
of `example.com`. The service follows the
[URL Standard](https://url.spec.whatwg.org/#concept-domain), where they are two
different hosts, and rejects it.
`languageCode` must have the shape of a BCP 47 tag, such as `en-US`; the service
does not check that Google supports the language.
The Host transport returns `httpStatus` plus a decoded body. The service
validates the request, invokes the transport once, and maps the body. Invalid
requests, malformed required response shape, and non-2xx transport responses
have distinct package exception types. The Host chooses retry/backoff policy,
maps package exceptions into its own application behavior, and never treats a
provider HTTP code as an application HTTP status automatically.

## 16. Optional Merchant Center Eligibility Diagnostics

The optional Merchant Center boundary provides typed DTOs and orchestration for reading product eligibility and issues from the Google Merchant API v1. The library handles the validation and mapping, but the host application is responsible for the HTTP transport, OAuth (`https://www.googleapis.com/auth/content`), JSON decoding, pagination, and scheduling.

The host must implement `MerchantCenterTransportInterface`. Unknown provider values are passed through safely, and the library does not attempt automatic remediation. The code below is an illustrative Host transport integration shape; its requests are not the source of the sample output that follows.

```php
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;
use Maatify\Seo\MerchantCenter\Mapper\MerchantCenterResponseMapper;
use Maatify\Seo\MerchantCenter\Service\MerchantCenterDiagnosticsService;
use Maatify\Seo\MerchantCenter\Contract\MerchantCenterTransportInterface;

final readonly class HostMerchantCenterTransport implements MerchantCenterTransportInterface
{
    public function __construct(private HostMerchantCenterGateway $gateway)
    {
    }

    public function getProduct(
        MerchantCenterProductRequestDTO $request
    ): MerchantCenterTransportResponseDTO {
        // Host executes GET https://merchantapi.googleapis.com/products/v1/{$request->name}
        $response = $this->gateway->fetchProduct($request->name);

        return new MerchantCenterTransportResponseDTO(
            httpStatus: $response->httpStatus,
            decodedBody: $response->decodedBody,
        );
    }

    public function listAggregateProductStatuses(
        MerchantCenterAggregateRequestDTO $request
    ): MerchantCenterTransportResponseDTO {
        // Host executes GET https://merchantapi.googleapis.com/issueresolution/v1/{$request->parent}/aggregateProductStatuses
        $response = $this->gateway->fetchAggregateStatuses(
            $request->parent,
            $request->pageSize,
            $request->pageToken,
            $request->filter
        );

        return new MerchantCenterTransportResponseDTO(
            httpStatus: $response->httpStatus,
            decodedBody: $response->decodedBody,
        );
    }
}

$service = new MerchantCenterDiagnosticsService(
    new HostMerchantCenterTransport($hostMerchantCenterGateway),
    new MerchantCenterResponseMapper(),
);

// Fetch specific product diagnostics
$productResult = $service->getProductDiagnostics(
    new MerchantCenterProductRequestDTO(
        name: 'accounts/123/products/en~US~sku123'
    )
);

// Fetch aggregate statistics (host manages pagination via nextPageToken)
$aggregateResult = $service->listAggregateProductDiagnostics(
    new MerchantCenterAggregateRequestDTO(
        parent: 'accounts/123',
        pageSize: 100, // Google lowers a value above 250 to 250
    )
);
```

The service accepts only `accounts/{account}` as `parent` and
`accounts/{account}/products/{product}` as `name`, the formats that Google
publishes, and a `pageSize` from 1 to 2147483647, the largest `int32`. Another
value throws `MerchantCenterInvalidRequestException` before the transport is
called.

The transport puts the product name in the URL as it is. If a part of the
product ID, such as the offer ID, contains `/`, `%`, or `~`, Google requires the
last segment in unpadded base64url. Google recommends this form for every
product:

```php
$productId = 'en~US~sku/123';
$name = 'accounts/123/products/' . rtrim(strtr(base64_encode($productId), '+/', '-_'), '=');
// accounts/123/products/ZW5-VVN-c2t1LzEyMw
```

The product result also has this name in `base64EncodedName` when Google returns it.

[`merchant-center-diagnostics.php`](../../examples/merchant-center-diagnostics.php)
uses a local fixture and a sample `MerchantCenterTransportInterface`. The
**sample provider payload** demonstrates fields the mapper accepts; it is not
live account data. This PHP array is the fixture's sample payload:

```php
$sampleProviderPayload = [
    'name' => 'accounts/123/products/en~US~sku123',
    'productStatus' => [
        'destinationStatuses' => [[
            'reportingContext' => 'SHOPPING_ADS',
            'approvedCountries' => ['US'],
            'pendingCountries' => [],
            'disapprovedCountries' => [],
        ]],
        'itemLevelIssues' => [[
            'code' => 'missing_value',
            'severity' => 'DISAPPROVED',
            'resolution' => 'merchant_action',
            'attribute' => 'title',
            'reportingContext' => 'SHOPPING_ADS',
            'description' => 'A title is missing.',
            'detail' => 'Add a title to the product.',
            'documentation' => 'https://support.google.com/merchants/answer/example',
            'applicableCountries' => ['US', 'CA'],
        ]],
        'creationDate' => '2026-09-01T10:00:00Z',
        'lastUpdateDate' => '2026-09-08T12:00:00Z',
        'googleExpirationDate' => '2026-10-08T12:00:00Z',
    ],
];
```

In the executed fixture, `SampleMerchantCenterTransport` returns that payload
with HTTP status `200`. This exact product request is passed to the diagnostic
service:

```php
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductRequestDTO;
use Maatify\Seo\MerchantCenter\Mapper\MerchantCenterResponseMapper;
use Maatify\Seo\MerchantCenter\Service\MerchantCenterDiagnosticsService;

$service = new MerchantCenterDiagnosticsService(
    new SampleMerchantCenterTransport($sampleProviderPayload),
    new MerchantCenterResponseMapper(),
);
$result = $service->getProductDiagnostics(new MerchantCenterProductRequestDTO(
    name: 'accounts/123/products/en~US~sku123',
));
echo json_encode([
    'productName' => $result->productName,
    'destinationStatuses' => array_map(
        static fn ($status): array => [
            'reportingContext' => $status->reportingContext,
            'approvedCountries' => $status->approvedCountries,
            'pendingCountries' => $status->pendingCountries,
            'disapprovedCountries' => $status->disapprovedCountries,
        ],
        $result->destinationStatuses,
    ),
    'itemLevelIssues' => array_map(
        static fn ($issue): array => [
            'code' => $issue->code,
            'severity' => $issue->severity,
            'resolution' => $issue->resolution,
            'attribute' => $issue->attribute,
            'description' => $issue->description,
            'detail' => $issue->detail,
            'applicableCountries' => $issue->applicableCountries,
        ],
        $result->itemLevelIssues,
    ),
    'creationDate' => $result->creationDate,
    'lastUpdateDate' => $result->lastUpdateDate,
    'googleExpirationDate' => $result->googleExpirationDate,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
```

The following is a selected projection of the mapped DTO returned for that
request:

```json
{
  "productName": "accounts/123/products/en~US~sku123",
  "destinationStatuses": [{
    "reportingContext": "SHOPPING_ADS",
    "approvedCountries": ["US"],
    "pendingCountries": [],
    "disapprovedCountries": []
  }],
  "itemLevelIssues": [{
    "code": "missing_value",
    "severity": "DISAPPROVED",
    "resolution": "merchant_action",
    "attribute": "title",
    "description": "A title is missing.",
    "detail": "Add a title to the product.",
    "applicableCountries": ["US", "CA"]
  }],
  "creationDate": "2026-09-01T10:00:00Z",
  "lastUpdateDate": "2026-09-08T12:00:00Z",
  "googleExpirationDate": "2026-10-08T12:00:00Z"
}
```

The request carries a product resource `name`. The Host implementation supplies
network access, OAuth credentials, and decoded transport values; the service
validates the request, invokes the transport, and maps provider fields into a
`MerchantCenterProductStatusResultDTO` or aggregate status DTO. Aggregate
results include `nextPageToken` for Host-managed
pagination. Malformed responses and non-2xx responses are package exceptions;
the Host owns retry/backoff and application error mapping. The output is
provider evidence and issue mapping: this DTO does not add a separate overall
eligibility verdict, promise real-world item approval, or remediate issues.
