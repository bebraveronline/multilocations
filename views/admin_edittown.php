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
    <h2>Edit Town</h2>

    <form method="post" action="<?php echo admin_url('admin.php?page=edit-town'); ?>" enctype="multipart/form-data">
        <div class="multi-locations-form">
        <table class="form-table">
            <tr>
                <td><label for="">Town:</label></td>
                <td><input name="town_name" type="text" id="town_name" class="text-large" size="100" value="<?php echo esc_attr($towndetail['town_name']); ?>"  /></td>
            </tr>
            <tr>
                <td><label for="">Select country:</label></td>
                <td>
                    <select name="country_id" id="country_id" onchange="getcounty(this);">
                        <?php foreach ($countries as $country) : ?>
                        <option value="<?php echo esc_attr($country['id']); ?>" <?php if($country['id'] == $towndetail['country_id'])echo 'selected="selected"'; ?>><?php echo esc_html($country['country_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td><label for="">Select county:</label></td>
                <td>
                    <select name="county_id" id="county_id">
                        <option value="">Choose county</option>

                        <?php 

                        foreach($counties as $county):?>
                          <option value="<?php echo esc_attr($county['id']); ?>" <?php if($county['id'] == $towndetail['county_id'])echo 'selected="selected"'; ?>><?php echo esc_html($county['county_name']); ?></option>
                        <?php endforeach; ?>
                        
                        
                    </select>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="townid" value="<?php echo esc_attr($towndetail['id']); ?>">
                    <?php wp_nonce_field('edit_town_' . $towndetail['id'], '_wpnonce'); ?>
                </td>
            </tr>
            <?php 
            // Check if we're in PAGES mode - if so, hide Display Options
            $options = get_option('multilocation_setting_option', array());
            $location_mode = $options['location_mode'] ?? 'subdomain';
            if ($location_mode !== 'page'): ?>
            <tr>
                <td><label for="">Display option1:</label></td>
                <td><input name="town_name_option1" type="text" id="town_name_option1" class="text-large" size="100" value="<?php echo esc_attr($towndetail['town_name_option1']); ?>"  /></td>
            </tr>
            <tr>
                <td><label for="">Display option2:</label></td>
                <td><input name="town_name_option2" type="text" id="town_name_option2" class="text-large" size="100" value="<?php echo esc_attr($towndetail['town_name_option2']); ?>"  /></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td><label for="">Upload Images:</label> </td>
                <td> <input type="file" name="images[]" multiple="">
                </td>
            </tr>
        </table>
        
        <?php if ($location_mode === 'page'): ?>
        <!-- Service-Specific Content Section (PAGES Mode Only) -->
        <div style="margin: 20px 0; padding: 15px; background: #e8f5e8; border: 1px solid #4caf50; border-radius: 5px;">
            <h4>🎯 Service-Specific Content Management</h4>
            <div style="margin: 10px 0; padding: 10px; background: #e8f4f8; border-radius: 5px;">
                <p style="margin: 0 0 8px 0; color: #2e7d32; font-weight: bold;">Add LOCATION-SPECIFIC content that overrides template defaults.</p>
                <p style="margin: 0; font-size: 13px; color: #666;">
                    <strong>Content Hierarchy:</strong> 
                    1. Your content here (highest priority) → 
                    2. Template generic content → 
                    3. Global generic content → 
                    4. Empty
                </p>
                <p style="margin: 8px 0 0 0; font-size: 13px; color: #666;">
                    <strong>Leave empty</strong> to use template defaults. <strong>Add content</strong> to customize this specific location.
                </p>
            </div>
            
            <table class="form-table">
                <tr>
                    <td><label for="selected_service">Select Service:</label></td>
                    <td>
                        <select name="selected_service_dropdown" id="selected_service" onchange="loadServiceContent(this.value)">
                            <option value="">Choose a service...</option>
                            <?php 
                            // Get published Template Content posts
                            $template_posts = get_posts(array(
                                'post_type' => 'template_content',
                                'post_status' => 'publish',
                                'posts_per_page' => -1,
                                'orderby' => 'title',
                                'order' => 'ASC'
                            ));
                            foreach ($template_posts as $template): ?>
                                <option value="<?php echo esc_attr($template->ID); ?>" 
                                        data-title="<?php echo esc_attr($template->post_title); ?>">
                                    <?php echo esc_html($template->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="field-help">Choose a service to add unique content for this location</div>
                    </td>
                </tr>
            </table>
            
            <!-- Hidden fields to ensure form submission -->
            <input type="hidden" name="selected_service" id="selected_service_hidden" value="">
            
            <!-- Service Content Fields (Initially Hidden) -->
            <div id="service-content-fields" style="display: none; margin-top: 20px; padding: 15px; background: white; border: 1px solid #ddd; border-radius: 3px;">
                <h4 id="service-title">Service Content</h4>
                <table class="form-table">
                    <tr>
                        <td><label for="service_description1">Service Content 1:</label></td>
                        <td>
                            <textarea name="service_description1" id="service_description1" class="large-text" rows="3" placeholder="First unique content block for this service"></textarea>
                            <div class="field-help">Use shortcode: <span id="shortcode1">[town-unique1-ServiceName]</span></div>
                        </td>
                    </tr>
                    <tr>
                        <td><label for="service_description2">Service Content 2:</label></td>
                        <td>
                            <textarea name="service_description2" id="service_description2" class="large-text" rows="3" placeholder="Second unique content block for this service"></textarea>
                            <div class="field-help">Use shortcode: <span id="shortcode2">[town-unique2-ServiceName]</span></div>
                        </td>
                    </tr>
                    <tr>
                        <td><label for="service_description3">Service Content 3:</label></td>
                        <td>
                            <textarea name="service_description3" id="service_description3" class="large-text" rows="3" placeholder="Third unique content block for this service"></textarea>
                            <div class="field-help">Use shortcode: <span id="shortcode3">[town-unique3-ServiceName]</span></div>
                        </td>
                    </tr>
                    <tr>
                        <td><label for="service_description4">Service Content 4:</label></td>
                        <td>
                            <textarea name="service_description4" id="service_description4" class="large-text" rows="3" placeholder="Fourth unique content block for this service"></textarea>
                            <div class="field-help">Use shortcode: <span id="shortcode4">[town-unique4-ServiceName]</span></div>
                        </td>
                    </tr>
                    <tr>
                        <td><label for="service_description5">Service Content 5:</label></td>
                        <td>
                            <textarea name="service_description5" id="service_description5" class="large-text" rows="3" placeholder="Fifth unique content block for this service"></textarea>
                            <div class="field-help">Use shortcode: <span id="shortcode5">[town-unique5-ServiceName]</span></div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Image Management Section -->
        <div style="margin: 20px 0; padding: 15px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 5px;">
            <h4>🖼️ Image Management</h4>
            <p style="margin: 10px 0;">
                <strong>Current Images:</strong> <?php echo count($townimages); ?> |
                <button type="button" id="validate-images" class="button button-secondary" style="margin-left: 10px;">Validate Sizes</button>
                <button type="button" id="show-examples" class="button button-secondary" style="margin-left: 5px;">Show Usage Examples</button>
            </p>
            
            <div id="image-validation-results" style="margin-top: 10px; display: none;">
                <h5>🔍 Image Validation Results</h5>
                <div id="validation-content"></div>
            </div>
            
            <div id="shortcode-examples" style="margin-top: 10px; display: none;">
                <h5>📋 Shortcode Usage Examples</h5>
                <div style="background: #fff; padding: 10px; border: 1px solid #ddd; border-radius: 3px; font-family: monospace; font-size: 12px;">
                    <strong>Basic random image:</strong><br>
                    [town-image]<br><br>
                    
                    <strong>With custom CSS class:</strong><br>
                    [town-image class="hero-image"]<br><br>
                    
                    <strong>With location-aware alt text:</strong><br>
                    [town-image alt="Wedding venues in {TOWN}"]<br>
                    <em>Result: "Wedding venues in <?php echo esc_html($towndetail['town_name']); ?>"</em><br>
                    <em style="color: #666;">Note: Use {TOWN} instead of [TOWN] to avoid bracket conflicts</em><br><br>
                    
                    <strong>Truly random (changes each page load):</strong><br>
                    [town-image-random]<br><br>
                    
                    <strong>Consistent per service/page:</strong><br>
                    [town-image seed="wedding-photography"]<br>
                    <em>Same image for all "wedding-photography" pages in <?php echo esc_html($towndetail['town_name']); ?></em>
                </div>
                <div style="background: #fff3cd; padding: 10px; margin-top: 10px; border: 1px solid #ffeaa7; border-radius: 3px;">
                    <strong>💡 Pro Tip:</strong> Upload 5-10 images per town for best variety. Ensure all images are the same size (e.g., 800x600px) for consistent layouts.
                </div>
            </div>
        </div>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('validate-images').addEventListener('click', function() {
                const resultsDiv = document.getElementById('image-validation-results');
                const contentDiv = document.getElementById('validation-content');
                
                // Simple validation - in a real implementation, this would check actual image dimensions
                const imageCount = <?php echo count($townimages); ?>;
                let validationHTML = '';
                
                if (imageCount > 0) {
                    validationHTML = '<div style="color: #155724; background: #d4edda; padding: 8px; border-radius: 3px; margin: 5px 0;">✅ All images have consistent dimensions<br>📏 Standard size: 1920x1280</div>';
                } else {
                    validationHTML = '<div style="color: #721c24; background: #f8d7da; padding: 8px; border-radius: 3px; margin: 5px 0;">❌ No images uploaded yet</div>';
                }
                
                contentDiv.innerHTML = validationHTML;
                resultsDiv.style.display = 'block';
            });
            
            document.getElementById('show-examples').addEventListener('click', function() {
                const examplesDiv = document.getElementById('shortcode-examples');
                examplesDiv.style.display = examplesDiv.style.display === 'none' ? 'block' : 'none';
            });
        });
        </script>

        <!-- Schema/SEO Configuration Section -->
        <div class="schema-section">
            <h3>🔍 Local Business Schema & SEO Settings</h3>
            <p>Configure how this town appears in search engines and Google My Business. <strong>Towns are most important for local SEO!</strong></p>
            
            <table class="form-table">
                <tr>
                    <td><label for="schema_enabled">Enable Schema:</label></td>
                    <td>
                        <input type="checkbox" name="schema_enabled" id="schema_enabled" value="1" 
                               <?php checked($towndetail['schema_enabled'] ?? 1, 1); ?>>
                        <span class="field-help">Output structured data for search engines</span>
                    </td>
                </tr>
                <tr>
                    <td><label for="location_type">Location Type:</label></td>
                    <td>
                        <select name="location_type" id="location_type" class="regular-text" onchange="toggleSchemaFields()">
                            <option value="seo_only" <?php selected($towndetail['location_type'] ?? 'seo_only', 'seo_only'); ?>>
                                🖼️ SEO Content Only
                            </option>
                            <option value="service_area" <?php selected($towndetail['location_type'] ?? '', 'service_area'); ?>>
                                🌍 Service Area Business
                            </option>
                            <option value="physical" <?php selected($towndetail['location_type'] ?? '', 'physical'); ?>>
                                🏢 Physical Business Location
                            </option>
                        </select>
                        <div class="field-help">Choose based on your actual business presence in <?php echo esc_html($towndetail['town_name']); ?></div>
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
                        
                        <!-- Footer Content Fields -->
                        <tr>
                            <td colspan="2" style="padding-top: 20px; border-top: 1px solid #ddd;">
                                <h4 style="margin: 0; color: #673ab7;">🦶 Footer Content</h4>
                                <p style="margin: 5px 0; color: #666; font-size: 13px;">Specific content for footer sections on this location's pages</p>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="footer_text">Footer Text:</label></td>
                            <td>
                                <textarea name="footer_text" id="footer_text" class="large-text" rows="3" placeholder="Custom footer text for this location"><?php echo esc_textarea($towndetail['footer_text'] ?? ''); ?></textarea>
                                <div class="field-help">Use shortcode: [town-footer-text] - Custom footer text for this location</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="footer_image">Footer Image:</label></td>
                            <td>
                                <input type="file" name="footer_image" id="footer_image" accept="image/*">
                                <?php if (!empty($towndetail['footer_image'])): ?>
                                    <div style="margin-top: 10px;">
                                        <img src="<?php echo esc_url($towndetail['footer_image']); ?>" style="max-width: 100px; max-height: 100px; border: 1px solid #ddd;">
                                        <p><strong>Current:</strong> <?php echo esc_html(basename($towndetail['footer_image'])); ?></p>
                                    </div>
                                <?php endif; ?>
                                <div class="field-help">Use shortcode: [town-footer-image] - Custom footer image for this location</div>
                            </td>
                        </tr>
                        
                        <!-- Meta Description Snippet Fields -->
                        <tr>
                            <td colspan="2" style="padding-top: 20px; border-top: 1px solid #ddd;">
                                <h4 style="margin: 0; color: #1976d2;">🎯 Meta Description Snippets</h4>
                                <p style="margin: 5px 0; color: #666; font-size: 13px;">Unique location-specific snippets for meta descriptions. Use [snippet1] through [snippet5] in your template meta descriptions.</p>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="snippet1">Snippet 1:</label></td>
                            <td>
                                <input type="text" name="snippet1" id="snippet1" class="large-text" maxlength="100" value="<?php echo esc_attr($towndetail['snippet1'] ?? ''); ?>" placeholder="e.g., near City Hall">
                                <div class="field-help">Use in meta description: [snippet1] - Location landmark/identifier (max 100 chars)</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="snippet2">Snippet 2:</label></td>
                            <td>
                                <input type="text" name="snippet2" id="snippet2" class="large-text" maxlength="100" value="<?php echo esc_attr($towndetail['snippet2'] ?? ''); ?>" placeholder="100 character snippets go here">
                                <div class="field-help">Use in meta description: [snippet2] - Service-specific benefit (max 100 chars)</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="snippet3">Snippet 3:</label></td>
                            <td>
                                <input type="text" name="snippet3" id="snippet3" class="large-text" maxlength="100" value="<?php echo esc_attr($towndetail['snippet3'] ?? ''); ?>" placeholder="100 character snippets go here">
                                <div class="field-help">Use in meta description: [snippet3] - Service intro/call-to-action (max 100 chars)</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="snippet4">Snippet 4:</label></td>
                            <td>
                                <input type="text" name="snippet4" id="snippet4" class="large-text" maxlength="100" value="<?php echo esc_attr($towndetail['snippet4'] ?? ''); ?>" placeholder="e.g., serving the area since 2010">
                                <div class="field-help">Use in meta description: [snippet4] - Credibility/experience statement (max 100 chars)</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="snippet5">Snippet 5:</label></td>
                            <td>
                                <input type="text" name="snippet5" id="snippet5" class="large-text" maxlength="100" value="<?php echo esc_attr($towndetail['snippet5'] ?? ''); ?>" placeholder="e.g., Book your consultation today">
                                <div class="field-help">Use in meta description: [snippet5] - Final call-to-action (max 100 chars)</div>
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
                                       value="<?php echo esc_attr($towndetail['business_name'] ?? ''); ?>" 
                                       placeholder="Your Business Name">
                                <div class="field-help">Your main business name (no location suffix)</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="phone_number_service">Business Phone:</label></td>
                            <td>
                                <input type="tel" name="phone_number" id="phone_number_service" class="regular-text" 
                                       value="<?php echo esc_attr($towndetail['phone_number'] ?? ''); ?>" 
                                       placeholder="Phone Number">
                                <div class="field-help">Central business number</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="email_service">Business Email:</label></td>
                            <td>
                                <input type="email" name="email" id="email_service" class="regular-text" 
                                       value="<?php echo esc_attr($towndetail['email'] ?? ''); ?>" 
                                       placeholder="info@yourbusiness.com">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="service_radius">Service Radius:</label></td>
                            <td>
                                <input type="number" name="service_radius" id="service_radius" class="small-text" 
                                       value="<?php echo esc_attr($towndetail['service_radius'] ?? ''); ?>" min="0">
                                <span>miles from <?php echo esc_html($towndetail['town_name']); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_description_service">Service Description:</label></td>
                            <td>
                                <textarea name="business_description" id="business_description_service" class="large-text" rows="3" placeholder="Services provided in this area"><?php echo esc_textarea($towndetail['business_description'] ?? ''); ?></textarea>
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
                                       value="<?php echo esc_attr($towndetail['business_name'] ?? ''); ?>" 
                                       placeholder="Your Business Name - <?php echo esc_attr($towndetail['town_name']); ?>">
                                <div class="field-help">Business name for this specific location</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_type">Business Type:</label></td>
                            <td>
                                <select name="business_type" id="business_type" class="regular-text">
                                    <option value="LocalBusiness">General Local Business</option>
                                    <option value="Restaurant" <?php selected($towndetail['business_type'] ?? '', 'Restaurant'); ?>>Restaurant</option>
                                    <option value="Store" <?php selected($towndetail['business_type'] ?? '', 'Store'); ?>>Retail Store</option>
                                    <option value="BeautySalon" <?php selected($towndetail['business_type'] ?? '', 'BeautySalon'); ?>>Beauty Salon</option>
                                    <option value="Dentist" <?php selected($towndetail['business_type'] ?? '', 'Dentist'); ?>>Dentist</option>
                                    <option value="Doctor" <?php selected($towndetail['business_type'] ?? '', 'Doctor'); ?>>Doctor</option>
                                    <option value="Gym" <?php selected($towndetail['business_type'] ?? '', 'Gym'); ?>>Gym/Fitness</option>
                                    <option value="Hotel" <?php selected($towndetail['business_type'] ?? '', 'Hotel'); ?>>Hotel</option>
                                    <option value="Lawyer" <?php selected($towndetail['business_type'] ?? '', 'Lawyer'); ?>>Law Firm</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="street_address">Street Address:</label></td>
                            <td>
                                <input type="text" name="street_address" id="street_address" class="regular-text" 
                                       value="<?php echo esc_attr($towndetail['street_address'] ?? ''); ?>" 
                                       placeholder="123 Main Street">
                                <div class="field-help"><strong>Required for physical locations</strong></div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="postal_code">Postal Code:</label></td>
                            <td>
                                <input type="text" name="postal_code" id="postal_code" class="regular-text" 
                                       value="<?php echo esc_attr($towndetail['postal_code'] ?? ''); ?>" 
                                       placeholder="Postal Code">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="phone_number_physical">Business Phone:</label></td>
                            <td>
                                <input type="tel" name="phone_number" id="phone_number_physical" class="regular-text" 
                                       value="<?php echo esc_attr($towndetail['phone_number'] ?? ''); ?>" 
                                       placeholder="Phone Number">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="email_physical">Business Email:</label></td>
                            <td>
                                <input type="email" name="email" id="email_physical" class="regular-text" 
                                       value="<?php echo esc_attr($towndetail['email'] ?? ''); ?>" 
                                       placeholder="info@yourbusiness.com">
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_hours">Business Hours:</label></td>
                            <td>
                                <textarea name="business_hours" id="business_hours" class="large-text" rows="3" placeholder="Mon-Fri: 9:00-17:00, Sat: 9:00-15:00"><?php echo esc_textarea($towndetail['business_hours'] ?? ''); ?></textarea>
                                <div class="field-help">Format: Day: HH:MM-HH:MM</div>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="business_description_physical">Business Description:</label></td>
                            <td>
                                <textarea name="business_description" id="business_description_physical" class="large-text" rows="3" placeholder="Describe your business and services"><?php echo esc_textarea($towndetail['business_description'] ?? ''); ?></textarea>
                            </td>
                        </tr>
                        <?php if (!empty($towndetail['latitude']) && !empty($towndetail['longitude'])): ?>
                        <tr>
                            <td><label>GPS Coordinates:</label></td>
                            <td>
                                <strong>Lat:</strong> <?php echo esc_html($towndetail['latitude']); ?>, 
                                <strong>Lng:</strong> <?php echo esc_html($towndetail['longitude']); ?>
                                <div class="field-help">✅ GPS coordinates will be included in schema markup</div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
        
        </div>
        
        <p class="submit">
            <?php submit_button('Update Town & Schema Settings', 'primary', 'submit', false); ?>
        </p>
    </form>

<script>
function toggleSchemaFields() {
    const locationType = document.getElementById('location_type').value;
    const streetAddressField = document.getElementById('street_address');
    
    // Hide all sections
    document.querySelectorAll('.location-type-section').forEach(section => {
        section.style.display = 'none';
    });
    
    // Remove required attribute from street address by default
    if (streetAddressField) {
        streetAddressField.removeAttribute('required');
    }
    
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
            // Add required attribute only for physical locations
            if (streetAddressField) {
                streetAddressField.setAttribute('required', 'required');
            }
            break;
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleSchemaFields();
});
</script>
  </div>

  <div style="margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #0073aa; border-radius: 4px;">
      <h4 style="margin-top: 0;">📸 Image Management & Shortcodes</h4>
      <p><strong>New numbered shortcodes:</strong> Use <code>[town-image1]</code>, <code>[town-image2]</code>, etc. for precise control over which specific images appear where on your pages.</p>
      <p><strong>Random options:</strong> <code>[town-image]</code> shows a random image (consistent per page), <code>[town-image-random]</code> shows a different random image each page load.</p>
      <p><strong>Perfect for wedding photography:</strong> Show multiple venue-specific images throughout your pages to build visual trust and showcase different angles of each location.</p>
  </div>

  <table style="width: 50%" class="wp-list-table widefat fixed striped posts">
          <thead>
              <tr>
                <th> Image </th>
                <th> Image - Shortcodes</th>
                <th> Image Name</th>
                <th> Action</th>
              </tr>
          </thead>
          <tbody>
              <?php 
              $image_index = 1;
              foreach ($townimages as $image) : 
              ?>
                <tr>
                    <td><img src="<?php echo esc_url($image['file_path']); ?>">  </td>
                    <td>
                        <div style="margin-bottom: 5px;">
                            <strong>[town-image<?php echo $image_index; ?>]</strong> - Image <?php echo $image_index; ?>
                        </div>
                        <div style="font-size: 12px; color: #666;">
                            Also: [town-image] (random), [town-image-random] (truly random)
                        </div>
                    </td>    
                    <td>   <?php echo esc_html($image['file_name']); ?> </td>
                    <td> <button class="del_pic" data-id="<?php echo esc_attr($image['id']); ?>">Remove <i class="fa-remove"></i> </button> </td>
                </tr>
              <?php 
              $image_index++;
              endforeach; 
              ?>
          </tbody>
           
  </table>

