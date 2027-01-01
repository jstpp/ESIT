<?php

    require_once('modules/composer/vendor/autoload.php');

    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);

function ensure_directory(string $key): void
{
    $path = StorageHandler::objectPath($key);
    if (!is_dir($path) && !StorageHandler::mkdir($key, 0750, true) && !is_dir($path)) {
        throw new Exception("Cannot ensure usability of " . $path);
    }

    if (!(is_dir($path) && is_writable($path))) {
        throw new Exception("Cannot ensure usability of " . $path);
    }
}

function process_alg_create_root(int $pid): bool
{
    try {
        ensure_directory(StorageHandler::contentDir('alg', $pid));
        ensure_directory(StorageHandler::contentDir('alg', $pid) . "/in");
        ensure_directory(StorageHandler::contentDir('alg', $pid) . "/out");
        ensure_directory(StorageHandler::contentDir('alg', $pid) . "/pdf");
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
    return true;
}

function process_ctf_public_create_root(int $pid): bool
{
    try {
        ensure_directory(StorageHandler::contentDir('ctf-public', $pid));
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
    return true;
}

function process_ctf_private_create_root(int $pid): bool
{
    try {
        ensure_directory(StorageHandler::contentDir('ctf-private', $pid));
        ensure_directory(StorageHandler::contentDir('ctf-private', $pid) . "/files");
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
    return true;
}

function process_form_create_root(int $pid): bool
{
    try {
        ensure_directory(StorageHandler::contentDir('alg', $pid));
        ensure_directory(StorageHandler::contentDir('alg', $pid) . "/pdf");
        ensure_directory(StorageHandler::contentDir('alg', $pid) . "/sqlite");
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
    return true;
}

function process_alg_check(
    array $file,
    string $required_extension,
    int $max_size = 20000000
): bool {
    try {
        if (!isset($file['error'], $file['tmp_name'], $file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return false;
        }

        $restricted_extensions = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar', 'shtml', 'phtml', 'pht', 'pl', 'cgi', 'htaccess'];
        $file_extension = strtolower(pathinfo(basename($file["name"]), PATHINFO_EXTENSION));
        if (in_array($file_extension, $restricted_extensions, true)) {
            return false;
        }

        $actual_size = filesize($file['tmp_name']);
        if ($actual_size === false || $actual_size <= 0 || $actual_size > $max_size) {
            return false;
        }
        if (!isset($file['size']) || (int)$file['size'] !== $actual_size) {
            return false;
        }
        if ($file["size"] > $max_size) {
            return false;
        }

        if ($file_extension != $required_extension) {
            return false;
        }

        return true;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
}

function process_alg_file(
    array $file,
    string $mode,
    int $pid,
    int $tid
): ?string {
    $pid = (int)$pid;
    $tid = (int)$tid;
    try {
        $file_type = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $target_file = StorageHandler::contentDir('alg', $pid) . "/" . $mode . "/" . $tid . "." . $file_type;

        if (StorageHandler::exists($target_file)) {
            return null;
        }
        if (!StorageHandler::upload($file["tmp_name"], $target_file)) {
            return null;
        }

        return $target_file;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return null;
    }
}

function process_alg_content(
    array $file,
    string $mode,
    int $pid
): ?string {
    $pid = (int)$pid;
    try {
        $file_type = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $target_file = StorageHandler::contentDir('alg', $pid) . "/" . $mode . "/" . $pid . "." . $file_type;

        if (StorageHandler::exists($target_file)) {
            return null;
        }
        if (!StorageHandler::upload($file["tmp_name"], $target_file)) {
            return null;
        }

        return $target_file;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return null;
    }
}

function process_ctf_public_file(
    array $file,
    int $pid
): ?string {
    $pid = (int)$pid;
    try {
        $file_type = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $target_file = StorageHandler::contentDir('ctf-public', $pid) . "/" . $pid . "." . $file_type;

        if (StorageHandler::exists($target_file)) {
            return null;
        }
        if (!StorageHandler::upload($file["tmp_name"], $target_file)) {
            return null;
        }

        return $target_file;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return null;
    }
}

function process_ctf_private_file(
    array $file,
    int $pid
): ?string {
    $pid = (int)$pid;
    try {
        $file_type = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $target_file = StorageHandler::contentDir('ctf-private', $pid) . "/files/" . $pid . "." . $file_type;

        if (StorageHandler::exists($target_file)) {
            return null;
        }
        if (!StorageHandler::upload($file["tmp_name"], $target_file)) {
            return null;
        }

        return $target_file;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return null;
    }
}

function sql_result_signature(string $json): array
{
    if (PHP_INT_SIZE !== 8 || strlen($json) > 1024 * 1024) {
        throw new RuntimeException(
            "Invalid SQL result size or platform"
        );
    }

    $data = json_decode(
        $json,
        false,
        8,
        JSON_THROW_ON_ERROR
    );

    if (
        !is_object($data)
        || count(get_object_vars($data)) !== 2
        || !isset($data->columns, $data->rows)
        || !is_int($data->columns)
        || $data->columns < 1
        || $data->columns > 100
        || !is_array($data->rows)
        || count($data->rows) > 10000
    ) {
        throw new InvalidArgumentException(
            "Invalid SQL result structure"
        );
    }

    $rows = [];

    foreach ($data->rows as $row) {
        if (
            !is_array($row)
            || count($row) !== $data->columns
        ) {
            throw new InvalidArgumentException(
                "Invalid SQL result row"
            );
        }

        $values = [];

        foreach ($row as $value) {
            if (
                $value === null
                || is_int($value)
                || is_string($value)
            ) {
                $values[] = $value;
            } elseif (is_float($value) && is_finite($value)) {
                $values[] = [
                    'real' => bin2hex(pack('E', $value))
                ];
            } elseif (
                is_object($value)
                && count(get_object_vars($value)) === 1
                && isset($value->blob_hex)
                && is_string($value->blob_hex)
                && strlen($value->blob_hex) % 2 === 0
                && strspn(
                    $value->blob_hex,
                    '0123456789abcdef'
                ) === strlen($value->blob_hex)
            ) {
                $values[] = [
                    'blob_hex' => $value->blob_hex
                ];
            } else {
                throw new InvalidArgumentException(
                    "Invalid SQL result value"
                );
            }
        }

        $rows[] = serialize($values);
    }

    sort($rows, SORT_STRING);

    return [$data->columns, $rows];
}

    $sid = filter_var($_GET['sid'] ?? null, FILTER_VALIDATE_INT);
if (!has_permission('main.channels.add_content') || !$sid || $sid <= 0) {
    kick();
}

    $db_query = $pdo->prepare('SELECT * FROM PROBLEMSETS WHERE SET_ID=:setid AND author_id=:aid');
    $db_query->execute(['setid' => $sid, 'aid' => $_SESSION['AUTH_ID']]);
    $row = $db_query->fetch();

if (!$row) {
    kick();
}

$problem_type = filter_var($_POST['problem_type'] ?? null, FILTER_VALIDATE_INT);
if (in_array($problem_type, [1, 2, 3, 4, 5, 8], true)) {
    try {
        $pdo->beginTransaction();
        $db_query = $pdo->prepare('INSERT INTO CONTENT (title, author_id, type, maxattempts, maxpoints, problemset, result_publish_time, publish_time, isarchived) VALUES (:title, :aid, :type, :maxattempts, :maxpoints, :sid, :resultpublishtime, :publishtime, :isarchived)');
        $db_query->execute(['title' => $purifier->purify($_POST['problem_title']), 'aid' => $_SESSION['AUTH_ID'], 'type' => filter_var($_POST['problem_type'], FILTER_VALIDATE_INT), 'maxattempts' => filter_var($_POST['problem_maxattempts'], FILTER_VALIDATE_INT), 'maxpoints' => filter_var($_POST['problem_points'], FILTER_VALIDATE_INT), 'sid' => filter_var($_GET['sid'], FILTER_VALIDATE_INT), 'resultpublishtime' => $_POST['result_publish_time'], 'publishtime' => $_POST['publish_time'], 'isarchived' => filter_var($_POST['problem_isarchived'], FILTER_VALIDATE_INT)]);
        $content_id = $pdo->lastInsertId();
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        extended_exception_handler($t);
        redirect("index.php?p=search&error");
    }
}

if (!isset($content_id)) {
    redirect("index.php?p=search&error");
}

try {
    if ((int)$_POST['problem_type'] == 1) {
        $i = 0;
        $j = 0;
        if (!process_alg_create_root($content_id)) {
            throw new Exception("Cannot create algorithm directories");
        }
        while (isset($_FILES['in_' . ($i + 1)]) and isset($_FILES['out_' . ($i + 1)]) and isset($_POST['memory_' . ($i + 1)]) and isset($_POST['time_' . ($i + 1)])) {
            if (process_alg_check($_FILES['in_' . ($i + 1)], "in") and process_alg_check($_FILES['out_' . ($i + 1)], "out")) {
                $db_query = $pdo->prepare('INSERT INTO ALG_TEST_LIST (test_author_id, problem_id, max_time, max_memory, weight) VALUES (:aid, :pid, :time, :memory, :weight)');
                $db_query->execute(['aid' => $_SESSION['AUTH_ID'], 'pid' => $content_id, 'time' => $_POST['time_' . ($i + 1)], 'memory' => $_POST['memory_' . ($i + 1)], 'weight' => $_POST['weight_' . ($i + 1)]]);
                $test_id = $pdo->lastInsertId();

                $input_path = process_alg_file($_FILES['in_' . ($i + 1)], "in", $content_id, $test_id);
                $output_path = process_alg_file($_FILES['out_' . ($i + 1)], "out", $content_id, $test_id);
                if ($input_path === null || $output_path === null) {
                    throw new Exception("Cannot save algorithm test files");
                }

                echo("Test " . ($i + 1) . " - OK");
                $j++;
            }
            $i++;
        }
        if ($j > 0 and process_alg_check($_FILES['alg_file'], "pdf")) {
            process_alg_content($_FILES['alg_file'], "pdf", $content_id);
        }
    } elseif ((int)$_POST['problem_type'] == 2) {
        $ctf_template = filter_var($_POST['ctf_template_select'] ?? null, FILTER_VALIDATE_INT) ?? 0;
        if (!$ctf_template || $ctf_template <= 0 || $ctf_template > 3 || !isset($_POST['ctf_flag'])) {
            echo($ctf_template . $_POST['ctf_flag']);
            kick();
        }

        switch ($ctf_template) {
            case 1:
                $port = -1;
                $exposure_time = -1;
                if (
                    !isset($_FILES['ctf_file'])
                    || !process_alg_check(
                        $_FILES['ctf_file'],
                        strtolower(pathinfo($_FILES['ctf_file']['name'], PATHINFO_EXTENSION))
                    )
                ) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    kick();
                    die;
                }

                if (!process_ctf_public_create_root($content_id)) {
                    throw new Exception("Cannot create ctf directories");
                }
                if (!process_ctf_public_file($_FILES['ctf_file'], $content_id)) {
                    throw new Exception("Cannot save ctf files");
                }
                break;
            case 2:
                $port = filter_var($_POST['ctf_exposed_port'] ?? null, FILTER_VALIDATE_INT) ?? 0;
                if (!$port || $port <= 0 || $port >= 65536) {
                    kick();
                }

                $exposure_time = filter_var($_POST['ctf_exposure_time_2'] ?? null, FILTER_VALIDATE_INT) ?? 0;
                if (!$exposure_time || $exposure_time <= 1 || $exposure_time >= 61) {
                    kick();
                }

                if (!isset($_FILES['ctf_dockerfile'], $_POST['ctf_exposed_port'])) {
                    kick();
                }
                if (!process_alg_check($_FILES['ctf_dockerfile'], strtolower(pathinfo($_FILES['ctf_dockerfile']['name'], PATHINFO_EXTENSION)))) {
                    kick();
                }
                if (!process_ctf_private_create_root($content_id)) {
                    throw new Exception("Cannot create ctf directories");
                }
                if (!process_ctf_private_file($_FILES['ctf_dockerfile'], $content_id)) {
                    throw new Exception("Cannot save ctf files");
                }
                break;
            default:
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                kick();
                break;
        }
        $db_query = $pdo->prepare('INSERT INTO CONTENT_CTF (CONTENT_ID, mode, exposed_port, exposure_time) VALUES (:cid, :mode, :port, :time)');
        $db_query->execute(['cid' => $content_id, 'mode' => $ctf_template, 'port' => $port, 'time' => $exposure_time]);
        $db_query = $pdo->prepare('UPDATE CONTENT SET comment=:flag WHERE CONTENT_ID=:pid');
        $db_query->execute(['flag' => $_POST['ctf_flag'], 'pid' => $content_id]);
    } elseif ((int)$_POST['problem_type'] == 3) {
        $i = 0;
        $j = 0;
        $correct = '';
        while (isset($_POST['s_question_' . ($i + 1)])) {
            $aws = $_POST['correct_' . ($i + 1)];

            $answers = array("a" => $_POST['q_a_' . ($i + 1)], "b" => $_POST['q_b_' . ($i + 1)], "c" => $_POST['q_c_' . ($i + 1)], "d" => $_POST['q_d_' . ($i + 1)]);
            $db_query = $pdo->prepare('INSERT INTO TEST_QUESTIONS (problem_id, question, answers) VALUES (:pid, :question, :answers)');
            $db_query->execute(['pid' => $content_id, 'question' => $_POST['s_question_' . ($i + 1)], 'answers' => strval(json_encode($answers))]);
            $i++;
            $correct = $correct . $aws . '
    ';
        }
        $db_query = $pdo->prepare('UPDATE CONTENT SET comment=:correct WHERE CONTENT_ID=:pid');
        $db_query->execute(['correct' => $correct, 'pid' => $content_id]);
    } elseif ((int)$_POST['problem_type'] == 4) {
        $i = 0;
        $j = 0;
        $correct = '';
        while (isset($_POST['m_question_' . ($i + 1)])) {
            $aws = '';
            if (isset($_POST['correct_a_' . ($i + 1)])) {
                $aws = $aws . 'a';
            }
            if (isset($_POST['correct_b_' . ($i + 1)])) {
                $aws = $aws . 'b';
            }
            if (isset($_POST['correct_c_' . ($i + 1)])) {
                $aws = $aws . 'c';
            }
            if (isset($_POST['correct_d_' . ($i + 1)])) {
                $aws = $aws . 'd';
            }

            $answers = array("a" => $_POST['qm_a_' . ($i + 1)], "b" => $_POST['qm_b_' . ($i + 1)], "c" => $_POST['qm_c_' . ($i + 1)], "d" => $_POST['qm_d_' . ($i + 1)]);
            $db_query = $pdo->prepare('INSERT INTO TEST_QUESTIONS (problem_id, question, answers) VALUES (:pid, :question, :answers)');
            $db_query->execute(['pid' => $content_id, 'question' => $purifier->purify($_POST['m_question_' . ($i + 1)]), 'answers' => $purifier->purify(strval(json_encode($answers)))]);
            $i++;
            $correct = $correct . $aws . '
    ';
        }
        $db_query = $pdo->prepare('UPDATE CONTENT SET comment=:correct WHERE CONTENT_ID=:pid');
        $db_query->execute(['correct' => $correct, 'pid' => $content_id]);
    } elseif ((int)$_POST['problem_type'] == 5) {
        if (!process_alg_check($_FILES['alg_file'], "pdf")) {
            throw new Exception("Cannot save PDF file");
        }
        if (!process_form_create_root($content_id)) {
            throw new Exception("Cannot create form directories");
        }
        if (!process_alg_content($_FILES['alg_file'], "pdf", $content_id)) {
            throw new Exception("Cannot create form PDF file");
        }
    } elseif ($problem_type === 8) {
        if (!isset($_FILES['alg_file']) || !is_array($_FILES['alg_file']) || !process_alg_check($_FILES['alg_file'], "pdf")) {
            throw new Exception("Invalid PDF file");
        }

        if (!isset($_FILES['dbt_database']) || !is_array($_FILES['dbt_database']) || !process_alg_check($_FILES['dbt_database'], "sqlite")) {
            throw new Exception("Invalid SQLite file");
        }

        $header = file_get_contents($_FILES['dbt_database']['tmp_name'], false, null, 0, 16);

        if ($header !== "SQLite format 3\0") {
            throw new Exception("Invalid SQLite header");
        }

        $model_query = $_POST['dbt_model_query_sql_editor_content'] ?? null;
        $expected = $_POST['dbt_expected_result'] ?? null;

        if (
            !is_string($model_query)
            || trim($model_query) === ''
            || strlen($model_query) > 65535
            || str_contains($model_query, "\0")
            || preg_match('//u', $model_query) !== 1
        ) {
            throw new Exception("Invalid model query");
        }

        if (!is_string($expected) || strlen($expected) >= 1024 * 1024) {
            throw new Exception("Invalid expected result");
        }

        sql_result_signature($expected);

        $root = StorageHandler::contentDir('alg', (int)$content_id);

        foreach (['pdf', 'sqlite', 'out'] as $dir) {
            ensure_directory($root . '/' . $dir);
        }

        $db_query = $pdo->prepare(
            'INSERT INTO ALG_TEST_LIST
            (test_author_id, problem_id, max_time, max_memory, weight)
            VALUES (:aid, :pid, :time, :memory, :weight)'
        );

        $db_query->execute([
            'aid' => $_SESSION['AUTH_ID'],
            'pid' => $content_id,
            'time' => 16,
            'memory' => 256,
            'weight' => 1
        ]);

        $test_id = (int)$pdo->lastInsertId();
        $pdf_path = process_alg_content(
            $_FILES['alg_file'],
            "pdf",
            $content_id
        );

        if ($pdf_path === null) {
            throw new Exception("Cannot save PDF file");
        }

        $dbt_written_files[] = StorageHandler::objectPath($pdf_path);

        $db_path = process_alg_file(
            $_FILES['dbt_database'],
            "sqlite",
            $content_id,
            $test_id
        );

        if ($db_path === null) {
            throw new Exception("Cannot save database");
        }

        $dbt_written_files[] = StorageHandler::objectPath($db_path);

        $output_file = $root
            . '/out/'
            . $test_id
            . '.out';

        $temporary = tempnam(
            StorageHandler::objectPath($root . '/out'),
            'result-'
        );

        if ($temporary === false) {
            throw new Exception(
                "Cannot create expected result file"
            );
        }

        $dbt_written_files[] = $temporary;

        $expected .= "\n";

        if (
            file_put_contents($temporary, $expected)
                !== strlen($expected)
            || !rename($temporary, StorageHandler::objectPath($output_file))
        ) {
            throw new Exception("Cannot save expected result");
        }

        $dbt_written_files[] = StorageHandler::objectPath($output_file);

        $db_query = $pdo->prepare(
            'UPDATE CONTENT SET comment=:querycontent
            WHERE CONTENT_ID=:pid'
        );

        $db_query->execute([
            'querycontent' => $model_query,
            'pid' => $content_id
        ]);
    } else {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        kick();
    }
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    extended_exception_handler($t);
    redirect("index.php?p=search&error");
}

try {
    $db_query = $pdo->prepare('INSERT INTO NOTIFICATIONS (user_id, content) SELECT f.user_id, :content FROM FOLLOWS f WHERE f.channel_id = :cid');
    $db_query->execute(['content' => 'New problems in channels followed by You.', 'cid' => $row['channel_id']]);
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    extended_exception_handler($t);
    redirect("index.php?p=search&error");
}

if ($pdo->inTransaction()) {
    $pdo->commit();
}

    redirect('index.php?p=content&id=' . filter_var($content_id, FILTER_VALIDATE_INT));
