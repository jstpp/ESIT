<?php

if (!is_logged_in() || !has_permission('main.portal.deletepost')) {
    kick();
}
if (filter_var($_GET['id'], FILTER_VALIDATE_INT) === false || filter_var($_GET['id'], FILTER_VALIDATE_INT) === null) {
    kick();
}
try {
    $db_query = $pdo->prepare('SELECT * FROM ARTICLES WHERE id=:pid');
    $db_query->execute(['pid' => filter_var($_GET['id'], FILTER_VALIDATE_INT)]);
    if ($row = $db_query->fetch()) {
        $headerimagename = $row['image_path'];
    }

    $db_query = $pdo->prepare('DELETE FROM ARTICLES WHERE id=:pid');
    $db_query->execute(['pid' => filter_var($_GET['id'], FILTER_VALIDATE_INT)]);

    if (preg_match('~^img/articles/header/([a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp))$~D', $headerimagename ?? '', $m)) {
        $key = 'articles/img/header/' . $m[1];
        if (StorageHandler::exists($key)) {
            StorageHandler::delete($key);
        }
    }

    redirect("index.php?p=portal");
} catch (Throwable $t) {
    extended_exception_handler($t);
    redirect("index.php?p=portal&error");
}
