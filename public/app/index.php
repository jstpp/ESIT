<?php
    include(__DIR__ . '/../../include/app/core.php');
if (boolval(get_misc_value('plugin_debugging'))) {
    $start_time = hrtime(true);
}

if (!is_logged_in()) {
    force_to_login();
}
    check_session_timeout();

    $user = import_user_settings();
    $settings = $user ? json_decode($user['settings']) : [];

    $db_query = $pdo->prepare('SELECT misc_value FROM MISC WHERE misc_name LIKE "general_title" LIMIT 1');
    $db_query->execute();
    $general_title = $db_query->fetchColumn() ?: "ESIT";

    $allowed_pages = [
        'dashboard'      => ['permission' => 'main.display.dashboard', 'path' => 'dashboard.php', 'menu_id' => 'dashboard'],
        'admin'          => ['permission' => 'main.display.admin.configuration', 'path' => 'admin.php', 'menu_id' => 'admin'],
        'search'         => ['permission' => 'main.display.channels', 'path' => 'search.php', 'menu_id' => 'search'],
        'mysolutions'    => ['permission' => 'main.display.mysolutions', 'path' => 'mysolutions.php', 'menu_id' => 'mysolutions'],
        'creatorcenter'  => ['permission' => 'main.display.channels.creatorcenter', 'path' => 'creatorcenter.php', 'menu_id' => 'creatorcenter'],
        'settings'       => ['permission' => 'main.display.user_settings', 'path' => 'settings.php', 'menu_id' => 'settings'],
        'portal'         => ['permission' => 'main.display.portal.settings', 'path' => 'portal.php', 'menu_id' => 'portal'],
        'diagnostics'    => ['permission' => 'main.display.admin.diagnostics', 'path' => 'diagnostics.php', 'menu_id' => 'diagnostics'],
        'logs'           => ['permission' => 'main.display.admin.logs', 'path' => 'logs.php', 'menu_id' => 'logs'],
        'algresult'      => ['permission' => 'main.display.algresult.user', 'path' => 'results/algresult.php'],
        'testresult'     => ['permission' => 'main.display.testresult.user', 'path' => 'results/testresult.php'],
        'ctfresult'      => ['permission' => 'main.display.ctfresult.user', 'path' => 'results/ctfresult.php'],
        'formresult'     => ['permission' => 'main.display.formresult.user', 'path' => 'results/formresult.php'],
        'dbtresult'      => ['permission' => 'main.display.dbtresult.user', 'path' => 'results/dbtresult.php'],
        'content'        => ['permission' => 'main.display.content', 'path' => 'content.php', 'required' => ['id']],
        'channel'        => ['permission' => 'main.display.channel', 'path' => 'channel.php'],
        'scoreboard'     => ['permission' => 'main.display.detailed_scoreboard', 'path' => 'channels/detailed_scoreboard.php', 'required' => ['id']],
        'organization'   => ['permission' => 'main.display.organization', 'path' => 'organization.php'],
        'addpost'        => ['permission' => 'main.display.portal.addpost', 'path' => 'portal/addpost.php'],
        'modifypost'     => ['permission' => 'main.display.portal.modifypost', 'path' => 'portal/modifypost.php'],
        'addproblem'     => ['permission' => 'main.display.channels.addproblem', 'path' => 'add_problem.php'],
        'addcontent'     => ['permission' => 'main.display.channels.addcontent', 'path' => 'add_content.php'],
        'check_the_form' => ['permission' => 'main.display.%', 'path' => 'check_the_form.php'],
        'video'          => ['permission' => 'main.display.video', 'path' => 'content/content_video.php'],
    ];

    $current_p = $_GET['p'] ?? 'dashboard';
    if (!array_key_exists($current_p, $allowed_pages)) {
        $current_p = 'dashboard';
    }
    $page_config = $allowed_pages[$current_p];

    if (!has_permission($page_config['permission'])) {
        kick();
    }

    if (isset($page_config['required'])) {
        foreach ($page_config['required'] as $req) {
            if (!isset($_GET[$req]) && !isset($_POST[$req])) {
                kick();
            }
        }
    }


    ?>
