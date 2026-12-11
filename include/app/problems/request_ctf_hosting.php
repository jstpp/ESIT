<?php
    if (!is_logged_in()) {
        kick();
    }

    if (!api_rate_limit_tick(1200, 300, "send_solutions")) {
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

        $db_query = $pdo->prepare('SELECT DISTINCT problemset FROM CONTENT WHERE CONTENT_ID=:pid');
        $db_query->execute(['pid' => $pid]);
        if (($row = $db_query->fetch()) && !(check_problemset_availability($row['problemset'], $pdo)['is_available'])) {
            redirect("/app/index.php?p=search&error");
        }
    } catch (Throwable $t) {
        extended_exception_handler($t);
        redirect("/app/index.php?p=search&error");
    }

    try {
        $db_query = $pdo->prepare('SELECT * FROM CONTENT_CTF WHERE CONTENT_ID=:pid');
        $db_query->execute(['pid' => $pid]);

        if (!($ctf_content_info = $db_query->fetch())) redirect("/app/index.php?p=search&error");
    } catch (Throwable $t) {
        extended_exception_handler($t);
        redirect("/app/index.php?p=search&error");
    }

    try {
        $ctf_session_id = setup_ctf_session($pdo, $pid);
        if ($ctf_session_id === false) redirect("/app/index.php?p=search&error");
    } catch (Throwable $t) {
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

        $data = json_encode($myObj);
        mqsend($rabbit_mq_host, $rabbit_mq_port, $rabbit_mq_user, $rabbit_mq_password, $data); #credentials from app/core.php
    } catch (Throwable $t) {
        extended_exception_handler($t);
        redirect("/app/index.php?p=search&error");
    }

    redirect("/app/index.php?p=content&id=" . $pid);
?>