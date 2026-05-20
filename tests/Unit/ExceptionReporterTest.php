<?php

use Ade\BugBell\Support\ExceptionReporter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function () {
    config([
        'bugbell.enabled' => true,
        'bugbell.exceptions.ignore' => [
            NotFoundHttpException::class,
        ],
        'bugbell.exceptions.ignore_http_codes' => [404],
    ]);
});

test('package disabled skips reporting', function () {
    config(['bugbell.enabled' => false]);

    expect(ExceptionReporter::shouldReport(new Exception('fail')))->toBeFalse();
});

test('ignored exception classes are skipped', function () {
    expect(ExceptionReporter::shouldReport(new NotFoundHttpException()))->toBeFalse();
});

test('regular exceptions are reported when enabled', function () {
    expect(ExceptionReporter::shouldReport(new RuntimeException('boom')))->toBeTrue();
});

test('http exceptions with ignored status codes are skipped', function () {
    $exception = new NotFoundHttpException('missing');

    expect(ExceptionReporter::shouldReport($exception))->toBeFalse();
});
