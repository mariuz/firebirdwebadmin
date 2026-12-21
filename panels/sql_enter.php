<?php
if (!defined('VERSION')) { http_response_code(403); exit; }
// Purpose        html sequence for the sql_enter-panel in sql.php
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details
$js_stack .= js_giveFocus('sql_enter_form', 'sql_script');

?>
<form method="post" action="<?php echo url_session($_SERVER['SCRIPT_NAME']); ?>" name="sql_enter_form"
      enctype="multipart/form-data">
<?php echo csrf_field(); ?>
    <textarea class="form-control" name="sql_script" id="sql_script" wrap="virtual"
              rows="10"><?php echo htmlspecialchars($sql_script); ?></textarea>
    <table class="table">
        <tr>
            <td>
                <input class="btn btn-success" type="submit" name="sql_run"
                       value="<?php echo $button_strings['DoQuery']; ?>">
            </td>
            <td>
                <input class="btn btn-outline-secondary" type="reset" name="sql_reset"
                       value="<?php echo $button_strings['Reset']; ?>">
            </td>
            <td>
                <input class="btn btn-link" type="button" name="sql_clear"
                       value="<?php echo $button_strings['Clear']; ?>"
                       data-action="clear-sql-script">
            </td>
            <td>
                <div style=" border-right: 1px dashed #333; padding-top: 10px">&nbsp;</div>
            </td>
            <td>
                <input class="btn btn-info" type="submit" name="sql_plan"
                       value="<?php echo $button_strings['QueryPlan']; ?>">
            </td>
            <td width="100%">

            </td>
            <td>
                <input name="sql_file" type="file" size="50" maxlength="100000" accept="text/*">
            </td>
            <td>
                <input class="btn btn-primary" type="submit" name="sql_load"
                       value="<?php echo $button_strings['Load']; ?>">
            </td>
            <td>
                <input class="btn btn-primary" type="submit" name="sql_execute"
                       value="<?php echo $button_strings['Execute']; ?>">
            </td>
        </tr>
    </table>
</form>
<script type="text/javascript"<?php echo csp_nonce_attr(); ?>>
    window.onload = function () {
        var mime = 'text/x-sql';

        window.editor = CodeMirror.fromTextArea(document.getElementById('sql_script'), {
            mode: mime,
            indentWithTabs: true,
            smartIndent: true,
            lineNumbers: true,
            matchBrackets: true,
            autofocus: true,
            extraKeys: {"Ctrl-Space": "autocomplete"},
            hintOptions: {
                tables: <?php
                    $hint_tables = array();
                    if (!empty($s_connected)) {
                        foreach (get_tables_names() as $table) {
                            $col_map = array();
                            foreach (get_table_fields($table) as $col) {
                                $col_map[$col] = null;
                            }
                            $hint_tables[$table] = $col_map;
                        }
                    }
                    echo json_encode($hint_tables, JSON_FORCE_OBJECT | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                ?>
            }
        });
    };
</script>
