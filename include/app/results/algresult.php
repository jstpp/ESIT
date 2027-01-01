<?php
    require_once('modules/composer/vendor/autoload.php');
    use PhpAmqpLib\Connection\AMQPStreamConnection;
    use PhpAmqpLib\Message\AMQPMessage;

function flush_dead_letter_queue($rabbit_mq_host, $rabbit_mq_port, $rabbit_mq_user, $rabbit_mq_password, $pdo): bool
{

    try {
        $connection = new AMQPStreamConnection($rabbit_mq_host, $rabbit_mq_port, $rabbit_mq_user, $rabbit_mq_password);
        $channel = $connection->channel();

        $db_query = $pdo->prepare('UPDATE SUBMISSIONS SET is_in_dlq=1, score=0, score_percentage=0 WHERE SUBMISSION_ID=:sid');

        while (true) {
            $msg = $channel->basic_get('esit.dlq', false);
            if ($msg === null) {
                break;
            }

            $json = json_decode($msg->getBody(), true);

            $sid = filter_var(
                $json['submission_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($sid === false || $sid <= 0) {
                $msg->reject(false);
                continue;
            }

            try {
                $db_query->execute(['sid' => $sid]);
            } catch (Throwable $t) {
                extended_exception_handler($t);
                $msg->nack(true);
                return false;
            }
        }

        if ($msg != null) {
            $msg->ack();
        }
        $channel->close();
        $connection->close();
        return true;
    } catch (Throwable $t) {
        extended_exception_handler($t);
        return false;
    }
}

    $ident = ContentManager::content_type_identification('alg');
    $sid = (filter_var($_GET['sid'] ?? 0, FILTER_VALIDATE_INT) > 0) ? $_GET['sid'] : 0;
if ($sid <= 0) {
    kick();
}

if (has_permission('main.display.all_results')) {
    $db_query = $pdo->prepare('SELECT DISTINCT * FROM SUBMISSIONS INNER JOIN CONTENT ON SUBMISSIONS.problem_id=CONTENT.CONTENT_ID WHERE SUBMISSIONS.SUBMISSION_ID=:sid');
    $db_query->execute(['sid' => $sid]);
} else {
    $db_query = $pdo->prepare('SELECT DISTINCT * FROM SUBMISSIONS INNER JOIN CONTENT ON SUBMISSIONS.problem_id=CONTENT.CONTENT_ID WHERE SUBMISSIONS.SUBMISSION_ID=:sid AND SUBMISSIONS.user_id=:uid');
    $db_query->execute(['sid' => $sid, 'uid' => $_SESSION['AUTH_ID']]);
}

    $row = $db_query->fetch();
if (!$row) {
    kick();
}

if (strtotime($row['result_publish_time']) < strtotime("now")) {
    if ($row['is_in_dlq'] == 1) {
        $gradient = "linear-gradient(to left, #ff00f7 0%,transparent 5%);";
        $percentage = $row['score_percentage'] . "%";
        $status = __("System error");
    } elseif ($row['score_percentage'] == 0) {
        $gradient = "linear-gradient(to left, #ff3d6e 0%,transparent 5%);";
        $percentage = $row['score_percentage'] . "%";
        $status = __("Incorrect");
    } elseif ($row['score_percentage'] == 100) {
        $gradient = "linear-gradient(to left, #00d10a 0%,transparent 5%);";
        $percentage = $row['score_percentage'] . "%";
        $status = __("Fully correct");
    } elseif ($row['score_percentage'] == -1) {
        $gradient = "linear-gradient(to left, gray 0%,transparent 5%);";
        $percentage = "...";
        $status = __("In queue");
        flush_dead_letter_queue($rabbit_mq_host, $rabbit_mq_port, $rabbit_mq_user, $rabbit_mq_password, $pdo);
        echo('<meta http-equiv="refresh" content="3" />');
    } else {
        $gradient = "linear-gradient(to left, #8eed28 0%,transparent 5%);";
        $percentage = $row['score_percentage'] . "%";
        $status = __("Partially correct");
    }
} else {
    $gradient = "linear-gradient(to left,gray 0%,transparent 5%);";
    $percentage = "...";
    $status = __("Result unavailable");
}

    $results = array();
    $db_query = $pdo->prepare('SELECT * FROM RESULTS INNER JOIN ALG_TEST_LIST ON RESULTS.test_id=ALG_TEST_LIST.TEST_ID WHERE submission_id=:sid');
    $db_query->execute(['sid' => $sid]);

    $anws_correct = 0; #Correct answers
    $anws_wrong = 0; #Wrong answers
    $anws_resource = 0; #Out of time or out of memory
    $anws_syserror = 0; #System errors

if ($row['score_percentage'] != -1 && strtotime($row['result_publish_time']) <= strtotime("now")) {
    while ($xr = $db_query->fetch()) {
        $anws_correct += $xr['anws_correct'] * $xr['weight'];
        $anws_wrong += $xr['anws_wrong'] * $xr['weight'];
        $anws_resource += $xr['anws_resource'] * $xr['weight'];
        $anws_syserror += $xr['anws_syserror'] * $xr['weight'];
        array_push($results, $xr);
    }
    if ($anws_syserror > 0 && ($anws_correct + $anws_wrong + $anws_resource == 0)) {
        $gradient = "linear-gradient(to left, #ff00f7 0%,transparent 5%);";
        $percentage = $row['score_percentage'] . "%";
        $status = __("System error");
    }
    if ($row['is_in_dlq'] == 1) {
        $anws_syserror = 1;
    }
}
?>
<style>
    .window .results {
        width: 90%;
        margin-left: 5%;
        user-select: none;
    }
    .window .results td {
        border-top: 0.1vw solid gray;
        padding: 0.5vw 0.5vw;
    }
    .window .results td a {
        font-weight: bold;
        text-align: center;
        transition: 0.3s;
        cursor: pointer;
    }
    .window .results tr {
        transition: 0.2s;
        cursor: default;
    }
    .results code {
        background-color: #dae2e6;
        color: #2a2c2e;
        padding: 0.2vw 0.2vw;
    }

    #reevaluation_div {
        position: absolute; 
        right: 1.5vmax; 
        margin-top: 1vmax; 
        font-size: 1vmax;
        display: flex;
        gap: 0.5vmax;
    }
    .reevaluation_request_box {
        padding: 0.5vmax;
        cursor: pointer;
        transition: 0.3s;
        border-radius: 0.5vmax;
        background-color: var(--text);
        color: var(--bg);
        text-decoration: none;
    }
    .reevaluation_request_box:hover {
        color: var(--text);
        background: transparent;
    }
