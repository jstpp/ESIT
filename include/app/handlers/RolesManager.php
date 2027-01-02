<?php

final class RolesManager
{
    public static function get_roles($user_id = 0): array
    {
        global $pdo;

        if (!isset($_SESSION['AUTH_ID'])) {
            return [];
        }
        if ($user_id === 0) {
            $user_id = $_SESSION['AUTH_ID'];
        }

        $db_query = $pdo->prepare('SELECT ROLES.* FROM ROLES INNER JOIN AFFILIATION ON ROLES.ROLE_ID=AFFILIATION.role_id WHERE AFFILIATION.user_id=:uid ORDER BY ROLES.priority');
        $db_query->execute(['uid' => $user_id]);

        $result = $db_query->fetchAll();
        return (count($result) > 0) ? $result : [];
    }

    public static function get_role_id_using_name(string $role_name): int|false
    {
        global $pdo;

        $db_query = $pdo->prepare('SELECT * FROM ROLES WHERE role_name=:rname');
        $db_query->execute(['rname' => $role_name]);
        $result = $db_query->fetch();
        return (isset($result['ROLE_ID'])) ? $result['ROLE_ID'] : false;
    }

    public static function give_role_to_user($user_id = 0, $role_id): bool
    {
        global $pdo;

        if (!isset($_SESSION['AUTH_ID'])) {
            return false;
        }
        if ($user_id === 0) {
            $user_id = $_SESSION['AUTH_ID'];
        }

        $db_query = $pdo->prepare('SELECT * FROM ROLES WHERE ROLE_ID=:rid');
        $db_query->execute(['rid' => $role_id]);
        $role = $db_query->fetch();

        if (!isset($role['ROLE_ID'])) {
            return false;
        }

        try {
            $db_query = $pdo->prepare('INSERT INTO AFFILIATION (user_id, role_id) VALUES (:uid, :rid)');
            $db_query->execute(['uid' => $user_id, 'rid' => $role_id]);
        } catch (Throwable $t) {
            extended_exception_handler($t);
            return false;
        }

        return true;
    }

    public static function remove_role_from_user($user_id = 0, $role_id): bool
    {
        global $pdo;

        if (!isset($_SESSION['AUTH_ID'])) {
            return false;
        }
        if ($user_id === 0) {
            $user_id = $_SESSION['AUTH_ID'];
        }

        $db_query = $pdo->prepare('SELECT * FROM ROLES WHERE ROLE_ID=:rid');
        $db_query->execute(['rid' => $role_id]);
        $role = $db_query->fetch();

        if (!isset($role['ROLE_ID'])) {
            return false;
        }

        try {
            $db_query = $pdo->prepare('DELETE FROM AFFILIATION WHERE user_id=:uid AND role_id=:rid)');
            $db_query->execute(['uid' => $user_id, 'rid' => $role_id]);
        } catch (Throwable $t) {
            extended_exception_handler($t);
            return false;
        }

        return true;
    }
}
