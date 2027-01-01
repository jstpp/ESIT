<?php
    $db_query = $pdo->prepare('SELECT * FROM PROBLEMSETS WHERE SET_ID=:setid');
    $db_query->execute(['setid' => filter_var($_GET['sid'], FILTER_VALIDATE_INT)]);
    $isfound = 0;

while ($row = $db_query->fetch()) {
    $isfound++;
    $settitle = $row['title'];
    $setid = $row['SET_ID'];
}

if ($isfound != 1) {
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
    .window #questlist tr {
        cursor: pointer;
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
    }
    .window .forminput_a:hover {
        background-color: var(--bg);
    }

    .window .test_set, .test_set_question, .test_set_question_m {
        margin-left: 2.5%;
        width: 91%;
        background-color: var(--bg);
        color: white;
        padding: 1% 2%;
        margin-top: 0.5vmax;
    }
    .window input, .window select {
        font: inherit;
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

    .problem_type_select_flexbox_option {
        padding: 1vmax;
        flex-grow: 1;
        width: 33%;
        height: 10vmax;
        transition: 0.3s;
        cursor: pointer;
        overflow: hidden;
        border-radius: 0.5vmax;
    }
    .problem_type_select_flexbox_option * {
        user-select: none;
    }
    .problem_type_select_flexbox_option i {
        font-size: 8vmax;
    }
    .problem_type_select_flexbox_option:hover {
        filter: brightness(70%);
    }
</style>
<br />
<br />
<div id="problem_type_select">
    <div class="window" id="problem_type_select_window">
        <h2 style="margin-left: 2.5%;"><?php echo(__("Choose problem type")); ?></h1>
        <div id="problem_type_select_flexbox" style="margin: 2.5%; display: flex; flex-wrap: wrap; gap: 0.5vmax;">
            <div class="problem_type_select_flexbox_option" onClick="validate_data(); typeSelect(1);" style="background-color: <?php print(ContentManager::content_type_identification('alg')['color']); ?>;">
                <h3><?php print(ContentManager::content_type_identification('alg')['full_name']); ?></h3><br />
                <i class="<?php print(ContentManager::content_type_identification('alg')['icon']); ?>" style="color: rgba(0, 0, 0, 0.2);"></i>
            </div>
            <div class="problem_type_select_flexbox_option" onClick="validate_data(); typeSelect(2);" style="background-color: <?php print(ContentManager::content_type_identification('ctf')['color']); ?>;">
                <h3><?php print(ContentManager::content_type_identification('ctf')['full_name']); ?></h3><br />
                <i class="<?php print(ContentManager::content_type_identification('ctf')['icon']); ?>" style="color: rgba(0, 0, 0, 0.2);"></i>
            </div>
            <div class="problem_type_select_flexbox_option" onClick="validate_data(); typeSelect(3);" style="background-color: <?php print(ContentManager::content_type_identification('och')['color']); ?>;">
                <h3><?php print(ContentManager::content_type_identification('och')['full_name']); ?></h3><br />
                <i class="<?php print(ContentManager::content_type_identification('och')['icon']); ?>" style="color: rgba(0, 0, 0, 0.2);"></i>
            </div>
            <div class="problem_type_select_flexbox_option" onClick="validate_data(); typeSelect(4);" style="background-color: <?php print(ContentManager::content_type_identification('mch')['color']); ?>;">
                <h3><?php print(ContentManager::content_type_identification('mch')['full_name']); ?></h3><br />
                <i class="<?php print(ContentManager::content_type_identification('mch')['icon']); ?>" style="color: rgba(0, 0, 0, 0.2);"></i>
            </div>
            <div class="problem_type_select_flexbox_option" onClick="validate_data(); typeSelect(5);" style="background-color: <?php print(ContentManager::content_type_identification('opn')['color']); ?>;">
                <h3><?php print(ContentManager::content_type_identification('opn')['full_name']); ?></h3><br />
                <i class="<?php print(ContentManager::content_type_identification('opn')['icon']); ?>" style="color: rgba(0, 0, 0, 0.2);"></i>
            </div>
            <div class="problem_type_select_flexbox_option" onClick="validate_data(); typeSelect(8);" style="background-color: <?php print(ContentManager::content_type_identification('dbt')['color']); ?>;">
                <h3><?php print(ContentManager::content_type_identification('dbt')['full_name']); ?></h3><br />
                <i class="<?php print(ContentManager::content_type_identification('dbt')['icon']); ?>" style="color: rgba(0, 0, 0, 0.2);"></i>
            </div>
        </div>
    </div>
</div>
<div id="problem_add_window" style="display: none;">
    <center>
        <h1><?php echo(__("New problem")); ?> (<?php echo(__("in")); ?>: <?php echo(htmlentities($settitle)); ?>)</h1>
    </center>
    <br />
    <br />
    <form method="POST" action="process.php?r=add_problem&sid=<?php echo(htmlentities($setid)); ?>" enctype="multipart/form-data" id="newproblemform">
        <input name="csrf_token" type="hidden" value="<?php echo($_SESSION['CSRF_TOKEN']); ?>" />
        <div class="window" id="main_info">
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Basic information")); ?></h2>
            <input type="text" name="problem_title" onChange="validate_data();" placeholder="<?php echo(__("Problem title")); ?>" class="forminput" style="margin-left: 2.5%; width: 91.75%;" required />
            <br />
            <input type="hidden" id="problem_type" name="problem_type" value="0" />
            <br />
            <input type="number" name="problem_points" onChange="validate_data();" placeholder="<?php echo(__("Max. points")); ?>" class="forminput" min="0" max="10000" style="margin-left: 2.5%; width: 15.5%; float: left;" required />
            <input type="number" name="problem_maxattempts" onChange="validate_data();" placeholder="<?php echo(__("Max. attempts")); ?>" class="forminput" min="0" style="margin-left: 0.5%; width: 15.5%; float: left;" required />
            <select class="forminput" name="problem_isarchived" onChange="validate_data();" style="margin-right: 2.5%; width: 55.5%; float: right;" required>
                <option value="0"><?php echo(__("Public")); ?></option>
                <option value="1"><?php echo(__("Hidden/archived")); ?></option>
            </select>
            <br style="clear: both;"/>
            <br />
            <p style="margin-left: 2.5%; width: 95%;"><?php echo(__("Problem publishing time")); ?>:&emsp;<input type="datetime-local" onChange="validate_data();" class="forminput" name="publish_time" /></p>
            <p style="margin-left: 2.5%; width: 95%;"><?php echo(__("Results publishing time")); ?>:&emsp;<input type="datetime-local" onChange="validate_data();" class="forminput" name="result_publish_time" /></p>
            <br />
        </div>
        <div class="window" id="alg_pdf">
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Content")); ?></h2>
            <input type="file" style="margin-left: 2.5%;" name="alg_file" accept=".pdf"/>
            <p style="margin-left: 2.5%;"><?php echo(__("The file containing the content of the task should be in PDF format")); ?>.</p>
            <br />
        </div>
        <div class="window" id="alg_tests">
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Test packages")); ?></h2>
            <p style="margin-left: 2.5%;"><?php echo(__("Available input formats")); ?>: <code>.in</code>, <?php echo(__("Available output formats")); ?>: <code>.out</code>.</p>
            <br />
            <div class="test_set" id="tab_1">
                <span style="font-size: 3vmax; float: right; margin-right: 1%; cursor: pointer;">×</span>
                <p><b><?php echo(__("Test")); ?> 1:</b></p>
                <p><?php echo(__("Input")); ?>&emsp;
                <input type="file" name="in_1" id="in_1" accept=".in"/></p>
                <p><?php echo(__("Output")); ?>&emsp;
                <input type="file" name="out_1" id="out_1" accept=".out"/></p>
                <br />
                <input type="number" name="time_1" id="time_1" placeholder="<?php echo(__("Max. time")); ?> [s]" class="forminput" style="width: 30%;" step="0.01" max="600" min="0"/>
                <br />
                <br />
                <input type="number" name="memory_1" id="memory_1" placeholder="<?php echo(__("Max. memory")); ?> [MiB]" class="forminput" style="width: 30%;" step="16" max="1024" min="16"/>
                <br />
                <br />
                <input type="number" name="weight_1" id="weight_1" placeholder="<?php echo(__("Weight")); ?>" class="forminput" style="width: 30%;" step="1"/>
                <br />
                <br />
            </div>
            <br />
            <a class="forminput_a" id="add_btn" onClick="add_tab();" style="float: right; margin-right: 2.5%;"><i class="fa fa-plus"></i>&nbsp;&nbsp;<?php echo(__("Add new")); ?></a>
            <br style="clear: both;"/>
            <br />
            <script>
                function add_tab()
                {
                    let sets_count = document.querySelectorAll('.test_set').length;
                    new_tab = document.querySelector('.test_set:last-of-type').cloneNode(true)
                    new_tab.id = "tab_" + (sets_count+1);
                    document.getElementById("tab_" + sets_count).querySelector("span").style.display = 'none';

                    const tab_label = new_tab.querySelector("p b");
                    tab_label.textContent = "<?php echo(__("Test")); ?> " + (sets_count+1) + ":";

                    const in_input = new_tab.querySelector("input[name^='in_']");
                    const out_input = new_tab.querySelector("input[name^='out_']");
                    const time_input = new_tab.querySelector("input[name^='time_']");
                    const memory_input = new_tab.querySelector("input[name^='memory_']");
                    const weight_input = new_tab.querySelector("input[name^='weight_']");

                    in_input.name = "in_" + (sets_count+1);
                    in_input.id = "in_" + (sets_count+1);
                    in_input.value = ""

                    out_input.name = "out_" + (sets_count+1);
                    out_input.id = "out_" + (sets_count+1);
                    out_input.value = "";

                    time_input.name = "time_" + (sets_count+1);
                    time_input.id = "time_" + (sets_count+1);

                    memory_input.name = "memory_" + (sets_count+1);
                    memory_input.id = "memory_" + (sets_count+1);

                    weight_input.name = "weight_" + (sets_count+1);
                    weight_input.id = "weight_" + (sets_count+1);

                    const closeBtn = new_tab.querySelector("span");
                    closeBtn.addEventListener("click", function () {
                        document.getElementById("tab_" + (sets_count + 1)).remove();
                        document.getElementById("tab_" + sets_count).querySelector("span").style.display = 'block';
                    });

                    document.querySelector('.test_set:last-of-type').after(new_tab);
                }
            </script>
        </div>
        <div class="window" id="ctf_template">
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Templates")); ?> (Capture The Flag)</h2>
            <?php
                $ctf_templates = [
                    array(
                        "id" => 1,
                        "title" => __("Single file available to download")
                    ),
                    array(
                        "id" => 2,
                        "title" => __("Dockerfile-customizable gVisor sandbox with one port exposed")
                    ),
                ];
                ?>
            <select name="ctf_template_select" id="ctf_template_select" class="forminput" style="margin-left: 2.5%;" onchange="update_customization(this);">
                <?php
                foreach ($ctf_templates as $template) {
                    echo("<option value='" . $template['id'] . "'>" . $template['title'] . "</option>");
                }
                ?>
            </select>
            <script>
                function update_customization(select)
                {
                    const container = document.getElementById(
                        "ctf_template_customization"
                    );

                    container.querySelectorAll(
                        '[id^="ctf_template_customization_no_"]'
                    ).forEach(element => {
                        const active = element.id ===
                            "ctf_template_customization_no_" + select.value;

                        element.style.display = active ? "block" : "none";

                        element.querySelectorAll("input, select, textarea")
                            .forEach(input => {
                                input.disabled = !active;
                            });
                    });
                }

                document.addEventListener("DOMContentLoaded", () => {
                    update_customization(
                        document.getElementById("ctf_template_select")
                    );
                });
            </script>
            <br />
            <br />
        </div>
        <div class="window" id="ctf_template_customization">
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Template customization")); ?> (Capture The Flag)</h2>
            <div id="ctf_template_customization_no_1" style="display: none;">
                <h4 class="window_title" style="margin-left: 2.5%;"><?php echo(__("File")); ?></h4>
                <input type="file" style="margin-left: 2.5%;" name="ctf_file"/>
            </div>
            <div id="ctf_template_customization_no_2" style="display: none;">
                <h4 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Dockerfile")); ?></h4>
                <input type="file" style="margin-left: 2.5%;" name="ctf_dockerfile"/>
                <h4 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Port to expose")); ?></h4>
                <input type="text" class="forminput" style="margin-left: 2.5%;" name="ctf_exposed_port"/>
                <h4 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Exposure time in minutes")); ?></h4>
                <input type="number" class="forminput" style="margin-left: 2.5%;" name="ctf_exposure_time_2"/>
            </div>
            <br />
            <br />
        </div>
        <div class="window" id="ctf_flag">
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Flag")); ?> (Capture The Flag)</h2>
            <input type="text" name="ctf_flag" placeholder="<?php echo(__("Correct flag")); ?>" class="forminput" style="margin-left: 2.5%; width: 91.75%;" required />
            <br />
            <br />
        </div>
        <div class="window" id="dbt_database_file">
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Initial database")); ?></h2>
            <input type="file" style="margin-left: 2.5%;" name="dbt_database" accept=".sqlite"/>
            <br />
            <br />
            <br />
        </div>
        <div class="window" id="dbt_model_query">
            <script src="/include/js/ace-builds/src/ace.js" type="text/javascript" charset="utf-8"></script>
            <script src="/include/js/sql.js/dist/sql-wasm.js"></script>
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Model query")); ?></h2>
            <input type="hidden" name="dbt_expected_result" id="dbt_expected_result"/>
            <textarea id="dbt_model_query_sql_editor_content" name="dbt_model_query_sql_editor_content" style="display: none;" readonly></textarea>
            <div style="display: flex;">
                <div id="dbt_model_query_sql_editor" style="position: relative; flex: 1; height: 60vmin; width: 50%; margin-left: 2.5%; border-radius: 2vmin;"></div>
                <div style="margin-left: 2.5%; margin-right: 2.5%; flex: 1; max-width: 45%; overflow: auto;">
                    <h5>Query result</h5>

                    <div id="dbt_query_status">
                        Select a database and enter a query.
                    </div>

                    <div id="dbt_query_result"
                        style="overflow: auto; max-height: 400px;">
                    </div>
                </div>
            </div>
            <script>
                var editor = ace.edit("dbt_model_query_sql_editor");
                editor.setTheme("ace/theme/<?php echo(str_replace('.css', '', $settings->{'code_editor_theme'})); ?>");
                editor.session.setMode("ace/mode/sql");

                function create_sql_worker()
                {
                    const code = `
                        importScripts(
                            ${JSON.stringify(
                                new URL(
                                    "/include/js/sql.js/dist/sql-wasm.js",
                                    window.location.origin
                                ).href
                            )}
                        );

                        self.onmessage = async function(event)
                        {
                            let db;

                            try {
                                const SQL = await initSqlJs({
                                    locateFile: name =>
                                        ${JSON.stringify(window.location.origin)}
                                        + "/include/js/sql.js/dist/" + name
                                });

                                db = new SQL.Database(
                                    new Uint8Array(
                                        await event.data.file.arrayBuffer()
                                    )
                                );

                                db.run("PRAGMA trusted_schema = OFF");
                                db.run("PRAGMA query_only = ON");

                                let columns = [];
                                let rows = [];
                                let statements = 0;
                                let truncated = false;

                                for (const stmt of db.iterateStatements(
                                    event.data.query
                                )) {
                                    if (++statements !== 1) {
                                        throw new Error("Only one statement allowed");
                                    }

                                    columns = stmt.getColumnNames();

                                    if (!columns.length || columns.length > 100) {
                                        throw new Error("Invalid column count");
                                    }

                                    while (stmt.step()) {
                                        if (rows.length >= 100) {
                                            truncated = true;
                                            break;
                                        }

                                        rows.push(
                                            stmt.get(null, {useBigInt: true}).map(v => {
                                                if (v === null) {
                                                    return "NULL";
                                                }

                                                if (v instanceof Uint8Array) {
                                                    return "BLOB (" + v.length + " bytes)";
                                                }

                                                return String(v).slice(0, 200);
                                            })
                                        );
                                    }
                                }

                                if (statements !== 1) {
                                    throw new Error("Expected a query");
                                }

                                self.postMessage({
                                    columns,
                                    rows,
                                    truncated
                                });

                            } catch (error) {
                                self.postMessage({
                                    error: error.message
                                });
                            } finally {
                                if (db) {
                                    db.close();
                                }
                            }
                        };
                    `;

                    const blob = new Blob([code], {
                        type: "application/javascript"
                    });

                    const url = URL.createObjectURL(blob);

                    try {
                        return new Worker(url);
                    } finally {
                        URL.revokeObjectURL(url);
                    }
                }

                function render_sql_result(columns, rows)
                {
                    const container = document.getElementById(
                        "dbt_query_result"
                    );

                    container.replaceChildren();

                    const table = document.createElement("table");
                    table.className = "table table-striped table-bordered";

                    const header = table.createTHead().insertRow();

                    for (const column of columns) {
                        const th = document.createElement("th");
                        th.textContent = column;
                        header.appendChild(th);
                    }

                    const tbody = table.createTBody();

                    for (const row of rows) {
                        const tr = tbody.insertRow();

                        for (const value of row) {
                            tr.insertCell().textContent = value;
                        }
                    }

                    container.appendChild(table);
                }

                let sqlPreviewTimer;
                let sqlPreviewTimeout;
                let sqlPreviewWorker;

                function stop_sql_preview()
                {
                    clearTimeout(sqlPreviewTimer);
                    clearTimeout(sqlPreviewTimeout);

                    if (sqlPreviewWorker) {
                        sqlPreviewWorker.terminate();
                        sqlPreviewWorker = null;
                    }
                }

                function update_sql_preview()
                {
                    stop_sql_preview();

                    const status = document.getElementById("dbt_query_status");
                    const result = document.getElementById("dbt_query_result");

                    const file = document.querySelector('input[name="dbt_database"]').files[0];

                    const query = ace.edit(
                        "dbt_model_query_sql_editor"
                    ).getValue();

                    result.replaceChildren();

                    if (!file || !query.trim()) {
                        status.textContent = "Select a database and enter a query.";
                        return;
                    }

                    if (
                        file.size === 0
                        || file.size > 20000000
                        || new TextEncoder().encode(query).length > 65535
                    ) {
                        status.textContent = "Invalid database or query size.";
                        return;
                    }

                    status.textContent = "Waiting for input...";

                    sqlPreviewTimer = setTimeout(function () {

                        status.textContent = "Executing query...";

                        let worker;

                        try {
                            worker = create_sql_worker();
                        } catch (error) {
                            status.textContent = error.message;
                            return;
                        }

                        sqlPreviewWorker = worker;

                        worker.onmessage = function (event) {
                            if (sqlPreviewWorker !== worker) {
                                return;
                            }

                            const data = event.data;

                            if (data.error) {
                                status.textContent = data.error;
                            } else {
                                render_sql_result(data.columns, data.rows);

                                status.textContent = data.truncated
                                    ? "Showing first 100 rows"
                                    : data.rows.length + " rows returned";
                            }

                            stop_sql_preview();
                        };

                        worker.onerror = function () {
                            if (sqlPreviewWorker === worker) {
                                stop_sql_preview();
                                status.textContent = "SQL preview failed.";
                            }
                        };

                        sqlPreviewTimeout = setTimeout(function () {
                            if (sqlPreviewWorker === worker) {
                                stop_sql_preview();
                                status.textContent = "Query execution timed out.";
                            }
                        }, 5000);

                        worker.postMessage({file, query});

                    }, 600);
                }

                function encode_sql_value(value)
                {
                    if (typeof value === "bigint") {
                        return value.toString();
                    }

                    if (typeof value === "number") {
                        if (!Number.isFinite(value)) {
                            throw new Error("Non-finite SQL result");
                        }

                        if (Object.is(value, -0)) {
                            return "-0.0";
                        }

                        const number = String(value);

                        return /[.eE]/.test(number)
                            ? number
                            : number + ".0";
                    }

                    if (value instanceof Uint8Array) {
                        const hex = Array.from(value, b =>
                            b.toString(16).padStart(2, "0")
                        ).join("");

                        return JSON.stringify({blob_hex: hex});
                    }

                    if (value === null || typeof value === "string") {
                        return JSON.stringify(value);
                    }

                    throw new Error("Unsupported SQL result value");
                }

                ace.edit("dbt_model_query_sql_editor")
                    .session.on("change", update_sql_preview);

                document.querySelector('input[name="dbt_database"]')
                    .addEventListener("change", update_sql_preview);

                async function generate_sql_result(file, query)
                {
                    const SQL = await initSqlJs({
                        locateFile: name => "/include/js/sql.js/dist/" + name
                    });

                    const db = new SQL.Database(
                        new Uint8Array(await file.arrayBuffer())
                    );

                    try {
                        db.run("PRAGMA trusted_schema = OFF");
                        db.run("PRAGMA query_only = ON");

                        let columns = 0;
                        let statements = 0;
                        const rows = [];

                        for (const stmt of db.iterateStatements(query)) {
                            if (++statements !== 1) {
                                throw new Error("Only one statement allowed");
                            }

                            columns = stmt.getColumnNames().length;

                            while (stmt.step()) {
                                const row = stmt.get(null, {useBigInt: true});

                                rows.push(
                                    "[" + row.map(encode_sql_value).join(",") + "]"
                                );
                            }
                        }

                        if (statements !== 1 || columns === 0) {
                            throw new Error("Expected a result set");
                        }

                        rows.sort();

                        return `{"columns":${columns},"rows":[${rows.join(",")}]}`;

                    } finally {
                        db.close();
                    }
                }
            </script>
            <br />
            <br />
        </div>
        <div class="window" id="test_questions_single">
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Questions")); ?></h2>
                <div class="test_set_question" id="q_tab_1">
                    <span style="font-size: 3vmax; float: right; margin-right: 1%; cursor: pointer;">×</span>
                    <p><b><?php echo(__("Question")); ?> 1:</b></p>
                    <input type="text" placeholder="<?php echo(__("Question")); ?>" class="forminput" style="width: 96%;" name="s_question_1" id="s_question_1"/>
                    <br />
                    <hr />
                    <input type="text" placeholder="<?php echo(__("Answer")); ?> a" class="forminput" style="width: 21%;" name="q_a_1" id="q_a_1"/>
                    <input type="text" placeholder="<?php echo(__("Answer")); ?> b" class="forminput" style="width: 21%;" name="q_b_1" id="q_b_1"/>
                    <input type="text" placeholder="<?php echo(__("Answer")); ?> c" class="forminput" style="width: 21%;" name="q_c_1" id="q_c_1"/>
                    <input type="text" placeholder="<?php echo(__("Answer")); ?> d" class="forminput" style="width: 21%;" name="q_d_1" id="q_d_1"/>
                    <br />
                    <hr />
                    <p><?php echo(__("Correct answer")); ?>:&emsp;
                    <input type="radio" value="a" name="correct_1" id="correct_1"/>a
                    <input type="radio" value="b" name="correct_1" id="correct_1"/>b
                    <input type="radio" value="c" name="correct_1" id="correct_1"/>c
                    <input type="radio" value="d" name="correct_1" id="correct_1"/>d
                    </p>
                </div>
                <br />
            <a class="forminput_a" id="add_btn" onClick="add_q_tab();" style="float: right; margin-right: 2.5%;"><i class="fa fa-plus"></i>&nbsp;&nbsp;<?php echo(__("Add new")); ?></a>
            <br style="clear: both;" />
            <br />
            <script>
                function add_q_tab()
                {
                    let sets_q_count = document.querySelectorAll('.test_set_question').length;
                    new_tab = document.querySelector('.test_set_question:last-of-type').cloneNode(true)
                    new_tab.id = "q_tab_" + (sets_q_count+1);
                    document.getElementById("q_tab_" + sets_q_count).querySelector("span").style.display = 'none';

                    const tab_label = new_tab.querySelector("p b");
                    tab_label.textContent = "<?php echo(__("Question")); ?> " + (sets_q_count+1) + ":";

                    const question = new_tab.querySelector("input[name^='s_question_']");
                    const correct_input_a = new_tab.querySelector("input[name^='correct_'][value='a']");
                    const correct_input_b = new_tab.querySelector("input[name^='correct_'][value='b']");
                    const correct_input_c = new_tab.querySelector("input[name^='correct_'][value='c']");
                    const correct_input_d = new_tab.querySelector("input[name^='correct_'][value='d']");

                    const answer_a_input = new_tab.querySelector("input[name^='q_a_']");
                    const answer_b_input = new_tab.querySelector("input[name^='q_b_']");
                    const answer_c_input = new_tab.querySelector("input[name^='q_c_']");
                    const answer_d_input = new_tab.querySelector("input[name^='q_d_']");

                    question.name = "s_question_" + (sets_q_count + 1);
                    question.id = "s_question_" + (sets_q_count + 1);

                    answer_a_input.name = "q_a_" + (sets_q_count + 1);
                    answer_a_input.id = "q_a_" + (sets_q_count + 1);

                    answer_b_input.name = "q_b_" + (sets_q_count + 1);
                    answer_b_input.id = "q_b_" + (sets_q_count + 1);
                    
                    answer_c_input.name = "q_c_" + (sets_q_count + 1);
                    answer_c_input.id = "q_c_" + (sets_q_count + 1);

                    answer_d_input.name = "q_d_" + (sets_q_count + 1);
                    answer_d_input.id = "q_d_" + (sets_q_count + 1);

                    correct_input_a.name = "correct_" + (sets_q_count + 1);
                    correct_input_a.id = "correct_" + (sets_q_count + 1);
                    correct_input_b.name = "correct_" + (sets_q_count + 1);
                    correct_input_b.id = "correct_" + (sets_q_count + 1);
                    correct_input_c.name = "correct_" + (sets_q_count + 1);
                    correct_input_c.id = "correct_" + (sets_q_count + 1);
                    correct_input_d.name = "correct_" + (sets_q_count + 1);
                    correct_input_d.id = "correct_" + (sets_q_count + 1);


                    const closeBtn = new_tab.querySelector("span");
                    closeBtn.addEventListener("click", function () {
                        document.getElementById("q_tab_" + (sets_q_count + 1)).remove();
                        document.getElementById("q_tab_" + sets_q_count).querySelector("span").style.display = 'block';
                    });

                    document.querySelector('.test_set_question:last-of-type').after(new_tab);
                }
            </script>
        </div>
        <div class="window" id="test_questions_multiple">
            <h2 class="window_title" style="margin-left: 2.5%;"><?php echo(__("Questions")); ?></h2>
                <div class="test_set_question_m" id="qm_tab_1">
                    <span style="font-size: 3vmax; float: right; margin-right: 1%; cursor: pointer;">×</span>
                    <p><b><?php echo(__("Question")); ?> 1:</b></p>
                    <input type="text" placeholder="<?php echo(__("Question")); ?>" class="forminput" style="width: 96%;" name="m_question_1" id="m_question_1"/>
                    <br />
                    <hr />
                    <input type="text" placeholder="<?php echo(__("Answer")); ?> a" class="forminput" style="width: 21%;" name="qm_a_1" id="qm_a_1"/>
                    <input type="text" placeholder="<?php echo(__("Answer")); ?> b" class="forminput" style="width: 21%;" name="qm_b_1" id="qm_b_1"/>
                    <input type="text" placeholder="<?php echo(__("Answer")); ?> c" class="forminput" style="width: 21%;" name="qm_c_1" id="qm_c_1"/>
                    <input type="text" placeholder="<?php echo(__("Answer")); ?> d" class="forminput" style="width: 21%;" name="qm_d_1" id="qm_d_1"/>
                    <br />
                    <hr />
                    <p><?php echo(__("Correct answer")); ?>:&emsp;
                    <input type="checkbox" value="a" name="correct_a_1" id="correct_a_1"/>a
                    <input type="checkbox" value="b" name="correct_b_1" id="correct_b_1"/>b
                    <input type="checkbox" value="c" name="correct_c_1" id="correct_c_1"/>c
                    <input type="checkbox" value="d" name="correct_d_1" id="correct_d_1"/>d
                    </p>
                </div>
                <br />
            <a class="forminput_a" id="add_btn" onClick="add_qm_tab();" style="float: right; margin-right: 2.5%;"><i class="fa fa-plus"></i>&nbsp;&nbsp;<?php echo(__("Add new")); ?></a>
            <br style="clear: both;" />
            <br />
            <script>
                function add_qm_tab()
                {
                    let sets_qm_count = document.querySelectorAll('.test_set_question_m').length;
                    new_tab = document.querySelector('.test_set_question_m:last-of-type').cloneNode(true)
                    new_tab.id = "qm_tab_" + (sets_qm_count+1);
                    document.getElementById("qm_tab_" + sets_qm_count).querySelector("span").style.display = 'none';

                    const tab_label = new_tab.querySelector("p b");
                    tab_label.textContent = "<?php echo(__("Question")); ?> " + (sets_qm_count+1) + ":";

                    const question = new_tab.querySelector("input[name^='m_question_']");
                    const correct_input_a = new_tab.querySelector("input[name^='correct_a_']");
                    const correct_input_b = new_tab.querySelector("input[name^='correct_b_']");
                    const correct_input_c = new_tab.querySelector("input[name^='correct_c_']");
                    const correct_input_d = new_tab.querySelector("input[name^='correct_d_']");

                    const answer_a_input = new_tab.querySelector("input[name^='qm_a_']");
                    const answer_b_input = new_tab.querySelector("input[name^='qm_b_']");
                    const answer_c_input = new_tab.querySelector("input[name^='qm_c_']");
                    const answer_d_input = new_tab.querySelector("input[name^='qm_d_']");

                    question.name = "m_question_" + (sets_qm_count + 1);
                    question.id = "m_question_" + (sets_qm_count + 1);

                    answer_a_input.name = "qm_a_" + (sets_qm_count + 1);
                    answer_a_input.id = "qm_a_" + (sets_qm_count + 1);

                    answer_b_input.name = "qm_b_" + (sets_qm_count + 1);
                    answer_b_input.id = "qm_b_" + (sets_qm_count + 1);
                    
                    answer_c_input.name = "qm_c_" + (sets_qm_count + 1);
                    answer_c_input.id = "qm_c_" + (sets_qm_count + 1);

                    answer_d_input.name = "qm_d_" + (sets_qm_count + 1);
                    answer_d_input.id = "qm_d_" + (sets_qm_count + 1);

                    correct_input_a.name = "correct_a_" + (sets_qm_count + 1);
                    correct_input_a.id = "correct_a_" + (sets_qm_count + 1);
                    correct_input_b.name = "correct_b_" + (sets_qm_count + 1);
                    correct_input_b.id = "correct_b_" + (sets_qm_count + 1);
                    correct_input_c.name = "correct_c_" + (sets_qm_count + 1);
                    correct_input_c.id = "correct_c_" + (sets_qm_count + 1);
                    correct_input_d.name = "correct_d_" + (sets_qm_count + 1);
                    correct_input_d.id = "correct_d_" + (sets_qm_count + 1);


                    const closeBtn = new_tab.querySelector("span");
                    closeBtn.addEventListener("click", function () {
                        document.getElementById("qm_tab_" + (sets_qm_count + 1)).remove();
                        document.getElementById("qm_tab_" + sets_qm_count).querySelector("span").style.display = 'block';
                    });

                    document.querySelector('.test_set_question_m:last-of-type').after(new_tab);
                }
            </script>
        </div>
    </form>
    <br style="clear: both;" />
    <script>
        function typeSelect(x)
        {
            if(parseInt(x)===1)
            {
                document.getElementById('problem_type').value = 1;
                document.getElementById('alg_pdf').style.display = 'block';
                document.getElementById('alg_tests').style.display = 'block';
                document.getElementById('ctf_template_customization').style.display = 'none';
                document.getElementById('ctf_template').style.display = 'none';
                document.getElementById('ctf_flag').style.display = 'none';
                document.getElementById('test_questions_single').style.display = 'none';
                document.getElementById('test_questions_multiple').style.display = 'none';
                document.getElementById('dbt_database_file').style.display = 'none';
                document.getElementById('dbt_model_query').style.display = 'none';
            } else if(parseInt(x)===2) {
                document.getElementById('problem_type').value = 2;
                document.getElementById('alg_pdf').style.display = 'none';
                document.getElementById('alg_tests').style.display = 'none';
                document.getElementById('ctf_template_customization').style.display = 'block';
                document.getElementById('ctf_template').style.display = 'block';
                document.getElementById('ctf_flag').style.display = 'block';
                document.getElementById('test_questions_single').style.display = 'none';
                document.getElementById('test_questions_multiple').style.display = 'none';
                document.getElementById('dbt_database_file').style.display = 'none';
                document.getElementById('dbt_model_query').style.display = 'none';
            }  else if(parseInt(x)===3) {
                document.getElementById('problem_type').value = 3;
                document.getElementById('alg_pdf').style.display = 'none';
                document.getElementById('alg_tests').style.display = 'none';
                document.getElementById('ctf_template_customization').style.display = 'none';
                document.getElementById('ctf_template').style.display = 'none';
                document.getElementById('ctf_flag').style.display = 'none';
                document.getElementById('test_questions_single').style.display = 'block';
                document.getElementById('test_questions_multiple').style.display = 'none';
                document.getElementById('dbt_database_file').style.display = 'none';
                document.getElementById('dbt_model_query').style.display = 'none';
            } else if(parseInt(x)===4) {
                document.getElementById('problem_type').value = 4;
                document.getElementById('alg_pdf').style.display = 'none';
                document.getElementById('alg_tests').style.display = 'none';
                document.getElementById('ctf_template_customization').style.display = 'none';
                document.getElementById('ctf_template').style.display = 'none';
                document.getElementById('ctf_flag').style.display = 'none';
                document.getElementById('test_questions_single').style.display = 'none';
                document.getElementById('test_questions_multiple').style.display = 'block';
                document.getElementById('dbt_database_file').style.display = 'none';
                document.getElementById('dbt_model_query').style.display = 'none';
            } else if(parseInt(x)===5) {
                document.getElementById('problem_type').value = 5;
                document.getElementById('alg_pdf').style.display = 'block';
                document.getElementById('alg_tests').style.display = 'none';
                document.getElementById('ctf_template_customization').style.display = 'none';
                document.getElementById('ctf_template').style.display = 'none';
                document.getElementById('ctf_flag').style.display = 'none';
                document.getElementById('test_questions_single').style.display = 'none';
                document.getElementById('test_questions_multiple').style.display = 'none';
                document.getElementById('dbt_database_file').style.display = 'none';
                document.getElementById('dbt_model_query').style.display = 'none';
            } else if(parseInt(x)===8) {
                document.getElementById('problem_type').value = 8;
                document.getElementById('alg_pdf').style.display = 'block';
                document.getElementById('alg_tests').style.display = 'none';
                document.getElementById('ctf_template_customization').style.display = 'none';
                document.getElementById('ctf_template').style.display = 'none';
                document.getElementById('ctf_flag').style.display = 'none';
                document.getElementById('test_questions_single').style.display = 'none';
                document.getElementById('test_questions_multiple').style.display = 'none';
                document.getElementById('dbt_database_file').style.display = 'block';
                document.getElementById('dbt_model_query').style.display = 'block';
            } else {
                return -1;
            }

            document.getElementById('problem_add_window').style.display = 'block';
            document.getElementById('problem_type_select').style.display = 'none';
        }
        typeSelect(document.getElementById('type_select'));
    </script>
    <div class="window">
        <br />
        <a class="forminput_a" id="button_1" onClick="submit_problem();" style="display: none; float: right; margin-right: 2.5%;"><i class="fa fa-plus"></i>&nbsp;&nbsp;<?php echo(__("Add new problem")); ?></a>
        <a class="forminput_a" href="index.php?p=channel&id=<?php echo($setid); ?>" style="float: right; margin-right: 2.5%;"><i class="fa fa-close"></i>&nbsp;&nbsp;<?php echo(__("Cancel")); ?></a>
        <br style="clear: both;" />
        <br />
        <fieldset id="r_i_validation" style="margin-top: 2vmax; width: 92.5%; margin: auto;">
            <legend><?php echo(__("Input validation")); ?></legend>
            <p class="data-invalid" id="c_1"><?php echo(__("Fill all required textboxes.")); ?></p>
            <script>
                let e = 0;
                function check_data()
                {
                    if(e>0)
                    {
                        document.getElementById('button_1').style.display = 'block';
                    } else {
                        document.getElementById('button_1').style.display = 'none';
                    }
                }

                function validate_data()
                {
                    e = 0;
                    if(document.querySelector('input[name="problem_type"]').value>0 
                    && document.querySelector('input[name="problem_points"]').value.length>0 
                    && document.querySelector('input[name="publish_time"]').value.length>0
                    && document.querySelector('input[name="result_publish_time"]').value.length>0
                    && document.querySelector('input[name="problem_title"]').value.length>0 
                    && document.querySelector('input[name="problem_maxattempts"]').value.length>0
                    && document.querySelector('select[name="problem_isarchived"]').value.length>0) 
                    {
                        e++;
                        document.getElementById('c_1').classList.add("data-valid");
                        document.getElementById('c_1').classList.remove("data-invalid");
                    } else {
                        document.getElementById('c_1').classList.add("data-invalid");
                        document.getElementById('c_1').classList.remove("data-valid");
                    }
                    check_data();
                }

                async function submit_problem()
                {
                    if (document.getElementById("problem_type").value === "8")
                    {
                        const query = ace.edit(
                            "dbt_model_query_sql_editor"
                        ).getValue();

                        const file = document.querySelector('input[name="dbt_database"]').files[0];

                        const result = await generate_sql_result(file, query);

                        document.getElementById(
                            "dbt_model_query_sql_editor_content"
                        ).value = query;

                        document.getElementById(
                            "dbt_expected_result"
                        ).value = result;
                    }

                    document.getElementById("newproblemform").submit();

                }
            </script>
        </fieldset>
        <br style="clear: both;" />
        <br />
    </div>
</div>
<br style="clear: both;" />
<br />