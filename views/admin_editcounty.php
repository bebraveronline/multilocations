<link rel="stylesheet" type="text/css" href="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-content/plugins/multilocations/css/custom.css'); ?>">
<style type="text/css">
    img{
        width: 100px;
        height: 100px;
    }
    .form label{width:200px;display: inline-block;}
    .schema-section {
        margin-top: 30px;
        border: 1px solid #ddd;
        padding: 20px;
        background: #f9f9f9;
        border-radius: 5px;
    }
    .schema-type-fields {
        margin-top: 15px;
        padding: 15px;
        border: 1px solid #ccc;
        background: white;
        border-radius: 3px;
    }
    .field-help {
        font-size: 12px;
        color: #666;
        font-style: italic;
    }
    .schema-warning {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        padding: 10px;
        border-radius: 3px;
        margin: 10px 0;
    }
    .schema-success {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        padding: 10px;
        border-radius: 3px;
        margin: 10px 0;
    }
</style>
<div class="wrap">
    <div id="icon-options-general" class="icon32"><br /></div>
    <h2>Edit County</h2>

    <form method="post" action="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=edit-county'); ?>" enctype="multipart/form-data">
        <div class="form">
        <table class="form-table">
            <tr>
                <td><label for="">County:</label></td>
                <td><input name="county_name" type="text" id="county_name" class="text-large" size="100" value="<?php echo esc_attr($countydetail['county_name']); ?>"> </td>
            </tr>
            <tr>
                <td><label for="">Select country:</label></td>
                <td><select name="country_id" id="country_id">
                <?php foreach ($countries as $country) : ?>
                <option value="<?php echo esc_attr($country['id']); ?>" <?php if($countydetail['country_id'] == $country['id'])echo 'selected="selected"'; ?>><?php echo esc_html($country['country_name']); ?></option>
                <?php endforeach; ?>
            </select>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="countyid" value="<?php echo esc_attr($countydetail['id']); ?>">
                <?php wp_nonce_field('edit_county_' . $countydetail['id'], '_wpnonce'); ?>
                </td>
            </tr>
            <tr>
                <td><label for="">Display option1:</label></td>
                <td><input name="county_name_option1" type="text" id="county_name_option1" class="text-large" size="100" value="<?php echo esc_attr($countydetail['county_name_option1']); ?>"> </td>
            </tr>
            <tr>
                <td><label for="">Display option2:</label></td>
                <td><input name="county_name_option2" type="text" id="county_name_option2" class="text-large" size="100" value="<?php echo esc_attr($countydetail['county_name_option2']); ?>"> </td>
            </tr>
            
            <tr>
                <td><label for="">Upload Images:</label> </td>
                <td> <input type="file" name="images[]" multiple="">
 
                </td>
            </tr>
            <tr>
                <td><label for="">Image Description:</label></td>
                <td> <textarea name="img_description" class="text-large" rows="4"></textarea> </td>
            </tr>
        </table>

        <!-- Schema/SEO Configuration Section -->
        <div class="schema-section">
            <h3>🔍 Local Business Schema & SEO Settings</h3>
            <p>Configure how this county appears in search engines and Google My Business.</p>
            
            <table class="form-table">
                <tr>
                    <td><label for="schema_enabled">Enable Schema:</label></td>
                    <td>
                        <input type="checkbox" name="schema_enabled" id="schema_enabled" value="1" 
                               <?php checked($countydetail['schema_enabled'] ?? 1, 1); ?>>
                        <span class="field-help">Output structured data for search engines</span>
                    </td>
                </tr>
                <tr>
                    <td><label for="location_type">Location Type:</label></td>
                    <td>
                        <select name="location_type" id="location_type" class="regular-text" onchange="toggleSchemaFields()">
                            <option value="seo_only" <?php selected($countydetail['location_type'] ?? 'seo_only', 'seo_only'); ?>>
                                🖼️ SEO Content Only
                            </option>
                            <option value="service_area" <?php selected($countydetail['location_type'] ?? '', 'service_area'); ?>>
                                🌍 Service Area Business
                            </option>
                            <option value="physical" <?php selected($countydetail['location_type'] ?? '', 'physical'); ?>>
                                🏢 Physical Business Location
                            </option>
                        </select>
                        <div class="field-help">Choose based on your actual business presence</div>
                    </td>
                </tr>
            </table>

            <!-- Dynamic Fields Based on Location Type -->
            <div id="schema-type-fields" class="schema-type-fields">
                
                <!-- SEO Only Fields -->
                <div id="seo-only-fields" class="location-type-section">
                    <div class="schema-success">
                        <strong>✅ Google Compliant:</strong> Content-focused approach with no business location claims.
                    </div>
                    <table class="form-table">
                        <tr>
                            <td><label for="business_description_seo">Content Description:</label></td>
                            <td>
                                <textarea name="business_description" id="business_description_seo" class="large-text" rows="3" placeholder="Educational content about services available in <?php echo esc_attr($countydetail['county_name']); ?>"><?php echo esc_textarea($countydetail['business_description'] ?? ''); ?></textarea>
                                <div class="field-help">Describe your content/services for this area</div>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Service Area Fields -->
                <div id="service-area-fields" class="location-type-section" style="display: none;">
                    <div class="schema-warning">
                        <strong>⚠️ Compliance:</strong> You serve this area but don't claim a physical presence here.
                    </div>
                    <table class="form-table">
                        <tr>
                            <td><label for="business_name_service">Business Name:</label></td>
                            <td>
                                <input type="text" name="business_name" id="business_name_service" class="regular-text" 
                                       value="<?php echo esc_attr($countydetail['business_name'] ?? ''); ?>" 
                                       placeholder="Your Business Name">
                                <div class="field-help">Your main business name (no location suffix)</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="phone_number_service">Business Phone:</label></td>
                            <td>
                                <input type="tel" name="phone_number" id="phone_number_service" class="regular-text" 
                                       value="<?php echo esc_attr($countydetail['phone_number'] ?? ''); ?>" 
                                       placeholder="+44-123-456-7890">
                                <div class="field-help">Central business number</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="email_service">Business Email:</label></td>
                            <td>
                                <input type="email" name="email" id="email_service" class="regular-text" 
                                       value="<?php echo esc_attr($countydetail['email'] ?? ''); ?>" 
                                       placeholder="info@yourbusiness.com">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="service_radius">Service Radius:</label></td>
                            <td>
                                <input type="number" name="service_radius" id="service_radius" class="small-text" 
                                       value="<?php echo esc_attr($countydetail['service_radius'] ?? ''); ?>" min="0">
                                <span>miles from <?php echo esc_html($countydetail['county_name']); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_description_service">Service Description:</label></td>
                            <td>
                                <textarea name="business_description" id="business_description_service" class="large-text" rows="3" placeholder="Services we provide in the <?php echo esc_attr($countydetail['county_name']); ?> area..."><?php echo esc_textarea($countydetail['business_description'] ?? ''); ?></textarea>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Physical Location Fields -->
                <div id="physical-fields" class="location-type-section" style="display: none;">
                    <div class="schema-success">
                        <strong>✅ Physical Location:</strong> You have a real business address visitors can find.
                    </div>
                    <table class="form-table">
                        <tr>
                            <td><label for="business_name_physical">Business Name:</label></td>
                            <td>
                                <input type="text" name="business_name" id="business_name_physical" class="regular-text" 
                                       value="<?php echo esc_attr($countydetail['business_name'] ?? ''); ?>" 
                                       placeholder="Your Business Name - <?php echo esc_attr($countydetail['county_name']); ?>">
                                <div class="field-help">Business name for this specific location</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_type">Business Type:</label></td>
                            <td>
                                <select name="business_type" id="business_type" class="regular-text">
                                    <option value="LocalBusiness">General Local Business</option>
                                    <option value="Restaurant" <?php selected($countydetail['business_type'] ?? '', 'Restaurant'); ?>>Restaurant</option>
                                    <option value="Store" <?php selected($countydetail['business_type'] ?? '', 'Store'); ?>>Retail Store</option>
                                    <option value="BeautySalon" <?php selected($countydetail['business_type'] ?? '', 'BeautySalon'); ?>>Beauty Salon</option>
                                    <option value="Dentist" <?php selected($countydetail['business_type'] ?? '', 'Dentist'); ?>>Dentist</option>
                                    <option value="Doctor" <?php selected($countydetail['business_type'] ?? '', 'Doctor'); ?>>Doctor</option>
                                    <option value="Gym" <?php selected($countydetail['business_type'] ?? '', 'Gym'); ?>>Gym/Fitness</option>
                                    <option value="Hotel" <?php selected($countydetail['business_type'] ?? '', 'Hotel'); ?>>Hotel</option>
                                    <option value="Lawyer" <?php selected($countydetail['business_type'] ?? '', 'Lawyer'); ?>>Law Firm</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="street_address">Street Address:</label></td>
                            <td>
                                <input type="text" name="street_address" id="street_address" class="regular-text" 
                                       value="<?php echo esc_attr($countydetail['street_address'] ?? ''); ?>" 
                                       placeholder="123 Main Street" required>
                                <div class="field-help"><strong>Required for physical locations</strong></div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="postal_code">Postal Code:</label></td>
                            <td>
                                <input type="text" name="postal_code" id="postal_code" class="regular-text" 
                                       value="<?php echo esc_attr($countydetail['postal_code'] ?? ''); ?>" 
                                       placeholder="SW1A 1AA">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="phone_number_physical">Business Phone:</label></td>
                            <td>
                                <input type="tel" name="phone_number" id="phone_number_physical" class="regular-text" 
                                       value="<?php echo esc_attr($countydetail['phone_number'] ?? ''); ?>" 
                                       placeholder="+44-123-456-7890">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="email_physical">Business Email:</label></td>
                            <td>
                                <input type="email" name="email" id="email_physical" class="regular-text" 
                                       value="<?php echo esc_attr($countydetail['email'] ?? ''); ?>" 
                                       placeholder="info@yourbusiness.com">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_hours">Business Hours:</label></td>
                            <td>
                                <textarea name="business_hours" id="business_hours" class="large-text" rows="3" placeholder="Mon-Fri: 9:00-17:00, Sat: 9:00-15:00"><?php echo esc_textarea($countydetail['business_hours'] ?? ''); ?></textarea>
                                <div class="field-help">Format: Day: HH:MM-HH:MM</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_description_physical">Business Description:</label></td>
                            <td>
                                <textarea name="business_description" id="business_description_physical" class="large-text" rows="3" placeholder="Professional services in <?php echo esc_attr($countydetail['county_name']); ?>..."><?php echo esc_textarea($countydetail['business_description'] ?? ''); ?></textarea>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        </div>
        
        <p class="submit">
            <?php submit_button('Update County & Schema Settings', 'primary', 'submit', false); ?>
        </p>
    </form>

