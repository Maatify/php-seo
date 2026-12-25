<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

final class EventJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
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
    public function setStartDate(string $startDate): static
    {
        return $this->set('startDate', $startDate);
    }
    public function setEndDate(string $endDate): static
    {
        return $this->set('endDate', $endDate);
    }
    public function setEventStatus(string $eventStatus): static
    {
        return $this->set('eventStatus', $eventStatus);
    }
    public function setEventAttendanceMode(string $eventAttendanceMode): static
    {
        return $this->set('eventAttendanceMode', $eventAttendanceMode);
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $location */
    public function setLocation(string|array|JsonLdBuilderInterface $location): static
    {
        return $this->set('location', $this->normalizeTypedValues($location, 'Place'));
    }
    /** @param string|array<int, string>|array<string, mixed>|JsonLdBuilderInterface $image */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $image);
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $organizer */
    public function setOrganizer(string|array|JsonLdBuilderInterface $organizer): static
    {
        return $this->set('organizer', $this->normalizeTypedValues($organizer, 'Organization'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $performer */
    public function setPerformer(string|array|JsonLdBuilderInterface $performer): static
    {
        return $this->set('performer', $this->normalizeTypedValues($performer, 'Person'));
    }
    /** @param array<string, mixed>|list<array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $offers */
    public function setOffers(array|JsonLdBuilderInterface $offers): static
    {
        return $this->set('offers', $offers);
    }

    /**
     * A list is for an event that was rescheduled more than once.
     *
     * @param string|array<int, string> $previousStartDate
     */
    public function setPreviousStartDate(string|array $previousStartDate): static
    {
        return $this->set('previousStartDate', $previousStartDate);
    }
}
