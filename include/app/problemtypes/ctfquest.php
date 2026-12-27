<style>
    .window a {
        color: var(--highlight-color);
        font-weight: bold;
        text-decoration: none;
    }

    .window .forminput {
        border: 0; 
        padding: 0.75vw 1.25vw; 
        color: var(--text); 
        background-color: var(--container-hover-bg); 
        font-family: inherit;
        outline: none;
    }
    .window .forminput_a {
        border: 0; 
        padding: 0.75vw 2.5%; 
        color: var(--text); 
        background-color: var(--container-hover-bg); 
        font-family: inherit;
        cursor: pointer;
        transition: 0.4s;
        text-decoration: none;
        border-radius: 0.5vmax;
    }
    .window .forminput_a:hover {
        background-color: var(--bg);
    }

    .window input, .window select {
        font: inherit;
    }
    #active_ctf_container_progress_bar {
        width: 100%;
        max-width: 300px;
        height: 8px;
        margin: 15px auto;
        background-color: #80808030;
        border-radius: 4px;
        overflow: hidden;
    }

    #active_ctf_container_progress_bar_value {
        height: 100%;
        width: 0%;
        background-color: #22c55e;
        border-radius: 4px;
        transition: width 0.5s linear,
                    background-color 0.5s;
        float: left;
    }
    #active_ctf_container_timer {
        font-size: 0.9em;
        font-weight: bold;
        font-variant-numeric: tabular-nums;
        color: var(--text);
        text-align: center;
        margin-top: -5px;
        opacity: 0.8;
        position: inline-block;
    }
</style>
<div class="window">
    <p style="margin-left: 5%;">
        <?php
            $db_query = $pdo->prepare('SELECT COUNT(*) AS count FROM SUBMISSIONS WHERE problem_id=:pid AND user_id=:uid AND mode=1');
            $db_query->execute(['pid' => filter_var($_GET['id'], FILTER_VALIDATE_INT), 'uid' => $_SESSION['AUTH_ID']]);

            $count = $db_query->fetch()['count'];

        if ($maxattempts - $count > 1) {
            $howmanytimes = __("You can submit your solution ") . " <b>" . ($maxattempts - $count) . " " . __("times") . "</b>.";
        } elseif ($maxattempts - $count == 1) {
            $howmanytimes = __("You can submit your solution <b>once only</b>.");
        } else {
            $howmanytimes = __("You can't submit new solutions.");
        }
        ?>
        <i class='fas fa-info-circle'></i>&emsp;<?php echo($howmanytimes); ?><br />
    </p>
</div>
<div class="window">
    <br />
    <br />
    <center>
        <?php
            $db_query = $pdo->prepare('SELECT * FROM CONTENT INNER JOIN CONTENT_CTF ON CONTENT.CONTENT_ID=CONTENT_CTF.CONTENT_ID WHERE CONTENT.CONTENT_ID=:cid');
            $db_query->execute(['cid' => filter_var($_GET['id'], FILTER_VALIDATE_INT)]);
            $ctf = $db_query->fetch();

        switch ($ctf['mode']) {
            case 1:
                echo('<a class="forminput_a" href="process.php?r=get_content&mode=ctffile&cid=' . filter_var($problemid, FILTER_VALIDATE_INT) . '" download>' . __("Download file") . '</a>');
                break;
            case 2:
            case 3:
                $db_query = $pdo->prepare('SELECT *, TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP(), end_time) AS remaining_time FROM CTF_SESSIONS WHERE content_id=:cid AND user_id=:uid ORDER BY request_time DESC LIMIT 1');
                $db_query->execute(['cid' => filter_var($_GET['id'], FILTER_VALIDATE_INT), 'uid' => $_SESSION['AUTH_ID']]);

                $row = $db_query->fetch() ?? false;
                if ($row && $row['remaining_time'] > 0) {
                    echo('<br /><div id="active_ctf_container" data-start="' . strtotime($row['start_time'] . ' UTC') . '" data-end="' . strtotime($row['end_time'] . ' UTC') . '">
                            <a class="forminput_a" href="' . $row['access_url'] . '" target="_blank">Enter the sandbox</a>
                            <br /><br /><br />
                            <div id="active_ctf_container_progress_bar">
                                <div id="active_ctf_container_progress_bar_value"></div>
                            </div>
                            <p>' . __("Time remaining") . ': <span id="active_ctf_container_timer"></span></p>
                        </div>');
                } elseif ($row != null && $row['end_time'] == "1900-01-01 10:00:00") {
                    echo('Loading...');
                } else {
                    echo('<form id="host_sandbox_form" method="POST" action="process.php?r=request_ctf_hosting&pid=' . filter_var($problemid, FILTER_VALIDATE_INT) . '"><input name="csrf_token" type="hidden" value="' . $_SESSION['CSRF_TOKEN'] . '" /></form><a class="forminput_a" onClick="document.getElementById(\'host_sandbox_form\').submit();">' . __("Start sandbox") . '</a>');
                }
                break;
        }
        ?>
    </center>
    <script>
        (() => {
            const container = document.getElementById(
                "active_ctf_container"
            );

            if (!container) return;

            const bar = document.getElementById(
                "active_ctf_container_progress_bar_value"
            );
            const timer = document.getElementById(
                "active_ctf_container_timer"
            );

            const start = Number(container.dataset.start);
            const end = Number(container.dataset.end);

            const lifetime = end - start;

            function update() {
                const now = Date.now() / 1000;
                const remaining = Math.max(0, end - now);

                const seconds = Math.ceil(remaining);

                const hours = Math.floor(seconds / 3600);
                const minutes = Math.floor((seconds % 3600) / 60);
                const secs = seconds % 60;

                timer.textContent = [hours, minutes, secs]
                    .map(value => String(value).padStart(2, "0"))
                    .join(":");

                const percent = lifetime > 0
                    ? Math.min(100, remaining / lifetime * 100)
                    : 0;

                bar.style.width = percent + "%";

                bar.style.backgroundColor =
                    percent > 50 ? "#22c55e" :
                    percent > 20 ? "#eab308" :
                                "#ef4444";

                if (remaining <= 0) {
                    clearInterval(interval);
                    location.reload();
                }
            }

            const interval = setInterval(update, 1000);
            update();
        })();
    </script>
    <br />
    <br />
</div>
<div class="window">
    <h2 style="margin-left: 5%;"><?php echo(__("Your solution")); ?></h2>
    <form id="ctf_form" method="POST" action="process.php?r=verify_ctf&id=<?php echo($problemid); ?>">
        <input type="text" name="ctf_flag" id="ctf_flag" class="forminput" style="margin-left: 5%; width: 85%;" placeholder="$_{TWOJA_FLAGA}_$"/>
        <input name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
        <br />
        <br />
        <a class="forminput_a" onClick="document.getElementById('ctf_form').submit();" style="font-weight: normal; float: right; margin-right: 6.75%;"><?php echo(__("Submit your solution")); ?></a>
    </form>
    <br style="clear: both;" />
    <br />
    <br />
</div>
<br />
<br />