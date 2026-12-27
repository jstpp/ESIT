<?php

if (!has_permission('main.role_management.delete_role') || !is_logged_in()) {
    kick();
}

    $db_query = $pdo->prepare('SELECT * FROM ROLES WHERE ROLE_ID=:rid');
    $db_query->execute(['rid' => $_POST['rid']]);
    $role = $db_query->fetch();

if (!isset($role['ROLE_ID'])) {
    kick();
}
if ($role['priority'] <= $_SESSION['AUTH_ROLE']['priority'] || in_array($role['priority'], [1, 999])) {
    kick();
}

    $db_query = $pdo->prepare('DELETE FROM ROLES WHERE ROLE_ID=:rid');
    $db_query->execute(['rid' => $_POST['rid']]);
    redirect("index.php?p=admin#users");
