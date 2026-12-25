<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class JobPostingJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
        ]);
    }

    public function setTitle(string $title): static
    {
        return $this->set('title', $title);
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    public function setDatePosted(string $datePosted): static
    {
        return $this->set('datePosted', $datePosted);
    }
    public function setValidThrough(string $validThrough): static
    {
        return $this->set('validThrough', $validThrough);
    }
    /** @param string|array<int, string> $employmentType */
    public function setEmploymentType(string|array $employmentType): static
    {
        return $this->set('employmentType', $employmentType);
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hiringOrganization */
    public function setHiringOrganization(string|array|JsonLdBuilderInterface $hiringOrganization): static
    {
        return $this->set('hiringOrganization', $this->normalizeTypedValues($hiringOrganization, 'Organization'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $jobLocation */
    public function setJobLocation(string|array|JsonLdBuilderInterface $jobLocation): static
    {
        return $this->set('jobLocation', $this->normalizeTypedValues($jobLocation, 'Place'));
    }
    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $baseSalary */
    public function setBaseSalary(array|JsonLdBuilderInterface $baseSalary): static
    {
        return $this->set('baseSalary', $this->normalizeTypedValues($baseSalary, 'MonetaryAmount'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $requirements */
    public function setApplicantLocationRequirements(string|array|JsonLdBuilderInterface $requirements): static
    {
        return $this->set('applicantLocationRequirements', $this->normalizeTypedValues($requirements, 'Country'));
    }
    public function setJobLocationType(string $jobLocationType): static
    {
        return $this->set('jobLocationType', $jobLocationType);
    }
    public function setDirectApply(bool $directApply): static
    {
        return $this->set('directApply', $directApply);
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $identifier */
    public function setIdentifier(string|array|JsonLdBuilderInterface $identifier): static
    {
        return $this->set('identifier', $this->typeNodesAndKeepText($identifier, 'PropertyValue'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $educationRequirements */
    public function setEducationRequirements(string|array|JsonLdBuilderInterface $educationRequirements): static
    {
        return $this->set('educationRequirements', $this->typeNodesAndKeepText($educationRequirements, 'EducationalOccupationalCredential'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $experienceRequirements */
    public function setExperienceRequirements(string|array|JsonLdBuilderInterface $experienceRequirements): static
    {
        return $this->set('experienceRequirements', $this->typeNodesAndKeepText($experienceRequirements, 'OccupationalExperienceRequirements'));
    }

    public function setExperienceInPlaceOfEducation(bool $experienceInPlaceOfEducation): static
    {
        return $this->set('experienceInPlaceOfEducation', $experienceInPlaceOfEducation);
    }
}
