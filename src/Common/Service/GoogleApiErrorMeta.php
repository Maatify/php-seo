<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/**
 * Reads the machine-readable cause of a failed Google API response.
 *
 * @internal
 */
final class GoogleApiErrorMeta
{
    /**
     * Keeps only the status and the reason, as short identifiers. The message and the rest of the details can hold
     * account data, so they are left out.
     *
     * @param array<string, mixed> $decodedBody
     *
     * @return array{provider_http_status: int, provider_status?: string, provider_reason?: string}
     */
    public static function fromResponse(int $httpStatus, array $decodedBody): array
    {
        $meta = ['provider_http_status' => $httpStatus];
        $error = $decodedBody['error'] ?? null;
        if (!is_array($error)) {
            return $meta;
        }

        $status = $error['status'] ?? null;
        if (is_string($status) && preg_match('/\A[A-Z_]{1,64}\z/', $status) === 1) {
            $meta['provider_status'] = $status;
        }

        foreach (self::reasonCandidates($error) as $reason) {
            if (is_string($reason) && preg_match('/\A[A-Za-z][A-Za-z0-9_]{0,63}\z/', $reason) === 1) {
                $meta['provider_reason'] = $reason;
                break;
            }
        }

        return $meta;
    }

    /**
     * Merchant API puts a stable reason in the metadata of its ErrorInfo detail, and a general one next to it.
     * Search Console and the older format use `errors`.
     *
     * @param array<array-key, mixed> $error
     *
     * @return list<mixed> the most specific first
     */
    private static function reasonCandidates(array $error): array
    {
        $candidates = [];
        foreach (is_array($error['details'] ?? null) ? $error['details'] : [] as $detail) {
            if (is_array($detail) && ($detail['@type'] ?? null) === 'type.googleapis.com/google.rpc.ErrorInfo') {
                $metadata = $detail['metadata'] ?? null;
                $candidates[] = is_array($metadata) ? ($metadata['REASON'] ?? null) : null;
                $candidates[] = $detail['reason'] ?? null;
            }
        }

        $errors = $error['errors'] ?? null;
        $first = is_array($errors) ? ($errors[0] ?? null) : null;
        $candidates[] = is_array($first) ? ($first['reason'] ?? null) : null;

        return $candidates;
    }
}
