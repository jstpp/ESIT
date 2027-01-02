<?php

    require_once('modules/composer/vendor/autoload.php');
    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);

function process_content_create_root(int $cid): bool
{
    return StorageHandler::mkdir(
        StorageHandler::contentDir('video', $cid),
        0750,
        true
    );
}

function process_content_check(array $file, string $mode): bool
{
    $mode = strtolower($mode);

    $allowed_types = [
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
        'ogv'  => 'video/ogg'
    ];

    if (
        !isset($allowed_types[$mode], $file['tmp_name'], $file['name'])
        || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_uploaded_file($file['tmp_name'])
    ) {
        return false;
    }

    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== $mode) {
        return false;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    return $finfo->file($file['tmp_name']) === $allowed_types[$mode];
}

function process_content_save(array $file, string $mode, int $cid): string
{
    $mode = strtolower($mode);

    if (!process_content_check($file, $mode)) {
        throw new RuntimeException('Invalid content file.');
    }

    $key = StorageHandler::contentDir('video', $cid) . "/$cid.$mode";

    if (StorageHandler::exists($key)) {
        throw new RuntimeException('File already exists.');
    }

    if (!StorageHandler::upload($file['tmp_name'], $key)) {
        throw new RuntimeException('Upload failed.');
    }

    return $key;
}


    $sid = filter_var($_GET['sid'] ?? null, FILTER_VALIDATE_INT);

    $db_query = $pdo->prepare('SELECT channel_id AS cid FROM PROBLEMSETS WHERE SET_ID=:sid');
    $db_query->execute(['sid' => $sid]);
    $xcid = $db_query->fetch();
    $cid = isset($xcid['cid']) ? $xcid['cid'] : null;

if (
    (!$cid
    || !has_permission('main.channels.add_problem')
    && !has_permission('main.channels.' . $cid . ".write")
    && !has_permission('main.channels.' . $cid . ".manage"))
    || !$sid
) {
    kick();
}
if (!isset($_POST['content_type']) || $_POST['content_type'] <= 5 || $_POST['content_type'] > 7) {
    kick();
}

try {
    $pdo->beginTransaction();

    $db_query = $pdo->prepare('INSERT INTO CONTENT (title, author_id, type, maxattempts, maxpoints, problemset, result_publish_time, publish_time, isarchived, comment) VALUES (:title, :aid, :type, :maxattempts, :maxpoints, :sid, :resultpublishtime, :publishtime, :isarchived, :comment)');
    $db_query->execute([
        'title' => $purifier->purify(trim($_POST['content_title'])),
        'aid' => $_SESSION['AUTH_ID'],
        'type' => filter_var($_POST['content_type'], FILTER_VALIDATE_INT),
        'maxattempts' => 1,
        'maxpoints' => 0,
        'sid' => $sid,
        'resultpublishtime' => $_POST['publish_time'],
        'publishtime' => $_POST['publish_time'],
        'isarchived' => filter_var($_POST['content_isarchived'], FILTER_VALIDATE_INT),
        'comment' => 'https://stream.mux.com/BV3YZtogl89mg9VcNBhhnHm02Y34zI1nlMuMQfAbl3dM/highest.mp4'
    ]);
    $content_id = $pdo->lastInsertId() ?? null;
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    extended_exception_handler($t);
    redirect("index.php?p=search&error");
}

if (!$content_id) {
    redirect("index.php?p=search&error");
}

switch ($_POST['content_type']) {
    case 6:
        if (!isset($_FILES['vid_file'])) {
            kick();
        }
        try {
            if (!process_content_create_root($content_id)) {
                throw new Exception("process_content_create_root() failed");
            }
            if (!process_content_check($_FILES['vid_file'], 'mp4')) {
                throw new Exception("process_content_check() failed");
            }
            $saved_file_path = process_content_save($_FILES['vid_file'], 'mp4', $content_id);
            if ($saved_file_path === null) {
                throw new RuntimeException('Unable to save video.');
            }
        } catch (Throwable $t) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (StorageHandler::isDirectory(StorageHandler::contentDir('video', $content_id))) {
                StorageHandler::deleteDirectory(StorageHandler::contentDir('video', $content_id));
            }
            extended_exception_handler($t);
            redirect("index.php?p=search&error");
        }

        try {
            $db_query = $pdo->prepare('UPDATE CONTENT SET comment=:comment WHERE CONTENT_ID=:cid');
            $db_query->execute([
                'comment' => $saved_file_path,
                'cid' => $content_id
            ]);
            $pdo->commit();
        } catch (Throwable $t) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (StorageHandler::isDirectory(StorageHandler::contentDir('video', $content_id))) {
                StorageHandler::deleteDirectory(StorageHandler::contentDir('video', $content_id));
            }
            extended_exception_handler($t);
            redirect("index.php?p=search&error");
        }
        break;
    case 7:
        if (!isset($_POST['art_content_hidden'])) {
            kick();
        }
        try {
            $db_query = $pdo->prepare('INSERT INTO ARTICLES (contentset_pos, title, author, content, image_path) VALUES (:cid, :ptitle, :pauthor, :pcontent, :pimg)');
            $db_query->execute(['cid' => $content_id, 'ptitle' => htmlentities(trim($_POST['content_title'])), 'pauthor' => $_SESSION['AUTH_USERNAME'], 'pcontent' =>  $purifier->purify($_POST['art_content_hidden']), 'pimg' => load_img_input()]);
            $pdo->commit();
            insert_flash_message('success', __('Success') . '!', __('Your article has been added successfully') . '!');
        } catch (Throwable $t) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            extended_exception_handler($t);
            redirect("index.php?p=search&error");
        }
        break;
    default:
        redirect("index.php?p=search&error");
        break;
}

    redirect('index.php?p=content&id=' . filter_var($content_id, FILTER_VALIDATE_INT));