<!DOCTYPE html>
<html lang="<?php echo(explode('_', $_SESSION['lang'] ?? '')[0]); ?>">
    <head>
        <title><?php echo(__("App")); ?> | <?php  echo(htmlspecialchars($general_title)); ?></title>
        <link href="/include/fonts/Montserrat/Montserrat.css" rel="stylesheet">
        <link href="/include/fonts/fontawesome/css/all.min.css" rel="stylesheet">
        <link rel="icon" href="/img/favicon.ico" type="image/x-icon">
        <style> 
            html {
                scroll-behavior: smooth;
            }
            
            :root {
                --bg: rgba(39, 55, 71, 1);
                --container-bg: rgba(32, 43, 54, 1);
                --container-hover-bg: rgba(21, 33, 46, 1);
                --container-hover-bg-textbox: rgba(6, 20, 34, 1);
                --text: rgba(218, 226, 230, 1);
                --horizontal-menu-bg: rgba(21, 33, 46, 1);
                --vertical-menu-bg: rgba(32, 43, 54, 1);
                --notifications-menu-bg: rgba(32, 43, 54, 0.8);
                --highlight-color: rgba(0, 179, 255, 1);
            }

            [data-theme="light"] {
                --bg: rgb(250, 250, 250);
                --container-bg: rgba(200, 200, 200, 1);
                --container-hover-bg:rgb(170, 170, 170);
                --container-hover-bg-textbox: rgba(218, 226, 230, 1);
                --text: rgba(62, 65, 69, 1);
                --horizontal-menu-bg: rgba(165, 165, 165, 1);
                --vertical-menu-bg: rgba(200, 200, 200, 1);
                --notifications-menu-bg: rgba(200,200,200,0.8);
                --highlight-color: rgba(0, 119, 255, 1);
            }

            [data-theme="dark"] {
                --bg: rgba(39, 55, 71, 1);
                --container-bg: rgba(32, 43, 54, 1);
                --container-hover-bg: rgba(21, 33, 46, 1);
                --container-hover-bg-textbox: rgba(6, 20, 34, 1);
                --horizontal-menu-bg: rgba(21, 33, 46, 1);
                --vertical-menu-bg: rgba(32, 43, 54, 1);
                --notifications-menu-bg: rgba(32, 43, 54, 0.8);
                --highlight-color: rgba(0, 179, 255, 1);
            }

            body {
                margin: 0;
                background-color: var(--bg);

                font-size: 1vw;
                font-family: 'Montserrat';
                color: var(--text);
            }
            
            #page_content {
                width: 82vw;
                margin-top: 3vw;
                float: right;
                -webkit-animation: entrance 1s;
                animation: entrance 1s;
            }

            @keyframes entrance {
                0% {
                    opacity: 0;
                }
                100% {
                    opacity: 1;
                }
            }

            .window {
                width: calc(95% - 0.5vmax);
                margin-left: 2%;
                margin-right: 2%;
                margin-top: 1vw;
                padding: 0.5vmax;

                background-color: var(--container-bg);

                box-shadow: 0 0.1vmax 0.3vmax 0.1vmax var(--container-hover-bg);
                border-radius: 0.5vw;
            }

            .window .window_title {
                margin-left: 5%;
                margin-top: 1.5vw;
            }

            .window a {
                text-decoration: none;
                color: var(--highlight-color);
            }

            .button {
                padding: 0.8vw 1vw;
                float: right;
                text-decoration: none;
                margin-left: 0.5vw;
                margin-right: 5%;

                background-color: var(--highlight-color);
                color: white !important;
                border-radius: 0.5vmax;
                cursor: pointer;
                transition: 0.2s;
            }

            .window .button:hover {
                background-color:rgb(0, 121, 173);
            }

            .dark-box {
                background-color: var(--container-hover-bg);
                padding: 1vmax;
                border-radius: 0.5vmax;
                width: auto;
                margin-top: 0.5vmax;
                margin-left: 5%;
                margin-right: 5%;
            }
            
            .forminput_2 {
                background: transparent;
                outline: none;
                border: none;
                border-bottom: 0.3vmin solid rgb(204, 204, 204);
                font: inherit;
                width: 98%;
                margin-left: auto;
                margin-right: auto;
                margin-top: 2vmin;
                padding: 1% 1%;
            }

            .forminput, .dark-box input[type="text"], .dark-box input[type="password"]
            {
                background-color: var(--container-hover-bg-textbox);
                outline: none;
                border: none;
                color: var(--text);
                font: inherit;
                padding: 0.5vmax;
                margin-top: 0.5vmax;
                border-radius: 0.5vmax;
            }

            .data-invalid {
                color: rgb(184, 1, 0);
                margin-left: 1vmax;
            }

            .data-invalid:before {
                position: relative;
                left: -1vmax;
                content: "✖";
            }

            .data-valid {
                color: rgb(5, 149, 0);
                margin-left: 1vmax;
            }

            .data-valid:before {
                position: relative;
                left: -1vmax;
                content: "✔";
            }

        </style>
        <?php if (isset($settings) && $settings->dark_mode == 0) : ?>
            <script>document.documentElement.setAttribute('data-theme', 'light');</script>
        <?php endif; ?>
    </head>
    <body>
        <?php
            include(__DIR__ . '/../../include/app/menus/horizontal.php');
            include(__DIR__ . '/../../include/app/menus/vertical.php');
            include(__DIR__ . '/../../include/app/menus/notifications.php');
        ?>
        <div id="page_content">
            <?php
                include(__DIR__ . '/../../include/app/profiles/profile.php');
                include(__DIR__ . '/../../include/app/channels/add_channel_panel.php');
                include(__DIR__ . '/../../include/app/' . $page_config['path']);
            ?>
            <?php if (isset($page_config['menu_id'])) : ?>
                <script>
                    const activeMenu = document.getElementById(<?= json_encode($page_config['menu_id']) ?>);
                    if (activeMenu) {
                        activeMenu.style.background = 'var(--container-hover-bg)'; 
                        activeMenu.style.color = 'var(--highlight-color)';
                    }
                </script>
            <?php endif; ?>

            <?php
            if (boolval(get_misc_value('plugin_debugging'))) {
                $time = (hrtime(true) - $start_time) / 1e9;
                $ip = NetworkingHandler::get_real_client_ip();
                log_insert(
                    'debug',
                    $ip,
                    "Displayed <code>{$current_p}</code> in {$time} seconds.",
                    "{$ip} displayed {$current_p} in {$time} seconds."
                );
            }
            ?>
        </div>
    </body>
</html>