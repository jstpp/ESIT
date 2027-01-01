<?php
    $db_query = $pdo->prepare('SELECT * FROM CHANNELS INNER JOIN USERS ON CHANNELS.author_id=USERS.USER_ID WHERE CHANNEL_ID=:setid');
    $db_query->execute(['setid' => filter_var($_GET['id'], FILTER_VALIDATE_INT)]);

if ($row = $db_query->fetch()) {
    $cid = $row['CHANNEL_ID'];
    $chtitle = $row['title'];
    $chimgpath = $row['img_path'];
    $chdescription = $row['description'];
    $chauthor = $row['username'];
    $chisarchived = $row['isarchived'];
    $chlayout = json_decode($row['layout']);
} else {
    kick();
}
?>

<style>
    .window table {
        width: 90%;
        margin-left: 5%;
        user-select: none;
    }
    .window table a {
        text-decoration: none;
        color: var(--highlight-color);
    }
    .window table td {
        border-top: 0.1vw solid gray;
        padding: 0.5vw 0.5vw;
    }
    .window table td a {
        font-weight: bold;
        text-align: center;
        transition: 0.3s;
        cursor: pointer;
    }
    .window table tr {
        transition: 0.2s;
        cursor: default;
    }
    .window table tr:hover {
        background-color: var(--container-hover-bg);
    }
    .star_box {
        position: absolute; 
        right: 1.5vmax; 
        margin-top: 1vmax; 
        font-size: 1vmax;
        padding: 0.5vmax;
        cursor: pointer;
        transition: 0.3s;
        border-radius: 0.5vmax;
        background-color: var(--text);
        color: var(--bg);
        text-decoration: none;
    }
    .star_box:hover {
        opacity: 0.8;
    }
</style>
<a href="/app/index.php?p=channel&id=<?= filter_var($_GET['id'], FILTER_VALIDATE_INT) ?>" class="star_box" style="right: auto; margin-left: 1.5vmax;"><i class="fa-solid fa-turn-up"></i>&nbsp;<?php echo(__("Return to") . " channel") ?></a>
<center>
    <h1><?= __("Detailed scoreboard") ?></h1>
</center>
<div class="window" style="align-self: stretch;">
    <h2 class="window_title"><i class='fas fa-medal'></i>&nbsp;&nbsp;<?php echo(__("Results")); ?></h2>
    <div style="overflow: auto; width: 90%; margin-left: 5%;">
        <table id="scoreboard">
            <tr>
                <th><?php echo(__('Username')); ?></th>
                <th><?php echo(__('Total')); ?></th>
                <?php
                    $problem_array = array();
                    $scores = array();
                    $temp_table_user_ids = array();
                    $temp_table_total_scores = array();
                    $db_query = $pdo->prepare('SELECT CONTENT.* 
                                               FROM CONTENT 
                                               INNER JOIN PROBLEMSETS ON CONTENT.problemset=PROBLEMSETS.SET_ID 
                                               INNER JOIN CHANNELS ON PROBLEMSETS.channel_id=CHANNELS.CHANNEL_ID 
                                               WHERE CHANNELS.CHANNEL_ID=:cid 
                                                AND result_publish_time<:currenttime1 
                                                AND CONTENT.publish_time<:currenttime2 
                                                AND CHANNELS.publish_time <= current_timestamp()
                                                AND PROBLEMSETS.publish_time <= current_timestamp() 
                                               ORDER BY CONTENT_ID DESC');
                    $db_query->execute(['cid' => filter_var($_GET['id'], FILTER_VALIDATE_INT), 'currenttime1' => date("Y-m-d H:i:s", strtotime("now")), 'currenttime2' => date("Y-m-d H:i:s", strtotime("now"))]);
                    while ($row = $db_query->fetch()) {
                        echo('<th>#' . $row['CONTENT_ID'] . '</th>');
                        array_push($problem_array, $row['CONTENT_ID']);
                    }
                    echo("</tr>");
                    foreach ($problem_array as $p) {
                        $db_query = $pdo->prepare('SELECT SUBMISSIONS.user_id AS user_id, SUBMISSIONS.score AS score, SUBMISSIONS.score_percentage AS score_percentage, SUBMISSIONS.problem_id AS problem_id, USERS.username AS username, CONTENT.result_publish_time AS result_publish_time FROM SUBMISSIONS INNER JOIN USERS ON SUBMISSIONS.user_id=USERS.USER_ID INNER JOIN CONTENT ON SUBMISSIONS.problem_id=CONTENT.CONTENT_ID WHERE SUBMISSIONS.problem_id=:pids AND CONTENT.result_publish_time<:currenttime AND SUBMISSIONS.mode IN (1, 3) ORDER BY SUBMISSIONS.problem_id DESC');
                        $db_query->execute(['pids' => $p, 'currenttime' => date("Y-m-d H:i:s", strtotime("now"))]);
                        while ($row = $db_query->fetch()) {
                            if (!isset($scores[$row['user_id']]['user_data']['username'])) {
                                $scores[$row['user_id']]['user_data']['username'] = $row['username'];
                                $scores[$row['user_id']]['user_data']['user_id'] = $row['user_id'];
                                $scores[$row['user_id']]['user_data']['total_score'] = 0;
                            }
                            if (!isset($scores[$row['user_id']][$row['problem_id']]['score'])) {
                                if ($row['score'] != -1) {
                                    $scores[$row['user_id']][$row['problem_id']]['score'] = $row['score'];
                                    $scores[$row['user_id']][$row['problem_id']]['percentage'] = $row['score_percentage'];
                                    $scores[$row['user_id']]['user_data']['total_score'] += $row['score'];
                                }
                            } else {
                                if ($scores[$row['user_id']][$row['problem_id']]['score'] < $row['score']) {
                                    if ($row['score'] != -1) {
                                        $scores[$row['user_id']]['user_data']['total_score'] += ($row['score'] - $scores[$row['user_id']][$row['problem_id']]['score']);
                                    }
                                    $scores[$row['user_id']][$row['problem_id']]['score'] = $row['score'];
                                    $scores[$row['user_id']][$row['problem_id']]['percentage'] = $row['score_percentage'];
                                }
                            }
                        }
                    }
                    foreach (array_keys($scores) as $u) {
                        array_push($temp_table_total_scores, $scores[$u]['user_data']['total_score']);
                        array_push($temp_table_user_ids, $scores[$u]['user_data']['user_id']);
                    }
                    array_multisort($temp_table_total_scores, SORT_DESC, $temp_table_user_ids);
                    foreach ($temp_table_user_ids as $u) {
                        if ($_SESSION['AUTH_ID'] == $u) {
                            echo('<tr style="background-color: var(--highlight-color); font-weight: bold;">');
                        } else {
                            echo('<tr>');
                        }
                        echo('<td>' . $scores[$u]['user_data']['username'] . '</td>');
                        echo('<td>' . $scores[$u]['user_data']['total_score'] . '</td>');
                        foreach ($problem_array as $p) {
                            if (isset($scores[$u][$p]['score']) and (int)$scores[$u][$p]['score'] != -1) {
                                echo('<td>' . $scores[$u][$p]['score'] . '</td>');
                            } else {
                                echo('<td>0</td>');
                            }
                        }
                        echo('</tr>');
                    }
                    ?>
        </table>
    </div>
    <br />
    <br />
</div>