<?php
if (!is_logged_in()) {
    kick();
}

    $org_escape = static fn($value): string =>
        htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $db_query = $pdo->prepare('
        SELECT ORGANIZATIONS.*, ORGANIZATIONS_MEMBERS.role AS membership_role
        FROM ORGANIZATIONS
        INNER JOIN ORGANIZATIONS_MEMBERS
            ON ORGANIZATIONS_MEMBERS.org_id = ORGANIZATIONS.ORG_ID
        WHERE ORGANIZATIONS_MEMBERS.user_id = :uid
        LIMIT 1
    ');
    $db_query->execute(['uid' => $_SESSION['AUTH_ID']]);
    $org = $db_query->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($org !== null) {
        $db_query = $pdo->prepare('
            SELECT USERS.USER_ID, USERS.username, ORGANIZATIONS_MEMBERS.role
            FROM ORGANIZATIONS_MEMBERS
            INNER JOIN USERS ON USERS.USER_ID = ORGANIZATIONS_MEMBERS.user_id
            INNER JOIN ORGANIZATIONS_MEMBERS AS current_membership
                ON current_membership.org_id = ORGANIZATIONS_MEMBERS.org_id
                AND current_membership.user_id = :uid
            WHERE ORGANIZATIONS_MEMBERS.org_id = :oid
            ORDER BY USERS.username
        ');
        $db_query->execute([
            'oid' => $org['ORG_ID'],
            'uid' => $_SESSION['AUTH_ID']
        ]);
        $members = $db_query->fetchAll(PDO::FETCH_ASSOC);

        if (!$members) {
            $org = null;
        } else {
            $org_verified = (bool) $org['organization_verified'];
            $org_url = trim($org['organization_socialmedia']);
            $org_mail = trim($org['organization_mail']);
            $org_url_valid = filter_var($org_url, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower((string) parse_url($org_url, PHP_URL_SCHEME)), ['http', 'https'], true);
            $org_mail_valid = filter_var($org_mail, FILTER_VALIDATE_EMAIL) !== false;
        }
    }
    ?>

<style>
    #org_panel .org_overview {
        width: 90%;
        margin: 1.5vmax auto;
        display: grid;
        grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
        gap: 1vmax;
        align-items: start;
    }

    #org_panel .org_card,
    #org_panel .org_stat {
        background-color: var(--container-hover-bg);
        border-radius: 0.5vmax;
        padding: 1.1vmax;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    #org_panel .org_heading {
        display: flex;
        align-items: flex-start;
        gap: 1vmax;
        flex-wrap: wrap;
    }

    #org_panel .org_emblem {
        width: 3.6vmax;
        min-width: 3.6vmax;
        height: 3.6vmax;
        display: grid;
        place-items: center;
        font-size: 1.7vmax;
        background-color: var(--container-hover-bg-textbox);
        color: var(--highlight-color);
        border-radius: 0.6vmax;
    }

    #org_panel .org_status {
        display: inline-flex;
        align-items: center;
        gap: 0.4em;
        padding: 0.3em 0.7em;
        border-radius: 0.5vmax;
        font-size: 0.85em;
        font-weight: bold;
        background-color: var(--container-hover-bg-textbox);
    }

    #org_panel .org_status.verified { border: 1px solid #50b878; }
    #org_panel .org_status.pending { border: 1px solid #cc9b36; }
    #org_panel .org_status.verified i { color: #50b878; }
    #org_panel .org_status.pending i { color: #cc9b36; }

    #org_panel .org_description {
        line-height: 1.65;
        white-space: pre-wrap;
        margin: 1.25em 0;
    }

    #org_panel .org_contacts {
        display: flex;
        flex-direction: column;
        gap: 0.7em;
    }

    #org_panel .org_stats {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 0.8vmax;
    }

    #org_panel .org_stat {
        display: flex;
        flex-direction: column;
        gap: 0.4em;
    }

    #org_panel .org_stat strong {
        font-size: 1.4em;
    }

    #org_panel .org_stat small {
        opacity: 0.72;
    }

    #org_panel .org_stat.org_notice {
        grid-column: 1 / -1;
        border-left: 3px solid #cc9b36;
        line-height: 1.5;
    }

    #org_panel .org_members {
        width: 90%;
        margin: 1.3vmax auto;
    }

    #org_panel .org_members_head,
    #org_panel .org_member_row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(100px, 0.35fr);
        align-items: center;
        column-gap: 1vmax;
        padding: 0.8vmax 1vmax;
    }

    #org_panel .org_members_head { opacity: 0.72; font-size: 0.85em; }

    #org_panel .org_member_list {
        max-height: 28rem;
        overflow-y: auto;
    }

    #org_panel .org_member_row {
        background-color: var(--container-hover-bg);
        border-radius: 0.5vmax;
        margin-bottom: 0.45vmax;
        min-height: 2.7em;
    }

    #org_panel .org_member_name {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.6em;
        overflow-wrap: anywhere;
        min-width: 0;
    }

    #org_panel .org_member_role {
        overflow-wrap: anywhere;
        min-width: 0;
    }

    #org_panel .org_you {
        font-size: 0.8em;
        color: var(--highlight-color);
    }

    @media (max-width: 900px) {
        #org_panel .org_overview { grid-template-columns: 1fr; }
        #org_panel .org_emblem { min-width: 2.5rem; width: 2.5rem; height: 2.5rem; font-size: 1.2rem; }
    }
