<?php

    include(__DIR__ . '/../../include/app/core.php');
if (!isset($_GET['s'])) {
    kick();
}

if ($_GET['s'] == "logout") {
    include(__DIR__ . '/../../include/login/logout.php');
} elseif ($_GET['s'] == "auth") {
    if (!NetworkingHandler::api_rate_limit_tick(150, 600, "auth")) {
        header('HTTP/1.1 429 Too Many Requests');
        die;
    }
    include(__DIR__ . '/../../include/login/auth.php');
} elseif ($_GET['s'] == "passrecovery_mail") {
    if (!NetworkingHandler::api_rate_limit_tick(180, 600, "auth")) {
        header('HTTP/1.1 429 Too Many Requests');
        die;
    }
    include(__DIR__ . '/../../include/login/passrecovery_mail.php');
} elseif ($_GET['s'] == "passrecovery_pass") {
    if (!NetworkingHandler::api_rate_limit_tick(180, 600, "auth")) {
        header('HTTP/1.1 429 Too Many Requests');
        die;
    }
    include(__DIR__ . '/../../include/login/passrecovery_pass.php');
} else {
    header('HTTP/1.1 404 Not Found');
    die;
}
?>
<style>
    * {
        background-color: rgba(39, 55, 71, 1);
    }
</style>