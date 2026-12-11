<?php

    header("Content-Type: application/json; charset=UTF-8");
    header("Access-Control-Allow-Methods: POST");
    header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

function zip_inout($problem_id, string $searchdir = "alg"): string
{
    $pathdir = __DIR__ . '/../' . $searchdir . '/' . $problem_id . '/';
    $zipcreated = __DIR__ . '/../' . $searchdir . '/' . $problem_id . "/" . $problem_id . ".zip";
    $zip = new ZipArchive();

    if ($zip -> open($zipcreated, ZipArchive::CREATE) === true) {
        $files = scandir($pathdir);
        foreach ($files as $file) {
            if ($file == '.' || $file == '..') {
                continue;
            }
            $zip -> addEmptyDir($file);
            if (is_dir($pathdir . $file)) {
                $dir = opendir($pathdir . $file);
                while ($next_file = readdir($dir)) {
                    if ($next_file == '.' || $next_file == '..') {
                        continue;
                    }
                    if (is_file($pathdir . $file . "/" . $next_file)) {
                        $zip -> addFile($pathdir . $file . "/" . $next_file, $file . "/" . $next_file);
                    }
                }
            }
        }
        $zip ->close();
    }
    return $zipcreated;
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

if (is_dir(__DIR__ . '/../alg/' . $content['problem_id'] . "/")) {
    echo(base64_encode(file_get_contents(zip_inout($content['problem_id']))));

} else if (is_dir(__DIR__ . '/../ctf-private/' . $content['problem_id'] . "/")) {
    echo(base64_encode(file_get_contents(zip_inout($content['problem_id'], "ctf-private"))));

} else {
    http_response_code(404);
    echo('Problem (' . $content["problem_id"] . ') inout not found. Directory for problem ' . $content['problem_id'] . ' doesn\'t exist');
    die;
}
