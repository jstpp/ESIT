<?php

final class ContentManager
{
    public static function content_type_identification(string $type): array
    {
        $problem_types = [
            'alg'     => ['full_name' => __('Algorithmic task'), 'icon' => 'fas fa-file-code', 'color' => 'rgba(0, 121, 250, 1)'],
            'ctf'     => ['full_name' => __('Capture The Flag'), 'icon' => 'fa-solid fa-flag', 'color' => 'rgba(208, 72, 72, 1)'],
            'och'     => ['full_name' => __('Single choice'), 'icon' => 'fa fa-check-square', 'color' => 'rgb(1, 120, 84)'],
            'mch'     => ['full_name' => __('Multiple choice'), 'icon' => 'fa fa-check-square', 'color' => 'rgb(218, 98, 6)'],
            'opn'     => ['full_name' => __('Open-ended'), 'icon' => 'fa fa-pencil-square', 'color' => 'rgba(69, 47, 165, 1)'],
            'dbt'     => ['full_name' => __('Database task'), 'icon' => 'fas fa-database', 'color' => 'rgb(183, 147, 0)'],
            'vid'     => ['full_name' => __('Video'), 'icon' => 'fas fa-play', 'color' => 'rgb(165, 47, 165)'],
            'art'     => ['full_name' => __('Article'), 'icon' => 'fas fa-book-open', 'color' => 'rgb(110, 67, 14)'],
            'unk'     => ['full_name' => __('Unknown'), 'icon' => 'fas fa-bug', 'color' => 'rgba(120, 120, 120, 1)']
        ];

        return $problem_types[$type] ?? [];
    }

    public static function count_channel_followers(int $channel_id): int
    {
        global $pdo;

        $db_query = $pdo->prepare('SELECT COUNT(*) AS count FROM FOLLOWS WHERE channel_id=:cid');
        $db_query->execute(['cid' => $channel_id]);
        $count = $db_query->fetch()['count'];

        return $count ?? 0;
    }

    public static function count_content_stars(int $content_id): int
    {
        global $pdo;

        $db_query = $pdo->prepare('SELECT COUNT(*) AS count FROM STARS WHERE content_id=:cid');
        $db_query->execute(['cid' => $content_id]);
        $count = $db_query->fetch()['count'];

        return $count ?? 0;
    }

    public static function check_star(
        int $content_id,
        $user_id
    ): bool {
        global $pdo;

        $db_query = $pdo->prepare('SELECT COUNT(*) AS count FROM STARS WHERE content_id=:cid AND user_id=:uid');
        $db_query->execute(['cid' => $content_id, 'uid' =>  $user_id]);
        $count = $db_query->fetch()['count'];

        return ($count > 0) ? true : false;
    }

    public static function check_follow(
        int $channel_id,
        $user_id
    ): bool {
        global $pdo;

        $db_query = $pdo->prepare('SELECT COUNT(*) AS count FROM FOLLOWS WHERE channel_id=:cid AND user_id=:uid');
        $db_query->execute(['cid' => $channel_id, 'uid' =>  $user_id]);
        $count = $db_query->fetch()['count'];

        return ($count > 0) ? true : false;
    }
}
