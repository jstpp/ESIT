<?php

    require_once('modules/composer/vendor/autoload.php');

    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);

    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!is_logged_in() || !isset($_POST['fareahidden']) || !$id) {
    kick();
}

try {
    $pdo->beginTransaction();
    if (!ContentAccessHandler::can_submit_solution($pdo, $id, [5])) {
        $pdo->rollBack();
        redirect("index.php?error");
    }
    $db_query = $pdo->prepare('SELECT CONTENT_ID, problemset FROM CONTENT WHERE CONTENT_ID=:pid');
    $db_query->execute(['pid' => $id]);
    $row = $db_query->fetch();

    if (!$row) {
        $pdo->rollBack();
        kick();
    }

    $farea_content = $purifier->purify($_POST['fareahidden']);

    $db_query = $pdo->prepare('INSERT INTO SUBMISSIONS (problem_id, problemset_id, user_id, verification_time, score, score_percentage, mode, content) VALUES(:pid, :sid, :uid, :vertime, :score, :percentage, 1, :content)');
    $db_query->execute(['pid' => $row['CONTENT_ID'], 'sid' => $row['problemset'], 'uid' => $_SESSION['AUTH_ID'], 'vertime' => "1900-01-01 10:00:00", 'score' => -1, 'percentage' => -1, 'content' => $farea_content]);
    $submission_id = $pdo->lastInsertId();
    $pdo->commit();

    redirect("index.php?p=formresult&sid=" . $submission_id);
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    extended_exception_handler($t);
    redirect("index.php?error");
}
