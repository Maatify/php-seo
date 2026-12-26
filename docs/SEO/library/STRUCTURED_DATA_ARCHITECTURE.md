# Structured Data Architecture

This document explains the current architecture, responsibilities, and practical implementation guidance for Structured Data (JSON-LD) within the Maatify SEO library.

## 1. Core Architecture

The Maatify SEO library utilizes a series of framework-agnostic "Builders" implementing `JsonLdBuilderInterface`.
These builders internally manage associative arrays, applying specific logic for common Schema.org types (e.g., `Article`, `Product`, `Organization`).

**Key Architectural Principles:**
1.  **Immutability of Legacy Contracts:** The library strongly preserves backward compatibility. Legacy scalar setters on builders are maintained.
2.  **Output-Time Resolution:** Builders can be composed (nested inside each other). Every typed setter that accepts an array for a nested node also accepts a builder, for example `ArticleJsonLdBuilder::setAuthor(new PersonJsonLdBuilder())`. The package does not check that the builder's type suits the property. Many setters add a default `@type` to an array without one, except to an empty array or a reference that holds only an `@id`. They also add it to the nodes inside `@set` and `@list`, where text stays text. This composition is resolved *only* at the final output stage (`toArray()` or `toJson()`), ensuring the builder state remains completely mutable until rendering. A builder or array that contains itself, directly or through another one, throws a `JsonLdBuildException`, and so does an array or a chain of builders with more than 512 levels. To point back to a node, use `{"@id": "..."}`.
3.  **Non-Destructive Normalization:** When typed builders are resolved, the root builder retains its `@context` tag, while nested typed builders have their `@context` tags automatically stripped to prevent redundant output. However, if a developer passes a raw associative array instead of a builder, the library will preserve the raw array keys (including any explicit `@context` provided at that level). However, resolution is recursive: if that raw array itself contains nested `JsonLdBuilderInterface` objects, those internal builder objects will still be resolved and have their `@context` tags removed according to the `resolveNode()` contract.

## 2. Product Structured Data

`ProductJsonLdBuilder` is the central class for e-commerce data.

### Scalar Compatibility and Explicit Offers
Scalar methods like `setPrice()` and `setCurrency()` on `ProductJsonLdBuilder` maintain an implicit `Offer` array for compatibility. The builder also provides an **Explicit Offers API** for structured offers such as `AggregateOffer` or multiple sellers:
-   **`setOffers(array|JsonLdBuilderInterface ...$offers)`**
-   **`addOffer(array|JsonLdBuilderInterface $offer)`**

**The State Contract:**
-   `setOffers()` with no arguments is a no-op and does NOT trigger explicit state.
-   `setOffers([])` (an empty array) is a no-op and does NOT trigger explicit state.
-   A non-empty explicit input to `setOffers(...)` activates explicit state and replaces existing legacy offer data.
-   `addOffer(...)` always activates explicit state. It replaces an offer that the scalar methods created, and keeps offers from `setOffers()`, `addOffer()`, or `set('offers', ...)`.
-   **Strict Boundary:** Once explicit state is activated, calling a legacy scalar offer helper like `setPrice()` will immediately throw a `JsonLdBuildException`. You cannot mix states. The same exception applies after `set('offers', ...)` with a list, a builder, or a string; a single offer array stays editable.
-   **Reversal:** Calling `remove('offers')` deletes the explicit data and resets explicit state back to `false`.

## 3. Product Variants and ProductGroup

E-commerce often requires defining parent products and their variants. The library provides `ProductGroupJsonLdBuilder` and link properties in `ProductJsonLdBuilder`.

### The `ProductGroup`
A `ProductGroup` represents a collection of product variants. It initializes with `@type: ProductGroup`.
-   **`variesBy`:** Accepts an array of property URLs (e.g., `['https://schema.org/color', 'https://schema.org/size']`). This array is stored exactly as provided.
-   **`hasVariant`:** Accepts `ProductJsonLdBuilder` instances or raw arrays representing the child variants.

### Variant Relationships
A child `Product` can link back to its parent:
-   **`setIsVariantOf($productGroup)`:** Links the product to a group. If passed a string, it automatically casts it to `['@type' => 'ProductGroup', 'productGroupID' => $productGroup]`.

## 4. Offers and AggregateOffer

### Offer
`OfferJsonLdBuilder` creates standard offers. It supports typed composition for its properties, most notably `setSeller()`, which accepts an `OrganizationJsonLdBuilder` or a string (auto-cast to an `Organization` array).

### AggregateOffer
`AggregateOfferJsonLdBuilder` is used to represent a range of prices. It supports `setLowPrice()`, `setHighPrice()`, and `setOfferCount()`. It can also recursively accept specific `OfferJsonLdBuilder` instances via its own `setOffers()` and `addOffer()` methods.

## 5. Responsibilities and Validation Boundaries

It is crucial to understand what the library *does* and *does not* do.

### What the Library Does
-   Provides fluent, object-oriented APIs to construct associative arrays.
-   Manages the complex rules of nesting builders and stripping redundant `@context` tags.
-   Ensures type safety in builder arguments and handles list flattening (e.g., converting a variadic input into a standard list).
-   Outputs raw JSON strings via `toJson()`, or HTML `<script type="application/ld+json">...</script>` strings containing the encoded payloads via `JsonLdScriptRenderer::render()`.
-   Provides read-only JSON-LD validation through `SeoMetaValidator::validate(...)`, including generic node/list/`@graph` structural checks and scoped structural and property-range semantic validation for `Product`, `Offer`, `AggregateOffer`, and `ProductGroup`.
-   Preserves the existing validation result, report, score, batch, and exporter contracts while carrying JSON-LD issues into the normal validation pipeline.

