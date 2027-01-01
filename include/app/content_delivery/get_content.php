<?php

if (!isset($pdo)) {
    require_once __DIR__ . '/../handlers/StorageHandler.php';

    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit;
    }

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $routes = [
        '~\A/include/elements/(main_page_content\.html|faq_content\.html|contact_info\.html)\z~' => 'portal/page_blocks/',
        '~\A/include/resources/([1-9][0-9]*/[1-9][0-9]*\.(?:pdf|gif|jpe?g|png|webp))\z~' => 'portal/resources/',
        '~\A/img/articles/((?:header|content)/[a-zA-Z0-9_-][a-zA-Z0-9._-]*\.(?:gif|jpe?g|png|webp))\z~' => 'articles/img/',
        '~\A/img/problemsets/header/([a-zA-Z0-9_-][a-zA-Z0-9._-]*\.(?:gif|jpe?g|png|webp))\z~' => 'content/img/header/'
    ];

    try {
        foreach ($routes as $pattern => $prefix) {
            if (!is_string($path) || !preg_match($pattern, rawurldecode($path), $match)) {
                continue;
            }
            $key = $prefix . $match[1];
            if (!StorageHandler::exists($key)) {
                break;
            }
            $size = StorageHandler::size($key);
            if ($size === false) {
                break;
            }
            $stream = $method === 'GET' ? StorageHandler::fopen($key, 'rb') : null;
            if ($stream === false) {
                throw new RuntimeException('Cannot open storage object.');
            }
            $mime = match (pathinfo($key, PATHINFO_EXTENSION)) {
                'html' => 'text/html; charset=UTF-8',
                'pdf' => 'application/pdf',
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp'
            };
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . $size);
            header('X-Content-Type-Options: nosniff');
            if ($stream !== null) {
                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            }
            exit;
        }
        http_response_code(404);
    } catch (Throwable $t) {
        if (!headers_sent()) {
            header_remove('Content-Length');
            http_response_code(503);
        }
        error_log('Public storage: ' . get_class($t));
    }
    exit;
}

if (!isset($pdo, $_GET['mode'], $_GET['cid']) || !($_GET['cid'] > 0) || filter_var($_GET['cid'], FILTER_VALIDATE_INT) === false) {
    http_response_code(404);
    die("Invalid resource call.");
} else {
    $cid = filter_var($_GET['cid'], FILTER_VALIDATE_INT);
}

    $db_query = $pdo->prepare('SELECT * FROM CONTENT WHERE CONTENT_ID=:problemid');
    $db_query->execute(['problemid' => $cid]);
    $problem_data = $db_query->fetch();

if (empty($problem_data)) {
    http_response_code(404);
    die("Resource not found.");
}

    $publish_time = strtotime($problem_data['publish_time'] ?? 'now');

if (
    !($publish_time < strtotime("now")
        || is_logged_in() && has_permission('main.display.all_resources')
        || is_logged_in() && $problem_data['author_id'] == $_SESSION['AUTH_ID'])
    || !ContentAccessHandler::checkProblemsetAvailability($problem_data['problemset'], $pdo)['is_available']
) {
    http_response_code(404);
    die("Resource not found.");
}

switch ($_GET['mode']) {
    case "pdffile":
        if (isset($problem_data['type']) && in_array((int)$problem_data['type'], [1, 5, 8], true)) {
            header("Content-type: application/pdf");
            $root_path = StorageHandler::contentDir('alg', $cid) . '/pdf/';
            if (StorageHandler::exists($root_path . $cid . ".pdf")) {
                header("Content-Length: " . StorageHandler::size($root_path . $cid . ".pdf"));
                StorageHandler::readfile($root_path . $cid . ".pdf");
                die;
            } else {
                http_response_code(404);
                die("Resource not found.");
            }
        } else {
            http_response_code(404);
            die("Resource not found.");
        }
        break;

    case "ctffile":
        if (isset($problem_data['type']) && $problem_data['type'] == 2) {
            $root_path = StorageHandler::contentDir('ctf-public', $cid) . '/';
            $files = StorageHandler::listFiles(rtrim($root_path, '/'));
            $file = $files[0] ?? '';
            if (!preg_match('~\A[a-zA-Z0-9_-][a-zA-Z0-9._-]*\z~', $file)) {
                http_response_code(404);
                die("Resource not found.");
            }

            if (StorageHandler::exists($root_path . $file)) {
                header("Content-type: application/octet-stream");
                header("Content-Length: " . StorageHandler::size($root_path . $file));
                header('Content-Disposition: attachment; filename="' . rawurlencode($file) . '"');
                StorageHandler::readfile($root_path . $file);
                die;
            } else {
                http_response_code(404);
                die("Resource not found.");
            }
        } else {
            http_response_code(404);
            die("Resource not found.");
        }
        break;

    case "video":
        if (isset($problem_data['type']) && $problem_data['type'] == 6) {
            header("Content-type: video/mp4");
            $root_path = StorageHandler::contentDir('video', $cid) . '/';
            if (StorageHandler::exists($root_path . $cid . ".mp4")) {
                header("Content-Length: " . StorageHandler::size($root_path . $cid . ".mp4"));
                StorageHandler::readfile($root_path . $cid . ".mp4");
                die;
            } else {
                http_response_code(404);
                die("Resource not found.");
            }
        } else {
            http_response_code(404);
            die("Resource not found.");
        }
        break;

    default:
        http_response_code(404);
        die("Resource not found.");
        break;
}
