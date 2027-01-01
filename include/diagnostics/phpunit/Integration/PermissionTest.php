<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../Support/IsolatedMariaDbTestCase.php';
require_once __DIR__ . '/../Support/SourceFunctions.php';

final class PermissionTest extends IsolatedMariaDbTestCase
{
    public static function setUpBeforeClass(): void
    {
        SourceFunctions::load(__DIR__ . '/../../../app/core.php', ['has_permission'], 'EsitPermissionFixture');
    }

    private const USER = '00000000-0000-4000-8000-000000000001';
    private const OTHER = '00000000-0000-4000-8000-000000000002';

    protected function setUp(): void
    {
        parent::setUp();

        foreach (
            [
            'CREATE TEMPORARY TABLE ROLES (ROLE_ID INT PRIMARY KEY, role_name TEXT)',
            'CREATE TEMPORARY TABLE PERMISSIONS (PERMISSION_ID INT PRIMARY KEY, role_id INT, permission TEXT)',
            'CREATE TEMPORARY TABLE AFFILIATION (user_id CHAR(36), role_id INT)',
            'CREATE TEMPORARY TABLE USERS_PERMISSIONS (PERMISSION_ID INT PRIMARY KEY, user_id CHAR(36), permission TEXT)',
            'CREATE TEMPORARY TABLE ORGANIZATIONS_MEMBERS (user_id CHAR(36), org_id INT)',
            'CREATE TEMPORARY TABLE ORGANIZATIONS_PERMISSIONS (PERMISSION_ID INT PRIMARY KEY, org_id INT, permission TEXT)',
            ] as $sql
        ) {
            $this->pdo->exec($sql . ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        }

        $this->pdo->exec("INSERT INTO ROLES VALUES (1, 'member'), (2, 'undefined'), (3, 'other')");
        $this->pdo->prepare('INSERT INTO AFFILIATION VALUES (?, 1), (?, 3)')->execute([self::USER, self::OTHER]);
        $this->pdo->prepare('INSERT INTO ORGANIZATIONS_MEMBERS VALUES (?, 10), (?, 20)')->execute([self::USER, self::OTHER]);
    }

    #[DataProvider('permissions')]
    public function testPermission(string $source, string $grant, string $requested, bool $loggedIn, bool $expected): void
    {
        [$sql, $owner] = match ($source) {
            'role' => ['INSERT INTO PERMISSIONS VALUES (1, ?, ?)', 1],
            'guest' => ['INSERT INTO PERMISSIONS VALUES (1, ?, ?)', 2],
            'other role' => ['INSERT INTO PERMISSIONS VALUES (1, ?, ?)', 3],
            'user' => ['INSERT INTO USERS_PERMISSIONS VALUES (1, ?, ?)', self::USER],
            'other user' => ['INSERT INTO USERS_PERMISSIONS VALUES (1, ?, ?)', self::OTHER],
            'organization' => ['INSERT INTO ORGANIZATIONS_PERMISSIONS VALUES (1, ?, ?)', 10],
            'other organization' => ['INSERT INTO ORGANIZATIONS_PERMISSIONS VALUES (1, ?, ?)', 20],
        };
        $this->pdo->prepare($sql)->execute([$owner, $grant]);

        EsitTestAuth::reset();
        EsitTestAuth::$loggedIn = $loggedIn;
        try {
            self::assertSame($expected, \EsitPermissionFixture\has_permission($requested));
        } finally {
            EsitTestAuth::reset();
            $_SESSION = [];
        }
    }

    public static function permissions(): iterable
    {
        yield 'exact permission' => ['role', 'main.channels.1.read', 'main.channels.1.read', true, true];
        yield 'all permissions' => ['role', '*', 'main.channels.1.write', true, true];
        yield 'channel wildcard' => ['role', 'main.channels.1.*', 'main.channels.1.write', true, true];
        yield 'all channels' => ['role', 'main.channels.*', 'main.channels.7.manage', true, true];
        yield 'read is not write' => ['role', 'main.channels.1.read', 'main.channels.1.write', true, false];
        yield 'other channel' => ['role', 'main.channels.1.*', 'main.channels.2.read', true, false];
        yield 'similar channel id' => ['role', 'main.channels.1.*', 'main.channels.10.read', true, false];
        yield 'different role' => ['other role', '*', 'main.channels.1.read', true, false];
        yield 'direct permission' => ['user', 'main.channels.1.read', 'main.channels.1.read', true, true];
        yield 'direct wildcard' => ['user', 'main.channels.1.*', 'main.channels.1.manage', true, true];
        yield 'other user' => ['other user', '*', 'main.channels.1.read', true, false];
        yield 'organization permission' => ['organization', 'main.channels.1.read', 'main.channels.1.read', true, true];
        yield 'organization wildcard' => ['organization', 'main.channels.*', 'main.channels.1.manage', true, true];
        yield 'other organization' => ['other organization', '*', 'main.channels.1.read', true, false];
        yield 'guest permission' => ['guest', 'main.display.content', 'main.display.content', false, true];
        yield 'guest wildcard' => ['guest', 'main.display.*', 'main.display.content', false, true];
        yield 'guest prohibited' => ['guest', 'main.display.content', 'main.channels.1.write', false, false];
        yield 'guest cannot use account role' => ['role', '*', 'main.channels.1.read', false, false];
        yield 'logged in does not inherit undefined' => ['guest', '*', 'main.channels.1.read', true, false];
    }
}
