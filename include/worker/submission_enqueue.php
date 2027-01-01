<?php

require_once('modules/composer/vendor/autoload.php');
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

if (!is_logged_in()) {
    kick();
}

if (!NetworkingHandler::api_rate_limit_tick(1200, 300, "send_solutions")) {
    header('HTTP/1.1 429 Too Many Requests');
    die;
}

function savesubmission($submission_id, $content, $submission_lang): bool
{
    try {
        $directory = StorageHandler::contentDir('submissions', (int)$submission_id);
        if (
            (!isset($_POST['sendtext']) && !isset($_GET['sid']))
            || StorageHandler::isDirectory($directory) || StorageHandler::exists($directory)
        ) {
            return false;
        }
        if (!StorageHandler::mkdir($directory, 0750, true)) {
            return false;
        }
        foreach (['code', 'misc', 'time', 'output'] as $name) {
            if (!StorageHandler::mkdir($directory . '/' . $name, 0750)) {
                return false;
            }
        }
        $key = $directory . "/code/" . $submission_id . "." . $submission_lang;
        return StorageHandler::put($key, $content) === strlen($content);
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
}

function mqsend($mq_host, $mq_port, $mq_user, $mq_password, $data): bool
{
    try {
        $connection = new AMQPStreamConnection($mq_host, $mq_port, $mq_user, $mq_password);
        $channel = $connection->channel();

        $msg = new AMQPMessage($data);
        $channel->basic_publish($msg, '', 'esit');

        $channel->close();
        $connection->close();
        return true;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
}

function zip_submission($submission_id): string
{
    $directory = StorageHandler::contentDir('submissions', (int)$submission_id);
    $bytes = StorageHandler::zipDirectories($directory, ['code', 'misc', 'time', 'output']);
    $key = $directory . '/' . $submission_id . '.zip';
    if (StorageHandler::put($key, $bytes) !== strlen($bytes)) {
        throw new RuntimeException('Cannot save submission archive.');
    }
    return $bytes;
}

    $sid = filter_var($_GET['sid'] ?? null, FILTER_VALIDATE_INT);
    $pid = filter_var($_GET['pid'] ?? null, FILTER_VALIDATE_INT);
if ((!isset($_POST['lang']) && !$sid) || !is_logged_in()) {
    kick();
}

try {
    if ($sid && has_permission('main.solutions.exec.recheck')) {
        $db_query = $pdo->prepare('SELECT * FROM SUBMISSIONS WHERE SUBMISSION_ID=:sid');
        $db_query->execute(['sid' => $sid]);
        if ($recheck_submission = $db_query->fetch()) {
            $submission_lang = $recheck_submission['submission_lang'];
            $uid = $recheck_submission['user_id'];
            $pid = $recheck_submission['problem_id'];
            $sendtext = StorageHandler::get(StorageHandler::contentDir('submissions', (int)$sid) . "/code/" . $sid . "." . $submission_lang);
            if ($sendtext === false) {
                throw new RuntimeException('Cannot read submission code.');
            }
        } else {
            kick();
        }
    } else {
        if (!$pid) {
            kick();
        }
        $submission_lang = $_POST['lang'];
        $uid = $_SESSION['AUTH_ID'];
        $sendtext = $_POST['sendtext'];
    }

    switch ($submission_lang ?? null) {
        case "cpp":
        case "py":
        case "java":
        case "rs":
            $resultdest = "algresult";
            break;
        case "sql":
            $resultdest = "dbtresult";
            break;
        default:
            $submission_lang = "py";
            $resultdest = "algresult";
            break;
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
    redirect("/app/index.php?p=search&error");
}

    $submission_type = "normal";
    $submission_mode = 1;

if (isset($_GET['mode'])) {
    if ($_GET['mode'] == "silent" && has_permission('main.solutions.exec.silent')) {
        $submission_type = "silent";
        $submission_mode = 2;
    } elseif ($_GET['mode'] == "recheck" && has_permission('main.solutions.exec.recheck')) {
        $submission_type = "recheck";
        $submission_mode = 3;
    }
}

if ((bool)$sid !== ($submission_mode === 3)) {
    kick();
}

try {
    $pdo->beginTransaction();
    if (!ContentAccessHandler::canSubmitSolution($pdo, $pid, ($submission_lang === 'sql') ? [8] : [1], $submission_mode)) {
        $pdo->rollBack();
        redirect("/app/index.php?p=search&error");
    }
    $db_query = $pdo->prepare('INSERT INTO SUBMISSIONS (problem_id, problemset_id, user_id, verification_time, score, score_percentage, submission_lang, mode) VALUES (:pid, (SELECT DISTINCT problemset FROM CONTENT WHERE CONTENT_ID=:xpid), :uid, :ver_time, -1, -1, :sub_lang, :mode)');
    $db_query->execute(['pid' => $pid, 'xpid' => $pid, 'uid' => $uid, "ver_time" => "1900-01-01 10:00:00", "sub_lang" => $submission_lang, "mode" => $submission_mode]);
    $submission_id = $pdo->lastInsertId();

    $tests = array();

    $db_query = $pdo->prepare('SELECT * FROM ALG_TEST_LIST WHERE problem_id=:pid');
    $db_query->execute(['pid' => $pid]);

    while ($row = $db_query->fetch()) {
        array_push($tests, $row);
    }
    if (count($tests) < 1) {
        kick();
    }

    if (!savesubmission($submission_id, $sendtext, $submission_lang)) {
        throw new RuntimeException("Saving submission failed.");
    }
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    extended_exception_handler($t);
    redirect("/app/index.php?p=search&error");
}

try {
    $myObj = new stdClass();

    $myObj->submission_id = $submission_id;
    $myObj->submission_type = $submission_type;
    $myObj->user_id = $uid;
    $myObj->problem_id = $pid;
    $myObj->submission_lang = $submission_lang;
    $myObj->tests = $tests;
    $myObj->listenerUrl = get_misc_value('general_url');
    $myObj->submission_time = date('Y-m-d H:i:s');
    $myObj->submission_file = base64_encode(zip_submission($submission_id));

    $data = json_encode($myObj, JSON_THROW_ON_ERROR);
    if (!mqsend($rabbit_mq_host, $rabbit_mq_port, $rabbit_mq_user, $rabbit_mq_password, $data)) {
        throw new RuntimeException("Submission publishing failed.");
    }

    if ($submission_type == "recheck" && $sid) {
        $db_query = $pdo->prepare('DELETE FROM REEVALUATION_REQUESTS WHERE submission_id=:sid');
        $db_query->execute(['sid' => $sid]);
    }

    $pdo->commit();
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    extended_exception_handler($t);
    redirect("/app/index.php?p=search&error");
}

    redirect("index.php?p=" . $resultdest . "&sid=" . $submission_id);
    die;
