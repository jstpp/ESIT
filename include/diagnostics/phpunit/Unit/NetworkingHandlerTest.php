<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../app/handlers/NetworkingHandler.php';

final class NetworkingHandlerTest extends TestCase
{
    private array $server;
    private array $misc;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $this->misc = EsitTestAuth::$misc;
        $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
        unset($_SERVER['HTTP_X_FORWARDED_FOR']);
        EsitTestAuth::$misc = [
            'general_trusted_proxies' => '[]',
            'general_workers_allowed_addr' => '[]',
        ];
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        EsitTestAuth::$misc = $this->misc;
    }

    #[DataProvider('addresses')]
    public function testRealClientIp(?string $remote, ?string $forwarded, array $trusted, string $expected): void
    {
        if ($remote === null) {
            unset($_SERVER['REMOTE_ADDR']);
        } else {
            $_SERVER['REMOTE_ADDR'] = $remote;
        }
        if ($forwarded !== null) {
            $_SERVER['HTTP_X_FORWARDED_FOR'] = $forwarded;
        }
        EsitTestAuth::$misc['general_trusted_proxies'] = json_encode($trusted, JSON_THROW_ON_ERROR);
        self::assertSame($expected, NetworkingHandler::get_real_client_ip());
    }

    public static function addresses(): iterable
    {
        yield 'direct' => ['192.0.2.1', null, [], '192.0.2.1'];
        yield 'ignore spoofed header' => ['192.0.2.1', '198.51.100.10', [], '192.0.2.1'];
        yield 'trusted proxy' => ['192.0.2.1', '198.51.100.10', ['192.0.2.1'], '198.51.100.10'];
        yield 'proxy chain' => ['192.0.2.1', ' 198.51.100.10, 203.0.113.1', ['192.0.2.1'], '198.51.100.10'];
        yield 'invalid forwarded address' => ['192.0.2.1', 'invalid', ['192.0.2.1'], '192.0.2.1'];
        yield 'trusted proxy without header' => ['192.0.2.1', null, ['192.0.2.1'], '192.0.2.1'];
        yield 'IPv6' => ['2001:db8::1', '2001:db8::2', ['2001:db8::1'], '2001:db8::2'];
        yield 'missing remote address' => [null, '198.51.100.10', [], '0.0.0.0'];
    }

    #[DataProvider('workerAddresses')]
    public function testWorkerWhitelist(string $allowed, ?string $forwarded, bool $trustedProxy, bool $expected): void
    {
        EsitTestAuth::$misc['general_workers_allowed_addr'] = $allowed;
        EsitTestAuth::$misc['general_trusted_proxies'] = $trustedProxy ? '["192.0.2.1"]' : '[]';
        if ($forwarded !== null) {
            $_SERVER['HTTP_X_FORWARDED_FOR'] = $forwarded;
        }
        self::assertSame($expected, NetworkingHandler::net_check_if_trusted());
    }

    public static function workerAddresses(): iterable
    {
        yield 'exact address' => ['["192.0.2.1"]', null, false, true];
        yield 'wildcard' => ['["192.0.2.*"]', null, false, true];
        yield 'unlisted' => ['["198.51.100.1"]', null, false, false];
        yield 'empty whitelist' => ['[]', null, false, false];
        yield 'invalid configuration' => ['{', null, false, false];
        yield 'untrusted proxy cannot impersonate worker' => ['["198.51.100.10"]', '198.51.100.10', false, false];
        yield 'trusted forwarded worker' => ['["198.51.100.10"]', '198.51.100.10', true, true];
    }

    public function testRateLimitSeparatesRoutesAndClients(): void
    {
        $redis = new class {
            public array $counts = [];
            public array $expirations = [];

            public function incr(string $key): int
            {
                return $this->counts[$key] = ($this->counts[$key] ?? 0) + 1;
            }

            public function expire(string $key, int $ttl): bool
            {
                $this->expirations[] = [$key, $ttl];
                return true;
            }
        };

        $hadRedis = array_key_exists('redis', $GLOBALS);
        $previousRedis = $GLOBALS['redis'] ?? null;
        $GLOBALS['redis'] = $redis;
        try {
            self::assertTrue(NetworkingHandler::api_rate_limit_tick(2, 60, 'submit'));
            self::assertTrue(NetworkingHandler::api_rate_limit_tick(2, 60, 'submit'));
            self::assertFalse(NetworkingHandler::api_rate_limit_tick(2, 60, 'submit'));
            self::assertTrue(NetworkingHandler::api_rate_limit_tick(2, 60, 'login'));
            $_SERVER['REMOTE_ADDR'] = '192.0.2.2';
            self::assertTrue(NetworkingHandler::api_rate_limit_tick(2, 60, 'submit'));

            self::assertSame([
                ['rate_limit_submit_192.0.2.1', 60],
                ['rate_limit_login_192.0.2.1', 60],
                ['rate_limit_submit_192.0.2.2', 60],
            ], $redis->expirations);
        } finally {
            if ($hadRedis) {
                $GLOBALS['redis'] = $previousRedis;
            } else {
                unset($GLOBALS['redis']);
            }
        }
    }
}