### What the Library Does NOT Do
-   **Scoped Validation Only:** The validator provides generic structural checks and scoped structural and property-range semantic validation for the four selected types above. It is not complete Schema.org semantic or lexical proof, does not deeply validate every Schema.org type, and does not check URL reachability.
-   **Representation Is Not Lexical Proof:** In the current property-range boundaries, non-empty strings remain accepted for `URL`, `Date`, `DateTime`, `ItemAvailability`, and `OfferItemCondition`. The validator does not add URL grammar, date/datetime grammar, enumeration membership, provider-vocabulary lookup, or network/DNS validation.
-   **Nested Arrays in Checked Properties:** In the properties that the validator checks for the four selected types, an array directly inside another array, such as `"color": {"@list": [["Red"]]}`, gives `json_ld_invalid_property`. JSON-LD 1.1 expansion turns the inner array into a list only when the context of the term sets a `@list` container; otherwise it flattens it. The validator does not read contexts. For a list of lists, write the inner list as its own object: `{"@list": [{"@list": ["Red"]}]}`.
-   **`null` Gives No Value:** JSON-LD allows `null` and then drops it, so a property with `null` says nothing. The validator reports it as `json_ld_invalid_property` for the properties that it checks, also inside `@list` and `@set`, and for `{"@value": null}`. With `"@type": "@json"`, `null` is a JSON literal, so the validator accepts it. Otherwise, leave the property or the item out instead.
-   **Datatype or Language:** JSON-LD does not allow `@type` together with `@language` or `@direction` in a `@value` object. The validator reports it as `json_ld_invalid_type`. Keep `@language` and `@direction` for text, and `@type` for another datatype.
-   **Other Keys Beside `@value`:** Only `@type`, `@language`, `@direction`, `@index`, and `@context` may stand beside `@value`. The validator reports any other key as `json_ld_invalid_property`. JSON-LD drops a key that the context does not define, but the validator does not read contexts, so it reports that key too.
-   **PHP Objects:** Inside a schema array, the validator reads a PHP object, such as `(object) [...]` or an `ArrayObject`, like the JSON object that `json_encode()` makes of it. It does not run code of the object, so it does not check the content of an object that implements `JsonSerializable`, the result of a property hook, or a lazy object that is not initialized. Convert such an object to an array first. An object that contains itself through the properties that the validator reads normally has no JSON form: the validator reports the schema as `json_ld_invalid_node` and does not check the rest of it. The same applies to an array that contains itself through a PHP reference, and to a schema with more than 512 levels, which is the default limit of `json_encode()`. To point back to a node, use `{"@id": "..."}`.
-   **Unknown Schema.org Scope Is Preserved:** A well-formed `@type` outside the four selected types and unknown extension properties are not rejected merely for being outside the current catalog. Valid out-of-scope relationship targets are not deep-validated unless the existing traversal contract reaches an in-scope node.
-   **No Google Eligibility Profile:** Generic Schema.org builders and `SchemaGeneratorService` generation are independent of Google Rich Results, Course, Book Actions, or Merchant eligibility. Google required/recommended properties and provider constraints are not implemented here; generation does not guarantee eligibility.
-   **Removed Google Search Features:** Google no longer shows the How-to, FAQ, and sitelinks search box features ([Google Search updates](https://developers.google.com/search/updates)). Their types remain valid Schema.org, so `FAQPageJsonLdBuilder`, `HowToJsonLdBuilder`, and `WebSiteJsonLdBuilder::setSearchAction()` still work, but do not expect a Google rich result from them.
-   **Course and Book Nuance:** The older Course Info search appearance was removed, while Course List documentation remains a separate provider context; this does not authorize Course eligibility validation. Book / Book Actions documentation exists, but Book Actions are provider-specific and are not a generic eligibility contract for every Book page. `CourseJsonLdBuilder` and `BookJsonLdBuilder` therefore remain callable generic Schema.org builders without provider rules.
-   **No Merchant Eligibility Validation:** Merchant eligibility is not implemented in this structured-data boundary. A complete Google/provider capability matrix and any future runtime eligibility profile require a separately approved, date-stamped contract with feature, property, constraint, source, and verification-date coverage.
-   **No HTTP/Framework Coupling:** The library does not touch `$_SERVER`, does not emit HTTP headers, and does not require a specific framework DI container.

## 6. Practical Implementation Guidance

**Good Patterns:**
-   **Use Explicit Builders for Complexity:** If your e-commerce platform has multiple sellers or price ranges, immediately jump to `setOffers()` with `OfferJsonLdBuilder` or `AggregateOfferJsonLdBuilder`. Do not try to hack the legacy scalar setters.
-   **Rely on Output-Time Resolution:** Construct your builders early in your request lifecycle. You can safely pass the `ProductJsonLdBuilder` instance around your application, adding data (like reviews or ratings) as it becomes available, and only call `toArray()` or `toJson()` in the final rendering view.
-   **Mix and Match:** If you have an existing hardcoded array for an Organization, you can pass that raw array directly into `setSeller()`. You don't have to rewrite everything into builders simultaneously.

**Bad Patterns:**
-   **Mixing States:** `->setOffers($offer)->setPrice('10')` will throw an exception.
-   **Database Queries inside Builders:** Builders are DTO-like structures. Do not pass PDO instances or ORM models directly into builder setters (unless you map them first). Map your database data to the builder setters in a dedicated service/factory class.
-   **Adding Framework Dependencies:** Do not add Laravel's `Config` or Symfony's `Request` directly into the builders.
