<?php
// File           users.inc.php / FirebirdWebAdmin
// Purpose        functions working with users, included from user.php
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000-2006 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details


//
// get an array with the users information from the security database
//
function get_user()
{
    global $s_login;

    if (($service = fbird_service_attach($s_login['host'], $s_login['user'], $s_login['password'])) != false) {
        try {
            $users_info = fbird_server_info($service, IBASE_SVC_GET_USERS);
        } finally {
            fbird_service_detach($service);
        }
        if (!is_array($users_info)) {
            $GLOBALS['fb_error'] = fbird_errmsg();

            return false;
        }

        return \FirebirdWebAdmin\Database\UserHelper::normalizeUsersInfo($users_info);
    }

    $GLOBALS['fb_error'] = fbird_errmsg();

    return false;
}

//
// create the user from the values posted by the user-form
//
function create_user($udata, $s_sysdba_pw)
{
    global $s_login, $fb_error, $warning, $WARNINGS;

    $validationError = \FirebirdWebAdmin\Database\UserHelper::validateCreateUser(
        is_array($udata) ? $udata : array(),
        is_array($WARNINGS) ? $WARNINGS : array()
    );
    if ($validationError !== null) {
        $warning = $validationError;

        return false;
    }

    if (($service = fbird_service_attach($s_login['host'], 'SYSDBA', $s_sysdba_pw)) == false) {
        $fb_error = fbird_errmsg();

        return false;
    }

    try {
        if (false == fbird_add_user($service, $udata['uname'], $udata['password'], $udata['fname'], $udata['mname'], $udata['lname'])) {
            $err = fbird_errmsg();
            $fb_error = ($err !== false && $err !== '') ? $err : 'Creating user failed!';
        }
    } finally {
        fbird_service_detach($service);
    }

    return empty($fb_error);
}

//
// modify the user $uname according the values posted by the user-form
//
function modify_user($udata, $s_sysdba_pw)
{
    global $s_login, $fb_error, $WARNINGS, $warning;

    $validationError = \FirebirdWebAdmin\Database\UserHelper::validateModifyUser(
        is_array($udata) ? $udata : array(),
        is_array($WARNINGS) ? $WARNINGS : array()
    );
    if ($validationError !== null) {
        $warning = $validationError;

        return false;
    }

    if (($service = fbird_service_attach($s_login['host'], 'SYSDBA', $s_sysdba_pw)) == false) {
        $fb_error = fbird_errmsg();

        return false;
    }

    try {
        if (false == fbird_modify_user($service, $udata['uname'], $udata['password'], $udata['fname'], $udata['mname'], $udata['lname'])) {
            $err = fbird_errmsg();
            $fb_error = ($err !== false && $err !== '') ? $err : 'Modifying user failed!';
        }
    } finally {
        fbird_service_detach($service);
    }

    return empty($fb_error);
}

//
// remove the user $uname
//
function drop_user($uname, $s_sysdba_pw)
{
    global $s_login, $fb_error;

    if (($service = fbird_service_attach($s_login['host'], 'SYSDBA', $s_sysdba_pw)) == false) {
        $fb_error = fbird_errmsg();

        return false;
    }

    try {
        if (fbird_delete_user($service, $uname) == false) {
            $fb_error = fbird_errmsg();
        }
    } finally {
        fbird_service_detach($service);
    }

    return empty($fb_error);
}

//
// return a html-table with a form to define/modify a user
//
// Variables:  $udata  user field values
//             $title  headline-string for the table
function user_definition($udata, $title, $modify = false)
{
    global $usr_strings;

    return \FirebirdWebAdmin\Database\UserHelper::renderUserDefinitionForm(
        is_array($udata) ? $udata : array(),
        (string) $title,
        is_array($usr_strings) ? $usr_strings : array(),
        (bool) $modify
    );
}

//
// return an array filled with the data posted by the userdefinition_form
//
function get_posted_user_data()
{
    return \FirebirdWebAdmin\Database\UserHelper::parsePostedUserData($_POST);
}
