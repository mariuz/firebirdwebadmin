<?php
if (!defined('VERSION')) { http_response_code(403); exit; }
// File           usr_role.php / FirebirdWebAdmin
// Purpose        html sequence for the roles-panel in user.php
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

if (isset($s_confirmations['role'])) {
    $subject = 'role';
    include('panels/confirm.php');
} elseif ($s_connected) {

    if (!empty($roles)) {

        ?>
        <div class="row">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createRoleModal">
                <?php echo $usr_strings['CreateRole']; ?>
            </button>

            <div class="modal fade" id="createRoleModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
                <form class="form-horizontal" method="post" action="<?php echo url_session($_SERVER['SCRIPT_NAME']); ?>"
                      name="usr_role_create">
<?php echo csrf_field(); ?>

                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                                        aria-hidden="true">&times;</span></button>
                                <h4 class="modal-title" id="myModalLabel"><?php echo $usr_strings['CreateRole']; ?></h4>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="form-group">
                                        <label for="usr_role_name"
                                               class="col-sm-2 control-label"><?php echo $usr_strings['Name']; ?></label>

                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" size="32" maxlength="31"
                                                   id="usr_role_name" name="usr_role_name">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                <input type="submit" class="btn btn-primary" name="usr_role_create"
                                       value="<?php echo $button_strings['Create']; ?>">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <br>

        <div class="row">
            <table class="table table-bordered table-hover">
                <thead>
                <tr>
                    <th><?php echo $usr_strings['Name']; ?></th>
                    <th><?php echo $usr_strings['Owner']; ?></th>
                    <th><?php echo $usr_strings['Members']; ?></th>
                    <th>&nbsp;</th>
                </tr>
                </thead>
                <?php

                foreach ($roles as $name => $role) {
                    $members_str = (count($role['members']) > 0) ? implode(', ', array_map('fb_escape_html', $role['members'])) : '<i>none</i>';
                    $safe_role_name = fb_escape_html($name);
                    ?>
                    <tr>
                        <td><strong><?php echo $safe_role_name; ?></strong></td>
                        <td><?php echo fb_escape_html($role['owner']); ?></td>
                        <td><?php echo $members_str; ?></td>
                        <td>
                            <form method="post" action="<?php echo url_session($_SERVER['SCRIPT_NAME']); ?>">
<?php echo csrf_field(); ?>
                                <input type="hidden" id="usr_role_dname" name="usr_role_dname"
                                       value="<?php echo $safe_role_name; ?>">
                                <input type="submit" class="btn btn-danger" name="usr_role_del"
                                       value="<?php echo $button_strings['Delete']; ?>">
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
        <?php
    } ?>

    <div class="row">
        <form class="form-horizontal" method="post" action="<?php echo url_session($_SERVER['SCRIPT_NAME']); ?>"
              name="usr_role_form">
<?php echo csrf_field(); ?>

            <table class="table table-bordered">
                <tr>
                    <td colspan="3" align="left"><strong><?php echo $usr_strings['RoleAdd']; ?></strong></td>
                </tr>
                <tr>
                    <td>
                        <label for="usr_role_addname"><?php echo $usr_strings['Role']; ?></label><br>
                        <select class="form-control" id="usr_role_addname" name="usr_role_addname">
                            <?php
                            $selected = (isset($_POST['usr_role_addname'])) ? $_POST['usr_role_addname'] : '';
                            build_roles_options($roles, $selected);
                            ?>
                        </select>
                    </td>
                    <td>
                        <label for="usr_role_adduser"><?php echo $usr_strings['User']; ?></label><br>
                        <?php

                        $pre = (isset($_POST['usr_role_adduser'])) ? $_POST['usr_role_adduser'] : NULL;
                        if (!empty($users)) {
                            $user_options = array_keys($users);
                            array_push($user_options, 'PUBLIC');
                            echo get_selectlist('usr_role_adduser', $user_options, $pre, TRUE);
                        } else {
                            echo get_textfield('usr_role_adduser', 20, 80, $pre);
                        }
                        ?>
                    </td>
                    <td>
                        <input type="submit" class="btn btn-primary" name="usr_role_add"
                               value="<?php echo $button_strings['Add']; ?>">
                    </td>
                </tr>
            </table>

            <table class="table table-bordered">
                <tr>
                    <td colspan="3" align="left"><strong><?php echo $usr_strings['RoleRem']; ?></strong></td>
                </tr>
                <tr>
                    <td>
                        <label for="usr_role_removename"><?php echo $usr_strings['Role']; ?></label><br>
                        <select class="form-control" id="usr_role_removename" name="usr_role_removename">
                            <?php

                            $selected = (isset($_POST['usr_role_removename'])) ? $_POST['usr_role_removename'] : '';
                            build_roles_options($roles, $selected);
                            ?>
                        </select>
                    </td>
                    <td>
                        <label for="usr_role_removeuser"><?php echo $usr_strings['User']; ?></label><br>
                        <?php

                        $pre = (!empty($_POST['usr_role_removeuser'])) ? $_POST['usr_role_removeuser'] : NULL;
                        if (!empty($users)) {
                            echo get_selectlist('usr_role_removeuser', $user_options, $pre, TRUE);
                        } else {
                            echo get_textfield('usr_role_removeuser', 20, 80, $pre);
                        }
                        ?>
                    </td>
                    <td>
                        <input type="submit" class="btn btn-danger" name="usr_role_remove"
                               value="<?php echo $button_strings['Remove']; ?>">
                    </td>
                </tr>
            </table>
        </form>

    </div>
    <?php
}
?>
