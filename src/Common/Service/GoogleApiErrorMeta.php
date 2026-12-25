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
     * Keeps only short enum-like values. The provider's message and details can hold account data, so they are left out.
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

        $errors = $error['errors'] ?? null;
        $first = is_array($errors) ? ($errors[0] ?? null) : null;
        $reason = is_array($first) ? ($first['reason'] ?? null) : null;
        if (is_string($reason) && preg_match('/\A[A-Za-z]{1,64}\z/', $reason) === 1) {
            $meta['provider_reason'] = $reason;
        }

        return $meta;
    }
}
