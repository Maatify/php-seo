<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class OrganizationJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    private const TYPE_ORGANIZATION = 'Organization';
    private const TYPE_LOCAL_BUSINESS = 'LocalBusiness';
    private const TYPE_CORPORATION = 'Corporation';
    private const TYPE_STORE = 'Store';
    private const TYPE_ONLINE_STORE = 'OnlineStore';

    /** @var array<int, string> */
    private const SUPPORTED_TYPES = [
        self::TYPE_ORGANIZATION,
        self::TYPE_LOCAL_BUSINESS,
        self::TYPE_CORPORATION,
        self::TYPE_STORE,
        self::TYPE_ONLINE_STORE,
    ];

    /** @throws SeoInvalidArgumentException for a type that has no factory method here */
    public function __construct(string $type = self::TYPE_ORGANIZATION)
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => self::supportedType($type),
        ]);
    }

    public static function organization(): self
    {
        return new self(self::TYPE_ORGANIZATION);
    }

    public static function localBusiness(): self
    {
        return new self(self::TYPE_LOCAL_BUSINESS);
    }

    public static function corporation(): self
    {
        return new self(self::TYPE_CORPORATION);
    }

    public static function store(): self
    {
        return new self(self::TYPE_STORE);
    }

    public static function onlineStore(): self
    {
        return new self(self::TYPE_ONLINE_STORE);
    }

    /**
     * For a type that has no `as...()` method here, use `set('@type', ...)`.
     *
     * @throws SeoInvalidArgumentException
     */
    public function setType(string $type): static
    {
        return $this->set('@type', self::supportedType($type));
    }

    public function asOrganization(): static
    {
        return $this->setType(self::TYPE_ORGANIZATION);
    }

    public function asLocalBusiness(): static
    {
        return $this->setType(self::TYPE_LOCAL_BUSINESS);
    }

    public function asCorporation(): static
    {
        return $this->setType(self::TYPE_CORPORATION);
    }

    public function asStore(): static
    {
        return $this->setType(self::TYPE_STORE);
    }

    public function asOnlineStore(): static
    {
        return $this->setType(self::TYPE_ONLINE_STORE);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    public function setLogo(string $logo): static
    {
        return $this->set('logo', $logo);
    }

    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }

    /** @param array<int, string> $sameAs */
    public function setSameAs(array $sameAs): static
    {
        return $this->set('sameAs', $sameAs);
    }

    public function addSameAs(string $url): static
    {
        return $this->appendValue('sameAs', $url);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $contactPoint */
    public function setContactPoint(array|JsonLdBuilderInterface $contactPoint): static
    {
        return $this->set('contactPoint', $this->normalizeTypedValues($contactPoint, 'ContactPoint'));
    }

    /** @param array<string, mixed>|JsonLdBuilderInterface $contactPoint */
    public function addContactPoint(array|JsonLdBuilderInterface $contactPoint): static
    {
        return $this->appendValue('contactPoint', $this->defaultTypedValue($contactPoint, 'ContactPoint'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $address */
    public function setAddress(array|JsonLdBuilderInterface $address): static
    {
        return $this->set('address', $this->normalizeTypedValues($address, 'PostalAddress'));
    }

    public function setPostalAddress(
        ?string $streetAddress = null,
        ?string $addressLocality = null,
        ?string $addressRegion = null,
        ?string $postalCode = null,
        ?string $addressCountry = null,
    ): static {
        $address = ['@type' => 'PostalAddress'];

        if ($streetAddress !== null) {
            $address['streetAddress'] = $streetAddress;
        }
        if ($addressLocality !== null) {
            $address['addressLocality'] = $addressLocality;
        }
        if ($addressRegion !== null) {
            $address['addressRegion'] = $addressRegion;
        }
        if ($postalCode !== null) {
            $address['postalCode'] = $postalCode;
        }
        if ($addressCountry !== null) {
            $address['addressCountry'] = $addressCountry;
        }

        return $this->setAddress($address);
    }

    /** @param string|array<int, string> $alternateName */
    public function setAlternateName(string|array $alternateName): static
    {
        return $this->set('alternateName', $alternateName);
    }

    public function setLegalName(string $legalName): static
    {
        return $this->set('legalName', $legalName);
    }

    public function setEmail(string $email): static
    {
        return $this->set('email', $email);
    }

    public function setTelephone(string $telephone): static
    {
        return $this->set('telephone', $telephone);
    }

    public function setFoundingDate(string $foundingDate): static
    {
        return $this->set('foundingDate', $foundingDate);
    }

    /**
     * For a range, pass `minValue` and `maxValue`.
     *
     * @param int|array<string, mixed>|JsonLdBuilderInterface $numberOfEmployees
     */
    public function setNumberOfEmployees(int|array|JsonLdBuilderInterface $numberOfEmployees): static
    {
        return $this->set('numberOfEmployees', is_int($numberOfEmployees) ? ['@type' => 'QuantitativeValue', 'value' => $numberOfEmployees] : $this->normalizeTypedValues($numberOfEmployees, 'QuantitativeValue'));
    }

    public function setTaxID(string $taxID): static
    {
        return $this->set('taxID', $taxID);
    }

    public function setVatID(string $vatID): static
    {
        return $this->set('vatID', $vatID);
    }

    public function setDuns(string $duns): static
    {
        return $this->set('duns', $duns);
    }

    public function setLeiCode(string $leiCode): static
    {
        return $this->set('leiCode', $leiCode);
    }

    public function setNaics(string $naics): static
    {
        return $this->set('naics', $naics);
    }

    /** @param string|array<int, string> $iso6523Code */
    public function setIso6523Code(string|array $iso6523Code): static
    {
        return $this->set('iso6523Code', $iso6523Code);
    }

    public function setGlobalLocationNumber(string $globalLocationNumber): static
    {
        return $this->set('globalLocationNumber', $globalLocationNumber);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasMerchantReturnPolicy */
    public function setHasMerchantReturnPolicy(array|JsonLdBuilderInterface $hasMerchantReturnPolicy): static
    {
        return $this->set('hasMerchantReturnPolicy', $this->normalizeTypedValues($hasMerchantReturnPolicy, 'MerchantReturnPolicy'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasShippingService */
    public function setHasShippingService(array|JsonLdBuilderInterface $hasShippingService): static
    {
        return $this->set('hasShippingService', $this->normalizeTypedValues($hasShippingService, 'ShippingService'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasMemberProgram */
    public function setHasMemberProgram(array|JsonLdBuilderInterface $hasMemberProgram): static
    {
        return $this->set('hasMemberProgram', $this->normalizeTypedValues($hasMemberProgram, 'MemberProgram'));
    }

    /** @throws SeoInvalidArgumentException */
    private static function supportedType(string $type): string
    {
        if (!in_array($type, self::SUPPORTED_TYPES, true)) {
            throw SeoInvalidArgumentException::invalidValue('@type', "[{$type}] is not one of " . implode(', ', self::SUPPORTED_TYPES) . ". For another type, use set('@type', ...).");
        }

        return $type;
    }
}
