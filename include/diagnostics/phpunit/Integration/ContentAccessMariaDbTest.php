<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ContentAccessMariaDbTest extends TestCase
{
    private ?PDO $pdo = null;

    protected function setUp(): void
    {
        EsitTestAuth::reset();
        $dsn = getenv('ESIT_TEST_DSN');
        if ($dsn === false || $dsn === '') {
            self::markTestSkipped('Set ESIT_TEST_DSN to an isolated local MariaDB instance.');
        }
        if (!preg_match('/^mysql:host=(127\.0\.0\.1|localhost);port=[0-9]+;dbname=esit_phpunit;charset=utf8mb4$/D', $dsn)) {
            self::fail('Refusing to connect: DSN must point to local esit_phpunit.');
        }
        if (!extension_loaded('pdo_mysql')) {
            self::fail('pdo_mysql is required for the integration suite.');
        }
        $user = getenv('ESIT_TEST_DB_USER');
        $password = getenv('ESIT_TEST_DB_PASSWORD');
        if ($user !== 'esit_test' || $password === false) {
            self::fail('Set dedicated esit_test credentials; never use production credentials.');
        }
        $this->pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        foreach (
            [
            'CREATE TEMPORARY TABLE USERS (USER_ID CHAR(36) PRIMARY KEY) ENGINE=InnoDB',
            'CREATE TEMPORARY TABLE CHANNELS (CHANNEL_ID INT PRIMARY KEY, publish_time DATETIME NOT NULL, isarchived TINYINT NOT NULL) ENGINE=InnoDB',
            'CREATE TEMPORARY TABLE PROBLEMSETS (SET_ID INT PRIMARY KEY, channel_id INT NOT NULL, publish_time DATETIME NOT NULL, depends_on TEXT NOT NULL, title VARCHAR(255) NOT NULL) ENGINE=InnoDB',
            'CREATE TEMPORARY TABLE CONTENT (CONTENT_ID INT PRIMARY KEY, problemset INT NOT NULL, type INT NOT NULL, author_id CHAR(36) NOT NULL, publish_time DATETIME NOT NULL, isarchived TINYINT NOT NULL, maxattempts INT NOT NULL, maxpoints DOUBLE NOT NULL) ENGINE=InnoDB',
            'CREATE TEMPORARY TABLE SUBMISSIONS (SUBMISSION_ID INT AUTO_INCREMENT PRIMARY KEY, user_id CHAR(36) NOT NULL, problem_id INT NOT NULL, mode INT NOT NULL, score DOUBLE NOT NULL) ENGINE=InnoDB',
            ] as $sql
        ) {
            $this->pdo->exec($sql);
        }

        $this->pdo->prepare('INSERT INTO USERS VALUES (?)')->execute([EsitTestAuth::USER_ID]);
        $this->pdo->exec("INSERT INTO CHANNELS VALUES (20, '2000-01-01', 0)");
        $this->pdo->prepare('INSERT INTO PROBLEMSETS VALUES (?, ?, ?, ?, ?)')->execute([30, 20, '2000-01-01', '{"type":"none"}', 'Main']);
        $this->pdo->prepare('INSERT INTO PROBLEMSETS VALUES (?, ?, ?, ?, ?)')->execute([31, 20, '2000-01-01', '{"type":"none"}', 'Prerequisite']);
        $insert = $this->pdo->prepare('INSERT INTO CONTENT VALUES (?, ?, 1, ?, ?, 0, 3, 100)');
        foreach ([[10, 30], [11, 31], [12, 31]] as [$id, $set]) {
            $insert->execute([$id, $set, EsitTestAuth::USER_ID, '2000-01-01']);
        }
        $this->pdo->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->pdo !== null && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        $this->pdo = null;
        EsitTestAuth::reset();
        $_SESSION = [];
    }

    private function submit(int $problem, int $mode, float $score): void
    {
        $this->pdo->prepare('INSERT INTO SUBMISSIONS (user_id, problem_id, mode, score) VALUES (?, ?, ?, ?)')->execute([
            EsitTestAuth::USER_ID, $problem, $mode, $score,
        ]);
    }

    public function testRealQueryAllowsFirstAttempt(): void
    {
        self::assertTrue(ContentAccessHandler::canSubmitSolution($this->pdo, 10, [1]));
    }

    public function testOnlyNormalAttemptsCountTowardsLimit(): void
    {
        $this->submit(10, 1, 0);
        $this->submit(10, 1, 0);
        $this->submit(10, 2, 0);
        $this->submit(10, 3, 0);
        self::assertTrue(ContentAccessHandler::canSubmitSolution($this->pdo, 10, [1]));
        $this->submit(10, 1, 0);
        self::assertFalse(ContentAccessHandler::canSubmitSolution($this->pdo, 10, [1]));
    }

    public function testOtherUserAttemptsDoNotCount(): void
    {
        $other = '00000000-0000-4000-8000-000000000002';
        $statement = $this->pdo->prepare('INSERT INTO SUBMISSIONS (user_id, problem_id, mode, score) VALUES (?, 10, 1, 0)');
        for ($i = 0; $i < 3; $i++) {
            $statement->execute([$other]);
        }
        self::assertTrue(ContentAccessHandler::canSubmitSolution($this->pdo, 10, [1]));
    }

    public function testPrerequisiteIgnoresSilentScoreAndAcceptsRecheckScore(): void
    {
        $this->pdo->prepare('UPDATE PROBLEMSETS SET depends_on=? WHERE SET_ID=30')->execute(['{"type":"set","id":31}']);
        $this->submit(11, 1, 100);
        $this->submit(12, 2, 100);
        self::assertFalse(ContentAccessHandler::canSubmitSolution($this->pdo, 10, [1]));
        $this->submit(12, 3, 50);
        self::assertTrue(ContentAccessHandler::canSubmitSolution($this->pdo, 10, [1]));
    }

    public function testArchivedChannelRejectedByRealJoin(): void
    {
        $this->pdo->exec('UPDATE CHANNELS SET isarchived=1 WHERE CHANNEL_ID=20');
        self::assertFalse(ContentAccessHandler::canSubmitSolution($this->pdo, 10, [1]));
    }
}
