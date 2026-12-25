<?php
    if (!is_logged_in()) {
        force_to_login();
    }
    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        redirect('index.php?p=settings&error');
    }

    $db_query = $pdo->prepare("DELETE FROM USERS WHERE USER_ID=:uid;");
    $db_query->execute(['uid' => $_SESSION['AUTH_ID']]);

    session_destroy();
    redirect("/login/index.php?response=accountdeleted");