<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class PersonJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Person',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    /** @param string|array<int, string>|JsonLdBuilderInterface $image */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $image);
    }

    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }

    public function setJobTitle(string $jobTitle): static
    {
        return $this->set('jobTitle', $jobTitle);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $worksFor */
    public function setWorksFor(string|array|JsonLdBuilderInterface $worksFor): static
    {
        return $this->set('worksFor', $this->normalizeTypedValues($worksFor, 'Organization'));
    }

    /** @param array<int, string> $sameAs */
    public function setSameAs(array $sameAs): static
    {
        return $this->set('sameAs', $sameAs);
    }

    public function addSameAs(string $url): static
    {
        $sameAs = $this->get('sameAs');
        if (!is_array($sameAs)) {
            $sameAs = [];
        }

        /** @var array<int, string> $normalizedSameAs */
        $normalizedSameAs = array_values(array_filter($sameAs, 'is_string'));
        $normalizedSameAs[] = $url;

        return $this->setSameAs($normalizedSameAs);
    }

    public function setEmail(string $email): static
    {
        return $this->set('email', $email);
    }

    public function setTelephone(string $telephone): static
    {
        return $this->set('telephone', $telephone);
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

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $identifier */
    public function setIdentifier(string|array|JsonLdBuilderInterface $identifier): static
    {
        return $this->set('identifier', $this->typeNodesAndKeepText($identifier, 'PropertyValue'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $interactionStatistic */
    public function setInteractionStatistic(array|JsonLdBuilderInterface $interactionStatistic): static
    {
        return $this->set('interactionStatistic', $this->normalizeTypedValues($interactionStatistic, 'InteractionCounter'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $agentInteractionStatistic */
    public function setAgentInteractionStatistic(array|JsonLdBuilderInterface $agentInteractionStatistic): static
    {
        return $this->set('agentInteractionStatistic', $this->normalizeTypedValues($agentInteractionStatistic, 'InteractionCounter'));
    }
}
