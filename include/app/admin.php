<?php
    require_once('modules/composer/vendor/autoload.php');
    $purifier_config = HTMLPurifier_Config::createDefault();
    $purifier_config->set('Cache.DefinitionImpl', null);
    $purifier = new HTMLPurifier($purifier_config);
?>

<style>
    .window #results {
        width: 90%;
        margin-left: 5%;
        user-select: none;
    }
    .window #results td {
        border-top: 0.1vw solid gray;
        padding: 0.5vw 0.5vw;
    }
    .window #results td a {
        font-weight: bold;
        text-align: center;
        transition: 0.3s;
        cursor: pointer;
    }
    .window #results tr {
        transition: 0.2s;
        cursor: default;
    }
    .window #results tr:hover {
        background-color: #2a2c2e;
    }

    .set_link {
        padding: 1vw 1vw;
        margin-left: 4%;
        
        display: flex;

        font-weight: bold;
        color: inherit;
        text-decoration: none;
        user-select: none;
        transition: 0.2s;
        cursor: pointer;
    }
    .set_link:hover {
        background-color: #2a2c2e;
    }

    .org_user {
        padding: 0.5% 1%;
        margin-left: 5%;
        margin-top: 0.5vw;
        width: 88%;

        background-color: var(--container-hover-bg);
        border-radius: 0.5vmax;
        transition: 0.2s;
        cursor: default;
        user-select: none;
    }
    .org_user:hover {
        background-color: var(--bg);
    }
    .org_user table {
        padding: 0.8vw 0.8vw;
        width: 80%;
        float: left;
    }
    .button_red {
        padding: 0.8vw 1vw;
        float: right;

        background-color:rgb(255, 0, 0);
        color: white !important;
        border-radius: 0.5vmax;
        font: inherit;
        border: none;
        cursor: pointer;
        transition: 0.2s;
        text-decoration: none;
    }
    .button_red:hover {
        background-color:rgb(255, 110, 110);
    }
    .org_user a:hover {
        background-color: #6ed4ff;
    }

    .tag {
        border-radius: 1vmax;
        background-color: var(--container-hover-bg-textbox);
        padding: 0.3vmax 1vmax;
        cursor: default;
    }

    .tag span {
        border-radius: 100%;
        transition: 0.3s;
        cursor: pointer;
        padding: 0 0.3vmax;
    }
    .tag span:hover {
        background-color: var(--bg);
    }

    .switch-checkbox {
        position: relative;
        display: inline-block;
        width: 2vmax;
        height: 1.1vmax;
    }
    .switch-checkbox input{
        width: 0;
        opacity: 0;
        height: 0;
    }
    .switch-checkbox-toggle {
        background-color: #ccc;
        position: absolute;
        cursor: pointer;
        top: 0;
        bottom: 0;
        left: 0;
        right: 0;
        transition: 0.3s;
        border-radius: 1.1vmax;
    }
    .switch-checkbox-toggle:before {
        position: absolute;
        content: "";
        height: 0.9vmax;
        width: 0.9vmax;
        margin: 0.15vmax;
        background-color: white;
        transition: 0.3s;
        border-radius: 100%;
    }
    .switch-checkbox input:checked + .switch-checkbox-toggle {
        background-color: var(--highlight-color);
    }
    .switch-checkbox input:checked + .switch-checkbox-toggle:before {
        transform: translateX(0.9vmax);
    }

    .remove_plugin {
        float: right;
        margin: 0.5vmax;
        transition: 0.3s;
        cursor: pointer;
        font-size: 1.5vmax;
        text-decoration: none;
        color: var(--text);
    }
    .remove_plugin:hover {
        color: red;
    }

    #settings_menu {
        position: sticky;
        top: 0;
        z-index: 10;
        margin-left: 2.5%;
        width: 60%;
        display: flex;
        gap: 1vmax;
        align-items: center;
    }
    #settings_menu a {
        color: var(--highlight-color); 
        text-decoration: underline dotted var(--highlight-color);
        transition: 0.3s;
    }
    #settings_menu a:hover {
        color: var(--text); 
    }

    #search_icon {
        transition: 0.3s;
        cursor: pointer;
    }
    #search_icon:hover {
        color: var(--highlight-color);
    }

    .github_search_results_item {
        background-color: var(--container-hover-bg);
        border-radius: 0.5vmax;
        margin-bottom: 0.5vmax;
        padding: 1vmax;
        display: flex;
        align-items: center;
        gap: 1vmax;
        text-align: justify;
    }

    .github_search_results_item img {
        height: 3vmax;
        border-radius: 50%;
        margin-left: 1vmax;
        margin-right: 1vmax;
    }

    .download_button {
        font-size: 1.5vmax;
        transition: 0.3s;
        cursor: pointer;
        margin-right: 1vmax;
        text-decoration: none;
        color: white;
    }
    .download_button:hover {
        color: var(--highlight-color);
    }

    .roles_row {
        display: grid;
        grid-template-columns: 1fr 100px 100px minmax(1vmax, 0.15fr);
        align-items: center;
    }
    .org_row {
        display: grid;
        grid-template-columns: 1fr 15vw 8vw 8vw 8vw;
        min-height: 5vmax;
        align-items: center;
    }
    .users_row {
        display: grid;
        gap: 3vmax;
        grid-template-columns: 0.5fr 1fr 1fr 0.75fr 9vmax;
        min-height: 5vmax;
        align-items: center;
    }
    #role_dialog, #org_dialog, #invitation_dialog, #active_invitations_dialog {
        background-color: var(--container-bg);
        color: var(--text);
        border: none;
        border-radius: 0.5vmax;
        padding: 2vmax;
        width: 80vw;
        box-sizing: border-box;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    }

    #role_dialog::backdrop, #org_dialog::backdrop, #invitation_dialog::backdrop, #active_invitations_dialog::backdrop {
        background-color: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(3px);
    }

    summary {
        background-color: var(--container-hover-bg);
        padding: 0.5vmax;
        cursor: pointer;
    }
    details {
        margin-bottom: 0.4vmax;
    }
    .permission_item {
        display: flex;
        align-items: center;
        gap: 0.8vmax;
        padding: 0.5vmax;
        cursor: pointer;
    }

    .permission_item > span {
        display: flex;
        flex-direction: column;
        overflow-wrap: anywhere;
    }

    .permission_item input {
        accent-color: var(--highlight-color);
        width: 1vmax;
        height: 1vmax;
        flex-shrink: 0;
    }

    .permission_item small {
        font-size: 0.6vw;
        color: gray;
    }

    .permission_item:hover {
        background-color: var(--container-hover-bg);
    }

    .icon_picker {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(2vmax, 1fr));
        margin-top: 2vmax;
        gap: 0.5vmax;
    }

    .icon_picker label {
        position: relative;
        cursor: pointer;
    }

    .icon_picker input {
        position: absolute;
        opacity: 0;
    }

    .icon_picker span {
        display: flex;
        align-items: center;
        justify-content: center;
        aspect-ratio: 1 / 1;
        border: 1px solid transparent;
        border-radius: 0.4vmax;
        background-color: var(--container-hover-bg-textbox);
        transition: 0.2s;
    }

    .icon_picker label:hover span,
    .icon_picker input:checked + span,
    .icon_picker input:focus-visible + span {
        border-color: var(--highlight-color);
        color: var(--highlight-color);
    }

    .user_role_picker {
        max-height: 9vmax;
        overflow-y: auto;
        border-radius: 0.5vmax;
        background-color: var(--container-hover-bg-textbox);
    }

    .invitation_item {
        background-color: var(--container-hover-bg);
        padding: 1vmax;
        border-radius: 0.5vmax;
        margin-bottom: 0.5vmax;
    }

    .invitation_item input {
        width: 95%;
    }
