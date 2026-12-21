<?php
if (!defined('VERSION')) { http_response_code(403); exit; }
/*
// File           tb_dropfields.php / FirebirdWebAdmin
// Purpose        html sequence for the tb_dropcols-panel in table.php
// Author         Lutz Brueckner <irie@gmx.de>
//                Valmor Flores <valmorflores@gmail.com>
// Copyright      (c) 2000, 2001, 2002, 2003, 2004 by Lutz Brueckner,
//                published under the terms of the GNU General Public Licence v.2,
//                see file LICENCE for details

*/

if (isset($_POST['drop_cols'])):
?>
  <?php if (!isset($_POST['tb_selected_fields'])){ 
     $message = $tb_strings['SelColDel'];
  } else {
  ?>
   <form method="post" action="<?php echo url_session($_SERVER['SCRIPT_NAME']); ?>" name="tb_dropfields">
<?php echo csrf_field(); ?>
        <h4><?=$tb_strings['DropManyColTitle']?> <?php echo htmlspecialchars($_POST['drop_cols'], ENT_QUOTES, 'UTF-8'); ?></h4>
        <table class="table table-bordered">
            <?php
            // from tb_dropcols_form
            $columns = ($_POST['tb_selected_fields']);
            ?>
            <input type="hidden" name="tb_table_name" value="<?php echo htmlspecialchars($_POST['drop_cols'], ENT_QUOTES, 'UTF-8');?>">
            <?php
            foreach($columns as $col){
               ?>                                            
               <div class="input-group">               
               <input name="tb_checked_fields[]" value="<?php echo htmlspecialchars($col, ENT_QUOTES, 'UTF-8'); ?>"readonly/> </br>
               <?php
            }
            ?>
        </table>
        <?=$MESSAGES['CONFIRM_MANY_COLUMNS_DELETE']?>
        <input type="submit" class="btn btn-success" name="tb_dropfields_doit" value="<?php echo $button_strings['Yes']; ?>" class="bgrp">
        <input type="submit" class="btn btn-danger" name="tb_dropfields_cancel" value="<?php echo $button_strings['Cancel']; ?>" class="bgrp">
    </form>
    <?php } ?>
<?php

endif

?>