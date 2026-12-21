<?php
if (!defined('VERSION')) { http_response_code(403); exit; }
// File           adm_server.php / FirebirdWebAdmin
// Purpose        displays the gds_lock_print / iblockpr output for the selected database
// Author         Lutz Brueckner <irie@gmx.de>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004, 2005 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

if ($s_connected  &&  count($iblockpr_output) > 0) {
    ?>
<form method="post" action="<?php echo url_session($_SERVER['SCRIPT_NAME']);
    ?>" name="adm_server_form">
<?php echo csrf_field(); ?>
<div style="padding:3px 0px 6px;">
<?php echo htmlspecialchars((string) $server_info, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
</div>
<table class="table table-bordered">
<tr>
  <th>LOCK HEADER BLOCK</th>
</tr>
<tr>
  <td><?php echo nl2br(htmlspecialchars(str_replace(array("<br>\n", '<br>'), "\n", (string) $lock_header), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    ?></td>
</tr>
</table>

<table class="table table-bordered">
<tr>
  <th>&nbsp;</th><th>last sec</th><th>average</th>
</tr>
<?php

    for ($i = 1; $i < count($iblock['names']); ++$i) {
        echo '<tr><td>'.htmlspecialchars((string) $iblock['names'][$i], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</td><td align="right">'
                       .htmlspecialchars((string) $iblock['last'][$i], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</td><td align="right">'
                       .htmlspecialchars((string) $iblock['avg'][$i], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</td></tr>\n";
    }
    ?>
</table>
</form>
<?php

}

?>
