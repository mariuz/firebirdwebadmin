<?php
// Purpose        panels for user administration, roles, granting permissions
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


require('./inc/script_start.inc.php');

//
// user stuff
//
if (have_panel_permissions($s_login['user'], 'usr_user', TRUE)) {

    include_once('./inc/users.inc.php');

    // init the array users[]
    $fetchedUsers = get_user();
    $users = is_array($fetchedUsers) ? $fetchedUsers : array();

    $s_sysdba_pw = get_sysdba_pw();

    if (isset($_POST['usr_user_del'])
        || isset($_POST['usr_user_create'])
        || isset($_POST['usr_user_create_doit'])
        || isset($_POST['usr_user_mod'])
        || isset($_POST['usr_user_mod_doit'])
    ) {
        if (!isset($s_sysdba_pw) || empty($s_sysdba_pw)) {
            $warning = $WARNINGS['NEED_SYSDBA_PW'];
        }
    }

    if (empty($warning)) {

        // remove the selected user
        if (isset($_POST['usr_user_del'])
            && isset($_POST['usr_user_dname'])
            && trim((string) $_POST['usr_user_dname']) !== ''
        ) {
            $duser = get_request_data('usr_user_dname');
            if ($s_cust['askdel'] == true) {
                $s_confirmations['user'] =
                    array('msg' => sprintf($MESSAGES['CONFIRM_USER_DELETE'], $duser),
                        'obj' => $duser);
            } elseif (drop_user($duser, $s_sysdba_pw)) {
                unset($users[$duser]);
            }
        }

        // The Create button on the User panel was pushed
        if (isset($_POST['usr_user_create'])) {
            $user_add_flag = true;
        }

        // create the user from the form values
        if (isset($_POST['usr_user_create_doit'])) {
            $udata = get_posted_user_data();
            if (!create_user($udata, $s_sysdba_pw)) {
                // on error show the create user form again
                $user_add_flag = true;
            } else {
                $refreshed = get_user();
                $users = is_array($refreshed) ? $refreshed : array();
            }
        }

        // the Modify button on the User panel was pushed
        if (isset($_POST['usr_user_mod'])
            && !empty($_POST['usr_user_mname'])
        ) {
            $requestedUser = get_request_data('usr_user_mname');
            if (isset($users[$requestedUser])) {
                $s_user_name = $requestedUser;
                $udata = array(
                    'uname' => $s_user_name,
                    'fname' => $users[$s_user_name]['FIRST_NAME'] ?? '',
                    'mname' => $users[$s_user_name]['MIDDLE_NAME'] ?? '',
                    'lname' => $users[$s_user_name]['LAST_NAME'] ?? '',
                );
            }
        }

        // modify the user from the form values
        if (isset($_POST['usr_user_mod_doit'])) {
            $udata = get_posted_user_data();
            if (modify_user($udata, $s_sysdba_pw)) {
                // on success don't show the modify user form again
                $s_user_name = '';
                $refreshed = get_user();
                $users = is_array($refreshed) ? $refreshed : array();
            }
        }

        // modifying a user was canceled
        if (isset($_POST['usr_user_mod_cancel'])) {
            $s_user_name = '';
        }
    }
}


//
// roles initialisations and form handling
//
if (have_panel_permissions($s_login['user'], 'usr_role', true)) {

    include_once('./inc/roles.inc.php');

    $roles = get_roles();

    // create a role
    if (isset($_POST['usr_role_create'])
        && isset($_POST['usr_role_name'])
        && $_POST['usr_role_name'] !== ''
    ) {
        create_role($_POST['usr_role_name']);
    }

    // drop a role
    if (isset($_POST['usr_role_del'])
        && isset($_POST['usr_role_dname'])
        && $_POST['usr_role_dname'] !== ''
    ) {
        drop_role($_POST['usr_role_dname']);
    }

    // add user to role
    if (isset($_POST['usr_role_add'])
        && isset($_POST['usr_role_addname']) && $_POST['usr_role_addname'] !== ''
        && isset($_POST['usr_role_adduser']) && $_POST['usr_role_adduser'] !== ''
    ) {
        grant_role_to_user($_POST['usr_role_addname'], $_POST['usr_role_adduser']);
    }

    // remove user from role
    if (isset($_POST['usr_role_remove'])
        && isset($_POST['usr_role_removename']) && $_POST['usr_role_removename'] !== ''
        && isset($_POST['usr_role_removeuser']) && $_POST['usr_role_removeuser'] !== ''
    ) {
        revoke_role_from_user($_POST['usr_role_removename'], $_POST['usr_role_removeuser']);
    }
}


// deleting a subject is confirmed
if (isset($_POST['confirm_yes']) && isset($_POST['confirm_subject'])) {
    switch ($_POST['confirm_subject']) {
        case 'user':
            if (have_panel_permissions($s_login['user'], 'usr_user', true)
                && isset($s_confirmations['user']['obj'])
                && !empty($s_sysdba_pw)
            ) {
                if (drop_user($s_confirmations['user']['obj'], $s_sysdba_pw)) {
                    unset($users[$s_confirmations['user']['obj']]);
                }
                unset($s_confirmations['user']);
            }
            break;
    }
}

// deleting a subject is canceled
if (isset($_POST['confirm_no']) && isset($_POST['confirm_subject'])) {
    unset($s_confirmations[$_POST['confirm_subject']]);
}

//
// print out all the panels
//
$s_page = 'Users';
$panels = $s_users_panels;

require('./inc/script_end.inc.php');
