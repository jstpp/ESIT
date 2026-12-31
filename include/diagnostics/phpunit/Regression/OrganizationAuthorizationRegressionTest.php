<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../Support/OrganizationEndpointTestCase.php';

final class OrganizationAuthorizationRegressionTest extends OrganizationEndpointTestCase
{
    #[DataProvider('unauthorizedActors')]
    public function testUnauthorizedActorIsRejectedBeforeQuery(array $actor): void
    {
        self::assertSame('denied', $this->outcome('generate', array_replace([
            'post' => ['oid' => '20'],
        ], $actor)));
    }

    public static function unauthorizedActors(): array
    {
        return [
            'ordinary user with route permission' => [
                ['permissions' => ['main.organizations.join'], 'organization' => ['ORG_ID' => 0, 'role' => 'member']],
            ],
            'leader of another organization' => [
                ['organization' => ['ORG_ID' => 21, 'role' => 'leader']],
            ],
            'anonymous with claimed global permission' => [
                ['loggedIn' => false, 'permissions' => ['main.organizations.invite', 'main.organization.invite']],
            ],
        ];
    }

    public function testDirectInvitationGetLinkPassesKeyValidation(): void
    {
        self::assertSame('reached_database', $this->outcome('join', [
            'method' => 'GET',
            'get' => ['key' => str_repeat('a', 64)],
        ]));
    }

    public function testAdministratorCanInvite(): void
    {
        self::assertSame('reached_database', $this->outcome('generate', [
            'permissions' => ['main.organizations.invite'],
            'post' => ['oid' => '20'],
        ]));
    }

    public function testMemberCanInviteToOwnOrganization(): void
    {
        self::assertSame(
            'reached_database',
            $this->outcome('generate', [
                'organization' => [
                    'ORG_ID' => 20,
                    'role' => 'member'
                ],
                'post' => ['oid' => '20'],
            ])
        );
    }
}
