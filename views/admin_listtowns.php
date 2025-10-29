<!-- Create a header in the default WordPress 'wrap' container -->
<style type="text/css">
    .form label{width:200px;display: inline-block;}
</style>
<div class="wrap">
    <div id="icon-options-general" class="icon32"><br /></div>
    <h2>Towns <a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=add-town');?>" class="page-title-action">Add New</a> 
    | <a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=upload-town');?>" class="page-title-action">Bulk Upload</a></h2>
    <br>
    <label>Choose county</label>
    <select onchange="changecounty(this);">
        <option value="">choose county</option>
        <?php foreach($county as $c): ?>
        <option value="<?php echo esc_attr($c['id']); ?>" <?php if($countyid == $c['id'])echo 'selected="selected"'; ?>><?php echo esc_html($c['county_name']); ?></option>
        <?php endforeach; ?>
    </select>
    <br><br>
        <table class="wp-list-table widefat fixed striped pages">
            <thead>
            <tr>
                <th class="row-title">Towns</th>
                <th>Slug</th>
                <th>Action</th>
                <th>Lat</th>
                <th>Lng</th>
                
            </tr>
            </thead>
            <tbody>
<?php

if (count($towns) > 0) {
    ?>
    <?php foreach ($towns as $town): ?>
            <tr valign="top">
                <td><?php echo esc_html($town['town_name']); ?> </td>
                <td><?php echo esc_html($town['slug']); ?> </td>
                <td><a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=edit-town&townid=' . absint($town['id'])); ?>">Edit</a> 
                |  <a href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=delete-town&townid=' . absint($town['id'])); ?>" onclick="return deletetown();">Delete</a></td>

                <td><?php echo esc_html($town['latitude']); ?> </td>
                <td><?php echo esc_html($town['longitude']); ?> </td>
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
    function deletetown()
    {
        if(confirm('Are you sure you want to delete this town?')){
            return true;
        }else{
            return false;
        }
    }

    function changecounty(e)
    {
           window.location.href = '<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=list-town&countyid=');?>'+jQuery(e).val();             
    }
</script>
