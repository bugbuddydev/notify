<?php

namespace Ade\BugBell\Support;

use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ExceptionReporter
{
    /**
     * Whether the package master switch allows reporting.
     */
    public static function isPackageEnabled(): bool
    {
        return (bool) config('bugbell.enabled', true);
    }

    /**
     * Whether this exception should be logged or notified.
     */
    public static function shouldReport(Throwable $exception): bool
    {
        if (! self::isPackageEnabled()) {
            return false;
        }

        foreach (config('bugbell.exceptions.ignore', []) as $ignoredClass) {
            if (is_string($ignoredClass) && class_exists($ignoredClass) && $exception instanceof $ignoredClass) {
                return false;
            }
        }

        if ($exception instanceof HttpResponseException) {
            $response = $exception->getResponse();
            if ($response && in_array($response->getStatusCode(), self::ignoredHttpCodes(), true)) {
                return false;
            }
        }

        if ($exception instanceof HttpExceptionInterface) {
            if (in_array($exception->getStatusCode(), self::ignoredHttpCodes(), true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return int[]
     */
    protected static function ignoredHttpCodes(): array
    {
        return config('bugbell.exceptions.ignore_http_codes', [401, 403, 404, 405, 422, 429]);
    }
}
