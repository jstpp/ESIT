<?php

    require_once('modules/composer/vendor/autoload.php');
    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);

function parse_channel_access(PDO $pdo, array $raw): array
{
    $groups = ['manage', 'write', 'read'];
    $result = [];

    foreach ($groups as $group) {
        $result[$group] = [
            'users' => [],
            'organizations' => []
        ];
    }

    $seen = [];
    $checkUser = $pdo->prepare("SELECT 1 FROM USERS WHERE USER_ID = ? LIMIT 1");
    $checkOrg = $pdo->prepare("SELECT 1 FROM ORGANIZATIONS WHERE ORG_ID = ? LIMIT 1");

    foreach ($raw as $group => $subjects) {
        if (!in_array($group, $groups, true)) {
            throw new InvalidArgumentException('Invalid access group.');
        }
        if (!is_array($subjects)) {
            throw new InvalidArgumentException('Invalid subjects list.');
        }

        foreach ($subjects as $subject) {
            if (!is_string($subject)) {
                throw new InvalidArgumentException('Invalid subject.');
            }

            if (preg_match('/^user:([a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12})$/i', $subject, $matches)) {
                $id = $matches[1];
                $key = 'user:' . $id;
                if (isset($seen[$key])) {
                    throw new InvalidArgumentException('Duplicate user assignment.');
                }

                $checkUser->execute([$id]);
                if (!$checkUser->fetchColumn()) {
                    throw new InvalidArgumentException('User does not exist.');
                }

                $seen[$key] = true;
                $result[$group]['users'][] = $id;
            } elseif (preg_match('/^org:([1-9][0-9]*)$/', $subject, $matches)) {
                $id = (int) $matches[1];
                $key = 'org:' . $id;
                if (isset($seen[$key])) {
                    throw new InvalidArgumentException('Duplicate organization assignment.');
                }

                $checkOrg->execute([$id]);
                if (!$checkOrg->fetchColumn()) {
                    throw new InvalidArgumentException('Organization does not exist.');
                }

                $seen[$key] = true;
                $result[$group]['organizations'][] = $id;
            } else {
                throw new InvalidArgumentException('Invalid subject identifier.');
            }
        }
    }
    return $result;
}

if (!is_logged_in() || !has_permission('main.channels.create_channel')) {
    kick();
}
if (!isset($_POST['channel_setname'], $_POST['channel_description'], $_POST['channel_publish_time'])) {
    redirect("index.php?p=search&error");
}

    $isarchived = (isset($_POST['channel_isactive']) && $_POST['channel_isactive'] === '1') ? 0 : 1;

if (isset($_FILES["channel_set_img"]) && $_FILES["channel_set_img"]["error"] === UPLOAD_ERR_OK) {
    $image = load_img_input($_FILES["channel_set_img"], "../img/problemsets/header");
} else {
    $image = load_img_input();
}

    $title = $purifier->purify(trim($_POST['channel_setname']));
if (empty($title)) {
    redirect("index.php?p=search&error");
}

try {
    $pdo->beginTransaction();
    $db_query = $pdo->prepare('INSERT INTO CHANNELS (title, author_id, description, publish_time, isarchived, img_path) VALUES (:title, :aid, :desc, :publishtime, :isarchived, :img_path)');
    $db_query->execute([
        'title' => $title,
        'aid' => $_SESSION['AUTH_ID'],
        'desc' => trim($_POST['channel_description']),
        'publishtime' => $_POST['channel_publish_time'],
        'img_path' => $image,
        'isarchived' => $isarchived
    ]);
    $channel_id = (int) $pdo->lastInsertId();
    $access = parse_channel_access($pdo, $_POST['channel_access'] ?? []);

    $insert_user_query = $pdo->prepare("INSERT INTO USERS_PERMISSIONS (user_id, permission) VALUES (:uid, :permission)");
    $insert_organization_query = $pdo->prepare("INSERT INTO ORGANIZATIONS_PERMISSIONS (org_id, permission) VALUES (:oid, :permission)");

    foreach (['manage', 'write', 'read'] as $group) {
        foreach ($access[$group]['users'] as $user_id) {
            $insert_user_query->execute(['uid' => $user_id, 'permission' => "main.channels." . $channel_id . "." . $group]);
        }
        foreach ($access[$group]['organizations'] as $org_id) {
            $insert_organization_query->execute(['oid' => $org_id, 'permission' => "main.channels." . $channel_id . "." . $group]);
        }
    }


    $insert_user_query->execute(['uid' => $_SESSION['AUTH_ID'], 'permission' => "main.channels." . $channel_id . ".manage"]);


    $pdo->commit();
} catch (Throwable $t) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    extended_exception_handler($t);
    redirect("index.php?p=search&error");
}

    redirect("index.php?p=search");
