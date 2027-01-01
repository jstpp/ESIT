<?php

    require_once('modules/composer/vendor/autoload.php');
    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);

    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!$id) {
    kick();
}

    $db_query = $pdo->prepare('SELECT PROBLEMSETS.channel_id AS channel_id, CONTENT.*
                                FROM SUBMISSIONS
                                INNER JOIN PROBLEMSETS ON SUBMISSIONS.problemset_id=PROBLEMSETS.SET_ID
                                INNER JOIN CONTENT ON SUBMISSIONS.problem_id=CONTENT.CONTENT_ID
                                WHERE SUBMISSIONS.SUBMISSION_ID=:sid');
    $db_query->execute(['sid' => $id]);
    $row = $db_query->fetch();

    if (!$row) {
        kick();
    }

    if (
        !is_logged_in()
        || !has_permission('main.channels.check_form')
            && !has_permission('main.channels.' . $row['channel_id'] . ".manage")
            && !has_permission('main.channels.' . $row['channel_id'] . ".write")
        || !isset($_POST['form_pts'])
    ) {
        kick();
    }

    if (
        (int)$_POST['form_pts'] < 0
        || (int)$_POST['form_pts'] > $row['maxpoints']
        || $row['type'] != 5
    ) {
        redirect("index.php?p=check_the_form&sid=" . $id . "&error");
    }

    try {
        $db_query = $pdo->prepare('UPDATE SUBMISSIONS SET verification_time=:vertime, score=:score1, score_percentage=(100*:score2/(SELECT DISTINCT maxpoints FROM CONTENT INNER JOIN SUBMISSIONS ON CONTENT.CONTENT_ID=SUBMISSIONS.problem_id WHERE SUBMISSION_ID=:sid1)), comment=:comment WHERE SUBMISSION_ID=:sid2');
        $db_query->execute(['vertime' => date("Y-m-d H:i:s", time()), 'score1' => (int)$_POST['form_pts'], 'score2' => (int)$_POST['form_pts'], 'sid1' => $id, 'sid2' => $id, 'comment' => $purifier->purify($_POST['form_comment'] ?? '-')]);

        redirect("index.php?p=formresult&sid=" . filter_var($_GET['id'], FILTER_VALIDATE_INT));
    } catch (Throwable $t) {
        extended_exception_handler($t);
        redirect("index.php?error");
    }
