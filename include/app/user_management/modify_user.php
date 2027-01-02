<?php

if (!is_logged_in() || !has_permission('main.user_management.modify_user')) {
    kick();
}

if (!isset($_POST['username'], $_POST['name'], $_POST['surname'], $_POST['mail'], $_POST['password'])) {
    kick();
}

$roles = $_POST['roles'] ?? array();
if (!is_array($roles) || empty($roles)) {
    kick();
}

if (mb_strlen($_POST['username']) < 4 || mb_strlen($_POST['username']) > 30) {
    redirect("index.php?p=admin&error#users");
}
if (!preg_match('/^[\p{L}\p{N}_-]+$/u', $_POST['username'])) {
    redirect("index.php?p=admin&error#users");
}
if (!filter_var($_POST['mail'], FILTER_VALIDATE_EMAIL)) {
    redirect("index.php?p=admin&error#users");
}
if (empty(trim($_POST['name'])) || empty(trim($_POST['surname']))) {
    redirect("index.php?p=admin&error#users");
}

try {
    $user_id = $_GET['uid'] ?? null;
    if (!$user_id) {
        kick();
    }
    if (RolesManager::get_roles($user_id)[0]['priority'] < $_SESSION['AUTH_ROLE']['priority']) {
        kick();
    }

    $actor_roles = RolesManager::get_roles();

    if (empty($actor_roles)) {
        throw new Exception("Invalid user role.");
    }

    $actor_priority = $actor_roles[0]['priority'];
    $role_ids = array();

    $db_query = $pdo->prepare('SELECT priority FROM ROLES WHERE ROLE_ID=:rid FOR UPDATE');

    foreach ($roles as $role_id) {
        $rid = filter_var($role_id, FILTER_VALIDATE_INT);

        if ($rid === false || $rid <= 0) {
            throw new Exception("Invalid role ID.");
        }

        $db_query->execute(['rid' => $rid]);
        $priority = $db_query->fetchColumn();

        if ($priority === false || $priority <= $actor_priority || $priority > 999) {
            throw new Exception("Invalid role priority.");
        }

        $role_ids[] = $rid;
    }

    $role_ids = array_unique($role_ids);

    $pdo->beginTransaction();
    $db_query = $pdo->prepare('UPDATE USERS SET username=:username, mail=:mail, name=:name, surname=:surname WHERE USER_ID=:uid');
    $db_query->execute([
        'username' => $_POST['username'],
        'mail' => filter_var($_POST['mail'], FILTER_VALIDATE_EMAIL),
        'name' => trim($_POST['name']),
        'surname' => trim($_POST['surname']),
        'uid' => $user_id
    ]);
    $db_query = $pdo->prepare('DELETE FROM AFFILIATION WHERE user_id=:uid');
    $db_query->execute(['uid' => $user_id]);

    $db_query = $pdo->prepare('INSERT INTO AFFILIATION (user_id, role_id) VALUES (:uid, :rid)');
    foreach ($role_ids as $rid) {
        $db_query->execute(['uid' => $user_id, 'rid' => $rid]);
    }

    $pdo->commit();
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    extended_exception_handler($t);
    redirect("index.php?p=admin&error#users");
}

    redirect("index.php?p=admin#users");
