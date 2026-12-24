<?php
declare(strict_types=1);

namespace FirebirdWebAdmin\Database;

/**
 * Pure helpers for Firebird security-database user form parsing, validation,
 * service-API result normalization, and escaped HTML form rendering.
 */
final class UserHelper
{
    /**
     * Extract user creation/modification fields from POST data.
     *
     * @param array<string, mixed> $post
     * @return array{uname: string, password: string, pw_repeat: string, fname: string, mname: string, lname: string}
     */
    public static function parsePostedUserData(array $post): array
    {
        return [
            'uname' => trim((string) ($post['def_user_name'] ?? '')),
            'password' => (string) ($post['def_user_pw'] ?? ''),
            'pw_repeat' => (string) ($post['def_user_pwa'] ?? ''),
            'fname' => trim((string) ($post['def_user_fname'] ?? '')),
            'mname' => trim((string) ($post['def_user_mname'] ?? '')),
            'lname' => trim((string) ($post['def_user_lname'] ?? '')),
        ];
    }

    /**
     * Validate posted user data for creating a new Firebird user.
     *
     * @param array<string, mixed> $udata
     * @param array<string, string> $warnings
     */
    public static function validateCreateUser(array $udata, array $warnings): ?string
    {
        $uname = trim((string) ($udata['uname'] ?? ''));
        $password = (string) ($udata['password'] ?? '');
        $pwRepeat = (string) ($udata['pw_repeat'] ?? '');

        if ($uname === '') {
            return $warnings['UN_REQUIRED'] ?? 'Username is required.';
        }
        if ($password === '') {
            return $warnings['PW_REQUIRED'] ?? 'Password is required.';
        }
        if ($pwRepeat === '' || $pwRepeat !== $password) {
            return $warnings['PW_WRONG_REPEAT'] ?? 'Password repetition does not match.';
        }

        return null;
    }

    /**
     * Validate posted user data for modifying an existing Firebird user.
     *
     * @param array<string, mixed> $udata
     * @param array<string, string> $warnings
     */
    public static function validateModifyUser(array $udata, array $warnings): ?string
    {
        $password = (string) ($udata['password'] ?? '');
        $pwRepeat = (string) ($udata['pw_repeat'] ?? '');

        if ($password !== '' && ($pwRepeat === '' || $pwRepeat !== $password)) {
            return $warnings['PW_WRONG_REPEAT'] ?? 'Password repetition does not match.';
        }

        return null;
    }

    /**
     * Normalize rows returned by fbird_server_info($service, IBASE_SVC_GET_USERS).
     *
     * @param array<mixed> $usersInfo
     * @return array<string, array{FIRST_NAME: string, MIDDLE_NAME: string, LAST_NAME: string}>
     */
    public static function normalizeUsersInfo(array $usersInfo): array
    {
        $users = [];
        foreach ($usersInfo as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $uname = trim((string) ($entry['user_name'] ?? ''));
            if ($uname === '') {
                continue;
            }
            $users[$uname] = [
                'FIRST_NAME' => (string) ($entry['first_name'] ?? ''),
                'MIDDLE_NAME' => (string) ($entry['middle_name'] ?? ''),
                'LAST_NAME' => (string) ($entry['last_name'] ?? ''),
            ];
        }

        return $users;
    }

    /**
     * Render the Bootstrap 5 user creation/modification table with escaped fields.
     *
     * @param array<string, mixed> $udata
     * @param array<string, string> $labels
     */
    public static function renderUserDefinitionForm(
        array $udata,
        string $title,
        array $labels,
        bool $modify = false
    ): string {
        $readonlyAttr = $modify ? ' readonly="readonly"' : '';
        $safeTitle = self::esc($title);
        $safeUname = self::esc((string) ($udata['uname'] ?? ''));
        $safeFname = self::esc((string) ($udata['fname'] ?? ''));
        $safeMname = self::esc((string) ($udata['mname'] ?? ''));
        $safeLname = self::esc((string) ($udata['lname'] ?? ''));

        $lblUName = self::esc($labels['UName'] ?? 'User Name');
        $lblPassword = self::esc($labels['Password'] ?? 'Password');
        $lblRepeatPW = self::esc($labels['RepeatPW'] ?? 'Repeat Password');
        $lblFName = self::esc($labels['FName'] ?? 'First Name');
        $lblMName = self::esc($labels['MName'] ?? 'Middle Name');
        $lblLName = self::esc($labels['LName'] ?? 'Last Name');

        return <<<EOT
<table class="table table-bordered">
  <tr>
    <th colspan="3" align="left">{$safeTitle}</th>
  </tr>
  <tr>
    <td>
      <label for="def_user_name">{$lblUName}</label><br>
      <input type="text" size="20" maxlength="128" class="form-control" id="def_user_name" name="def_user_name" value="{$safeUname}"{$readonlyAttr}>
    </td>
    <td>
      <label for="def_user_pw">{$lblPassword}</label><br>
      <input type="password" size="20" maxlength="31" class="form-control" id="def_user_pw" name="def_user_pw" value="">
    </td>
    <td>
      <label for="def_user_pwa">{$lblRepeatPW}</label><br>
      <input type="password" size="20" maxlength="31" class="form-control" id="def_user_pwa" name="def_user_pwa" value="">
    </td>
  </tr>
  <tr>
    <td>
      <label for="def_user_fname">{$lblFName}</label><br>
      <input type="text" size="20" maxlength="128" class="form-control" id="def_user_fname" name="def_user_fname" value="{$safeFname}">
    </td>
    <td>
      <label for="def_user_mname">{$lblMName}</label><br>
      <input type="text" size="20" maxlength="128" class="form-control" id="def_user_mname" name="def_user_mname" value="{$safeMname}">
    </td>
    <td>
      <label for="def_user_lname">{$lblLName}</label><br>
      <input type="text" size="20" maxlength="128" class="form-control" id="def_user_lname" name="def_user_lname" value="{$safeLname}">
    </td>
  </tr>
</table>

EOT;
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
