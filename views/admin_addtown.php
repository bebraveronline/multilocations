<link rel="stylesheet" type="text/css" href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-content/plugins/multilocations/css/custom.css'); ?>">
<div class="wrap">
    <div id="icon-options-general" class="icon32"><br /></div>
    <h2>Add Town</h2>

<form method="post" action="<?php echo admin_url('admin.php?page=add-town'); ?>" enctype="multipart/form-data">
    <div class="multi-locations-form">
         <table class="form-table">
             <tr>
                 <td><label for="">Town:</label></td>
                 <td><input name="town_name" type="text" class="text-large" id="town_name" size="100"  /></td>
             </tr>
             <tr>
                 <td><label for="">Select country:</label></td>
                 <td><select name="country_id" id="country_id" onchange="getcounty(this);">
                <option value="">Select country</option>
                <?php foreach ($countries as $country) : ?>
                <option value="<?php echo esc_attr($country['id']); ?>"><?php echo esc_html($country['country_name']); ?></option>
                <?php endforeach; ?>
            </select></td>
             </tr>
             <tr>
                 <td><label for="">Select county:</label></td>
                 <td>
                    <select name="county_id" id="county_id">
                        <option value="">Choose county</option>
                    </select>
                    
                </td>
             </tr>
             <tr>
                 <td><label for="">Display option1:</label></td>
                 <td><input name="town_name_option1" type="text" class="text-large" id="town_name_option1" size="100"  /></td>
             </tr>
             <tr>
                 <td><label for="">Display option2:</label></td>
                 <td><input name="town_name_option2" type="text" class="text-large" id="town_name_option2" size="100"  /></td>
             </tr>
             
             <tr>
                <td><label for="">Upload Images:</label> </td>
                <td> <input type="file" name="images[]" class="text-large" multiple="">
                </td>
            </tr>
            <tr>
                <td><label for="">Image Description:</label></td>
                <td> <textarea name="img_description" rows="4"></textarea> </td>
            </tr>
            <tr>
                <td colspan="2">
                    <div class="submit-section">
                        <?php submit_button('Add Town', 'button button-primary button-large', 'submit', false);?>
                    </div>
                </td>
            </tr>
         </table>
         <input type="hidden" name="action" class="text-large" value="add">
         <?php wp_nonce_field('add_town', '_wpnonce'); ?>

    </div>
    </form>
</div>    

<script type="text/javascript">
function getcounty(e) {
    jQuery.post("<?php echo esc_url(get_admin_url() . '/admin.php?page=get-county');?>",{countryid:jQuery(e).val()},function(data){
        if(data.status){
            // Clear existing options
            jQuery('#county_id').empty();
            // Add options safely using jQuery methods
            for(var i=0;i<data.county.length;i++){
                var option = jQuery('<option></option>');
                option.val(data.county[i].id);
                option.text(data.county[i].county_name);
                jQuery('#county_id').append(option);
            }
        }else{
            var html = '<option value="">Not available</option>';
            jQuery('#county_id').html(html);
        }   
    },'json')
}  
</script>