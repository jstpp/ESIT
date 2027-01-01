<?php
if (has_permission('main.channels.create_channel')) {
    ?>
<div id="new_channel_panel" style="display: none; justify-content: center; align-items: center; margin: 0; min-width: 100vw; min-height: 100vh; background-color: rgba(0,0,0,0.6); backdrop-filter: blur(3px); position: fixed; top: 0; left: 0; z-index: 3;">
    <style>
        .access-add {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
        }

        .access-groups {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .access-group {
            background: var(--container-bg);
            padding: 12px;
            border-radius: 6px;
            color: var(--text);
            min-width: 0;
        }

        .access-group ul {
            list-style: none;
            padding: 0;
        }

        .access-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 5px;
            background: var(--container-hover-bg);
            padding: 8px;
            margin-bottom: 6px;
            border-radius: 4px;
            overflow-wrap: anywhere;
        }

        .access-item button {
            border: none;
            background: transparent;
            cursor: pointer;
            font-size: 20px;
        }

        @media(max-width: 650px) {
            .access-groups {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <span onClick="document.getElementById('new_channel_panel').style.display = 'none';" style="font-size: 4.5vmax; float: right; margin-right: 2vw; cursor: pointer; position: fixed; top: 3vmax; right: 0;">×</span>
    <div style="background-color: var(--bg); color: var(--text); width: 40vmax; max-height: 80vh; overflow: auto; padding: 1vmax 1vmax; border-radius: 0.2vmax;">
        <h2 style="text-align: center;"><?= __("Add new channel") ?></h2>
        <br />
        <form method="POST" id="new_channel_form" action="process.php?r=create_channel" enctype="multipart/form-data">
            <input name="csrf_token" type="hidden" value="<?= $_SESSION['CSRF_TOKEN'] ?>" />
            <input name="channel_setname" class="forminput" style="width: 97%;" type="text" placeholder="<?= __("Channel name") ?>*" onChange="validate_data_f();" required/>
            <br />
            <textarea name="channel_description" class="forminput" style="width: 97%;" placeholder="<?= __("Channel description") ?>*" onChange="validate_data_f();" required></textarea>
            <br />
            <br />
            <?= __("Channel publish time") ?>*:
            <input name="channel_publish_time" class="forminput" style="width: 97%;" type="datetime-local" onChange="validate_data_f();" required/>
            <br />
            <br />
            <?= __("Thumbnail") ?>:
            <input name="channel_set_img" id="set_img" class="forminput" style="width: 97%;" type="file" onChange="validate_data_f();"/>
            <br />
            <br />
            <input name="channel_isactive" id="isactive" type="checkbox" value="1" onChange="validate_data_f();" checked> 
            <label for="isactive"><?= __("Is active?") ?></label>
            <br />
            <br />
            <div class="access-add">
                <select id="access_subject" class="forminput">
                    <option value="">
                        <?php echo __("Select user or organization"); ?>
                    </option>
                    <?php
                        $users = $pdo->query("
                            SELECT USER_ID, username, name, surname
                            FROM USERS
                            ORDER BY username
                        ")->fetchAll();

                        $organizations = $pdo->query("
                            SELECT ORG_ID, organization_name
                            FROM ORGANIZATIONS
                            ORDER BY organization_name
                        ")->fetchAll();
                    ?>
                    <optgroup label="Organizations">
                        <?php foreach ($organizations as $org) : ?>
                            <option value="org:<?= (int)$org['ORG_ID'] ?>">
                                <?= htmlspecialchars(
                                    $org['organization_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Users">
                        <?php foreach ($users as $user) : ?>
                            <option value="user:<?= htmlspecialchars($user['USER_ID'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars(
                                    $user['name'] . ' ' . $user['surname'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                                (<?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?>)
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                </select>

                <select id="access_group" class="forminput">
                    <option value="manage">Manage</option>
                    <option value="write">Write</option>
                    <option value="read">Read</option>
                </select>

                <button type="button" class="forminput" style="font:inherit; border:none; flex: 2;" onclick="add_access()">+ <?php echo __("Add"); ?></button>
            </div>
            <script>
                function add_access() {

                    const subject = document.getElementById('access_subject');
                    const group = document.getElementById('access_group').value;

                    const value = subject.value;

                    if (!value) return;

                    document.querySelectorAll('.access-item').forEach(item => {

                        if (item.dataset.value === value) {
                            item.remove();
                        }

                    });

                    const list = document.getElementById('access_' + group);

                    const li = document.createElement('li');
                    li.className = 'access-item';
                    li.dataset.value = value;

                    const label = document.createElement('span');
                    label.textContent = subject.selectedOptions[0].textContent;

                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'channel_access[' + group + '][]';
                    hidden.value = value;

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.textContent = '×';
                    remove.onclick = () => li.remove();

                    li.append(label, hidden, remove);

                    list.appendChild(li);

                    subject.value = '';
                }
            </script>
            <div class="access-groups">
                <div class="access-group">
                    <h4>Manage</h4>
                    You
                    <ul id="access_manage"></ul>
                </div>
                <div class="access-group">
                    <h4>Write</h4>
                    <ul id="access_write"></ul>
                </div>
                <div class="access-group">
                    <h4>Read</h4>
                    <ul id="access_read"></ul>
                </div>
            </div>

        </form>
        <br />
        <a class="button" id="channel_button_1" onClick="document.getElementById('new_channel_form').submit();" style="display: none; margin-right: 1%; margin-bottom: 1%;"><i class="fa fa-plus"></i>&nbsp;<?= __("Add channel") ?></a>
        <br style="clear: both;"/>
        <fieldset id="r_i_validation" style="margin-top: 2vmax;">
            <legend><?= __("Data validation") ?></legend>
            <p class="data-invalid" id="ch_1"><?= __("Fill all required textboxes") ?> (*)</p>
            <script>
                let f = 0;
                function check_data_f()
                {
                    if(f>0)
                    {
                        document.getElementById('channel_button_1').style.display = 'block';
                    } else {
                        document.getElementById('channel_button_1').style.display = 'none';
                    }
                }

                function validate_data_f()
                {
                    f = 0;
                    if(document.querySelector('input[name="channel_setname"]').value.length>0 && document.querySelector('textarea[name="channel_description"]').value.length>0 && document.querySelector('input[name="channel_publish_time"]').value.length>0) 
                    {
                        f++;
                        document.getElementById('ch_1').classList.add("data-valid");
                        document.getElementById('ch_1').classList.remove("data-invalid");
                    } else {
                        document.getElementById('ch_1').classList.add("data-invalid");
                        document.getElementById('ch_1').classList.remove("data-valid");
                    }
                    check_data_f();
                }
            </script>
        </fieldset>
        <br style="clear: both;"/>
    </div>
</div>
    <?php
}
?>
