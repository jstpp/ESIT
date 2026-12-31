<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../Support/OrganizationEndpointTestCase.php';

final class OrganizationEndpointTest extends OrganizationEndpointTestCase
{
    #[DataProvider('badInvitations')]
    public function testRejectsMalformedInvitationParameters(array $case): void
    {
        self::assertSame('denied', $this->outcome('generate', array_replace_recursive([
            'organization' => ['ORG_ID' => 20, 'role' => 'leader'],
            'post' => ['oid' => '20', 'expires_after_n_secs' => '3600', 'expires_after_n_usages' => '1'],
        ], $case)));
    }

    public static function badInvitations(): array
    {
        return [
            'GET is not POST' => [['method' => 'GET']],
            'invalid org id' => [['post' => ['oid' => 'abc']]],
            'zero org id' => [['post' => ['oid' => '0']]],
            'negative expiration' => [['post' => ['expires_after_n_secs' => '-1']]],
            'expiry over limit' => [['post' => ['expires_after_n_secs' => '2592001']]],
            'zero uses' => [['post' => ['expires_after_n_usages' => '0']]],
            'non-numeric uses' => [['post' => ['expires_after_n_usages' => 'abc']]],
        ];
    }

    public function testLeaderOfTargetOrganizationPassesGuard(): void
    {
        self::assertSame('reached_database', $this->outcome('generate', [
            'organization' => ['ORG_ID' => 20, 'role' => 'leader'],
            'post' => ['oid' => '20'],
        ]));
    }

    #[DataProvider('joinInputs')]
    public function testJoinValidation(array $post, string $expected): void
    {
        self::assertSame($expected, $this->outcome('join', ['post' => $post]));
    }

    public static function joinInputs(): array
    {
        return [
            'missing' => [[], 'denied'],
            'empty key' => [['invitation_url' => 'https://example.test/?key='], 'denied'],
            'invalid key' => [['invitation_url' => 'https://example.test/?key=xyz'], 'denied'],
            'valid POST key' => [['invitation_url' => 'https://example.test/?key=' . str_repeat('a', 64)], 'reached_database'],
        ];
    }
}
