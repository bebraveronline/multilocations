<!-- Create a header in the default WordPress 'wrap' container -->
<style type="text/css">
    .form label{width:200px;display: inline-block;}
</style>
<div class="wrap">
    <div id="icon-options-general" class="icon32"><br /></div>
    <h2>County  <a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=add-county');?>" class="page-title-action">Add New</a>  | <a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=upload-county');?>" class="page-title-action">Bulk Upload</a></h2>
    <br>
    <label>Choose country</label>
    <select onchange="changecountry(this);">
        <option value="">Choose country</option>
        <?php foreach($country as $c): ?>
        <option value="<?php echo esc_attr($c['id']); ?>" <?php if($countryid == $c['id'])echo 'selected="selected"'; ?>><?php echo esc_html($c['country_name']); ?></option>
        <?php endforeach;  ?>
    </select>    
    <br><br>
        <table class="wp-list-table widefat fixed striped pages">
            <thead>
            <tr>
                <th class="row-title">County</th>
                <th>Slug</th>
                <th>Action</th>
                <th>Lat</th>
                <th>Lng</th>

            </tr>
            </thead>
                <tbody>
                    <?php

                    if (count($counties) > 0) {?>

                        <?php foreach ($counties as $county): ?>
                                <tr valign="top">
                                    <td><?php echo esc_html($county['county_name']); ?> </td>
                                    <td><?php echo esc_html($county['slug']); ?> </td>
                                    <td><a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=edit-county&countyid=' . absint($county['id'])); ?>">Edit</a> |  <a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=delete-county&countyid=' . absint($county['id'])); ?>" onclick="return deleteCounty();">Delete</a></td>
                                    <td><?php echo esc_html($county['latitude']); ?></td>
                                    <td><?php echo esc_html($county['longitude']); ?></td>
                                </tr>
                         <?php endforeach;?>
                        <?php
                    }
                    ?>
                </tbody>
        </table>  
<br/>
<br/>
<script type="text/javascript">
    function deleteCounty(){
        if(confirm('Are you sure you want to delete this county?')){
            return true;
        }else{
            return false;
        }
    }
    function changecountry(e)
    {
        window.location.href = '<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=list-county&countryid=');?>'+jQuery(e).val();
    }
</script>