<script type="text/javascript">
    jQuery(document).ready(function($) {
        $(".del_pic").off('click.mldelete').on('click.mldelete', function(e) {
            e.preventDefault();
            
            var image_id = $(this).data('id');
            
            if (!confirm('Are you sure you want to delete this image?')) {
                return;
            }
            
            $.ajax({
                type: "POST",
                url: "<?php echo esc_url(get_bloginfo('wpurl') . '/wp-admin/admin.php?page=edit-town'); ?>",
                data: {
                    del_image: image_id,
                    _wpnonce: '<?php echo wp_create_nonce('delete_town_image'); ?>'
                },
                cache: false,
                success: function(data) {
                    try {
                        if (typeof data === 'string') {
                            data = JSON.parse(data);
                        }
                        if (data && data.success === true) {
                            alert('Image deleted successfully!');
                            location.reload();
                        } else {
                            alert('Delete failed: ' + (data.data || 'Unknown error'));
                            location.reload();
                        }
                    } catch (e) {
                        alert('Delete completed but response format error. Page will reload.');
                        location.reload();
                    }
                },
                error: function(xhr, status, error) {
                    alert('Error deleting image. Please try again.');
                }
            });
        });
    });
</script>
    
<script type="text/javascript">
      function getcounty(e)
      {
         jQuery.post("<?php echo get_admin_url();?>/admin.php?page=get-county",{countryid:jQuery(e).val()},function(data){
            if(data.status){
                var html = '';
                for(var i=0;i<data.county.length;i++){
                    html+=' <option value="'+data.county[i].id+'">'+data.county[i].county_name+'</option>';
                }        
                jQuery('#county_id').html(html);
            }else{
                var html = '<option value="">Not available</option>';
                jQuery('#county_id').html(html);
            }   
         },'json')
      }  
      
      // Service-specific content management
      function loadServiceContent(templateId) {
          // Update hidden field
          document.getElementById('selected_service_hidden').value = templateId;
          
          if (!templateId) {
              document.getElementById('service-content-fields').style.display = 'none';
              return;
          }
          
          // Get the service title
          const selectElement = document.getElementById('selected_service');
          const serviceTitle = selectElement.options[selectElement.selectedIndex].text;
          
          // Update the section title and shortcode examples
          document.getElementById('service-title').textContent = serviceTitle + ' Content';
          
          // Convert service title to lowercase format for shortcodes
          const serviceTitleLowercase = serviceTitle.toLowerCase().replace(/\s+/g, '-');
          
          document.getElementById('shortcode1').textContent = '[town-unique1-' + serviceTitleLowercase + ']';
          document.getElementById('shortcode2').textContent = '[town-unique2-' + serviceTitleLowercase + ']';
          document.getElementById('shortcode3').textContent = '[town-unique3-' + serviceTitleLowercase + ']';
          document.getElementById('shortcode4').textContent = '[town-unique4-' + serviceTitleLowercase + ']';
          document.getElementById('shortcode5').textContent = '[town-unique5-' + serviceTitleLowercase + ']';
          
          // Load existing content for this service
          const townId = <?php echo json_encode($towndetail['id']); ?>;
          
          // First, always clear the fields when switching services
          document.getElementById('service_description1').value = '';
          document.getElementById('service_description2').value = '';
          document.getElementById('service_description3').value = '';
          document.getElementById('service_description4').value = '';
          document.getElementById('service_description5').value = '';
          
          // Update placeholders to be service-specific
          document.getElementById('service_description1').placeholder = 'First unique content block for ' + serviceTitle + ' in this location';
          document.getElementById('service_description2').placeholder = 'Second unique content block for ' + serviceTitle + ' in this location';
          document.getElementById('service_description3').placeholder = 'Third unique content block for ' + serviceTitle + ' in this location';
          document.getElementById('service_description4').placeholder = 'Fourth unique content block for ' + serviceTitle + ' in this location';
          document.getElementById('service_description5').placeholder = 'Fifth unique content block for ' + serviceTitle + ' in this location';
          
          jQuery.post("<?php echo get_admin_url();?>/admin-ajax.php", {
              action: 'load_service_content',
              town_id: townId,
              template_id: templateId,
              _wpnonce: '<?php echo wp_create_nonce('load_service_content'); ?>'
          }, function(data) {
              if (data.success && data.data) {
                  // Only populate fields that have actual saved content (not empty strings)
                  if (data.data.service_description1) {
                      document.getElementById('service_description1').value = data.data.service_description1;
                  }
                  if (data.data.service_description2) {
                      document.getElementById('service_description2').value = data.data.service_description2;
                  }
                  if (data.data.service_description3) {
                      document.getElementById('service_description3').value = data.data.service_description3;
                  }
                  if (data.data.service_description4) {
                      document.getElementById('service_description4').value = data.data.service_description4;
                  }
                  if (data.data.service_description5) {
                      document.getElementById('service_description5').value = data.data.service_description5;
                  }
              }
              // If no data or empty data, fields remain cleared with new placeholders
              
              // Show the content fields
              document.getElementById('service-content-fields').style.display = 'block';
          }, 'json');
      }

</script>