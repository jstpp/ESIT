<?php

    require_once('modules/composer/vendor/autoload.php');
    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);
if (!is_logged_in() || !has_permission('main.user_management.create_user')) {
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
if (is_an_user($_POST['username']) || is_an_user($_POST['mail'])) {
    redirect("index.php?p=admin&error#users");
}
if (empty(trim($_POST['name'])) || empty(trim($_POST['surname']))) {
    redirect("index.php?p=admin&error#users");
}

try {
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
    $user_id = $pdo->query('SELECT UUID()')->fetchColumn();
    $db_query = $pdo->prepare('INSERT INTO USERS (USER_ID, username, password, mail, name, surname) VALUES (:uid, :username, :password, :mail, :name, :surname)');
    $db_query->execute([
        'uid' => $user_id,
        'username' => $purifier->purify($_POST['username']),
        'password' => password_hash($_POST['password'], PASSWORD_ARGON2ID),
        'mail' => filter_var($_POST['mail'], FILTER_VALIDATE_EMAIL),
        'name' => $purifier->purify(trim($_POST['name'])),
        'surname' => $purifier->purify(trim($_POST['surname']))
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
