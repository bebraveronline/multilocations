<style type="text/css">
    .form label{width:200px;display: inline-block;}
</style>
<div class="wrap">
    <div id="icon-options-general" class="icon32"><br /></div>
    <h2>Add Country</h2>

    <form method="post" action="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=add-country'); ?>" enctype="multipart/form-data">
        <div class="form">
            <table>
                <tr>
                    <td><label for="">Country:</label></td>
                    <td><input name="country_name" type="text" class="text-large" id="country_name"  />
                        <input type="hidden" name="action" value="add">
                        <?php wp_nonce_field('add_country', '_wpnonce'); ?>
                    </td>
                </tr>
                <tr>
                    <td><label for="">Display option1:</label></td>
                    <td><input name="country_name_option1" type="text" class="text-large" id="country_name_option1"  />
                    </td>
                </tr>
                <tr>
                    <td><label for="">Display option2:</label></td>
                    <td><input name="country_name_option2" type="text" class="text-large" id="country_name_option2"  />
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td><?php
                submit_button('Add', 'button button-primary button-large', 'submit', false);
            ?></td>
                </tr>
                
            </table>
        </div>
    </form>
</div>    