</style>

<center>
    <h1 style="max-width: 70%;"><?= $org_escape($org === null ? __("Organizations") : $org['organization_name']) ?></h1>
</center>

<?php if ($org === null) { ?>
<div class="window" id="org_invitations">
    <h3 class="window_title"><?= __('Join an organization with invitation link') ?></h3>
    <div style="margin-left: 5%; margin-right: 5%;">
        <p><?= __("Plans of joining an existing organization? Contact your club or educational institution to get an invitation link! After receiving a link, you can enter it here to become a member of organization and unclock content creator's permissions.") ?></p>
        <form action="process.php?r=join_organization" method="POST">
            <input name="csrf_token" type="hidden" value="<?= $org_escape($_SESSION['CSRF_TOKEN']) ?>"/>
            <label for="org_invitation_url"><?= __("Invitation link:") ?>&emsp;</label>
            <input id="org_invitation_url" type="text" class="forminput" name="invitation_url" style="width: 60%;" placeholder="<?= $org_escape(rtrim(get_misc_value('general_url'), '/') . '/app/process.php?r=invitation&key=...') ?>" required />
            <button class="button" type="submit" style="font: inherit; border: inherit;"><?= __("Join an organization") ?></button>
        </form>
    </div>
    <br />
</div>
<div class="window" id="org_create">
    <h2 class="window_title"><?= __('Students\' club, scientifical or educational institution? Create own organization!') ?></h2>
    <div style="margin-left: 5%; margin-right: 5%;">
        <p><?= __("If you are a leader of students' club or educational/scientifical institution and you are eager to share your knowledge with others, you can apply to create an \"organization\" and get access to content creator's permissions for your team.") ?></p>
        <h4><?= __("What are the perks") ?>?</h4>
        <p><?= __("As a verified organization you can share your skills with others and use the platform to organize contests, courses, exams and other forms that could be convienent for you. All verified organizations can be displayed in the dashboard as well as you can include your advertisements on your organization's profile and shared content.") ?></p>
        <h4><?= __("What the verification looks like") ?>?</h4>
        <p><?= __("You send us your website/social media link and verify your organization's mail - we are checking everything manually and granting you verified status. Verification process duration is not so long, however it depends on human factor. We may contact You if something doesn't look right to ensure that you are you.") ?></p>
        <h4><?= __("Cool, I'm verified - what then") ?>?</h4>
        <p><?= __("Every member of verified organization has content creator's access to all platform's functions.") ?></p>
        <br /><h4><?= __("Registration form") ?></h4>
        <form action="process.php?r=submit_org_form" method="POST">
            <input name="csrf_token" type="hidden" value="<?= $org_escape($_SESSION['CSRF_TOKEN']) ?>"/>
            <label><?= __('Organization name:') ?>&emsp;</label>
            <input type="text" class="forminput" name="organization_name" style="width: 50%;" placeholder="IT Club of University of XYZ" />
            <br /><label><?= __('Organization description:') ?>&emsp;</label>
            <textarea class="forminput" name="description" style="width: 50%;" placeholder="IT Club of University of XYZ"></textarea>
            <br /><label><?= __('Website/social media URL:') ?>&emsp;</label>
            <input type="text" class="forminput" name="organization_url" style="width: 50%;" placeholder="https://itclubofuniversityof.xyz" />
            <br /><label><?= __('Official organization\'s mail:') ?>&emsp;</label>
            <input type="text" class="forminput" name="organization_mail" style="width: 50%;" placeholder="mail@itclubofuniversityof.xyz" />
            <button class="button" type="submit" style="font: inherit; border: inherit;"><?= __("Create an organization") ?></button>
        </form>
    </div>
    <br />
</div>

<?php } else { ?>
<div id="org_panel">
    <div class="window">
        <h2 class="window_title"><?= __("Organization overview") ?></h2>

        <div class="org_overview">
            <section class="org_card">
                <div class="org_heading">
                    <div style="min-width: 0; flex: 1;">
                        <span class="org_status <?= $org_verified ? 'verified' : 'pending' ?>">
                            <i class="fa <?= $org_verified ? 'fa-check-circle' : 'fa-clock' ?>" aria-hidden="true"></i>
                            <?= $org_escape($org_verified ? __("Verified organization") : __("Awaiting verification")) ?>
                        </span>
                    </div>
                </div>

                <p class="org_description"><?= $org_escape($org['organization_description'] !== '' ? $org['organization_description'] : __("No description.")) ?></p>

                <?php if ($org_mail_valid || $org_url_valid) { ?>
                    <div class="org_contacts">
                        <?php if ($org_mail_valid) { ?>
                            <div>
                                <i class="fa fa-envelope" aria-hidden="true"></i>&emsp;
                                <a href="mailto:<?= $org_escape($org_mail) ?>"><?= $org_escape($org_mail) ?></a>
                            </div>
                        <?php } ?>
                        <?php if ($org_url_valid) { ?>
                            <div>
                                <i class="fa fa-external-link" aria-hidden="true"></i>&emsp;
                                <a href="<?= $org_escape($org_url) ?>" target="_blank" rel="noopener noreferrer"><?= __("Website/social media") ?></a>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </section>

            <div class="org_stats">
                <div class="org_stat">
                    <i class="fa fa-users" aria-hidden="true"></i>
                    <strong><?= count($members) ?></strong>
                    <small><?= __("Members") ?></small>
                </div>

                <div class="org_stat">
                    <i class="fa fa-id-badge" aria-hidden="true"></i>
                    <strong><?= $org_escape(__($org['membership_role'])) ?></strong>
                    <small><?= __("Your role") ?></small>
                </div>

                <div class="org_stat" style="grid-column: 1 / -1;">
                    <small><i class="fa fa-calendar" aria-hidden="true"></i>&ensp;<?= __("Created at") ?></small>
                    <strong><?= $org_escape(substr($org['created_at'], 0, 10)) ?></strong>
                </div>

                <?php if (!$org_verified) { ?>
                    <div class="org_stat org_notice">
                        <?= __("Your organization has not been verified yet.") ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <div class="window">
        <h2 class="window_title"><?= __("Members") ?></h2>
        <div class="org_members">
            <div class="org_members_head">
                <span><?= __("Username") ?></span>
                <span><?= __("Role") ?></span>
            </div>

            <div class="org_member_list">
                <?php foreach ($members as $member) { ?>
                    <div class="org_member_row">
                        <div class="org_member_name">
                            <i class="fa fa-user-circle" aria-hidden="true"></i>
                            <b><?= $org_escape($member['username']) ?></b>
                            <?php if ($member['USER_ID'] === $_SESSION['AUTH_ID']) { ?>
                                <span class="org_you"><?= __("You") ?></span>
                            <?php } ?>
                        </div>
                        <span class="org_member_role"><?= $org_escape(__($member['role'])) ?></span>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<?php } ?>

<br />
<br />