<script>
function toggleSchemaFields() {
    const locationType = document.getElementById('location_type').value;
    
    // Hide all sections
    document.querySelectorAll('.location-type-section').forEach(section => {
        section.style.display = 'none';
    });
    
    // Show relevant section
    switch(locationType) {
        case 'seo_only':
            document.getElementById('seo-only-fields').style.display = 'block';
            break;
        case 'service_area':
            document.getElementById('service-area-fields').style.display = 'block';
            break;
        case 'physical':
            document.getElementById('physical-fields').style.display = 'block';
            break;
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleSchemaFields();
});
</script>
</div>


<table style="width: 50%" class="wp-list-table widefat fixed striped posts">
          <thead>
              <tr>
                <th> Image </th>
                <th> Image - Shortcode</th>
                <th> Image Name</th>
                <th> Action</th>
              </tr>
          </thead>
          <tbody>
              <?php foreach ($countyimages as $image) : ?>
                <tr>
                    <td><img src="<?php echo esc_url($image['file_path']); ?>">  </td>
                    <td> [locationimage id="<?php echo esc_attr($image['id']); ?>" ] </td>    
                    <td>   <?php echo esc_html($image['file_name']); ?> </td>
                    <td> <button class="del_pic" data-id="<?php echo esc_attr($image['id']); ?>">Remove <i class="fa-remove"></i> </button> </td>
                </tr>
              <?php endforeach; ?>
          </tbody>
           
  </table>


<script>

    jQuery( ".del_pic" ).click(function() {
      var image_id = jQuery(this).data('id');
      console.log(image_id);
        jQuery.ajax({
          type: "POST",
          url: "<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=edit-county'); ?>",
          data: {
            del_image : image_id,
            _wpnonce: '<?php echo wp_create_nonce('delete_county_image'); ?>'
          },
          cache: false,
          success: function(data){
             location.reload();
          }
        });
    });

</script>