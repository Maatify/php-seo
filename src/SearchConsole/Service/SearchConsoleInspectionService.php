<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Service;

use Maatify\Seo\Common\Service\HttpUrlEncoder;
use Maatify\Seo\Common\Service\HttpUrlNormalizer;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\SearchConsole\Contract\SearchConsoleTransportInterface;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionRequestDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionResultDTO;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleInvalidRequestException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleTransportException;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;

final readonly class SearchConsoleInspectionService
{
    public function __construct(
        private SearchConsoleTransportInterface $transport,
        private SearchConsoleResponseMapper $responseMapper,
    ) {}

    public function inspect(SearchConsoleInspectionRequestDTO $request): SearchConsoleInspectionResultDTO
    {
        $request = $this->trimmedRequest($request);
        $this->validateRequest($request);
        $request = $this->encodedRequest($request);
        if (!$this->isUnderProperty($request->inspectionUrl, $request->siteUrl)) {
            throw SearchConsoleInvalidRequestException::forField('inspectionUrl', 'a URL under the siteUrl property is required');
        }

        $response = $this->transport->inspect($request);
        if ($response->httpStatus < 200 || $response->httpStatus >= 300) {
            throw SearchConsoleTransportException::forHttpStatus($response->httpStatus, $response->decodedBody);
        }

        return $this->responseMapper->map($response->decodedBody);
    }

    /** The transport gets the values that were validated. An unchanged request is passed as is. */
    private function trimmedRequest(SearchConsoleInspectionRequestDTO $request): SearchConsoleInspectionRequestDTO
    {
        $trimmed = new SearchConsoleInspectionRequestDTO(
            inspectionUrl: trim($request->inspectionUrl),
            siteUrl: trim($request->siteUrl),
            languageCode: $request->languageCode === null ? null : trim($request->languageCode),
        );

        return get_object_vars($trimmed) === get_object_vars($request) ? $request : $trimmed;
    }

    /**
     * Google's URL guidance asks for percent-encoded non-ASCII characters.
     * `siteUrl` stays as given, because it must match the property as Search Console defines it.
     */
    private function encodedRequest(SearchConsoleInspectionRequestDTO $request): SearchConsoleInspectionRequestDTO
    {
        try {
            $inspectionUrl = HttpUrlEncoder::toAscii($request->inspectionUrl);
        } catch (SeoInvalidArgumentException) {
            throw SearchConsoleInvalidRequestException::forField(
                'inspectionUrl',
                'a non-ASCII host must be given in its Punycode (xn--) form',
            );
        }

        return $inspectionUrl === $request->inspectionUrl
            ? $request
            : new SearchConsoleInspectionRequestDTO($inspectionUrl, $request->siteUrl, $request->languageCode);
    }

    private function validateRequest(SearchConsoleInspectionRequestDTO $request): void
    {
        if ($request->inspectionUrl === '' || !HttpUrlValidator::isValid($request->inspectionUrl)) {
            throw SearchConsoleInvalidRequestException::forField(
                'inspectionUrl',
                'an absolute HTTP or HTTPS URL is required',
            );
        }

        if ($request->siteUrl === '') {
            throw SearchConsoleInvalidRequestException::forField('siteUrl', 'a Search Console property is required');
        }

        if (preg_match('/\Asc-domain:.*[^\x00-\x7F]/is', $request->siteUrl) === 1) {
            throw SearchConsoleInvalidRequestException::forField(
                'siteUrl',
                'a non-ASCII sc-domain property must be given in its Punycode (xn--) form',
            );
        }

        if (!$this->isValidSiteProperty($request->siteUrl)) {
            throw SearchConsoleInvalidRequestException::forField(
                'siteUrl',
                'a URL-prefix property or sc-domain property is required',
            );
        }

        if ($request->languageCode === '') {
            throw SearchConsoleInvalidRequestException::forField(
                'languageCode',
                'must be non-empty when provided',
            );
        }

        // The shape of a BCP 47 tag. Whether Google translates into that language is not checked.
        if ($request->languageCode !== null && preg_match('/\A(?:[A-Za-z]{2,8}|[ix](?=-))(?:-[A-Za-z0-9]{1,8})*\z/i', $request->languageCode) !== 1) {
            throw SearchConsoleInvalidRequestException::forField('languageCode', 'a BCP 47 language tag, such as en-US, is required');
        }
    }

    private function isValidSiteProperty(string $siteUrl): bool
    {
        if (str_starts_with(strtolower($siteUrl), 'sc-domain:')) {
            $domain = substr($siteUrl, strlen('sc-domain:'));
            return $this->isValidHostname($domain);
        }

        return str_ends_with($siteUrl, '/') && HttpUrlValidator::isValid($siteUrl);
    }

    /**
     * A URL-prefix property covers one scheme, host, and port. A domain property covers every scheme and subdomain.
     */
    private function isUnderProperty(string $inspectionUrl, string $siteUrl): bool
    {
        if (str_starts_with(strtolower($siteUrl), 'sc-domain:')) {
            $domain = strtolower(substr($siteUrl, strlen('sc-domain:')));

            return str_ends_with('.' . strtolower(HttpUrlValidator::host($inspectionUrl)), '.' . $domain);
        }

        // A non-ASCII host cannot be compared with the Punycode form of the inspected URL.
        return preg_match('/[^\x00-\x7F]/', HttpUrlValidator::host($siteUrl)) === 1
            || str_starts_with(HttpUrlNormalizer::normalize($inspectionUrl), HttpUrlNormalizer::normalize($siteUrl));
    }

    private function isValidHostname(string $hostname): bool
    {
        if ($hostname === '' || strlen($hostname) > 253) {
            return false;
        }

        $labels = explode('.', $hostname);
        foreach ($labels as $label) {
            if ($label === '' || strlen($label) > 63) {
                return false;
            }

            if (preg_match('/\A[A-Za-z0-9_](?:[A-Za-z0-9_-]*[A-Za-z0-9_])?\z/', $label) !== 1) {
                return false;
            }
        }

        return HttpUrlValidator::isValid('https://' . $hostname);
    }
}
