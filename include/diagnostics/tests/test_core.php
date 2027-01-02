<?php

    # get_misc_value() & NetworkingHandler::net_check_if_trusted():
try {
    $temp = get_misc_value('general_url');
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "get_misc_value() doesn't work as expected!"
    ]);
}

    # RolesManager::get_roles():
try {
    $temp = RolesManager::get_roles();
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "RolesManager::get_roles() doesn't work as expected!"
    ]);
}

    # has_permission():
try {
    if (!has_permission('main.display.admin.diagnostics')) {
        throw new Exception();
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "has_permission() doesn't work as expected!"
    ]);
}

    # check_session_timeout():
try {
    check_session_timeout();
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "check_session_timeout() doesn't work as expected!"
    ]);
}

    # NetworkingHandler::net_check_if_trusted() & NetworkingHandler::get_real_client_ip():
try {
    $temp = NetworkingHandler::net_check_if_trusted();

    $allowed = json_decode(
        get_misc_value('general_workers_allowed_addr'),
        true
    );
    $ip = NetworkingHandler::get_real_client_ip();
    $status = false;

    foreach ($allowed as $pattern) {
        if ($ip === $pattern) {
            $status = true;
        }

        if (fnmatch($pattern, $ip)) {
            $status = true;
        }
    }

    if (in_array($ip, $allowed, true)) {
        $status = true;
    }

    if ($temp !== $status) {
        throw new Exception();
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "NetworkingHandler::net_check_if_trusted() or NetworkingHandler::get_real_client_ip() doesn't work as expected!"
    ]);
}

    # StorageHandler: copy and delete an isolated storage fixture.
$fixture = 'diagnostics/' . bin2hex(random_bytes(12));
try {
    if (
        !StorageHandler::mkdir($fixture . '/source', 0700, true)
        || StorageHandler::put($fixture . '/source/test.txt', 'ESIT') !== 4
        || !StorageHandler::copyDirectory($fixture . '/source', $fixture . '/copy')
        || StorageHandler::get($fixture . '/copy/test.txt') !== 'ESIT'
        || !StorageHandler::deleteDirectory($fixture . '/copy')
        || StorageHandler::isDirectory($fixture . '/copy')
    ) {
        throw new RuntimeException('Storage copy or delete failed.');
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "StorageHandler::copyDirectory() or deleteDirectory() doesn't work as expected!"
    ]);
} finally {
    try {
        if (StorageHandler::isDirectory($fixture)) {
            StorageHandler::deleteDirectory($fixture);
        }
    } catch (Throwable $t) {
        extended_exception_handler($t);
    }
}

    # ContentManager::content_type_identification():
try {
    $temp = ContentManager::content_type_identification('unk')['icon'];
    if ($temp != "fas fa-bug") {
        throw new Exception();
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "ContentManager::content_type_identification() doesn't work as expected!"
    ]);
}

    # NetworkingHandler::api_rate_limit_tick():
try {
    $temp = NetworkingHandler::api_rate_limit_tick(1, 1, "diagnostics");
    $temp = NetworkingHandler::api_rate_limit_tick(1, 1, "diagnostics");
    $temp = NetworkingHandler::api_rate_limit_tick(1, 1, "diagnostics");
    if ($temp !== false) {
        throw new Exception();
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "NetworkingHandler::api_rate_limit_tick() doesn't work as expected!"
    ]);
}

    # import_user_settings():
try {
    $temp = import_user_settings();
    if ($temp['USER_ID'] != $_SESSION['AUTH_ID']) {
        throw new Exception();
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "ContentManager::content_type_identification() doesn't work as expected!"
    ]);
}

    # i18n functions:
try {
    $temp = isset($_GET['lang'], $_SESSION['lang']) ? init_i18n('messages', $_GET['lang']) : init_i18n('messages');
} catch (Throwable $t) {
    extended_exception_handler($t);
    array_push($results, [
        "category" => "error",
        "content" => "i18n functions doesn't work as expected!"
    ]);
}
