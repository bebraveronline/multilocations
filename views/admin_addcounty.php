<link rel="stylesheet" type="text/css" href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-content/plugins/multilocations/css/custom.css'); ?>">
<div class="wrap">
    <div id="icon-options-general" class="icon32"><br /></div>
    <h2>Add County</h2>

  <form method="post" action="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=add-county'); ?>" enctype="multipart/form-data">
    <div class="multi-locations-form">
      <table class="form-table">
          <tr>
              <td><label for="">County:</label></td>
              <td><input name="county_name" type="text" class="text-large" id="county_name" size="100" /></td>
          </tr>
          <tr>
              <td><label for="">Select country:</label></td>
              <td>
                  <select name="country_id" id="country_id">
                      <?php foreach ($countries as $country) : ?>
                      <option value="<?php echo esc_attr($country['id']); ?>"><?php echo esc_html($country['country_name']); ?></option>
                      <?php endforeach; ?>
                  </select>
                  <input type="hidden" name="action" value="add">
                  <?php wp_nonce_field('add_county', '_wpnonce'); ?>
              </td>
              
          </tr>
          <tr>
              <td><label for="">Display option1:</label></td>
              <td><input name="county_name_option1" type="text" class="text-large" id="county_name_option1" size="100" /></td>
          </tr>
          <tr>
              <td><label for="">Display option2:</label></td>
              <td><input name="county_name_option2" type="text" class="text-large" id="county_name_option2" size="100" /></td>
          </tr>
          <tr>
              <td><label for="">Upload Images:</label> </td>
              <td> <input type="file" name="images[]" class="text-large" multiple="">
              </td>
          </tr>
          <tr>
              <td><label for="">Image Description:</label></td>
              <td> <textarea name="img_description" class="text-large" rows="4"></textarea> </td>
          </tr>
          <tr>
              <td colspan="2">
                  <div class="submit-section">
                      <?php submit_button('Add County', 'button button-primary button-large', 'submit', false); ?>
                  </div>
              </td>
          </tr>
      </table>
    </div>
  </form>
</div>

<!-- Removed map and search functionality for cleaner interface -->
    