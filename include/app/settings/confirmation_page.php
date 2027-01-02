<link href="/include/styles/base.css" rel="stylesheet">
<link href="/include/fonts/Montserrat/Montserrat.css" rel="stylesheet">
<link href="/include/fonts/fontawesome/css/all.min.css" rel="stylesheet">

<style>
    .window {
        width: 30%;
        padding: 1vmax 3vmax;
        margin: auto;
        margin-top: 10vh;
    }

    code {
        display: block;
        margin-top: 1vmax;
        background-color: var(--text);
        color: var(--bg);
        padding: 0.3vmax;
        border-radius: 0.3vmax;
    }
</style>

<div class="window">
    <h3 style="text-align: center;"><?= __('Your action requires confirmation') ?></h3>
    <p><?= '<code>' . htmlentities($_POST['event_description']) . '</code>' ?></p>
    <form method="POST" action="<?= htmlspecialchars($_POST['redirect'], ENT_QUOTES, 'UTF-8'); ?>">
        <input name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
        <input name="confirm" type="hidden" value="1" />
        <input name="invitation_url" type="hidden" value="<?= htmlspecialchars($_POST['invitation_url'], ENT_QUOTES, 'UTF-8') ?>" />
        <input class="button" style="margin-right: 0; font: inherit; border: none;" type="submit" value="<?= __('Ok, let\'s do it') ?>" />
        <br style="clear: both;" />
    </form>
</div>