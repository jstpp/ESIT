<?php

declare(strict_types=1);

require_once __DIR__ . '/SourceFunctions.php';

SourceFunctions::load(__DIR__ . '/../../../worker/api/api_get_results.php', [
    'set_system_error',
    'save_test_result',
    'test_is_valid',
    'evaluate',
    'sql_result_signature',
    'compare_sql_results',
]);
