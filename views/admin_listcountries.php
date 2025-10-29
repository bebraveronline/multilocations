<!-- Create a header in the default WordPress 'wrap' container -->
<style type="text/css">
    .form label{width:200px;display: inline-block;}
</style>
<div class="wrap">
    <div id="icon-options-general" class="icon32"><br /></div>
    <h2>Countries<a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=add-country');?>" class="page-title-action">Add New</a></h2>
    <br>
    <br>
    
        <table class="wp-list-table widefat fixed striped posts">
            <thead>
            <tr>
                <th class="row-title">ID</th>
                <th class="row-title">Country name</th>
                <th>Slug</th>
                <th>Action</th>
                <th>Lat</th>
                <th>Lng</th>
            </tr>
            </thead>
            <tbody>
                <?php

                if (count($countries) > 0) {?>

                    <?php foreach ($countries as $country): ?>
                            <tr valign="top">
                                <td><?php echo esc_html($country['id']); ?> </td>
                                <td><?php echo esc_html($country['country_name']); ?> </td>
                                <td><?php echo esc_html($country['slug']); ?> </td>
                                <td><a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=edit-country&countryid=' . absint($country['id'])); ?>">Edit</a> |  <a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=delete-country&countryid=' . absint($country['id'])); ?>" onclick="return deleteCountry();">Delete</a></td>
                                <td><?php echo esc_html($country['latitude']); ?></td>
                                <td><?php echo esc_html($country['longitude']); ?></td>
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
    function deleteCountry(){
        if(confirm('Are you sure you want to delete this country?')){
            return true;
        }else{
            return false;
        }
    }
</script>
