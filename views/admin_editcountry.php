<style type="text/css">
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
    <h2>Edit Country</h2>

    <form method="post" action="<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=edit-country'); ?>">
        <?php wp_nonce_field('edit_country_' . $countrydetail['id'], '_wpnonce'); ?>
        
        <!-- Basic Information Section -->
        <div class="form">
            <h3>Basic Information</h3>
            <table class="form-table">
                <tr>
                    <td><label for="country_name">Country:</label></td>
                    <td><input name="country_name" type="text" id="country_name" class="regular-text" value="<?php echo esc_attr($countrydetail['country_name']); ?>" required /></td>
                </tr>
                <tr>
                    <td><label for="country_name_option1">Display option1:</label></td>
                    <td><input name="country_name_option1" type="text" id="country_name_option1" class="regular-text" value="<?php echo esc_attr($countrydetail['country_name_option1'] ?? ''); ?>" /></td>
                </tr>
                <tr>
                    <td><label for="country_name_option2">Display option2:</label></td>
                    <td><input name="country_name_option2" type="text" id="country_name_option2" class="regular-text" value="<?php echo esc_attr($countrydetail['country_name_option2'] ?? ''); ?>" /></td>
                </tr>
            </table>
        </div>

        <!-- Schema/SEO Configuration Section -->
        <div class="schema-section">
            <h3>🔍 Local Business Schema & SEO Settings</h3>
            <p>Configure how this location appears in search engines and Google My Business.</p>
            
            <table class="form-table">
                <tr>
                    <td><label for="schema_enabled">Enable Schema:</label></td>
                    <td>
                        <input type="checkbox" name="schema_enabled" id="schema_enabled" value="1" 
                               <?php checked($countrydetail['schema_enabled'] ?? 1, 1); ?>>
                        <span class="field-help">Output structured data for search engines</span>
                    </td>
                </tr>
                <tr>
                    <td><label for="location_type">Location Type:</label></td>
                    <td>
                        <select name="location_type" id="location_type" class="regular-text" onchange="toggleSchemaFields()">
                            <option value="seo_only" <?php selected($countrydetail['location_type'] ?? 'seo_only', 'seo_only'); ?>>
                                🖼️ SEO Content Only
                            </option>
                            <option value="service_area" <?php selected($countrydetail['location_type'] ?? '', 'service_area'); ?>>
                                🌍 Service Area Business
                            </option>
                            <option value="physical" <?php selected($countrydetail['location_type'] ?? '', 'physical'); ?>>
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
                                <textarea name="business_description" id="business_description_seo" class="large-text" rows="3" placeholder="Educational content about services available in <?php echo esc_attr($countrydetail['country_name']); ?>"><?php echo esc_textarea($countrydetail['business_description'] ?? ''); ?></textarea>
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
                                       value="<?php echo esc_attr($countrydetail['business_name'] ?? ''); ?>" 
                                       placeholder="Your Business Name">
                                <div class="field-help">Your main business name (no location suffix)</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="phone_number_service">Business Phone:</label></td>
                            <td>
                                <input type="tel" name="phone_number" id="phone_number_service" class="regular-text" 
                                       value="<?php echo esc_attr($countrydetail['phone_number'] ?? ''); ?>" 
                                       placeholder="+44-123-456-7890">
                                <div class="field-help">Central business number</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="email_service">Business Email:</label></td>
                            <td>
                                <input type="email" name="email" id="email_service" class="regular-text" 
                                       value="<?php echo esc_attr($countrydetail['email'] ?? ''); ?>" 
                                       placeholder="info@yourbusiness.com">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="service_radius">Service Radius:</label></td>
                            <td>
                                <input type="number" name="service_radius" id="service_radius" class="small-text" 
                                       value="<?php echo esc_attr($countrydetail['service_radius'] ?? ''); ?>" min="0">
                                <span>miles from <?php echo esc_html($countrydetail['country_name']); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_description_service">Service Description:</label></td>
                            <td>
                                <textarea name="business_description" id="business_description_service" class="large-text" rows="3" placeholder="Services we provide in the <?php echo esc_attr($countrydetail['country_name']); ?> area..."><?php echo esc_textarea($countrydetail['business_description'] ?? ''); ?></textarea>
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
                                       value="<?php echo esc_attr($countrydetail['business_name'] ?? ''); ?>" 
                                       placeholder="Your Business Name - <?php echo esc_attr($countrydetail['country_name']); ?>">
                                <div class="field-help">Business name for this specific location</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_type">Business Type:</label></td>
                            <td>
                                <select name="business_type" id="business_type" class="regular-text">
                                    <option value="LocalBusiness">General Local Business</option>
                                    <option value="Restaurant" <?php selected($countrydetail['business_type'] ?? '', 'Restaurant'); ?>>Restaurant</option>
                                    <option value="Store" <?php selected($countrydetail['business_type'] ?? '', 'Store'); ?>>Retail Store</option>
                                    <option value="BeautySalon" <?php selected($countrydetail['business_type'] ?? '', 'BeautySalon'); ?>>Beauty Salon</option>
                                    <option value="Dentist" <?php selected($countrydetail['business_type'] ?? '', 'Dentist'); ?>>Dentist</option>
                                    <option value="Doctor" <?php selected($countrydetail['business_type'] ?? '', 'Doctor'); ?>>Doctor</option>
                                    <option value="Gym" <?php selected($countrydetail['business_type'] ?? '', 'Gym'); ?>>Gym/Fitness</option>
                                    <option value="Hotel" <?php selected($countrydetail['business_type'] ?? '', 'Hotel'); ?>>Hotel</option>
                                    <option value="Lawyer" <?php selected($countrydetail['business_type'] ?? '', 'Lawyer'); ?>>Law Firm</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="street_address">Street Address:</label></td>
                            <td>
                                <input type="text" name="street_address" id="street_address" class="regular-text" 
                                       value="<?php echo esc_attr($countrydetail['street_address'] ?? ''); ?>" 
                                       placeholder="123 Main Street" required>
                                <div class="field-help"><strong>Required for physical locations</strong></div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="postal_code">Postal Code:</label></td>
                            <td>
                                <input type="text" name="postal_code" id="postal_code" class="regular-text" 
                                       value="<?php echo esc_attr($countrydetail['postal_code'] ?? ''); ?>" 
                                       placeholder="SW1A 1AA">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="phone_number_physical">Business Phone:</label></td>
                            <td>
                                <input type="tel" name="phone_number" id="phone_number_physical" class="regular-text" 
                                       value="<?php echo esc_attr($countrydetail['phone_number'] ?? ''); ?>" 
                                       placeholder="+44-123-456-7890">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="email_physical">Business Email:</label></td>
                            <td>
                                <input type="email" name="email" id="email_physical" class="regular-text" 
                                       value="<?php echo esc_attr($countrydetail['email'] ?? ''); ?>" 
                                       placeholder="info@yourbusiness.com">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_hours">Business Hours:</label></td>
                            <td>
                                <textarea name="business_hours" id="business_hours" class="large-text" rows="3" placeholder="Mon-Fri: 9:00-17:00, Sat: 9:00-15:00"><?php echo esc_textarea($countrydetail['business_hours'] ?? ''); ?></textarea>
                                <div class="field-help">Format: Day: HH:MM-HH:MM</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_description_physical">Business Description:</label></td>
                            <td>
                                <textarea name="business_description" id="business_description_physical" class="large-text" rows="3" placeholder="Professional services in <?php echo esc_attr($countrydetail['country_name']); ?>..."><?php echo esc_textarea($countrydetail['business_description'] ?? ''); ?></textarea>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="countryid" value="<?php echo esc_attr($countrydetail['id']); ?>">
        
        <p class="submit">
            <?php submit_button('Update Country & Schema Settings', 'primary', 'submit', false); ?>
        </p>
    </form>
</div>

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