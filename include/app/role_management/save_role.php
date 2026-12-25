<?php
    require_once('modules/composer/vendor/autoload.php');
    require_once(__DIR__ . '/../config/permissions.php');
    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);

    function verify_permissions(array $permissions, array $available_permissions): bool
    {
        $allowed = array();

        foreach ($available_permissions as $category) {
            foreach ($category['permissions'] as $permission) {
                $allowed[] = $permission['permission_key'];
            }
        }

        foreach ($permissions as $permission) {
            if (!is_string($permission) ||
                !in_array($permission, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    if(!is_logged_in()) kick();
    $_SESSION['AUTH_ROLE'] = get_roles($_SESSION['AUTH_ID'])[0];

    if ((isset($_POST['rid']) && strlen($_POST['rid'])>0) 
        && !has_permission('main.role_management.modify_role')) kick();
    if ((!isset($_POST['rid']) || strlen($_POST['rid'])==0) 
        && !has_permission('main.role_management.create_role')) kick();

    $mode = (isset($_POST['rid']) && strlen($_POST['rid'])>0) ? 'modify' : 'create';
    $new_priority = filter_var($_POST['priority'] ?? 0, FILTER_VALIDATE_INT);
    $permissions = $_POST['permissions'] ?? array();
    if (!is_array($permissions)) kick();
    if ($new_priority <= $_SESSION['AUTH_ROLE']['priority'] || $new_priority <= 1 || $new_priority >= 999) kick();
    if (!preg_match('/^#[0-9a-f]{6}$/iD', $_POST['color'])) kick();
    if (!verify_permissions($permissions, $available_permissions)) kick();

    try {
        $pdo->beginTransaction();
        if ($mode=='modify')
        {
            $db_query = $pdo->prepare('SELECT * FROM ROLES WHERE ROLE_ID=:rid');
            $db_query->execute(['rid' => $_POST['rid']]);
            $role = $db_query->fetch();

            if (!isset($role['ROLE_ID'])) throw new Exception("Invalid data.");
            if ($role['priority'] <= $_SESSION['AUTH_ROLE']['priority'] 
            || in_array($role['priority'], [1, 999])) throw new Exception("Invalid data.");


            $db_query = $pdo->prepare('UPDATE ROLES SET
                    role_name=:rname,
                    description=:rdesc,
                    icon=:ricon,
                    color=:rcolor,
                    priority=:rpriority
                WHERE ROLE_ID=:rid');
            $db_query->execute([
                'rname' => $purifier->purify($_POST['role_name']),
                'rdesc' => $purifier->purify($_POST['description']),
                'ricon' => $purifier->purify($_POST['icon']),
                'rcolor' => $purifier->purify($_POST['color']),
                'rpriority' => $new_priority,
                'rid' => $_POST['rid']
            ]);
        } else {
            $db_query = $pdo->prepare('INSERT INTO ROLES
                    (role_name, description, icon, color, priority)
                VALUES
                    (:rname, :rdesc, :ricon, :rcolor, :rpriority)
            ');
            $db_query->execute([
                'rname' => $purifier->purify($_POST['role_name']),
                'rdesc' => $purifier->purify($_POST['description']),
                'ricon' => $purifier->purify($_POST['icon']),
                'rcolor' => $purifier->purify($_POST['color']),
                'rpriority' => $new_priority
            ]);
        }

        if ($mode === 'create') {
            $rid = $pdo->lastInsertId();
        } else {
            $rid = $_POST['rid'];
            $db_query = $pdo->prepare(
                'DELETE FROM PERMISSIONS WHERE role_id=:rid'
            );
            $db_query->execute(['rid' => $rid]);
        }

        $db_query = $pdo->prepare(
            'INSERT INTO PERMISSIONS (role_id, permission)
            VALUES (:rid, :permission)'
        );

        foreach ($permissions as $permission) {
            $db_query->execute([
                'rid' => $rid,
                'permission' => $permission
            ]);
        }

        $pdo->commit();

        redirect("index.php?p=admin#roles");

    } catch (Throwable $t) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        extended_exception_handler($t);
        redirect("index.php?p=admin&error#roles");
    }