</style>

<center>
    <h1><?php echo(__("Configuration panel")); ?></h1>
</center>
<dialog id="org_dialog" style="width: 60%;">
    <h2>Create organization</h2>
    <form id="org_form" action="process.php?r=create_organization" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlentities($_SESSION['CSRF_TOKEN']) ?>">
        <input type="hidden" name="oid">
        <label><?php echo(__("Organization name")); ?></label>
        <input type="text" name="organization_name" class="forminput" placeholder="Organization name" style="width: 95%;"/><br /><br />
        <label><?php echo(__("Organization description")); ?></label>
        <textarea type="text" name="description" class="forminput" placeholder="Organization description" style="width: 95%;"></textarea><br /><br />
        <label><?php echo(__("Organization mail")); ?></label>
        <input type="text" name="organization_mail" class="forminput" placeholder="Organization mail" style="width: 95%;"/><br /><br />
        <label><?php echo(__("Organization social media/website")); ?></label>
        <input type="text" name="organization_url" class="forminput" placeholder="Organization social media/website" style="width: 95%;"/><br /><br />
        <input type="checkbox" id="isverified" name="isverified" value="1" />
        <label for="isverified"><?php echo(__("Is verified?")); ?></label>
        <br style="clear: both" />
        <br />
        <br />
        <br />
        <br />
        <div style="position: absolute; bottom: 3vmax; right: 2.5%; width: 100%;">
            <button type="submit" class="button" style="border: none; font: inherit; margin-right: 7.5%;"><?= __("Save organization") ?></button>
            <a class="button" onclick="document.getElementById('org_dialog').close();" style="margin-right: 0.5vmax;"><?= __("Cancel") ?></a>
            <button type="submit" class="button_red" id="org_delete_button" form="org_delete_form" style="margin-right: 0.5vmax;"><?= __("Remove organization") ?></button>
        </div>
    </form>
    <form id="org_delete_form" method="POST" action="process.php?r=delete_organization">
        <input type="hidden" name="csrf_token" value="<?= htmlentities($_SESSION['CSRF_TOKEN']) ?>">
        <input type="hidden" name="oid">
    </form>
    <script>
        function open_org_dialog(button = null) {
            const dialog = document.getElementById('org_dialog');
            const form = document.getElementById('org_form');
            const del_button = document.getElementById('org_delete_button');
            const del_form = document.getElementById('org_delete_form');

            const org = button ? JSON.parse(button.dataset.org) : null;

            form.action = org
                ? 'process.php?r=modify_organization'
                : 'process.php?r=create_organization';

            form.reset();

            form.elements.oid.value = org?.org_id ?? '';
            form.elements.organization_name.value = org?.organization_name ?? '';
            form.elements.description.value = org?.description ?? '';
            form.elements.organization_mail.value = org?.organization_mail ?? '';
            form.elements.organization_url.value = org?.organization_url ?? '';
            form.elements.isverified.checked = org?.isverified ?? false;

            del_button.style.display = org && del_form ? 'block' : 'none';

            if (del_form) {
                del_form.elements.oid.value = org?.org_id ?? '';
            }

            dialog.querySelector('h2').textContent =
                org ? 'Edit organization' : 'Create organization';

            dialog.showModal();
        }
    </script>
