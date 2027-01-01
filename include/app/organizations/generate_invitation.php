<?php

$oid = filter_var($_POST['oid'] ?? null, FILTER_VALIDATE_INT);
if (
    !is_logged_in()
    || (!has_permission('main.organizations.invite')
    && (get_org()['role'] !== "leader"
    || get_org()['ORG_ID'] !== $oid))
) {
    kick();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    kick();
}

    $expires_after_n_secs = filter_var($_POST['expires_after_n_secs'] ?? 3600, FILTER_VALIDATE_INT);
    $expires_after_n_usages = filter_var($_POST['expires_after_n_usages'] ?? 1, FILTER_VALIDATE_INT);

if ($oid === false || $oid <= 0 || $oid > 2147483647) {
    kick();
}
if ($expires_after_n_secs === false || $expires_after_n_secs <= 0 || $expires_after_n_secs > 60 * 60 * 24 * 30) {
    kick();
}
if ($expires_after_n_usages === false || $expires_after_n_usages <= 0 || $expires_after_n_usages > 60 * 60 * 24 * 30) {
    kick();
}

try {
    $db_query = $pdo->prepare('SELECT ORG_ID FROM ORGANIZATIONS WHERE ORG_ID=:oid');
    $db_query->execute(['oid' => $oid]);

    if ($db_query->fetchColumn() === false) {
        throw new Exception("Invalid organization.");
    }

    $key = bin2hex(random_bytes(32));
    $base_url = rtrim(get_misc_value('general_url'), '/');

    if (
        !filter_var($base_url, FILTER_VALIDATE_URL) ||
        !in_array(strtolower((string) parse_url($base_url, PHP_URL_SCHEME)), ['http', 'https'], true) ||
        parse_url($base_url, PHP_URL_QUERY) !== null ||
        parse_url($base_url, PHP_URL_FRAGMENT) !== null
    ) {
        throw new Exception("Invalid default URL.");
    }

    $url = $base_url . '/app/process.php?r=join_organization&key=' . rawurlencode($key);

    $db_query = $pdo->prepare('
            INSERT INTO ORGANIZATIONS_INVITATIONS
                (org_id, url, `key`, expires_after_n_secs, expires_after_n_usages)
            VALUES
                (:oid, :url, :key, :seconds, :usages)
        ');

    $db_query->execute([
        'oid' => $oid,
        'url' => $url,
        'key' => $key,
        'seconds' => $expires_after_n_secs,
        'usages' => $expires_after_n_usages
    ]);

    insert_flash_message('success', __("Success"), __("Invitation created."));
    redirect(has_permission('main.organization.invite') ? "index.php?p=admin#organizations" : "index.php?p=organization");
} catch (Throwable $t) {
    extended_exception_handler($t);
    redirect(has_permission('main.organization.invite') ? "index.php?p=admin&error#organizations" : "index.php?p=organization&error");
}
