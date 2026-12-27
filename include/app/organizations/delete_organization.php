<?php

if (!has_permission('main.organizations.delete') || !is_logged_in()) {
    kick();
}

    $db_query = $pdo->prepare('SELECT * FROM ORGANIZATIONS WHERE ORG_ID=:oid');
    $db_query->execute(['oid' => $_POST['oid']]);
    $role = $db_query->fetch();

if (!isset($role['ORG_ID'])) {
    kick();
}

    $db_query = $pdo->prepare('DELETE FROM ORGANIZATIONS WHERE ORG_ID=:oid');
    $db_query->execute(['oid' => $_POST['oid']]);
    redirect("index.php?p=admin#organizations");