</dialog>
<?php if (has_permission('main.organizations.invite')) { ?>
<dialog id="active_invitations_dialog">
    <h2><?= __("Active invitations") ?></h2>

    <p id="no_invitations" hidden><?= __("No active invitations.") ?></p>

    <?php
        $db_query = $pdo->query('
            SELECT *,
                TIMESTAMPADD(SECOND, expires_after_n_secs, created_at) AS expires_at,
                expires_after_n_usages - usages AS uses_left
            FROM ORGANIZATIONS_INVITATIONS
            WHERE TIMESTAMPADD(SECOND, expires_after_n_secs, created_at) > CURRENT_TIMESTAMP
            AND usages < expires_after_n_usages
            ORDER BY expires_at
        ');

    while ($invitation = $db_query->fetch()) {
        ?>
        <div class="invitation_item" data-oid="<?= (int) $invitation['org_id'] ?>" hidden>
            <input type="text" class="forminput" value="<?= htmlentities($invitation['url']) ?>" onclick="this.select();" readonly>
            <br />
            <small>
            <?= __("Expires") ?>:
            <?= htmlentities($invitation['expires_at']) ?>
                &emsp;
            <?= __("Remaining uses") ?>:
            <?= (int) $invitation['uses_left'] ?>
            </small>
        </div>
    <?php } ?>

    <a class="button" onclick="document.getElementById('active_invitations_dialog').close();"><?= __("Close") ?></a>
    <script>
        function open_active_invitations_dialog(oid) {
            const dialog = document.getElementById('active_invitations_dialog');
            let found = false;

            dialog.querySelectorAll('.invitation_item').forEach(item => {
                item.hidden = item.dataset.oid !== String(oid);
                if (!item.hidden) found = true;
            });

            document.getElementById('no_invitations').hidden = found;

            dialog.showModal();
        }
    </script>
</dialog>
<dialog id="invitation_dialog" style="width: 30%;">
    <form id="org_invitation_form" method="POST" action="process.php?r=generate_invitation">
        <input type="hidden" name="csrf_token" value="<?= htmlentities($_SESSION['CSRF_TOKEN']) ?>">
        <input type="hidden" name="oid">

        <h3><?= __("Create invitation") ?></h3>
        <br />
        <label><?= __("Validity (seconds)") ?></label>
        <input type="number" name="expires_after_n_secs" class="forminput" value="3600" min="1" required>

        <br />
        <label><?= __("Maximum uses") ?></label>
        <input type="number" name="expires_after_n_usages" class="forminput" value="1" min="1" required>

        <br />
        <br />
        <br />
        <button type="submit" class="button" style="border: none; font: inherit;"><?= __("Generate") ?></button>
        <a class="button" onclick="document.getElementById('invitation_dialog').close();">Cancel</a>
    </form>
    <script>
        function open_invitation_dialog(oid) {
            const form = document.getElementById('org_invitation_form');

            form.reset();
            form.elements.oid.value = oid;

            document.getElementById('invitation_dialog').showModal();
        }
    </script>
</dialog>
<?php } ?>
<dialog id="role_dialog">
    <h2>Add role</h2>
    <form id="role_form" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlentities($_SESSION['CSRF_TOKEN']) ?>">
        <input type="hidden" name="rid">
        <div style="display: flex;">
            <div style="width: 50%;">
                <label><?php echo(__("Role name")); ?></label>
                <input type="text" name="role_name" class="forminput" placeholder="Role name" style="width: 90%;"/><br /><br />
                <label><?php echo(__("Role description")); ?></label>
                <input type="text" name="description" class="forminput" placeholder="Role description" style="width: 90%;"/><br /><br />
                <div style="display: flex; gap: 0.5vmax; align-items: center;">
                    <input type="color" name="color" value="#9a9a9a" style="background-color: transparent; border: none; width: 3vmax; aspect-ratio: 1 / 1; height: auto; border-radius: 1.5vmax;"/>
                    <label style="margin-left: 11%;"><?php echo(__("Priority")); ?></label>
                    <input type="number" name="priority" min="2" max="998" class="forminput" placeholder="Priority" style="width: calc(70% - 4vmax);"/><br /><br />
                </div>
                <div>
                    <?php
                        $available_icons = array(
                            'fas fa-user-circle' => __("User"),
                            'fas fa-users' => __("Users"),
                            'fas fa-globe' => __("Globe"),
                            'fas fa-wrench' => __("Wrench"),
                            'fas fa-shield-alt' => __("Shield"),
                            'fa fa-institution' => __("Institution"),
                            'fas fa-key' => __("Key"),
                            'fas fa-graduation-cap' => __("Education"),
                            'fas fa-book' => __("Book"),
                            'fas fa-feather' => __("Feather"),
                            'fas fa-microphone' => __("Microphone"),
                            'fas fa-star' => __("Star"),
                            'fas fa-crown' => __("Crown"),
                            'fas fa-code' => __("Code")
                        );
                        ?>
                    <div class="icon_picker">
                        <?php foreach ($available_icons as $icon => $title) { ?>
                            <label title="<?= htmlentities($title) ?>">
                                <input type="radio" name="icon"
                                    value="<?= htmlentities($icon) ?>"
                                    aria-label="<?= htmlentities($title) ?>">
                                <span>
                                    <i class="<?= htmlentities($icon) ?>"
                                    aria-hidden="true"></i>
                                </span>
                            </label>
                        <?php } ?>
                    </div>
                </div>
                <div style="position: absolute; bottom: 3vmax; right: 50%; width: 50%;">
                    <button type="submit" class="button" style="border: none; font: inherit; margin-right: 7.5%;"><?= __("Save role") ?></button>
                    <a class="button" onclick="document.getElementById('role_dialog').close();" style="margin-right: 0.5vmax;"><?= __("Cancel") ?></a>
                    <button type="submit" class="button_red" id="role_delete_button" form="role_delete_form" style="margin-right: 0.5vmax;"><?= __("Remove role") ?></button>
                </div>
            </div>
            <div style="width: 50%;">
                <span>Permissions</span>
                <?php
                    include_once __DIR__ . '/config/permissions.php';
                foreach ($available_permissions as $perm) {
                    ?>
                        <details>
                            <summary><?php echo($perm['permission_category_title']); ?></summary>
                        <?php
                        foreach ($perm['permissions'] as $permission) {
                            if (!has_permission($permission['permission_key'])) {
                                continue;
                            }
                            ?>
                                        <label class="permission_item">
                                            <input type="checkbox" name="permissions[]"
                                                value="<?= htmlentities($permission['permission_key']) ?>">
                                            <span>
                                        <?= htmlentities($permission['permission_key']) ?>
                                                <small>
                                            <?= htmlentities($permission['permission_desc']) ?>
                                                </small>
                                            </span>
                                        </label>
                                <?php
                        }
                        ?>  
                        </details>
                    <?php
                }
                ?>
            </div>
        </div>
    </form>
    <form id="role_delete_form" method="POST" action="process.php?r=delete_role">
        <input type="hidden" name="csrf_token" value="<?= htmlentities($_SESSION['CSRF_TOKEN']) ?>">
        <input type="hidden" name="rid">
    </form>
    <script>
        function open_role_dialog(button = null) {
            const dialog = document.getElementById('role_dialog');
            const form = document.getElementById('role_form');
            const del_button = document.getElementById('role_delete_button');
            const del_form = document.getElementById('role_delete_form');

            const role = button ? JSON.parse(button.dataset.role) : null;

            form.action = role
                ? 'process.php?r=modify_role'
                : 'process.php?r=create_role';

            form.reset();

            form.elements.rid.value = role?.role_id ?? '';
            form.elements.role_name.value = role?.role_name ?? '';
            form.elements.description.value = role?.description ?? '';
            form.elements.priority.value = role?.priority ?? '';
            form.elements.color.value = role?.color ?? '#9a9a9a';

            del_form.elements.rid.value = role?.role_id ?? '';
            del_button.style.display = role ? 'block' : 'none';

            form.querySelectorAll('input[name="icon"]').forEach(input => {
                input.checked = input.value ===
                    (role?.icon ?? 'fas fa-user-circle');
            });

            form.querySelectorAll('input[name="permissions[]"]').forEach(input => {
                input.checked = (role?.permissions ?? []).includes(input.value);
            });

            dialog.querySelector('h2').textContent =
                role ? 'Edit role' : 'Add role';

            dialog.showModal();
        }
    </script>
</dialog>
<div id="user_dialog" style="display: none; justify-content: center; align-items: center; margin: 0; min-width: 100vw; min-height: 100vh; background-color: rgba(0, 0, 0, 0.6); backdrop-filter: blur(3px); position: fixed; top: 0; left: 0; z-index: 999">
    <span onClick="document.getElementById('user_dialog').style.display = 'none';" style="font-size: 4.5vmax; float: right; margin-right: 2vw; cursor: pointer; position: fixed; top: 0; right: 0;">×</span>
    <div style="background-color: var(--bg); color: var(--text); width: 30vmax; max-height: 80vh; padding: 1vmax 1vmax; border-radius: 0.2vmax;">
        <h2 style="text-align: center;"><?php echo(__("Add new user")); ?></h2>
        <br />
        <form method="POST" id="user_form">
            <input style="width: 96%;" name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
            <input style="width: 96%;" name="username" class="forminput" type="text" placeholder="<?php echo(__("Username")); ?>" />
            <input style="width: 96%;" name="name" class="forminput" type="text" placeholder="<?php echo(__("Name")); ?>" />
            <input style="width: 96%;" name="surname" class="forminput" type="text" placeholder="<?php echo(__("Surname")); ?>" />
            <br />
            <br />
            <div class="user_role_picker">
                <?php
                    $db_query = $pdo->prepare('
                        SELECT * FROM ROLES
                        WHERE priority > :user_priority
                        AND priority <= 999
                        ORDER BY priority
                    ');

                    $db_query->execute([
                        'user_priority' => $_SESSION['AUTH_ROLE']['priority']
                    ]);

                    while ($role = $db_query->fetch()) {
                        ?>
                    <label class="permission_item">
                        <input type="checkbox" name="roles[]"
                            value="<?= (int) $role['ROLE_ID'] ?>">

                        <i class="<?= htmlentities($role['icon']) ?>"></i>

                        <span>
                            <?= htmlentities(__($role['role_name'])) ?>
                            <small>
                                <?= htmlentities(__($role['description'])) ?>
                            </small>
                        </span>
                    </label>
                    <?php } ?>
            </div>
            <br />
            <input style="width: 96%;" name="mail" class="forminput" type="text" placeholder="<?php echo(__("E-mail address")); ?>" />
            <input style="width: 96%;" name="password" class="forminput" type="password" placeholder="<?php echo(__("Password")); ?>" />
        </form>
        <br />
        <br />
        <a class="button" id="button_1" onClick="document.getElementById('user_form').submit();" style="margin-right: 1%; margin-bottom: 1%;"><i class="fa fa-plus"></i>&nbsp;<?php echo(__("Add new user")); ?></a>
        <a class="button" id="button_2" onClick="document.getElementById('user_form').submit();" style="margin-right: 1%; margin-bottom: 1%;"><i class="fa fa-edit"></i>&nbsp;<?php echo(__("Save changes")); ?></a>
        <form method="POST" id="remove_user_form" action="">
            <input name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
            <input type="submit" class="button_red" id="button_3" style="margin-right: 1%; margin-bottom: 1%;" value="<?php echo(__("Delete user")); ?>">
        </form>
        <br style="clear: both;"/>
    </div>
</div>
<div id="plugins_dialog" style="display: none; justify-content: center; align-items: center; margin: 0; min-width: 100vw; min-height: 100vh; background-color: rgba(0, 0, 0, 0.6); backdrop-filter: blur(3px); position: fixed; top: 0; left: 0; z-index: 999;">
    <span onClick="document.getElementById('plugins_dialog').style.display = 'none';" style="font-size: 4.5vmax; float: right; margin-right: 2vw; cursor: pointer; position: fixed; top: 0; right: 0;">×</span>
    <div style="background-color: var(--bg); color: var(--text); width: 80vw; height: 80vh; padding: 1vmax 1vmax; border-radius: 0.2vmax; overflow: auto;">
        <h1 style="text-align: center;"><?php echo(__("Search for the plugin on GitHub")); ?>&nbsp;&nbsp;<i class="fa-brands fa-github"></i></h1>
        <center>
            <small>
                <?php echo(__("Plugin search displays repositories tagged with")); ?> <code>esit-plugins</code>
            </small>
        </center>
        <br />
        <div style="width: 90%; margin-left: 5%; background-color: var(--container-hover-bg-textbox); overflow: hidden; border-radius: 0.4vmax; display: flex; align-items: center; justify-content: right;">
            <input type="text" id="github_searchbox" placeholder="<?php echo(__("Repository title or key word")); ?>" style="outline: none; width: 100%; background-color: transparent; color: var(--text); border: none; padding: 1vmax; font-size: 1.2vmax; font-family: inherit; float: left;"/>
            <i class="fa fa-search" id="search_icon" onClick="githubSearch();" style="font-size: 1.2vmax; margin-right: 1.2vmax;"></i>
        </div>
        <div id="github_search_results" style="width: 90%; margin-left: 5%; display: none;">
            <br />
            <h3><?php echo(__("User's repos")); ?></h3>
            <div class="github_search_results_item">
                <img src="#" />
                <p style="width: 80%;">
                    <b>Repo 1</b> by <b>jdoe</b><br />
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum
                </p>
                <a class="download_button"><i class="fa fa-download"></i></a>
            </div>      
            <h3><?php echo(__("Repositories search")); ?></h3>
        </div>
        <script>
            function sanitizeString(str){
                if (str!=null)
                {
                    str = str.replace(/[^a-z0-9áéíóúñüąężśćńźół \.,_-]/gim,"");
                    return str.trim();
                } else {
                    return "";
                }
            }
            async function githubSearch() {
                const query = document.getElementById("github_searchbox").value;
                const resultsDiv = document.getElementById("github_search_results");
                resultsDiv.innerHTML = '';

                const repo_search = await fetch("https://api.github.com/search/repositories?q=" + encodeURIComponent(document.getElementById("github_searchbox").value) + "+topic:esit-plugins&sort=stars&order=desc");
                const repo_result = await repo_search.json();

                if(repo_result.items && repo_result.items.length > 0) {
                    const repoHeader = document.createElement('h3');
                    repoHeader.textContent = "<?php echo(__("Popular repos")); ?>";
                    resultsDiv.appendChild(repoHeader);

                    repo_result.items.forEach(repo => {
                        const repoDiv = document.createElement('div');
                        repoDiv.className = 'github_search_results_item';

                        repoDiv.innerHTML = `
                            <img src="${repo.owner.avatar_url}" />
                            <p style="width: 80%;">
                                <b>${sanitizeString(repo.name)}</b> by <b>${sanitizeString(repo.owner.login)}</b><br/>
                                ${sanitizeString(repo.description) || '<?php echo(__("No description")); ?>'}
                            </p>
                            <a href="${repo.html_url}" target="_blank" class="download_button"><i class="fa fa-external-link"></i></a>
                            <form method="POST" id="download_plugin_form_` + repo.full_name + `" action="process.php?r=download_plugin&repo=` + repo.full_name + `&branch=` + repo.default_branch + `">
                                <input name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
                                <a class="download_button" onClick="getElementById('download_plugin_form_` + repo.full_name + `').submit();"><i class="fa fa-download"></i></a>
                            </form>
                        `;
                        resultsDiv.appendChild(repoDiv);
                    });
                } else {
                    const notfoundDiv = document.createElement('center');
                    notfoundDiv.innerHTML = "<br /><br /><?php echo(__("No results")); ?>."
                    resultsDiv.appendChild(notfoundDiv);
                }
                document.getElementById("github_search_results").style.display = 'block';
            }
            githubSearch();
        </script>
        <br style="clear: both;"/>
    </div>
</div>
<div id="settings_menu">
    <p><?php echo(__("Navigation")); ?>:</p>
    <a href="#initial_parameters"><?php echo(__("Initial parameters")); ?></a>
    <a href="#plugins"><?php echo(__("Plugins")); ?></a>
    <a href="#roles"><?php echo(__("Roles")); ?></a>
    <a href="#organizations"><?php echo(__("Organizations")); ?></a>
    <a href="#users"><?php echo(__("Users")); ?></a>
</div>
<div class="window" id="initial_parameters">
    <h2 class="window_title"><?php echo(__("Initial parameters")); ?></h2>
    <form method="POST" action="process.php?r=modify_config&category=general">
        <input name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
        <?php
        if (boolval(get_misc_value('plugin_portal'))) {
            echo('<i class=\'fas fa-info-circle\' style="margin-left: 5%;"></i>&nbsp;&nbsp;' . __('"Portal" module is active: title & MOTD can be changed in') . ' <a href="?p=portal" style="color: var(--highlight-color); text-decoration: none;">' . __('Portal management') . '</a>.<br /><br />');
        } else {
            echo('<div class="dark-box">
				<label for="general_title">' . __('Title') . ':&emsp;</label>
				<input type="text" id="general_title" name="general_title" placeholder="' . __('Title') . '" value="' . get_misc_value('general_title') . '">
			</div>
			<div class="dark-box">
				<label for="general_motd">Message Of The Day (MOTD):&emsp;</label>
				<input type="text" id="general_motd" name="general_motd" placeholder="MOTD" value="' . get_misc_value('general_motd') . '">
			</div>');
        }
        ?>
        <div class="dark-box">
            <label for="general_url"><?php echo(__("Default URL address")); ?>:&emsp;</label>
            <input type="text" id="general_url" name="general_url" placeholder="<?php echo(__("Default URL address")); ?>" value="<?php echo(get_misc_value('general_url')); ?>">
            <br /><small><?php echo(__("The address through which you connect to the app is:")); ?> "<?php echo(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on' ? "https://" : "http://"); ?><b><?php echo(htmlentities($_SERVER['HTTP_HOST'])); ?></b>".</small>
        </div>
        <div class="dark-box">
            <label for="general_timezone"><?php echo(__("Default timezone")); ?>:&emsp;</label>
            <input type="text" id="general_timezone" name="general_timezone" placeholder="<?php echo(__("Default timezone")); ?>" value="<?php echo(get_misc_value('general_timezone')); ?>">
            <br /><small><?php echo(__("Current system time:")); ?> <b><?php echo(date("Y-m-d H:i:s")); ?></b> (<?php echo(date_default_timezone_get()); ?>).</small>
        </div>
        <div class="dark-box">
            <label for="general_default_language"><?php echo(__("Default language")); ?>:&emsp;</label>
            <input type="text" id="general_default_language" name="general_default_language" placeholder="<?php echo(__("Default language")); ?>" value="<?php echo(get_misc_value('general_default_language')); ?>">
        </div>
        <?php
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') {
            echo('<div class="dark-box">
                    <label class="switch-checkbox">
                        <input type="checkbox" name="general_advanced_header_security" value="1" id="general_advanced_header_security" ' . (boolval(get_misc_value('general_advanced_header_security')) ? 'checked' : '') . '>
                        <span class="switch-checkbox-toggle"></span>
                    </label>
                    <label for="general_advanced_header_security">&emsp;' . __("Advanced header security") . '</label>
                </div>');
        }
        ?>
        <div class="dark-box">
            <p><?php echo(__("Workers")); ?></p>
            <label class="switch-checkbox">
                <input type="checkbox" id="general_workers_localonly" name="general_workers_localonly" value="1" <?php echo(boolval(get_misc_value('general_workers_localonly')) ? 'checked' : ''); ?>>
                <span class="switch-checkbox-toggle"></span>
            </label>
            <label for="general_workers_localonly">&emsp;<?php echo(__("Allow only local traffic")); ?></label>
            <div id="flex-allowed-IPs-container" style="display: flex; gap: 0.5vmax; flex-wrap: wrap;">
                <?php
                    $allowed_elements = json_decode(get_misc_value('general_workers_allowed_addr'));
                if ($allowed_elements != null) {
                    foreach ($allowed_elements as $row) {
                        echo('<p class="tag" id="allowed_address_' . htmlentities($row) . '">' . htmlentities($row) . '&emsp;<span onClick="remove_allowed_address(\'' . htmlentities($row) . '\');">×</span></p>');
                    }
                }
                ?>
                <p class="tag">
                    <textarea id="new_allowed_address" style="background-color: transparent; border: none; font: inherit; height: 1vmax; color: var(--text); outline: none; resize: none;"></textarea><span onClick="add_allowed_address(document.getElementById('new_allowed_address').value);">+</span>
                </p>
            </div>
            <div id="flex-allowed-IPs-container-inputs">
                <?php
                    $allowed_elements = json_decode(get_misc_value('general_workers_allowed_addr'));
                if ($allowed_elements != null) {
                    foreach ($allowed_elements as $row) {
                        echo('<input type="hidden" name="i_allowed_address_' . htmlentities($row) . '" id="i_allowed_address_' . htmlentities($row) . '" value="' . htmlentities($row) . '">');
                    }
                }
                ?>
            </div>
            <script>
                function add_allowed_address(address)
                {
                    document.getElementById('flex-allowed-IPs-container-inputs').innerHTML = document.getElementById('flex-allowed-IPs-container-inputs').innerHTML + "<input type='hidden' name='i_allowed_address_" + address + "' id='i_allowed_address_" + address + "' value='" + address + "'>";
                    document.getElementById('flex-allowed-IPs-container').innerHTML += '<p class="tag" id="allowed_address_' + address + '">' + address + '&emsp;<span onClick="remove_allowed_address(\'' + address + '\');">×</span></p>';
                }

                function remove_allowed_address(address)
                {
                    document.getElementById(('allowed_address_'+address).toString()).remove();
                    document.getElementById(('i_allowed_address_'+address).toString()).remove();
                }
            </script>
        </div>
        <br />
        <input type="submit" class="button" style="margin-right: 5%; font: inherit; border: none;" value="<?php echo(__("Save configuration")); ?>">
    </form>
    <br />
    <br />
    <br />
    <br />
</div>
<div class="window" id="plugins">
    <h2 class="window_title"><?php echo(__("System plugins")); ?></h2>
    <form method="POST" action="process.php?r=modify_config&category=plugin">
        <input name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
        <div class="dark-box">
            <label class="switch-checkbox">
                <input type="checkbox" name="plugin_portal" value="1" id="plugin_portal" <?php echo(boolval(get_misc_value('plugin_portal')) ? 'checked' : ''); ?>>
                <span class="switch-checkbox-toggle"></span>
            </label>
            <label for="plugin_portal">&emsp;<?php echo(__("Portal")); ?></label>
            <br />
            <br />
            <i class='fas fa-info-circle'></i>&nbsp;&nbsp;<?php echo(__("Settings for this plugin can be found in")); ?> <a href="?p=portal" style="color: var(--highlight-color); text-decoration: none;"><?php echo(__("Portal management")); ?></a>.
            <br />
        </div>
        <div class="dark-box">
            <label class="switch-checkbox">
                <input type="checkbox" name="plugin_errors" value="1" id="plugin_errors" <?php echo(boolval(get_misc_value('plugin_errors')) ? 'checked' : ''); ?>>
                <span class="switch-checkbox-toggle"></span>
            </label>
            <label for="plugin_errors">&emsp;<?php echo(__("Custom error page")); ?></label>
            <div class="options">
                <br /><label for="plugin_custom_error_broker_url"><?php echo(__("URL address")); ?>:&emsp;</label>
                <input type="text" id="plugin_custom_error_broker_url" name="plugin_custom_error_broker_url" placeholder="<?php echo(__("URL address")); ?>" value="<?php echo(get_misc_value('plugin_custom_error_broker_url')); ?>">
            </div>
        </div>
        <div class="dark-box">
            <label class="switch-checkbox">
                <input type="checkbox" name="plugin_mailing" value="1" id="plugin_mailing" <?php echo(boolval(get_misc_value('plugin_mailing')) ? 'checked' : ''); ?>>
                <span class="switch-checkbox-toggle"></span>
            </label>
            <label for="plugin_mailing">&emsp;<?php echo(__("Mailing")); ?></label>
            <div class="options">
                <br /><label for="plugin_mailing_module_host"><?php echo(__("Mail server address")); ?>:&emsp;</label>
                <input type="text" id="plugin_mailing_module_host" name="plugin_mailing_module_host" placeholder="<?php echo(__("Mail server address")); ?>" value="<?php echo(get_misc_value('plugin_mailing_module_host')); ?>">
                <br /><label for="plugin_mailing_module_port"><?php echo(__("Mail server port")); ?>:&emsp;</label>
                <input type="text" id="plugin_mailing_module_port" name="plugin_mailing_module_port" placeholder="<?php echo(__("Mail server port")); ?>" value="<?php echo(get_misc_value('plugin_mailing_module_port')); ?>">
                <br /><label for="plugin_mailing_module_username"><?php echo(__("Username")); ?>:&emsp;</label>
                <input type="text" id="plugin_mailing_module_username" name="plugin_mailing_module_username" placeholder="<?php echo(__("Username")); ?>" value="<?php echo(get_misc_value('plugin_mailing_module_username')); ?>">
                <br /><label for="plugin_mailing_module_password"><?php echo(__("Password")); ?>:&emsp;</label>
                <input type="password" id="plugin_mailing_module_password" name="plugin_mailing_module_password" placeholder="<?php echo(__("Password")); ?>" value="<?php echo(get_misc_value('plugin_mailing_module_password')); ?>">
                <br /><label for="plugin_mailing_module_protocol"><?php echo(__("Access protocole")); ?> (SSL, TLS, <?php echo(__("etc.")); ?>):&emsp;</label>
                <input type="text" id="plugin_mailing_module_protocol" name="plugin_mailing_module_protocol" placeholder="<?php echo(__("Access protocole")); ?>" value="<?php echo(get_misc_value('plugin_mailing_module_protocol')); ?>">
            </div>
        </div>
        <div class="dark-box">
            <label class="switch-checkbox">
                <input type="checkbox" name="plugin_debugging" value="1" id="plugin_debugging" <?php echo(boolval(get_misc_value('plugin_debugging')) ? 'checked' : ''); ?>>
                <span class="switch-checkbox-toggle"></span>
            </label>
            <label for="plugin_debugging">&emsp;<?php echo(__("Advanced debugging")); ?></label>
        </div>
        <br />
        <input type="submit" class="button" style="margin-right: 5%; font: inherit; border: none;" value="<?php echo(__("Save system plugins")); ?>">
    </form>
    <br />
    <br />
    <h2 class="window_title"><?php echo(__("Community plugins")); ?></h2>
    <?php
        $pluginDirectory = __DIR__ . '/../plugins';

        $pluginEntries = is_dir($pluginDirectory)
            ? (scandir($pluginDirectory) ?: [])
            : [];

        $plugins = array_values(array_filter(
            $pluginEntries,
            static function ($plugin) use ($pluginDirectory): bool {
                return $plugin !== '.'
                    && $plugin !== '..'
                    && preg_match('/^[a-zA-Z0-9_-]+$/D', $plugin) === 1
                    && is_dir($pluginDirectory . DIRECTORY_SEPARATOR . $plugin);
            }
        ));

        sort($plugins, SORT_NATURAL | SORT_FLAG_CASE);

        $pluginEnabled = [];

        foreach ($plugins as $plugin) {
            $pluginEnabled[$plugin] = (bool) get_misc_value(
                'community_plugin_' . $plugin
            );
        }


        foreach ($plugins as $plugin) {
            if ($pluginEnabled[$plugin]) {
                continue;
            }

            $escapedPlugin = htmlspecialchars(
                $plugin,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );

            echo('<form id="plugin_uninstall_' . htmlspecialchars($plugin, ENT_QUOTES, 'UTF-8') . '" method="POST" action="process.php?r=modify_config&call=plugin_uninstall&plugin_name=' . rawurlencode($plugin) . '">
                <input name="csrf_token" type="hidden" value="' . $_SESSION['CSRF_TOKEN'] . '"/>
            </form>');
        }
        ?>
    <form method="POST" action="process.php?r=modify_config&category=community_plugin">
        <input name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
        <?php
            $plugins = array_slice(scandir("../../include/plugins/"), 2);

        foreach ($plugins as $plugin) {
            echo('<div class="dark-box">
					<label class="switch-checkbox">
						<input type="checkbox" name="community_plugin_' . htmlentities($plugin) . '" value="1" id="community_plugin_' . htmlentities($plugin) . '" ' . (boolval((int)get_misc_value('community_plugin_' . htmlentities($plugin))) ? 'checked' : '') . '>
						<span class="switch-checkbox-toggle"></span>
					</label>
					<label for="community_plugin_' . htmlentities($plugin) . '">&emsp;' . __("Community plugin") . ': <b>' . htmlentities($plugin) . '</b></label>
					');
            if (boolval(get_misc_value('community_plugin_' . htmlentities($plugin)))) {
                if (!PluginManager::includePluginsFor("settings_configuration", $plugin)) {
                    echo("&emsp;<small>" . __("Plugin loading unsuccessful") . ".</small>");
                }
            } else {
                echo('<a onClick="document.getElementById(\'plugin_uninstall_' . htmlspecialchars($plugin, ENT_QUOTES, 'UTF-8') . '\').submit();" class="remove_plugin"><i class="fa fa-trash"></i></a>');
                echo("<small>&emsp;" . __("Plugin inactive") . "</small>");
            }
            echo('	<br style="clear: both;"/>
				</div>');
        }

        if (count($plugins) == 0) {
            echo('<center style="color: var(--text);">
					<br />
					<i class="fa fa-search" style="font-size: 5vmax;"></i>
					<p>' . __("Press") . ' <code>' . __("Find plugins") . '</code> ' . __("to explore new plugins") . '.</p>
					<br />
				</center>');
        }
        ?>
        <br />
        <input type="submit" class="button" style="margin-right: 5%; font: inherit; border: none;" value="<?php echo(__("Save community plugins")); ?>">
        <a class="button" onClick="document.getElementById('plugins_dialog').style.display = 'flex';" style="margin-right: 0.5%; font: inherit; border: none;"><?php echo(__("Find plugins")); ?></a>
    </form>
    <br />
    <br />
    <br />
    <br />
</div>
<div class="window" id="roles">
    <h2 class="window_title"><?php echo(__("Roles")); ?></h2>
    <p style="margin-left: 5%; display: flex; align-items: center;">
        <span style="float: left; flex: 100;"><i class='fas fa-info-circle'></i>&nbsp;&nbsp;<?php echo(__("In this section you can modify groups or add a new one.")); ?></span>
        <a class="button" onClick="open_role_dialog();"><i class="fa fa-plus"></i>&nbsp;<?php echo(__("Add role")); ?></a>
        <br />
    </p>
    <br style="clear: both;" />
    <div class="roles_row" style="width: 89%; margin-left: 5%; font-size: 0.7vw; text-align: left;">
        <span><?php echo(__('Role name')); ?></span>
        <span><?php echo(__('Priority')); ?></span>
        <span><?php echo(__('Permissions')); ?></span>
    </div>
    <?php
        $permissions_by_role = array();

        $db_query = $pdo->query('SELECT role_id, permission FROM PERMISSIONS');
        $db_query->execute();
    while ($permission = $db_query->fetch()) {
        $permissions_by_role[$permission['role_id']][] =
            $permission['permission'];
    }

        $db_query = $pdo->prepare('SELECT ROLES.*,
            (
                SELECT COUNT(*)
                FROM PERMISSIONS
                WHERE PERMISSIONS.role_id = ROLES.ROLE_ID
            ) AS number_of_permissions
        FROM ROLES
        ORDER BY priority;');
        $db_query->execute();

        while ($row = $db_query->fetch()) {
            if ($row['priority'] < $_SESSION['AUTH_ROLE']['priority']) {
                continue;
            }
            $role_data = htmlspecialchars(json_encode(array(
                'role_id' => $row['ROLE_ID'],
                'role_name' => $row['role_name'],
                'description' => $row['description'],
                'priority' => $row['priority'],
                'color' => $row['color'],
                'icon' => $row['icon'],
                'permissions' => $permissions_by_role[$row['ROLE_ID']] ?? array()
            ), JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8');

            echo('<div class="org_user roles_row" style="background: linear-gradient(to right,' . $row['color'] . ' 0%,var(--container-hover-bg) 1%);">
                    <div style="display: flex; flex-direction: column; margin-left: 1%;">
                        <b style="width: 20%; margin-right: 1vmax; display: flex; flex-direction: row;"><i class="' . htmlentities(__($row['icon'])) . '"></i>&emsp;<span style="margin-top: -2px;">' . htmlentities(__($row['role_name'])) . '</span></b>
                        <small style="color: gray;">' . htmlentities(__($row['description'])) . '</small>
                    </div>
                    <p style="margin-right: 1vmax;">' . htmlentities($row['priority']) . '</p>
                    <p style="margin-right: 1vmax;">' . htmlentities($row['number_of_permissions']) . '</p>');
            if ($row['priority'] > $_SESSION['AUTH_ROLE']['priority'] and $row['priority'] < 999) {
                echo('
                    <a class="button" style="margin-right: 0; text-align: center;" data-role="' . $role_data . '" onclick="open_role_dialog(this);">Edytuj</a>
                ');
            }
            echo('<br style="clear: both;"/>
                </div>');
        }
        ?>
    <br />
    <br />
</div>
<div class="window" id="organizations">
    <h2 class="window_title"><?php echo(__("Organizations")); ?></h2>
    <p style="margin-left: 5%;">
        <i class='fas fa-info-circle'></i>&nbsp;&nbsp;<?php echo(__("In this section you can modify organizations.")); ?>
    </p>
    <a class="button" style="margin-right: 5%;" onClick="open_org_dialog();"><i class="fa fa-plus"></i>&nbsp;<?php echo(__("Add organization")); ?></a>
    <br style="clear: both;" />
    <?php
        $db_query = $pdo->prepare('SELECT * FROM ORGANIZATIONS ORDER BY organization_verified');
        $db_query->execute();

    while ($row = $db_query->fetch()) {
        $org_data = htmlspecialchars(json_encode(array(
            'org_id' => $row['ORG_ID'],
            'organization_name' => $row['organization_name'],
            'description' => $row['organization_description'],
            'organization_mail' => $row['organization_mail'],
            'organization_url' => $row['organization_socialmedia'],
            'isverified' => $row['organization_verified']
        ), JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8');
        echo('<div class="org_user org_row" id="user_' . $row['ORG_ID'] . '" style="background: linear-gradient(to right,' . (boolval($row['organization_verified']) ? "#3c643f" : "#b49f00") . ' 0%,var(--container-hover-bg) 1%);">
                <b style="overflow: hidden;">&emsp;' . ((boolval($row['organization_verified'])) ? "<i class=\"fa-solid fa-school-circle-check\"></i>" : "<i class=\"fa-solid fa-circle-question\"></i>") . '&emsp;' . htmlentities($row['organization_name']) . '</b>
                <a class="button" style="text-align: center;" href="' . $purifier->purify($row['organization_socialmedia']) . '">' . __('Website/social media') . '</a>
                <a class="button" style="text-align: center;" data-org="' . $org_data . '" onclick="open_org_dialog(this);">' . __('Edit') . '</a>');
        if (has_permission('main.organizations.invite')) {
            echo('<a class="button" style="text-align: center;" onclick="open_invitation_dialog(' . (int) $row['ORG_ID'] . ');">' . __('Invite') . '</a>
                  <a class="button" style="text-align: center;" onclick="open_active_invitations_dialog(' . (int) $row['ORG_ID'] . ');">' . __('Invitations') . '</a>');
        }
        echo('</div>');
    }
    ?>
    <br />
    <br />
</div>
<div class="window" id="users">
    <h2 class="window_title"><?php echo(__("Users")); ?></h2>
    <p style="margin-left: 5%;">
        <i class='fas fa-info-circle'></i>&nbsp;&nbsp;<?php echo(__("In this section you can modify users' data and grant additional permissions.")); ?>
        <br />
        <a class="button" style="margin-right: 5%;" onClick="add_user();"><i class="fa fa-plus"></i>&nbsp;<?php echo(__("Add user")); ?></a>
        <br style="clear: both;" />
        <?php
            $db_query = $pdo->prepare('SELECT USERS.*,
                    (
                        SELECT MIN(ROLES.priority)
                        FROM AFFILIATION
                        INNER JOIN ROLES ON ROLES.ROLE_ID = AFFILIATION.role_id
                        WHERE AFFILIATION.user_id = USERS.USER_ID
                    ) AS role_priority
                FROM USERS
                ORDER BY COALESCE(role_priority, 999), USERS.username');
            $db_query->execute();

            while ($row = $db_query->fetch()) {
                $roles_data = htmlspecialchars(
                    json_encode(array_map('strval', array_column(RolesManager::get_roles($row['USER_ID']), 'ROLE_ID'))),
                    ENT_QUOTES,
                    'UTF-8'
                );
                echo('<div class="org_user users_row" id="user_' . $row['USER_ID'] . '" data-roles="' . $roles_data . '">
				<span>' . htmlentities(implode(', ', array_column(RolesManager::get_roles($row['USER_ID']), 'role_name'))) . '</span>
				<b><span id="name">' . htmlentities($row['name']) . '</span> <span id="surname">' . htmlentities($row['surname']) . '</span> (<span id="username">' . htmlentities($row['username']) . '</span>)</b>
				<span id="mail">' . htmlentities($row['mail']) . '</span>
				<span>' . __("Last login") . ': <b>' . $row['lastlogin'] . '</b></span>');
                if (RolesManager::get_roles($row['USER_ID'])[0]['priority'] > $_SESSION['AUTH_ROLE']['priority']) {
                    echo('<a class="button" onClick="modify_user(\'' . $row['USER_ID'] . '\');" style="text-align: center;"><i class="fa fa-edit"></i>&nbsp;' . __("Modify") . '</a>');
                }
                echo('</div>');
            }
            ?>
    </p>
    <br />
    <script>
        function modify_user(userid)
        {
            const row = document.getElementById('user_' + userid);
            const roles = JSON.parse(row.dataset.roles);

            document.querySelectorAll('#user_form input[name="roles[]"]')
                .forEach(input => {
                    input.checked = roles.includes(input.value);
                });

            document.querySelector('#user_dialog h2').innerHTML = document.querySelector('#user_'+userid+' #username').innerHTML;
            document.querySelector('#user_dialog input[name="username"]').value = document.querySelector('#user_'+userid+' #username').innerHTML;
            document.querySelector('#user_dialog input[name="name"]').value = document.querySelector('#user_'+userid+' #name').innerHTML;
            document.querySelector('#user_dialog input[name="surname"]').value = document.querySelector('#user_'+userid+' #surname').innerHTML;
            document.querySelector('#user_dialog input[name="mail"]').value = document.querySelector('#user_'+userid+' #mail').innerHTML;
            document.getElementById('remove_user_form').action = 'process.php?r=remove_user&uid='+userid;

            document.querySelector('#user_dialog input[name="password"]').style.display = 'none';

            document.querySelector('#user_dialog #button_1').style.display = 'none';
            document.querySelector('#user_dialog #button_2').style.display = 'block';
            document.querySelector('#user_dialog #button_3').style.display = 'block';

            document.getElementById('user_dialog').style.display = 'flex';
            document.getElementById('user_form').action = 'process.php?r=modify_user&uid='+userid;
        }
        function add_user()
        {
            document.querySelectorAll('#user_form input[name="roles[]"]')
                .forEach(input => {
                    input.checked = false;
                });

            document.querySelector('#user_dialog h2').innerHTML = "<?php echo(__("New user")); ?>";
            document.querySelector('#user_dialog input[name="username"]').value = "";
            document.querySelector('#user_dialog input[name="name"]').value = "";
            document.querySelector('#user_dialog input[name="surname"]').value = "";
            document.querySelector('#user_dialog input[name="mail"]').value = "";

            document.querySelector('#user_dialog input[name="password"]').style.display = 'block';

            document.querySelector('#user_dialog #button_1').style.display = 'block';
            document.querySelector('#user_dialog #button_2').style.display = 'none';
            document.querySelector('#user_dialog #button_3').style.display = 'none';

            document.getElementById('user_dialog').style.display = 'flex';
            document.getElementById('user_form').action = 'process.php?r=create_user';
        }
    </script>
</div>
<br />
<br />