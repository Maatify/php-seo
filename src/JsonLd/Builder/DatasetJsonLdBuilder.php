<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class DatasetJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Dataset',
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
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $creator */
    public function setCreator(string|array|JsonLdBuilderInterface $creator): static
    {
        return $this->set('creator', $this->normalizeTypedValues($creator, 'Person'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publisher */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    public function setDateModified(string $dateModified): static
    {
        return $this->set('dateModified', $dateModified);
    }
    /** @param string|array<string, mixed>|JsonLdBuilderInterface $license */
    public function setLicense(string|array|JsonLdBuilderInterface $license): static
    {
        return $this->set('license', $license);
    }
    /** @param string|array<int, string> $keywords */
    public function setKeywords(string|array $keywords): static
    {
        return $this->set('keywords', $keywords);
    }
    /** @param array<string, mixed>|list<array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $distribution */
    public function setDistribution(array|JsonLdBuilderInterface $distribution): static
    {
        if ($distribution instanceof JsonLdBuilderInterface) {
            return $this->set('distribution', $distribution);
        }

        if (!array_is_list($distribution)) {
            /** @var array<string, mixed> $distributionObject */
            $distributionObject = $distribution;

            return $this->set('distribution', $this->normalizeTypedValues($distributionObject, 'DataDownload'));
        }

        /** @var list<array<string, mixed>|JsonLdBuilderInterface> $distributionList */
        $distributionList = $distribution;
        /** @var list<array<string, mixed>|JsonLdBuilderInterface> $normalizedDistribution */
        $normalizedDistribution = [];
        foreach ($distributionList as $distributionItem) {
            $normalizedDistribution[] = $this->normalizeDistribution($distributionItem);
        }

        return $this->set('distribution', $normalizedDistribution);
    }
    /** @param array<string, mixed>|JsonLdBuilderInterface $distribution */
    public function addDistribution(array|JsonLdBuilderInterface $distribution): static
    {
        return $this->appendValue('distribution', $this->normalizeDistribution($distribution));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $spatialCoverage */
    public function setSpatialCoverage(string|array|JsonLdBuilderInterface $spatialCoverage): static
    {
        return $this->set('spatialCoverage', $this->normalizeTypedValues($spatialCoverage, 'Place'));
    }
    public function setTemporalCoverage(string $temporalCoverage): static
    {
        return $this->set('temporalCoverage', $temporalCoverage);
    }

    /** @param string|array<int, string> $alternateName */
    public function setAlternateName(string|array $alternateName): static
    {
        return $this->set('alternateName', $alternateName);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $citation */
    public function setCitation(string|array|JsonLdBuilderInterface $citation): static
    {
        return $this->set('citation', $this->typeNodesAndKeepText($citation, 'CreativeWork'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $funder */
    public function setFunder(string|array|JsonLdBuilderInterface $funder): static
    {
        return $this->set('funder', $this->normalizeTypedValues($funder, 'Organization'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasPart */
    public function setHasPart(string|array|JsonLdBuilderInterface $hasPart): static
    {
        return $this->set('hasPart', $this->typeNodesAndKeepText($hasPart, 'Dataset'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $isPartOf */
    public function setIsPartOf(string|array|JsonLdBuilderInterface $isPartOf): static
    {
        return $this->set('isPartOf', $this->typeNodesAndKeepText($isPartOf, 'Dataset'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $identifier */
    public function setIdentifier(string|array|JsonLdBuilderInterface $identifier): static
    {
        return $this->set('identifier', $this->typeNodesAndKeepText($identifier, 'PropertyValue'));
    }

    public function setIsAccessibleForFree(bool $isAccessibleForFree): static
    {
        return $this->set('isAccessibleForFree', $isAccessibleForFree);
    }

    /** @param string|array<int, string> $measurementTechnique */
    public function setMeasurementTechnique(string|array $measurementTechnique): static
    {
        return $this->set('measurementTechnique', $measurementTechnique);
    }

    /** @param string|array<int, string> $sameAs */
    public function setSameAs(string|array $sameAs): static
    {
        return $this->set('sameAs', $sameAs);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $variableMeasured */
    public function setVariableMeasured(string|array|JsonLdBuilderInterface $variableMeasured): static
    {
        return $this->set('variableMeasured', $this->typeNodesAndKeepText($variableMeasured, 'PropertyValue'));
    }

    public function setVersion(int|float|string $version): static
    {
        return $this->set('version', $version);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $includedInDataCatalog */
    public function setIncludedInDataCatalog(array|JsonLdBuilderInterface $includedInDataCatalog): static
    {
        return $this->set('includedInDataCatalog', $this->normalizeTypedValues($includedInDataCatalog, 'DataCatalog'));
    }

    /**
     * @param array<string, mixed>|JsonLdBuilderInterface $distribution
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    private function normalizeDistribution(array|JsonLdBuilderInterface $distribution): array|JsonLdBuilderInterface
    {
        return $this->defaultTypedValue($distribution, 'DataDownload');
    }

    /** @param array<string, mixed>|JsonLdBuilderInterface $value */
    private function appendValue(string $key, array|JsonLdBuilderInterface $value): static
    {
        $values = $this->get($key);
        if ($values instanceof JsonLdBuilderInterface) {
            $values = [$values];
        } elseif (!is_array($values)) {
            $values = [];
        } elseif (isset($values['@type'])) {
            /** @var array<string, mixed> $existingValue */
            $existingValue = $values;
            $values = [$existingValue];
        } else {
            /** @var list<array<string, mixed>> $values */
            $values = array_values($values);
        }

        $values[] = $value;

        return $this->set($key, $values);
    }
}
