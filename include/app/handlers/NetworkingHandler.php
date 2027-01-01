<?php

final class NetworkingHandler
{
    public static function net_check_if_trusted(): bool
    {
        $allowed = json_decode(
            get_misc_value('general_workers_allowed_addr'),
            true
        );

        if (!is_array($allowed)) {
            return false;
        }

        $ip = self::get_real_client_ip();

        foreach ($allowed as $pattern) {
            if ($ip === $pattern) {
                return true;
            }

            if (fnmatch($pattern, $ip)) {
                return true;
            }
        }

        return false;
    }

    public static function get_real_client_ip(): string
    {
        $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        if (!in_array($remote_addr, json_decode(get_misc_value('general_trusted_proxies'), true), true)) {
            return $remote_addr;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $client_ip = trim($ips[0]);

            if (filter_var($client_ip, FILTER_VALIDATE_IP)) {
                return $client_ip;
            }
        }

        return $remote_addr;
    }

    public static function api_rate_limit_tick(
        int $limit,
        int $time_range,
        string $name = "default"
    ): bool {
        global $redis;

        $ip = self::get_real_client_ip();
        $key = "rate_limit_" . $name . "_" . $ip;

        $count = $redis->incr($key);

        if ($count === 1) {
            $redis->expire($key, $time_range);
        }

        return $count <= $limit;
    }
}
