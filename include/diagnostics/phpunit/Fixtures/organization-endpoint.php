<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || $argc !== 3) {
    exit(2);
}

require_once __DIR__ . '/../Support/AuthContext.php';

function reportOutcome(string $outcome): never
{
    echo json_encode(['outcome' => $outcome], JSON_THROW_ON_ERROR);
    exit(0);
}

function kick(): never
{
    reportOutcome('denied');
}

function redirect(string $destination): never
{
    reportOutcome('redirected');
}

$case = json_decode(base64_decode($argv[2], true), true, 512, JSON_THROW_ON_ERROR);
EsitTestAuth::reset();
EsitTestAuth::$loggedIn = $case['loggedIn'] ?? true;
EsitTestAuth::$permissions = $case['permissions'] ?? [];
EsitTestAuth::$organization = $case['organization'] ?? ['ORG_ID' => 0, 'role' => 'member'];
$_GET = $case['get'] ?? [];
$_POST = $case['post'] ?? [];
$_SERVER['REQUEST_METHOD'] = $case['method'] ?? 'POST';

$pdo = new class {
    public function prepare(string $sql, array $options = []): never
    {
        reportOutcome('reached_database');
    }
};

$root = dirname(__DIR__, 4);
$file = match ($argv[1]) {
    'generate' => $root . '/include/app/organizations/generate_invitation.php',
    'join' => $root . '/include/app/organizations/check_invitation.php',
    default => throw new InvalidArgumentException('Unknown endpoint'),
};

require $file;
reportOutcome('returned_without_response');