</style>
<script src="/include/js/chart.js/chart.js" type="text/javascript"></script>

<div id="reevaluation_div">
    <?php
    if (has_permission('main.solutions.request_recheck')) {
        echo('<form id="recheck_form" method="POST" action="process.php?r=request_recheck&sid=' . $sid . '">
				<input name="csrf_token" type="hidden" value="' . $_SESSION['CSRF_TOKEN'] . '" />
				<a onClick="document.getElementById(\'recheck_form\').submit();" class="reevaluation_request_box">
				<i class="fa fa-bullhorn"></i>&nbsp;' . __("Request reevaluation") . '&nbsp;
			</a></form>');
    }
    if (has_permission('main.solutions.exec.recheck')) {
        echo('<form id="request_recheck_form" method="POST" action="process.php?r=problem_recheck&sid=' . $sid . '&mode=recheck">
				<input name="csrf_token" type="hidden" value="' . $_SESSION['CSRF_TOKEN'] . '" />
				<a onClick="document.getElementById(\'request_recheck_form\').submit();" class="reevaluation_request_box">
				<i class="fa fa-bug"></i>&nbsp;' . __("Reevaluate") . '&nbsp;
			</a></form>');
    }
    ?>
</div>
<center>
    <h1><?php echo(__("Evaluation report")); ?></h1>
</center>
<div class="window">
    <h2 class="window_title"><a style="color: var(--text); padding: 0.5vmax 1vmax; border-radius: 0.5vmax; background-color: <?php echo($ident['color']); ?>" href="?p=content&id=<?php echo($row['CONTENT_ID']); ?>"><?php echo(htmlentities($row['title'])); ?></a>&emsp;(#<?php echo($row['CONTENT_ID']); ?>)</h2>
    <br />
    <div style="margin-left: 5%; width: 90%;">
        <div style="display: flex; gap: 2vmax;">
            <div id="charts" style="padding: 2vmax; background-color: var(--container-hover-bg); width: fit-content; border-radius: 1vmax;">
                <div id="genv" style="width: 240px; height: 240px; position: relative;">
                    <canvas id="gen1"></canvas>
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-weight: bold; font-size: 2vmax;">
                        <?php echo($percentage); ?>
                    </div>
                </div>
            </div>

            <div style="padding: 2vmax; background-image: <?php echo($gradient); ?>; background-color: var(--container-hover-bg); width: auto; border-radius: 1vmax; flex-grow: 5;">
                <?php
                if ($row['score_percentage'] != -1 and strtotime($row['result_publish_time']) < strtotime("now")) {
                    echo("<div style=\"width: fit-content; padding: 0.5vmax 1vmax; border-radius: 0.5vmax; background-color: " . $ident['color'] . "\"><b><i class='" . $ident['icon'] . "'></i>&nbsp;&nbsp;" . $ident['full_name'] . "</b></div>");
                    echo("<b><br />ID: #" . $row['SUBMISSION_ID'] . "</b>");
                    echo("<p>");
                    echo(__("Status") . ":&emsp;<code>" . htmlentities($status) . "</code><br />");
                    echo(__("Submission timestamp") . ":&emsp;<code>" . htmlentities($row['submission_time']) . "</code><br />");
                    if ($row['is_in_dlq'] == 0) {
                        echo(__("Verification timestamp") . ":&emsp;<code>" . htmlentities($row['verification_time']) . "</code>");
                    }

                    echo("<h4>" . __("Total") . ":&emsp;<code>" . htmlentities($row['score']) . "/" . htmlentities($row['maxpoints']) . "</code></h4>");
                } else {
                    echo('<br /><center><i class="fa fa-cog fa-spin"></i>&nbsp;&nbsp;' . __("Your solution is waiting to be reviewed or its result has been temporarily hidden. The results will be available soon.") . '</center>');
                }
                ?>
                <br />
            </div>
        </div>
    
        <script>
          const ctx = document.getElementById('gen1');
    
          new Chart(ctx, {
            type: 'doughnut',
            data: {
              labels: ["<?php echo(__("Correct answers")); ?>", "<?php echo(__("Limit exceeded")); ?>", "<?php echo(__("Incorrect answers")); ?>", "<?php echo(__("System errors")); ?>"],
              datasets: [{
                data: [<?php echo($anws_correct); ?>, <?php echo($anws_resource); ?>, <?php echo($anws_wrong); ?>, <?php echo($anws_syserror); ?>],
                backgroundColor: ['#00d10a', '#ffc117', '#ff3d6e', '#ff00f7'],
                weight: [1],
              }]
            },
            options: {
                responsive: true,
                borderWidth: 0,
                cutout: 70,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        enabled: false
                    }
                }
            }
          });
        </script>
    </div>
    <br />
    <br style="clear: both;" />
</div>
<div class="window" id="details">
    <h3 class="window_title"><?php echo(__("Detailed results")); ?></h3>
    <br />
    <table class="results">
        <?php
        if ($row['score_percentage'] != -1 && strtotime($row['result_publish_time']) <= strtotime("now")) {
            foreach ($results as $r) {
                if ($r['anws_syserror'] != 0) {
                    $rcolor = "#ff00f7";
                } elseif ($r['anws_correct'] == 0 and $r['anws_resource'] > 0) {
                    $rcolor = "#ffc117";
                } elseif ($r['anws_wrong'] == 0 and $r['anws_resource'] == 0 and $r['anws_correct'] > 0) {
                    $rcolor = "#00d10a";
                } elseif ($r['anws_wrong'] > 0 and $r['anws_resource'] == 0 and $r['anws_correct'] == 0) {
                    $rcolor = "#ff3d6e";
                } else {
                    $rcolor = "#8eed28";
                }
                echo('<tr>
				<td><b>' . __("Test") . ' ' . $r['test_id'] . '</b></td>
				<td><b><i class="fas fa-clock"></i>&nbsp;&nbsp;' . (float)$r['time'] . '/' . $r['max_time'] . 's</b></td>');
                            echo('<td style="background-color: ' . $rcolor . '; color: #313136;">' . __($r['comment']));
                if (has_permission('main.display.all_results')) {
                    echo(' (' . $r['returncode'] . ')');
                }
                            echo('</td>
				<td style="background-image: linear-gradient(to left,' . $rcolor . ' 0%,transparent 50%);">' . round($r['anws_correct'] / ($r['anws_correct'] + $r['anws_wrong'] + $r['anws_resource'] + $r['anws_syserror']) * 100, 2) . '%</td>
				</tr>');
            }
        }
        ?>
    </table>
    <br />
    <br />
</div>
<div class="window">
    <h3 class="window_title"><?php echo(__("Your code")); ?></h3>
    <br />
    <div style="user-select: text; margin-left: 5%; width: 88%; padding: 1% 1%;  background-color: var(--container-hover-bg);
        color: var(--text);">
        <code>
            <pre style="overflow: auto;"><?php
                $codefile = StorageHandler::fopen(StorageHandler::contentDir('submissions', (int)$row['SUBMISSION_ID']) . "/code/" . $row['SUBMISSION_ID'] . "." . $row['submission_lang'], 'r');
            while (!feof($codefile)) {
                echo(htmlentities(fgets($codefile)));
            }
                fclose($codefile);
            ?></pre>
        </code>
    </div>
    <br />
    <br />
</div>
<?php
if ($row['score_percentage'] == -1 || strtotime($row['result_publish_time']) > strtotime("now")) {
    echo("<script>document.getElementById('details').style.display = 'none';</script>");
    echo("<script>document.getElementById('charts').style.display = 'none';</script>");
    echo("<script>document.getElementById('summary').style.display = 'none';</script>");
}
if ($row['is_in_dlq'] == 1) {
    echo("<script>document.getElementById('details').style.display = 'none';</script>");
}
?>
<br />
<br />