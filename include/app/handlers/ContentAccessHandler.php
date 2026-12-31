<?php

final class ContentAccessHandler
{
    public static function getProblemsetAvailabilityConditions(
        int $set_id,
        PDO $pdo,
        ?array $set = null
    ): array
    {
        $status = array('is_available' => false, 'condition_title' => 'Unknown', 'condition_id' => -1);

        if ($set===null)
        {
            $db_query = $pdo->prepare('SELECT * FROM PROBLEMSETS WHERE SET_ID = :sid');
            $db_query->execute(['sid' => $set_id]);
            $set = $db_query->fetch();
        }

        if (!$set) {
            $status['is_available'] = false;
            return $status;
        }

        $condition = json_decode($set['depends_on']);
        if (!is_object($condition)) {
            return $status;
        }

        if (!isset($condition->type) || $condition->type === 'none') {
            $status['is_available'] = true;
            return $status;
        }

        $status['condition_id'] = $condition->id;
        $db_query = $pdo->prepare('SELECT * FROM PROBLEMSETS WHERE SET_ID=:sid');
        $db_query->execute(['sid' => $condition->id]);
        if ($row = $db_query->fetch()) {
            $status['condition_title'] = $row['title'];
        }

        $required_set_id = $condition->id;

        $db_query = $pdo->prepare('SELECT CONTENT_ID, maxpoints FROM CONTENT WHERE problemset = :pid AND type IN (1, 2, 3, 4, 5, 8)');
        $db_query->execute(['pid' => $required_set_id]);
        $problems = $db_query->fetchAll();

        if (empty($problems)) {
            $status['is_available'] = false;
            return $status;
        }

        foreach ($problems as $row) {
            $cdb_query = $pdo->prepare('SELECT MAX(score) AS maxscore FROM SUBMISSIONS WHERE problem_id = :pid AND user_id = :uid  AND mode IN (1, 3)');
            $cdb_query->execute([
                'pid' => $row['CONTENT_ID'],
                'uid' => $_SESSION['AUTH_ID']
            ]);
            $ctx = $cdb_query->fetch();

            $maxscore = ($ctx && (int)$ctx['maxscore'] !== -1) ? (float)$ctx['maxscore'] : 0;
            $maxpoints = (float)$row['maxpoints'];

            $percentage = ($maxpoints > 0) ? ($maxscore / $maxpoints) * 100 : 0;

            if (round($percentage, 0) < 50) {
                $status['is_available'] = false;
                return $status;
            }
        }
        $status['is_available'] = true;
        return $status;
    }
    public static function checkProblemsetAvailability(
        int $set_id,
        PDO $pdo
    ): array {
        $status = array('is_available' => false, 'condition_title' => 'Unknown', 'condition_id' => -1);
        $db_query = $pdo->prepare('SELECT * FROM PROBLEMSETS WHERE SET_ID = :sid');
        $db_query->execute(['sid' => $set_id]);
        $set = $db_query->fetch();

        if (!$set) {
            $status['is_available'] = false;
            return $status;
        }
        
        $status = self::getProblemsetAvailabilityConditions($set_id, $pdo, $set);
        if (has_permission("main.channels." . $set['channel_id'] . ".read") 
            || has_permission("main.channels." . $set['channel_id'] . ".write")
            || has_permission("main.channels." . $set['channel_id'] . ".manage")) 
            {
                $status['is_available'] = true;
                return $status;
            }

        return $status;
    }

    public static function canSubmitSolution(
        PDO $pdo,
        int $pid,
        array $types,
        int $mode = 1
    ): bool {
        if (!$pdo->inTransaction()) {
            throw new LogicException('Submission requires a transaction.');
        }
        if (!is_logged_in() || $pid <= 0 || !in_array($mode, [1, 2, 3], true)) {
            return false;
        }

        $query = $pdo->prepare('SELECT USER_ID FROM USERS WHERE USER_ID=:uid FOR UPDATE');
        $query->execute(['uid' => $_SESSION['AUTH_ID']]);
        if ($query->fetchColumn() === false) {
            return false;
        }

        $query = $pdo->prepare('SELECT 
                CONTENT.*, 
                PROBLEMSETS.publish_time AS set_publish, 
                CHANNELS.publish_time AS channel_publish, 
                CHANNELS.isarchived AS channel_archived,
                CHANNELS.CHANNEL_ID AS channel_id
            FROM CONTENT
            JOIN PROBLEMSETS ON PROBLEMSETS.SET_ID=CONTENT.problemset
            JOIN CHANNELS ON CHANNELS.CHANNEL_ID=PROBLEMSETS.channel_id
            WHERE CONTENT.CONTENT_ID=:pid LOCK IN SHARE MODE');
        $query->execute(['pid' => $pid]);
        $row = $query->fetch();

        if (!$row || !in_array((int)$row['type'], $types, true)) {
            return false;
        }
            
        if ($mode === 3) {
            return in_array((int)$row['type'], [1, 8], true) && has_permission('main.solutions.exec.recheck');
        }

        if ($row['isarchived'] || $row['channel_archived']) {
            return false;
        }
        if (($mode === 2) && !has_permission('main.solutions.exec.silent')) {
            return false;
        }

        $can_preview = ($mode === 2) && ($row['author_id'] === $_SESSION['AUTH_ID'] 
        || has_permission('main.display.all_resources')
        || has_permission("main.channels." . $row['channel_id'] . ".read") 
        || has_permission("main.channels." . $row['channel_id'] . ".write")
        || has_permission("main.channels." . $row['channel_id'] . ".manage")
        );
        if (!$can_preview) {
            foreach ([$row['publish_time'], $row['set_publish'], $row['channel_publish']] as $date) {
                $published = strtotime($date);
                if ($published === false || $published > time()) {
                    return false;
                }
            }
            if (self::checkProblemsetAvailability((int)$row['problemset'], $pdo)['is_available'] !== true) {
                return false;
            }
        }
        if ($mode === 2) {
            return true;
        }

        $query = $pdo->prepare('SELECT COUNT(*) FROM SUBMISSIONS WHERE user_id=:uid AND problem_id=:pid AND mode=1');
        $query->execute(['uid' => $_SESSION['AUTH_ID'], 'pid' => $pid]);
        return (int)$query->fetchColumn() < (int)$row['maxattempts'];
    }
}
