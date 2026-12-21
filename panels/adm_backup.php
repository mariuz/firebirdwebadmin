<?php
if (!defined('VERSION')) { http_response_code(403); exit; }
// File           adm_backup.php / FirebirdWebAdmin
// Purpose        create a backup of the current database
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

if ($s_connected == true):

    ?>
    <form method="post" action="<?php echo url_session($_SERVER['SCRIPT_NAME']); ?>" name="adm_backup" class="form-inline">
<?php echo csrf_field(); ?>
        <?php

        if ($s_login['user'] != 'SYSDBA') {
            sysdba_pw_textfield($adm_strings['SysdbaPW'], $adm_strings['Required'], $s_sysdba_pw);
        }

        ?>
        <table class="table table-bordered">
            <tr>
                <th align="left"><?php echo $adm_strings['BTarget']; ?></th>
            </tr>
            <tr>
                <td>
                    <div class="mb-3">
                        <label for="adm_bu_target"><?php echo $adm_strings['FDName']; ?></label>

                        <div class="input-group">
                            <?php if (defined('BACKUP_DIR') && BACKUP_DIR !== '') {
    echo '<div class="input-group-addon">'.BACKUP_DIR.'</div>';
} ?>
                            <?php echo get_textfield('adm_bu_target', 50, 256, $s_backup['target']); ?>
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        <table class="table table-bordered">
            <tr>
                <th colspan="2" align="left"><?php echo $adm_strings['Options']; ?></th>
            </tr>
            <tr>
                <td>
                    <label class="radio-inline">
                        <input type="checkbox" name="adm_bu_mdonly"
                               value="1"<?php if ($s_backup['mdonly'] == true) {
    echo ' checked';
} ?>>
                        <?php echo $adm_strings['BMDOnly']; ?>
                    </label>
                </td>
                <td>
                    <label class="radio-inline">
                        <input type="checkbox" name="adm_bu_nogc"
                               value="1"<?php if ($s_backup['nogc'] == true) {
    echo ' checked';
} ?>>
                        <?php echo $adm_strings['BNoGC']; ?>
                    </label>
                </td>
            </tr>
            <tr>
                <td>
                    <label class="radio-inline">
                        <input type="checkbox" name="adm_bu_mdoldstyle"
                               value="1"<?php if ($s_backup['mdoldstyle'] == true) {
    echo ' checked';
} ?>>
                        <?php echo $adm_strings['BMDOStyle']; ?>
                    </label>
                </td>
                <td>
                    <label class="radio-inline">
                        <input type="checkbox" name="adm_bu_ignorecs"
                               value="1"<?php if ($s_backup['ignorecs'] == true) {
    echo ' checked';
} ?>>
                        <?php echo $adm_strings['BIgnoreCS']; ?>
                    </label>
                </td>
            </tr>
            <tr>
                <td>
                    <label class="radio-inline">
                        <input type="checkbox" name="adm_bu_transport"
                               value="1"<?php if ($s_backup['transport'] == true) {
    echo ' checked';
} ?>>
                        <?php echo $adm_strings['BTransport']; ?>
                    </label>
                </td>
                <td>
                    <label class="radio-inline">
                        <input type="checkbox" name="adm_bu_ignorelt"
                               value="1"<?php if ($s_backup['ignorelt'] == true) {
    echo ' checked';
} ?>>
                        <?php echo $adm_strings['BIgnoreLT']; ?>
                    </label>
                </td>
            </tr>
            <tr>
                <td>
                    <label class="radio-inline">
                        <input type="checkbox" name="adm_bu_convert"
                               value="1"<?php if ($s_backup['convert'] == true) {
    echo ' checked';
} ?>>
                        <?php echo $adm_strings['BConvert']; ?>
                    </label>
                </td>
                <td>
                    <label class="radio-inline">
                        <input type="checkbox" name="adm_bu_verbose"
                               value="1"<?php if ($s_backup['verbose'] == true) {
    echo ' checked';
} ?>>
                        <?php echo $adm_strings['Verbose']; ?>
                    </label>
                </td>
            </tr>
        </table>
        <?php if (isset($iframekey_backup)): ?>
            <br/>
            <div class="if">
                <iframe src="<?php echo url_session('./iframe_content.php?key='.$iframekey_backup); ?>" width="98%"
                        height="<?php echo $s_cust['iframeheight']; ?>" name="adm_backup_iframe"></iframe>
            </div>
            <br/>
        <?php endif; ?>
        <input type="submit" class="btn btn-outline-secondary" name="adm_backup_doit"
               value="<?php echo $button_strings['Backup']; ?>">
    </form>
<?php endif; ?>
