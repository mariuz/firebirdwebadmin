<?php if (!defined('VERSION')) { http_response_code(403); exit; } ?>
<p>&nbsp;</p>
<p>&nbsp;</p>
<p>&nbsp;</p>
</div>
</div>
</div>
<footer class="footer">
    <div class="container">
        <table>
            <tr>
                <td>
                    <p class="text-muted">
                        <?php echo date('Y'); ?>
                        -
                        <a href="https://github.com/mariuz/firebirdwebadmin">FirebirdWebAdmin</a>
                        <?php echo VERSION; ?>

                        <button type="button" class="btn btn-outline-secondary btn-sm margin-left-10px" data-bs-toggle="modal"
                                data-bs-target="#userSettings">
                            <?php echo fbwa_icon('cog'); ?>
                            <?php echo $ptitle_strings["usr_cust"]; ?>
                        </button>
                        
                    </p>
                </td>
                <?php
                if (DEBUG === true) {
                    echo "<td width=\"20%\">&nbsp;</td><td><div align=\"left\">\n";

                    show_time_consumption($start_time, microtime());

                    //     echo 'cookie size: '.strlen($_COOKIE[get_customize_cookie_name()])."<br>\n";
                    //     debug_var($_COOKIE[get_customize_cookie_name()]);

                    // display links to display the session, post or get variables
                    $session_url = url_session('./inc/display_variable.php?var=SESSION');
                    echo '<a href="' . $session_url . '" target="_blank">[ Session ]</a>' . "\n";

                    $post_url = url_session('./inc/display_variable.php?var=POST');
                    echo '<a href="' . $post_url . '" target="_blank">[ POST ]</a>' . "\n";

                    $get_url = url_session('./inc/display_variable.php?var=GET');
                    echo '<a href="' . $get_url . '" target="_blank">[ GET ]</a>' . "\n";

                    $kill_url = url_session('./inc/kill_session.php?csrf=' . urlencode(csrf_token()));
                    echo '<a href="' . $kill_url . '">[ kill session ]</a>' . "\n";

                    // Save the contents of $_POST and $_GET in session
                    $s_POST = $_POST;
                    $s_GET = $_GET;

                    echo "</div>\n</td>";
                }
                ?>
            </tr>
        </table>
    </div>

    <!-- User Settings Modal -->
    <div class="modal fade" id="userSettings" tabindex="-1" aria-labelledby="userSettingsLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="settings.php" name="usr_cust_save">
                    <?php echo csrf_field(); ?>
                    <div class="modal-header">
                        <h5 class="modal-title" id="userSettingsLabel"><?php echo $ptitle_strings["usr_cust"]; ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">

                        <?php if (empty($_COOKIE)):
                            echo '<div class="alert alert-danger" role="alert">' . $MESSAGES['COOKIES_NEEDED'] . "</div>";
                        else: ?>
                        <div class="mb-3">
                            <h6><?php echo $usr_strings['Appearance']; ?></h6>
                        </div>
                        <div class="row mb-3">
                            <label for="usr_cust_language"
                                   class="col-sm-4 col-form-label"><?php echo $usr_strings['Language']; ?></label>

                            <div class="col-sm-6">
                                <?php echo get_selectlist('usr_cust_language', get_customize_languages(), $s_cust['language']); ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <h6><?php echo $usr_strings['Attitude']; ?></h6>
                        </div>
                        <div class="row mb-3">
                            <label for="usr_cust_askdel"
                                   class="col-sm-4 col-form-label"><?php echo $usr_strings['AskDel']; ?></label>

                            <div class="col-sm-6">
                                <?php echo get_selectlist('usr_cust_askdel', array($usr_strings['Yes'], $usr_strings['No']), ($s_cust['askdel'] == 1 ? $usr_strings['Yes'] : $usr_strings['No'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <input type="submit" class="btn btn-primary" name="usr_cust_save"
                               value="<?php echo $button_strings['Save']; ?>">
                        <input type="submit" class="btn btn-outline-secondary" name="usr_cust_defaults"
                               value="<?php echo $button_strings['Defaults']; ?>">
                        <button type="button" class="btn btn-outline-secondary"
                                data-bs-dismiss="modal"><?php echo $ptitle_strings["Close"]; ?></button>

                    </div>
                </form>
            </div>
        </div>
    </div>
</footer>
<!--Scripts-->
<script src="./assets/lib/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="./assets/lib/codemirror/codemirror.min.js"></script>

<script src="./assets/lib/codemirror/addon/hint/show-hint.min.js"></script>
<script src="./assets/lib/codemirror/addon/hint/sql-hint.min.js"></script>
<script src="./assets/lib/codemirror/mode/sql/sql.min.js"></script>

<script src="./js/miscellaneous.js" type="text/javascript"></script>
<?php echo js_global_variables()
. js_request_close_panel()
. $js_stack;
?>
</body>
</html>
