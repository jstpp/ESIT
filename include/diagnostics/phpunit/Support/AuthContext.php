<?php

declare(strict_types=1);

/** Test seam for the global functions in core.php; not a replacement RBAC implementation. */
final class EsitTestAuth
{
    public const USER_ID = '00000000-0000-4000-8000-000000000001';
    public static bool $loggedIn = true;
    /** @var list<string> Exact permissions returned by the fake auth layer. */
    public static array $permissions = [];
    public static array $organization = ['ORG_ID' => 0, 'role' => 'member'];
    public static array $misc = [];

    public static function reset(): void
    {
        self::$loggedIn = true;
        self::$permissions = [];
        self::$misc = [];
        self::$organization = ['ORG_ID' => 0, 'role' => 'member'];
        $_SESSION = ['AUTH_ID' => self::USER_ID, 'AUTH_2FA_VALID' => true];
    }
}

function is_logged_in(): bool
{
    return EsitTestAuth::$loggedIn;
}

function has_permission(string $permission_name, $user_id = 0): bool
{
    return in_array($permission_name, EsitTestAuth::$permissions, true);
}

function get_org($user_id = 0): array
{
    return EsitTestAuth::$organization;
}

function extended_exception_handler(Throwable $error): void
{
    throw $error;
}

function get_misc_value(string $key): string
{
    return EsitTestAuth::$misc[$key] ?? '';
}
