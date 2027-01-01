<?php

    header("Content-Type: application/json; charset=UTF-8");
    header("Access-Control-Allow-Methods: POST");
    header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

function zip_inout(int $problem_id, string $searchdir = 'alg'): string
{
    $key = StorageHandler::contentDir($searchdir, $problem_id);
    return StorageHandler::zipDirectories($key, $searchdir === 'alg' ? ['in', 'out', 'sqlite'] : ['files']);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$tag = base64_decode($data['tag'], true);

if ($tag === false || strlen($tag) !== 16) {
    http_response_code(400);
    exit;
}

$content = json_decode(openssl_decrypt($data['content'], 'AES-128-GCM', $worker_network_private_key, $options = 0, base64_decode($data['nonce']), $tag), true);

if (!isset($content['worker_addr'])) {
    http_response_code(403);
    die;
}

$pid = filter_var($content['problem_id'] ?? 0, FILTER_VALIDATE_INT);
if ($pid <= 0) {
    http_response_code(404);
    die;
}

try {
    if (is_dir(StorageHandler::objectPath(StorageHandler::contentDir('alg', $pid)))) {
        echo base64_encode(zip_inout($pid));
    } elseif (is_dir(StorageHandler::objectPath(StorageHandler::contentDir('ctf-private', $pid)))) {
        echo base64_encode(zip_inout($pid, 'ctf-private'));
    } else {
        http_response_code(404);
        exit;
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
    http_response_code(500);
    exit;
}
