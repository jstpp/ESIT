<?php

declare(strict_types=1);

require_once __DIR__ . '/../Support/IsolatedMariaDbTestCase.php';
require_once __DIR__ . '/../../../app/handlers/ContentManager.php';

final class ContentManagerMariaDbTest extends IsolatedMariaDbTestCase
{
    private const USER = '00000000-0000-4000-8000-000000000001';
    private const OTHER = '00000000-0000-4000-8000-000000000002';

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo->exec('CREATE TEMPORARY TABLE FOLLOWS (channel_id INT, user_id CHAR(36)) ENGINE=InnoDB');
        $this->pdo->exec('CREATE TEMPORARY TABLE STARS (content_id INT, user_id CHAR(36)) ENGINE=InnoDB');
        $this->pdo->prepare('INSERT INTO FOLLOWS VALUES (10, ?), (10, ?), (20, ?)')->execute([self::USER, self::OTHER, self::OTHER]);
        $this->pdo->prepare('INSERT INTO STARS VALUES (10, ?), (10, ?), (20, ?)')->execute([self::USER, self::OTHER, self::OTHER]);
    }

    public function testCountsAndChecksFollowers(): void
    {
        self::assertSame(2, ContentManager::count_channel_followers(10));
        self::assertSame(1, ContentManager::count_channel_followers(20));
        self::assertSame(0, ContentManager::count_channel_followers(99));
        self::assertTrue(ContentManager::check_follow(10, self::USER));
        self::assertFalse(ContentManager::check_follow(20, self::USER));
        self::assertTrue(ContentManager::check_follow(20, self::OTHER));
    }

    public function testCountsAndChecksStars(): void
    {
        self::assertSame(2, ContentManager::count_content_stars(10));
        self::assertSame(1, ContentManager::count_content_stars(20));
        self::assertSame(0, ContentManager::count_content_stars(99));
        self::assertTrue(ContentManager::check_star(10, self::USER));
        self::assertFalse(ContentManager::check_star(20, self::USER));
        self::assertTrue(ContentManager::check_star(20, self::OTHER));
    }
}
