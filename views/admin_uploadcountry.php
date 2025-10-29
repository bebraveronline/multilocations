<style type="text/css">
    .form label{width:200px;display: inline-block;}
</style>
<div class="wrap">
    <div id="icon-options-general" class="icon32"><br /></div>
    <h2>Upload Country</h2>

	<form method="post" action="<?php echo get_bloginfo('wpurl') . '/wp-admin/admin.php?page=upload-country'; ?>" enctype="multipart/form-data">
		<div class="form">
			<table>
				<tr>
					<td><label for="">Country CSV file:</label></td>
					<td><input name="upload_country" type="file" id="upload_country"  />
					<input type="hidden" name="action" value="upload">
					<?php wp_nonce_field('upload_country_csv', '_wpnonce'); ?>
					</td>
				</tr>
				<tr>
					<td></td>
					<td><?php
			    submit_button('Upload', 'button button-primary button-large', 'submit', false);
			?></td>
				</tr>
			</table>
		</div>
	</form>
</div>