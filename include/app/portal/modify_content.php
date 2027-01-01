<?php

    require_once('modules/composer/vendor/autoload.php');
    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);

if (!isset($_GET['page']) || !is_logged_in() || !has_permission('main.portal.modify_content')) {
    kick();
}
    $content = $purifier->purify($_POST['editor_send_content']);

try {
    $filename = match ($_GET['page']) {
        'portal_main' => 'main_page_content.html',
        'portal_faq' => 'faq_content.html',
        'portal_contact' => 'contact_info.html',
        default => null
    };
    if ($filename === null) {
        kick();
        return;
    }
    $directory = 'portal/page_blocks';
    if (!StorageHandler::isDirectory($directory) && !StorageHandler::mkdir($directory, 0750, true)) {
        throw new RuntimeException('Cannot create portal directory.');
    }
    if (StorageHandler::put("$directory/$filename", $content) !== strlen($content)) {
        throw new RuntimeException('Cannot save portal content.');
    }
} catch (Throwable $t) {
    extended_exception_handler($t);
}

    redirect("index.php?p=portal");
