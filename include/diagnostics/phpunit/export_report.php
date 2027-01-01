<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || $argc !== 3) {
    exit(2);
}

$exitCode = (int) $argv[2];

$report = [
    'timestamp' => gmdate(DATE_ATOM),
    'php_version' => PHP_VERSION,
    'exit_code' => $exitCode,
    'status' => 'runner_error',
    'tests' => null,
    'failed' => null,
    'skipped' => null
];

libxml_use_internal_errors(true);

$document = new DOMDocument();

if (
    is_file($argv[1])
    && $document->load($argv[1], LIBXML_NONET)
    && $document->doctype === null
) {
    $xpath = new DOMXPath($document);

    $tests = (int) $xpath->evaluate(
        'count(//testcase)'
    );

    $failed = (int) $xpath->evaluate(
        'count(//testcase[failure or error])'
    );

    $skipped = (int) $xpath->evaluate(
        'count(//testcase[skipped])'
    );

    $report['tests'] = $tests;
    $report['failed'] = $failed;
    $report['skipped'] = $skipped;

    $report['status'] = match (true) {
        $exitCode !== 0, $failed > 0 => 'failed',
        $tests === 0 => 'runner_error',
        $skipped > 0 => 'passed (incomplete)',
        default => 'passed'
    };
}

echo json_encode(
    $report,
    JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
);
