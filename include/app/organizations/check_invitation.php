<?php

    if(!isset($_GET['key']))
    {
        $url = $_POST['invitation_url'] ?? '';
        $query = parse_url(trim($url), PHP_URL_QUERY);
        if (!is_string($query)) {
            kick();
        }
        parse_str($query, $params);
    }
    $key = $params['key'] ?? $_GET['key'] ?? '';
    if (!is_string($key) || strlen($key) == 0) {
        kick();
    }
    if (!preg_match('/^[a-f0-9]{64}$/D', $key)) {
        kick();
    }

try {
    $db_query = $pdo->prepare('SELECT * FROM ORGANIZATIONS_MEMBERS WHERE user_id=:uid');
    $db_query->execute(['uid' => $_SESSION['AUTH_ID']]);
    if ($row = $db_query->fetch()) redirect("index.php?p=organization");

    $db_query = $pdo->prepare('
            SELECT * FROM ORGANIZATIONS_INVITATIONS
            WHERE BINARY `key` = :key
            AND TIMESTAMPADD(SECOND, expires_after_n_secs, created_at) > CURRENT_TIMESTAMP
            AND usages < expires_after_n_usages
            LIMIT 1
        ');
    $db_query->execute(['key' => $key]);
    $invitation = $db_query->fetch();

    if (!$invitation) {
        kick();
    }
    $org_id = $invitation['org_id'];

    $pdo->beginTransaction();
    $db_query = $pdo->prepare('
            UPDATE ORGANIZATIONS_INVITATIONS
            SET usages = usages + 1
            WHERE INVITATION_ID = :iid
            AND usages < expires_after_n_usages
            AND TIMESTAMPADD(SECOND, expires_after_n_secs, created_at) > CURRENT_TIMESTAMP
        ');
    $db_query->execute(['iid' => $invitation['INVITATION_ID']]);

    if ($db_query->rowCount() !== 1) {
        throw new Exception("Invitation expired.");
    }

    $db_query = $pdo->prepare('
            INSERT INTO ORGANIZATIONS_MEMBERS
            (org_id, user_id)
            VALUES
            (:org_id, :user_id)
        ');
    $db_query->execute([
        'org_id' => $org_id,
        'user_id' => $_SESSION['AUTH_ID']
    ]);
    $pdo->commit();

    $db_query = $pdo->prepare('SELECT * FROM ORGANIZATIONS_MEMBERS INNER JOIN ORGANIZATIONS ON ORGANIZATIONS_MEMBERS.org_id=ORGANIZATIONS.ORG_ID WHERE user_id=:uid');
    $db_query->execute(['uid' => $_SESSION['AUTH_ID']]);
    if ($org = $db_query->fetch()) {
        $_SESSION['AUTH_ORG'] = $org;
    }

    redirect("index.php?p=organization");
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    extended_exception_handler($t);
    redirect("index.php?p=dashboard&error");
}
