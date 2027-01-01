<?php
    $db_query = $pdo->prepare('SELECT CHANNELS.CHANNEL_ID AS cid, 
            CONTENT.CONTENT_ID AS id, 
            CONTENT.type AS type, 
            CONTENT.problemset AS problemset, 
            CONTENT.maxpoints AS maxpoints, 
            CONTENT.title AS title, 
            CONTENT.stars AS stars, 
            CONTENT.publish_time AS publish_time, 
            USERS.name AS authorname, 
            USERS.surname AS authorsurname, 
            CONTENT.maxattempts AS maxattempts 
        FROM CONTENT 
        INNER JOIN USERS ON USERS.USER_ID=CONTENT.author_id 
        INNER JOIN PROBLEMSETS ON CONTENT.problemset=PROBLEMSETS.SET_ID 
        INNER JOIN CHANNELS ON PROBLEMSETS.channel_id=CHANNELS.CHANNEL_ID 
        WHERE CONTENT.CONTENT_ID=:pid');
    $db_query->execute(['pid' => filter_var($_GET['id'], FILTER_VALIDATE_INT)]);
    $isfound = 0;
    while ($row = $db_query->fetch()) {
        $isfound++;
        $problemtitle = htmlentities($row['title']);
        $problemid = $row['id'];
        $publishtime = $row['publish_time'];
        $problemauthor = htmlentities($row['authorname']) . " " . htmlentities($row['authorsurname']);
        $maxattempts = $row['maxattempts'];
        $maxpoints = $row['maxpoints'];
        $problemtype = $row['type'];
        $problemset = $row['problemset'];
        $problemstars = $row['stars'];
        $channelid = $row['cid'];
    }

    if ($isfound != 1 or (strtotime($publishtime) > strtotime("now") and !has_permission('main.display.all_resources')) or (!(ContentAccessHandler::checkProblemsetAvailability($problemset, $pdo)['is_available']) and !has_permission('main.display.all_resources'))) {
        kick();
    }
    ?>

<style>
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

<a href="/app/index.php?p=channel&id=<?php echo($channelid); ?>" class="star_box" style="right: auto; margin-left: 1.5vmax;"><i class="fa-solid fa-turn-up"></i>&nbsp;<?php echo(__("Return to") . " channel") ?></a>

<form id="content_star_form" method="POST" action="process.php?r=star_content&id=<?php echo($problemid); ?>">
    <input name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
    <a onClick="document.getElementById('content_star_form').submit();" class="star_box">
        <i class="far fa-star"></i>&nbsp;<?php echo((ContentManager::check_star($_GET['id'], $_SESSION['AUTH_ID'])) ? __('Unstar') : __('Star')); ?>&nbsp;
    </a>
</form>

<center>
    <h1><?php echo($problemtitle); ?></h1>
    <p style="font-weight: normal;"><i class='fas fa-hashtag'></i>&nbsp; ID: <?php echo($problemid); ?> &emsp; <i class='fas fa-user-circle'></i>&nbsp; <?php echo(__("Author")); ?>: <?php echo($problemauthor); ?>&emsp;<i class="far fa-star"></i>&nbsp; <?php echo($problemstars); ?></p>
</center>

<?php
switch ($problemtype) {
    case 1:
        include(__DIR__ . '/../../include/app/problemtypes/algquest.php');
        break;
    case 2:
        include(__DIR__ . '/../../include/app/problemtypes/ctfquest.php');
        break;
    case 3:
        include(__DIR__ . '/../../include/app/problemtypes/classicquest.php');
        break;
    case 4:
        include(__DIR__ . '/../../include/app/problemtypes/multiplechoicequest.php');
        break;
    case 5:
        include(__DIR__ . '/../../include/app/problemtypes/formquest.php');
        break;
    case 6:
        include(__DIR__ . '/../../include/app/content/content_video.php');
        break;
    case 7:
        include(__DIR__ . '/../../include/app/content/content_article.php');
        break;
    case 8:
        include(__DIR__ . '/../../include/app/problemtypes/dbtquest.php');
        break;
    default:
        kick();
        break;
}
?>