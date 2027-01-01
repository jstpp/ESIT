<?php

function validate_uploaded_file(
    array $file,
    array $allowed_types,
    int $max_size = 200000000
): bool {
    try {
        if (!isset($file['error'], $file['tmp_name'], $file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return false;
        }

        $actual_size = filesize($file['tmp_name']);
        if ($actual_size === false || $actual_size <= 0 || $actual_size > $max_size) {
            return false;
        }
        if (!isset($file['size']) || (int)$file['size'] !== $actual_size) {
            return false;
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed_types[$extension])) {
            return false;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if ($mime === false || !in_array($mime, $allowed_types[$extension], true)) {
            return false;
        }

        return true;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
}

function process_resource(
    array $file,
    array $allowed_types,
    int $rid,
    string $org_link
): string|false {
    try {
        if (!validate_uploaded_file($file, $allowed_types)) {
            throw new Exception("Invalid file");
        }
        if ($rid <= 0) {
            throw new Exception("Invalid resource ID");
        }
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        $directory = 'portal/resources/' . $rid;
        if (!StorageHandler::isDirectory($directory) && !StorageHandler::mkdir($directory, 0755, true)) {
            throw new Exception("Cannot create resource directory");
        }

        $file_type = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $target_file = "$directory/$rid.$file_type";
        if (StorageHandler::exists($target_file) || !StorageHandler::upload($file['tmp_name'], $target_file)) {
            return false;
        }

        $target_file = $org_link . "/include/resources/$rid/$rid.$file_type";
        return $target_file;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
}


if (!isset($_GET['mode']) || !is_logged_in() || !has_permission('main.portal.modify_resources')) {
    kick();
}
    $org_link = get_misc_value("general_url");

    $pdf_types = [
        'pdf' => ['application/pdf']
    ];

    $image_types = [
        'gif'  => ['image/gif'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp']
    ];

    try {
        if ($_GET['mode'] == "quests") {
            $i = 1;
            while (isset($_FILES['quest_file_' . $i]) and isset($_POST['quest_name_' . $i])) {
                $pdo->beginTransaction();
                if (!validate_uploaded_file($_FILES['quest_file_' . $i], $pdf_types)) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $i++;
                    continue;
                }
                $db_query = $pdo->prepare('INSERT INTO PORTAL_RESOURCES (resource_type, resource_name, resource_path) VALUES ("quests", :rname, :rpath)');
                $db_query->execute(['rname' => $_POST['quest_name_' . $i], 'rpath' => '-']);
                $resource_id = $pdo->lastInsertId();
                $resource_path = process_resource($_FILES['quest_file_' . $i], $pdf_types, $resource_id, get_misc_value('general_url'));
                if (!$resource_path || strlen($resource_path) < 2) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $i++;
                    continue;
                }
                $is_actual = (isset($_POST['is_actual_' . $i])) ? 1 : 0;
                $db_query = $pdo->prepare('UPDATE PORTAL_RESOURCES SET resource_path=:rpath, is_actual=:ia WHERE RESOURCE_ID=:rid');
                $db_query->execute(['rid' => $resource_id, 'rpath' => $resource_path, 'ia' => $is_actual]);

                $pdo->commit();
                $i++;
            }
        } elseif ($_GET['mode'] == "docs") {
            $i = 1;
            while (isset($_FILES['document_file_' . $i]) and isset($_POST['document_name_' . $i])) {
                $pdo->beginTransaction();
                if (!validate_uploaded_file($_FILES['document_file_' . $i], $pdf_types)) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $i++;
                    continue;
                }
                $db_query = $pdo->prepare('INSERT INTO PORTAL_RESOURCES (resource_type, resource_name, resource_path) VALUES ("documents", :rname, :rpath)');
                $db_query->execute(['rname' => $_POST['document_name_' . $i], 'rpath' => '-']);
                $resource_id = $pdo->lastInsertId();
                $resource_path = process_resource($_FILES['document_file_' . $i], $pdf_types, $resource_id, $org_link);
                if (!$resource_path || strlen($resource_path) < 2) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $i++;
                    continue;
                }

                $db_query = $pdo->prepare('UPDATE PORTAL_RESOURCES SET resource_path=:rpath WHERE RESOURCE_ID=:rid');
                $db_query->execute(['rpath' => $resource_path, 'rid' => $resource_id]);
                $pdo->commit();
                $i++;
            }
        } elseif ($_GET['mode'] == "logo") {
            $i = 1;
            while (isset($_FILES['logo_file_' . $i]) and isset($_POST['logo_name_' . $i]) and isset($_POST['logo_href_' . $i])) {
                $pdo->beginTransaction();
                if (!validate_uploaded_file($_FILES['logo_file_' . $i], $image_types)) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $i++;
                    continue;
                }
                $db_query = $pdo->prepare('INSERT INTO PORTAL_RESOURCES (resource_type, resource_name, resource_path, resource_comment) VALUES ("logo", :rname, :rpath, :rcomment)');
                $db_query->execute(['rname' => $_POST['logo_name_' . $i], 'rpath' => '-', 'rcomment' => $_POST['logo_href_' . $i]]);
                $resource_id = $pdo->lastInsertId();
                $resource_path = process_resource($_FILES['logo_file_' . $i], $image_types, $resource_id, get_misc_value('general_url'));
                if (!$resource_path || strlen($resource_path) < 2) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $i++;
                    continue;
                }

                $db_query = $pdo->prepare('UPDATE PORTAL_RESOURCES SET resource_path=:rpath WHERE RESOURCE_ID=:rid');
                $db_query->execute(['rpath' => $resource_path, 'rid' => $resource_id]);
                $pdo->commit();
                $i++;
            }
        } elseif ($_GET['mode'] == "terms") {
            $pdo->beginTransaction();
            $db_query = $pdo->prepare('DELETE FROM TERMS');
            $db_query->execute();

            $i = 1;
            while (isset($_POST['term_name_' . $i])) {
                if (strlen($_POST['term_name_' . $i]) > 1) {
                    $db_query = $pdo->prepare('INSERT INTO TERMS (term_name, term_begin, term_end) VALUES (:tname, :tb, :te)');
                    $db_query->execute(['tname' => $_POST['term_name_' . $i], 'tb' => $_POST['term_begin_' . $i], 'te' => $_POST['term_end_' . $i]]);
                }
                $i++;
            }
            $pdo->commit();
        } elseif ($_GET['mode'] == "socialmedia") {
            $pdo->beginTransaction();
            $db_query = $pdo->prepare('DELETE FROM MISC WHERE misc_name LIKE "social_media_%"');
            $db_query->execute();

            if (isset($_POST['yt_href'])) {
                $db_query = $pdo->prepare('INSERT INTO MISC (misc_name, misc_value) VALUES ("social_media_yt", :mv)');
                $db_query->execute(['mv' => $_POST['yt_href']]);
            }
            if (isset($_POST['ig_href'])) {
                $db_query = $pdo->prepare('INSERT INTO MISC (misc_name, misc_value) VALUES ("social_media_ig", :mv)');
                $db_query->execute(['mv' => $_POST['ig_href']]);
            }
            if (isset($_POST['fb_href'])) {
                $db_query = $pdo->prepare('INSERT INTO MISC (misc_name, misc_value) VALUES ("social_media_fb", :mv)');
                $db_query->execute(['mv' => $_POST['fb_href']]);
            }
            $pdo->commit();
        } elseif ($_GET['mode'] == "general") {
            $pdo->beginTransaction();
            $db_query = $pdo->prepare('DELETE FROM MISC WHERE misc_name IN ("general_title", "general_motd");');
            $db_query->execute();

            if (isset($_POST['g_title'])) {
                $db_query = $pdo->prepare('INSERT INTO MISC (misc_name, misc_value) VALUES ("general_title", :mv)');
                $db_query->execute(['mv' => $_POST['g_title']]);
            }
            if (isset($_POST['g_motd'])) {
                $db_query = $pdo->prepare('INSERT INTO MISC (misc_name, misc_value) VALUES ("general_motd", :mv)');
                $db_query->execute(['mv' => $_POST['g_motd']]);
            }
            $pdo->commit();
        } elseif ($_GET['mode'] == "remove" and isset($_GET['rid'])) {
            $db_query = $pdo->prepare('DELETE FROM PORTAL_RESOURCES WHERE RESOURCE_ID=:rid');
            $db_query->execute(['rid' => filter_var($_GET['rid'], FILTER_VALIDATE_INT)]);
        } elseif ($_GET['mode'] == "archive" and isset($_GET['rid']) and isset($_GET['rnew'])) {
            $is_actual = (filter_var($_GET['rnew'], FILTER_VALIDATE_INT) == 1) ? 1 : 0;
            $db_query = $pdo->prepare('UPDATE PORTAL_RESOURCES SET is_actual=:ia WHERE RESOURCE_ID=:rid');
            $db_query->execute(['ia' => $is_actual, 'rid' => filter_var($_GET['rid'], FILTER_VALIDATE_INT)]);
        } else {
            kick();
            die;
        }
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        extended_exception_handler($t);
        redirect("index.php?p=portal&error");
    }

    redirect("index.php?p=portal");
