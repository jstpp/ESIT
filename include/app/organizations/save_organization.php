<?php

    require_once('modules/composer/vendor/autoload.php');
    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);

try {
    if (!is_logged_in()) {
        kick();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        kick();
    }

        $oid = $_POST['oid'] ?? '';
    if (!is_string($oid)) {
        throw new Exception("OID is not string");
    }

        $mode = ($current_r !== 'submit_org_form') ? (strlen($oid) > 0 ? 'modify' : 'create') : 'submit_form';

    if (!in_array($current_r, [$mode . '_organization', 'submit_org_form'])) {
        throw new Exception("Incorrect mode");
    }

    foreach (['organization_name', 'description', 'organization_mail', 'organization_url'] as $field) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
            throw new Exception("Some variables unspecified");
        }
    }

        $name = $purifier->purify(trim($_POST['organization_name']));
        $description = $purifier->purify(trim($_POST['description']));
        $mail = $purifier->purify(trim($_POST['organization_mail']));
        $url = $purifier->purify(trim($_POST['organization_url']));
        $may_verify = match ($mode) {
            'create' => has_permission('main.organizations.create'),
            'modify' => has_permission('main.organizations.modify'),
            default => false
        };

        $isverified = (
            $may_verify
            && ($_POST['isverified'] ?? '') === '1'
        ) ? 1 : 0;

    if (strlen($name) === 0) {
        throw new Exception("Incorrect name format");
    }
    if (strlen($mail) === 0 || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Incorrect mail format");
    }
    if (strlen($url) === 0 || !filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
        throw new Exception("Incorrect url format");
    }

    if ($mode == 'modify') {
        $oid = filter_var($oid, FILTER_VALIDATE_INT);
        if ($oid === false || $oid <= 0) {
            throw new Exception("Incorrect OID format");
        }
    }
} catch (Throwable $t) {
    redirect((has_permission('main.organizations.create') || has_permission('main.organizations.modify')) ? "index.php?p=admin&error#organizations" : "index.php?p=organization&error");
    extended_exception_handler($t);
}

try {
    $pdo->beginTransaction();

    if ($mode == 'modify') {
        $db_query = $pdo->prepare('SELECT * FROM ORGANIZATIONS WHERE ORG_ID=:oid FOR UPDATE');
        $db_query->execute(['oid' => $oid]);
        $organization = $db_query->fetch();

        if (!isset($organization['ORG_ID'])) {
            throw new Exception("Invalid data.");
        }

        $db_query = $pdo->prepare('UPDATE ORGANIZATIONS SET
                    organization_name=:oname,
                    organization_description=:odesc,
                    organization_socialmedia=:osm,
                    organization_mail=:omail,
                    organization_verified=:isverified
                WHERE ORG_ID=:oid');

        $db_query->execute([
            'oname' => $name,
            'odesc' => $description,
            'osm' => $url,
            'omail' => $mail,
            'isverified' => $isverified,
            'oid' => $oid
        ]);
    } else {
        $db_query = $pdo->prepare('INSERT INTO ORGANIZATIONS
                    (organization_name, organization_description,
                     organization_socialmedia, organization_verified,
                     organization_mail)
                VALUES
                    (:oname, :odesc, :osm, :isverified, :omail)
            ');

        $db_query->execute([
            'oname' => $name,
            'odesc' => $description,
            'osm' => $url,
            'isverified' => (has_permission('main.organizations.create') && $isverified ? $isverified : 0),
            'omail' => $mail
        ]);

        $oid = $pdo->lastInsertId();

        if (!has_permission('main.organizations.create')) {
            $db_query = $pdo->prepare('
                INSERT INTO ORGANIZATIONS_MEMBERS
                (org_id, user_id, role)
                VALUES
                (:org_id, :user_id, :role)
            ');
            $db_query->execute([
                'org_id' => $oid,
                'user_id' => $_SESSION['AUTH_ID'],
                'role' => "leader"
            ]);
        }
    }

    $cc_permissions = array(
        'main.channels.create_channel',
        'main.display.channels.creatorcenter',
        'main.tinyupload',
        'main.solutions.exec.silent'
    );

    if ($isverified === 1) {
        $db_query = $pdo->prepare('
            INSERT INTO ORGANIZATIONS_PERMISSIONS
                (org_id, permission)
            SELECT :oid1, :perm1
            WHERE NOT EXISTS (
                SELECT 1
                FROM ORGANIZATIONS_PERMISSIONS
                WHERE org_id = :oid2
                AND permission = :perm2
            )
        ');

        foreach ($cc_permissions as $perm) {
            $db_query->execute([
                'oid1' => $oid,
                'perm1' => $perm,
                'oid2' => $oid,
                'perm2' => $perm
            ]);
        }
    } else {
        foreach ($cc_permissions as $perm) {
            $db_query = $pdo->prepare("DELETE FROM ORGANIZATIONS_PERMISSIONS WHERE org_id=:oid AND permission=:perm");
            $db_query->execute(['oid' => $oid, 'perm' => $perm]);
        }
    }

    $pdo->commit();

    redirect((has_permission('main.organizations.create') || has_permission('main.organizations.modify')) ? "index.php?p=admin#organizations" : "index.php?p=organization");
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    extended_exception_handler($t);
    redirect("index.php?p=admin&error#organizations");
}
