<?php

    require_once('modules/composer/vendor/autoload.php');
    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);

if (!is_logged_in()) {
    kick();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kick();
}

    $oid = $_POST['oid'] ?? '';
if (!is_string($oid)) {
    kick();
}

    $mode = ($current_r !== 'submit_org_form') ? (strlen($oid) > 0 ? 'modify' : 'create') : 'submit_form';

if (!in_array($current_r, [$mode . '_organization', 'submit_org_form'])) {
    kick();
}

foreach (['organization_name', 'description', 'organization_mail', 'organization_url'] as $field) {
    if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
        kick();
    }
}

    $name = $purifier->purify(trim($_POST['organization_name']));
    $description = $purifier->purify(trim($_POST['description']));
    $mail = $purifier->purify(trim($_POST['organization_mail']));
    $url = $purifier->purify(trim($_POST['organization_url']));
    $isverified = (isset($_POST['isverified']) && $_POST['isverified']=="1") ? 1 : 0;

if (strlen($name) === 0) {
    kick();
}
if (strlen($mail) === 0 && !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
    kick();
}
if (strlen($url) === 0 && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))) {
    kick();
}

if ($mode == 'modify') {
    $oid = filter_var($oid, FILTER_VALIDATE_INT);
    if ($oid === false || $oid <= 0) {
        kick();
    }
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
                    organization_mail=:omail
                WHERE ORG_ID=:oid');

        $db_query->execute([
            'oname' => $name,
            'odesc' => $description,
            'osm' => $url,
            'omail' => $mail,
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

        $org_id = $pdo->lastInsertId();

        if (!has_permission('main.organizations.create'))
        {
            $db_query = $pdo->prepare('
                INSERT INTO ORGANIZATIONS_MEMBERS
                (org_id, user_id, role)
                VALUES
                (:org_id, :user_id, :role)
            ');
            $db_query->execute([
                'org_id' => $org_id,
                'user_id' => $_SESSION['AUTH_ID'],
                'role' => "leader"
            ]);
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
