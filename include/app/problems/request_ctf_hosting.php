<?php

if (!is_logged_in()) {
    kick();
}

if (!NetworkingHandler::api_rate_limit_tick(1200, 300, "send_solutions")) {
    header('HTTP/1.1 429 Too Many Requests');
    die;
}

    require_once('modules/composer/vendor/autoload.php');
    use PhpAmqpLib\Connection\AMQPStreamConnection;
    use PhpAmqpLib\Message\AMQPMessage;

function mqsend($mq_host, $mq_port, $mq_user, $mq_password, $data): bool
{
    try {
        $connection = new AMQPStreamConnection($mq_host, $mq_port, $mq_user, $mq_password);
        $channel = $connection->channel();

        $msg = new AMQPMessage($data);
        $channel->basic_publish($msg, '', 'esit.ctf');

        $channel->close();
        $connection->close();
        return true;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
}

function setup_ctf_session($pdo, $cid): int|false
{
    try {
        $db_query = $pdo->prepare("INSERT INTO CTF_SESSIONS (content_id, user_id, start_time, end_time) VALUES (:cid, :uid, :start, :end)");
        $db_query->execute(['cid' => $cid, 'uid' => $_SESSION['AUTH_ID'], 'start' => "1900-01-01 10:00:00", 'end' => "1900-01-01 10:00:00"]);
        return (int)$pdo->lastInsertId();
    } catch (Throwable $t) {
        extended_exception_handler($t);
    }
    return false;
}

try {
    $pid = filter_var($_GET['pid'] ?? null, FILTER_VALIDATE_INT);
    if (!$pid || $pid <= 0 || !is_logged_in()) {
        kick();
    }

    $pdo->beginTransaction();

    if (!ContentAccessHandler::canSubmitSolution($pdo, $pid, [2])) {
        $pdo->rollBack();
        redirect("/app/index.php?p=search&error");
    }

    $db_query = $pdo->prepare('SELECT * FROM CONTENT_CTF WHERE CONTENT_ID=:pid LOCK IN SHARE MODE');
    $db_query->execute(['pid' => $pid]);

    if (!($ctf_content_info = $db_query->fetch()) || !in_array((int)$ctf_content_info['mode'], [2, 3], true)) {
        $pdo->rollBack();
        redirect("/app/index.php?p=search&error");
    }

    $db_query = $pdo->prepare('SELECT SESSION_ID FROM CTF_SESSIONS WHERE content_id=:cid AND user_id=:uid AND (end_time > CURRENT_TIMESTAMP() OR end_time=:pending) LIMIT 1');
    $db_query->execute(['cid' => $pid, 'uid' => $_SESSION['AUTH_ID'], 'pending' => '1900-01-01 10:00:00']);
    if ($db_query->fetch() !== false) {
        $pdo->rollBack();
        redirect("/app/index.php?p=search&error");
    }

    $ctf_session_id = setup_ctf_session($pdo, $pid);
    if ($ctf_session_id === false) {
        $pdo->rollBack();
        redirect("/app/index.php?p=search&error");
    }
    $pdo->commit();
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    extended_exception_handler($t);
    redirect("/app/index.php?p=search&error");
}

try {
    $myObj = new stdClass();

    $myObj->session_id = $ctf_session_id;
    $myObj->user_id = $_SESSION['AUTH_ID'];
    $myObj->problem_id = $pid;
    $myObj->execution_mode = $ctf_content_info['mode'];
    $myObj->exposed_port = $ctf_content_info['exposed_port'];
    $myObj->exposure_time = $ctf_content_info['exposure_time'];
    $myObj->listenerUrl = get_misc_value('general_url');
    $myObj->submission_time = date('Y-m-d H:i:s');

    $data = json_encode($myObj, JSON_THROW_ON_ERROR);
    if (!mqsend($rabbit_mq_host, $rabbit_mq_port, $rabbit_mq_user, $rabbit_mq_password, $data)) {
        throw new RuntimeException("CTF request publishing failed.");
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
    redirect("/app/index.php?p=search&error");
}

    redirect("/app/index.php?p=content&id=" . $pid);
