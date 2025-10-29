<style type="text/css">
    .form label{width:200px;display: inline-block;}
    .success_message{
    	background-color: #125B04;
    	color:#fff;
    	border: 1px solid #fff;
    	border-radius: 5px;
    	padding:10px;
    	width:40%;
    	margin-bottom:20px;
    }
    .bot-blocking-info {
        background: #f0f6fc;
        border: 1px solid #c3d4e7;
        border-radius: 5px;
        padding: 15px;
        margin-bottom: 20px;
    }
    .common-bots {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 5px;
        padding: 15px;
        margin-top: 15px;
    }
    .common-bots h4 {
        margin-top: 0;
    }
    .bot-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 8px;
        margin: 10px 0;
    }
    .bot-item {
        padding: 8px 12px;
        background: #f1f1f1;
        border: 1px solid #ddd;
        border-radius: 3px;
        cursor: pointer;
        text-align: center;
        transition: background-color 0.2s;
    }
    .bot-item:hover {
        background: #e0e0e0;
    }
    .bot-item.ai-bot-item {
        background: #fff3cd;
        border-color: #ffeaa7;
    }
    .bot-item.ai-bot-item:hover {
        background: #ffeaa7;
    }
    .bot-tab-content {
        display: none;
    }
    .bot-tab-content.active {
        display: block;
    }
</style>
<div class="wrap">
    <div class="success_message" style="display: none;"></div>

    <div class="bot-blocking-info">
        <h3><?php _e('How Bot Blocking Works', 'cqp'); ?></h3>
        <p><?php _e('Bot blocking prevents specified user agents from accessing your subdomain locations. This can help protect your content from certain crawlers and scrapers while allowing legitimate search engines.', 'cqp'); ?></p>
        <p><strong><?php _e('Important:', 'cqp'); ?></strong> <?php _e('Be careful when blocking bots - blocking legitimate search engine crawlers may negatively impact your SEO.', 'cqp'); ?></p>
    </div>

    <!-- Bot Blocking Tabs -->
    <div class="bot-tab-wrapper">
        <h2 class="nav-tab-wrapper">
            <a href="#user-agents" class="nav-tab nav-tab-active" id="user-agents-tab"><?php _e('User Agent Blocking', 'cqp'); ?></a>
            <a href="#ai-helper" class="nav-tab" id="ai-helper-tab"><?php _e('AI Helper', 'cqp'); ?></a>
            <a href="#ai-bot-guide" class="nav-tab" id="ai-bot-guide-tab"><?php _e('AI Bot Guide', 'cqp'); ?></a>
            <a href="#subdomain-block" class="nav-tab" id="subdomain-block-tab"><?php _e('Subdomain Block', 'cqp'); ?></a>
        </h2>

        <!-- User Agents Tab Content -->
        <div id="user-agents-content" class="bot-tab-content active">
            <div class="postbox">
                <div class="inside">
                    <p><?php _e('Block specific user agents from accessing your subdomain locations. This is useful for blocking SEO tools, scrapers, and unwanted crawlers.', 'cqp'); ?></p>
                    
                    <form method="post" action="javascript:void(0);" enctype="multipart/form-data">
                        <?php wp_nonce_field('multilocation_nonce', 'multilocation_nonce'); ?>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="blocked_user_agents"><?php _e('Blocked User Agents', 'cqp'); ?></label>
                                </th>
                                <td>
                                    <textarea
                                        name="blocked_user_agents"
                                        id="blocked_user_agents"
                                        placeholder="semrushbot,mj12bot,ahrefsbot"
                                        style="width: 100%; height: 150px;"
                                        rows="8"
                                    ><?php echo esc_textarea($blocked_user_agents ?? ''); ?></textarea>
                                    <p class="description">
                                        <?php _e('Enter comma-separated user agent names to block. Case-insensitive partial matching is used.', 'cqp'); ?><br>
                                        <?php _e('Example: "semrushbot,mj12bot,ahrefsbot"', 'cqp'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                        
                        <p class="submit">
                            <button class="button button-primary savesettings"><?php _e('Save User Agent Settings', 'cqp'); ?></button>
                        </p>
                    </form>

                    <div class="common-bots">
                        <h4><?php _e('Common SEO/Scraper Bots to Block', 'cqp'); ?></h4>
                        <p><?php _e('Click on any bot name to add it to your blocked list:', 'cqp'); ?></p>
                        
                        <div class="bot-list">
                            <div class="bot-item">semrushbot</div>
                            <div class="bot-item">mj12bot</div>
                            <div class="bot-item">ahrefsbot</div>
                            <div class="bot-item">dotbot</div>
                            <div class="bot-item">blexbot</div>
                            <div class="bot-item">sistrix</div>
                            <div class="bot-item">serpstatbot</div>
                            <div class="bot-item">linkdexbot</div>
                            <div class="bot-item">spbot</div>
                            <div class="bot-item">rogerbot</div>
                            <div class="bot-item">petalbot</div>
                            <div class="bot-item">yandexbot</div>
                        </div>
                        
                        <p style="margin-top: 15px;"><small>
                            <strong><?php _e('Warning:', 'cqp'); ?></strong> 
                            <?php _e('Do NOT block legitimate search engines like Googlebot, Bingbot, or other major search engines as this will hurt your SEO.', 'cqp'); ?>
                        </small></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Helper Tab Content (Content Discovery) -->
        <div id="ai-helper-content" class="bot-tab-content">
            <div class="postbox">
                <div class="inside">
                    <p><?php _e('Create an LLMS.txt file to help AI models discover your best content. This file provides curated URLs and descriptions for AI training and reference.', 'cqp'); ?></p>
                    
                    <form method="post" action="javascript:void(0);" enctype="multipart/form-data">
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="llms_enabled"><?php _e('Enable LLMS.txt', 'cqp'); ?></label>
                                </th>
                                <td>
                                    <input type="checkbox" name="llms_enabled" id="llms_enabled" value="1" <?php checked($llms_enabled ?? false); ?> />
                                    <label for="llms_enabled"><?php _e('Make LLMS.txt accessible at', 'cqp'); ?> <code><?php echo home_url('/llms.txt'); ?></code></label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="llms_content_types"><?php _e('Content Types to Include', 'cqp'); ?></label>
                                </th>
                                <td>
                                    <?php
                                    $post_types = get_post_types(array('public' => true), 'objects');
                                    $selected_types = array();
                                    if (!empty($llms_content_types)) {
                                        $selected_types = explode(',', $llms_content_types);
                                    } elseif (!isset($llms_content_types)) {
                                        $selected_types = array('post', 'page');
                                    }
                                    
                                    foreach ($post_types as $post_type) {
                                        if ($post_type->name === 'attachment') continue;
                                        $checked = in_array($post_type->name, $selected_types) ? 'checked' : '';
                                        echo '<label style="display: block; margin-bottom: 5px;"><input type="checkbox" name="llms_content_types[]" value="' . esc_attr($post_type->name) . '" ' . $checked . '> ' . esc_html($post_type->label) . '</label>';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="llms_max_posts"><?php _e('Maximum Posts per Type', 'cqp'); ?></label>
                                </th>
                                <td>
                                    <input type="number" name="llms_max_posts" id="llms_max_posts" value="<?php echo esc_attr($llms_max_posts ?? 50); ?>" min="1" max="200" style="width: 80px;" />
                                    <p class="description"><?php _e('Limit the number of posts to include (ordered by popularity/recency)', 'cqp'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="llms_custom_urls"><?php _e('Featured Content URLs', 'cqp'); ?></label>
                                </th>
                                <td>
                                    <textarea
                                        name="llms_custom_urls"
                                        id="llms_custom_urls"
                                        placeholder="<?php echo home_url('/about-us'); ?>&#10;<?php echo home_url('/services'); ?>&#10;<?php echo home_url('/contact'); ?>"
                                        style="width: 100%; height: 120px; font-family: monospace;"
                                        rows="6"
                                    ><?php echo esc_textarea($llms_custom_urls ?? ''); ?></textarea>
                                    <p class="description"><?php _e('Add specific pages you want to highlight for AI training (one URL per line)', 'cqp'); ?></p>
                                </td>
                            </tr>
                        </table>
                        
                        <p class="submit">
                            <button class="button button-primary save-llms-settings"><?php _e('Save AI Helper Settings', 'cqp'); ?></button>
                        </p>
                    </form>

                    <div style="background: #f9f9f9; border: 1px solid #ddd; border-radius: 5px; padding: 15px; margin-top: 20px;">
                        <h4 style="margin-top: 0;"><?php _e('LLMS.txt File Management', 'cqp'); ?></h4>
                        <p><?php _e('Your LLMS.txt file will be available at:', 'cqp'); ?> <a href="<?php echo home_url('/llms.txt'); ?>" target="_blank"><code><?php echo home_url('/llms.txt'); ?></code></a></p>
                        
                        <div style="margin: 15px 0;">
                            <button type="button" class="button" id="preview-llms"><?php _e('Preview Content', 'cqp'); ?></button>
                            <button type="button" class="button" id="regenerate-llms"><?php _e('Regenerate File', 'cqp'); ?></button>
                        </div>
                        
                        <div id="llms-preview" style="margin-top: 15px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Bot Guide Tab Content (Instructions) -->
        <div id="ai-bot-guide-content" class="bot-tab-content">
            <div class="postbox">
                <div class="inside">
                    <p><?php _e('Provide specific instructions for AI bots when they access your main domain. These instructions help guide how AI systems understand and process your content.', 'cqp'); ?></p>
                    
                    <form method="post" action="javascript:void(0);" enctype="multipart/form-data">
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="ai_instructions"><?php _e('AI Bot Instructions', 'cqp'); ?></label>
                                </th>
                                <td>
                                    <textarea
                                        name="ai_instructions"
                                        id="ai_instructions"
                                        placeholder="Priority: Focus on our main services and expertise areas. Avoid: Duplicate location-specific content. Context: We are a [business type] serving [geographic area]."
                                        style="width: 100%; height: 200px; font-family: monospace;"
                                        rows="10"
                                    ><?php echo esc_textarea($ai_instructions ?? ''); ?></textarea>
                                    <p class="description">
                                        <?php _e('Enter instructions that will be included in meta tags and structured data for AI bots.', 'cqp'); ?><br>
                                        <?php _e('Be specific about what content to prioritize, what to avoid, and provide context about your business.', 'cqp'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="ai_priority_content"><?php _e('Priority Content Areas', 'cqp'); ?></label>
                                </th>
                                <td>
                                    <input
                                        type="text"
                                        name="ai_priority_content"
                                        id="ai_priority_content"
                                        value="<?php echo esc_attr($ai_priority_content ?? ''); ?>"
                                        placeholder="services, about-us, testimonials, contact"
                                        style="width: 100%;"
                                    />
                                    <p class="description">
                                        <?php _e('Comma-separated list of page slugs or content areas AI should prioritize.', 'cqp'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="ai_business_context"><?php _e('Business Context', 'cqp'); ?></label>
                                </th>
                                <td>
                                    <input
                                        type="text"
                                        name="ai_business_context"
                                        id="ai_business_context"
                                        value="<?php echo esc_attr($ai_business_context ?? ''); ?>"
                                        placeholder="Local plumbing service in Manchester, UK"
                                        style="width: 100%;"
                                    />
                                    <p class="description">
                                        <?php _e('Brief description of your business type and primary service area.', 'cqp'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                        
                        <p class="submit">
                            <button class="button button-primary save-ai-instructions"><?php _e('Save AI Bot Guide Settings', 'cqp'); ?></button>
                        </p>
                    </form>
                </div>
            </div>
        </div>

        <!-- Subdomain Block Tab Content (AI Blocking) -->
        <div id="subdomain-block-content" class="bot-tab-content">
            <div class="postbox">
                <div class="inside">
                    <p><?php _e('Block AI bots from accessing your subdomain locations while allowing them to access your main domain for training and reference.', 'cqp'); ?></p>
                    
                    <form method="post" action="javascript:void(0);" enctype="multipart/form-data">
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="blocked_ai_agents"><?php _e('Blocked AI Bots', 'cqp'); ?></label>
                                </th>
                                <td>
                                    <textarea
                                        name="blocked_ai_agents"
                                        id="blocked_ai_agents"
                                        placeholder="chatgpt,gptbot,claude,bard"
                                        style="width: 100%; height: 120px;"
                                        rows="6"
                                    ><?php echo esc_textarea($blocked_ai_agents ?? ''); ?></textarea>
                                    <p class="description">
                                        <?php _e('Enter comma-separated AI bot user agents to block from subdomains only.', 'cqp'); ?><br>
                                        <?php _e('These bots will still be able to access your main domain.', 'cqp'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                        
                        <p class="submit">
                            <button class="button button-primary saveaisettings"><?php _e('Save Subdomain Block Settings', 'cqp'); ?></button>
                        </p>
                    </form>

                    <div class="common-bots">
                        <h4><?php _e('Common AI Bots to Consider Blocking', 'cqp'); ?></h4>
                        <p><?php _e('Click on any AI bot name to add it to your blocked list:', 'cqp'); ?></p>
                        
                        <div class="bot-list">
                            <div class="bot-item ai-bot-item">chatgpt</div>
                            <div class="bot-item ai-bot-item">gptbot</div>
                            <div class="bot-item ai-bot-item">claude</div>
                            <div class="bot-item ai-bot-item">claudebot</div>
                            <div class="bot-item ai-bot-item">bard</div>
                            <div class="bot-item ai-bot-item">palm</div>
                            <div class="bot-item ai-bot-item">anthropic</div>
                            <div class="bot-item ai-bot-item">openai</div>
                            <div class="bot-item ai-bot-item">cohere</div>
                            <div class="bot-item ai-bot-item">perplexity</div>
                            <div class="bot-item ai-bot-item">youtubetranscribe</div>
                            <div class="bot-item ai-bot-item">meta-externalagent</div>
                        </div>
                        
                        <p style="margin-top: 15px;"><small>
                            <strong><?php _e('Note:', 'cqp'); ?></strong> 
                            <?php _e('AI bots blocked here will only be blocked on subdomains, not your main domain. This preserves your main content for AI training while protecting location variations.', 'cqp'); ?>
                        </small></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bot Blocking Status & Performance -->
    <div class="postbox">
        <h2 class="hndle"><span><?php _e('Bot Blocking Status & Performance', 'cqp'); ?></span></h2>
        <div class="inside">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <h4><?php _e('User Agent Blocking', 'cqp'); ?></h4>
                    <?php if (!empty($blocked_user_agents)): ?>
                        <p style="color: #0073aa;"><strong><?php _e('Active', 'cqp'); ?></strong></p>
                        <p><?php printf(__('Blocking %d user agent patterns', 'cqp'), count(array_filter(explode(',', $blocked_user_agents ?? '')))); ?></p>
                    <?php else: ?>
                        <p style="color: #72777c;"><strong><?php _e('Not configured', 'cqp'); ?></strong></p>
                        <p><?php _e('No user agents being blocked', 'cqp'); ?></p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <h4><?php _e('AI Bot Blocking', 'cqp'); ?></h4>
                    <?php if (!empty($blocked_ai_agents)): ?>
                        <p style="color: #0073aa;"><strong><?php _e('Active', 'cqp'); ?></strong></p>
                        <p><?php printf(__('Blocking %d AI bot patterns', 'cqp'), count(array_filter(explode(',', $blocked_ai_agents ?? '')))); ?></p>
                    <?php else: ?>
                        <p style="color: #72777c;"><strong><?php _e('Not configured', 'cqp'); ?></strong></p>
                        <p><?php _e('No AI bots being blocked', 'cqp'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Flat tab switching functionality (only for bot blocking internal tabs)
    $('.bot-tab-wrapper .nav-tab').click(function(e) {
        e.preventDefault();
        
        // Remove active class from all tabs and content
        $('.bot-tab-wrapper .nav-tab').removeClass('nav-tab-active');
        $('.bot-tab-content').removeClass('active');
        
        // Add active class to clicked tab
        $(this).addClass('nav-tab-active');
        
        // Show corresponding content
        var targetId = $(this).attr('href').substring(1) + '-content';
        $('#' + targetId).addClass('active');
    });

    // Bot item click handlers
    $('.bot-item').click(function() {
        var botName = $(this).text();
        var isAIBot = $(this).hasClass('ai-bot-item');
        var targetField = isAIBot ? '#blocked_ai_agents' : '#blocked_user_agents';
        
        var currentValue = $(targetField).val();
        var bots = currentValue ? currentValue.split(',').map(s => s.trim()) : [];
        
        if (!bots.includes(botName)) {
            bots.push(botName);
            $(targetField).val(bots.join(','));
        }
    });

    // Save handlers
    $('.savesettings').click(function (){
        jQuery.ajax(ajaxurl, {
            type: 'POST',
            data: {
                action: 'save_location_setting',
                nonce: jQuery('#multilocation_nonce').val(),
                blocked_user_agents: jQuery('#blocked_user_agents').val()
            },
            success: function(data, status) {
                if(data.success) {
                    $('.success_message').html("<?php _e('Bot blocking settings saved successfully', 'cqp'); ?>").show();
                    setTimeout(function() {
                        $('.success_message').fadeOut();
                    }, 3000);
                } else {
                    alert('Error: ' + data.data);
                }
            }
        })
    });

    $('.saveaisettings').click(function (){
        jQuery.ajax(ajaxurl, {
            type: 'POST',
            data: {
                action: 'save_location_setting',
                nonce: jQuery('#multilocation_nonce').val(),
                blocked_ai_agents: jQuery('#blocked_ai_agents').val()
            },
            success: function(data, status) {
                if(data.success) {
                    $('.success_message').html("<?php _e('AI bot settings saved successfully', 'cqp'); ?>").show();
                    setTimeout(function() {
                        $('.success_message').fadeOut();
                    }, 3000);
                } else {
                    alert('Error: ' + data.data);
                }
            }
        })
    });

    $('.save-ai-instructions').click(function() {
        jQuery.ajax(ajaxurl, {
            type: 'POST',
            data: {
                action: 'save_location_setting',
                nonce: jQuery('#multilocation_nonce').val(),
                ai_instructions: jQuery('#ai_instructions').val(),
                ai_priority_content: jQuery('#ai_priority_content').val(),
                ai_business_context: jQuery('#ai_business_context').val()
            },
            success: function(data, status) {
                if(data.success) {
                    $('.success_message').html("<?php _e('AI instructions saved successfully', 'cqp'); ?>").show();
                    setTimeout(function() {
                        $('.success_message').fadeOut();
                    }, 3000);
                } else {
                    alert('Error: ' + data.data);
                }
            }
        });
    });

    $('.save-llms-settings').click(function() {
        var contentTypes = [];
        $('input[name="llms_content_types[]"]:checked').each(function() {
            contentTypes.push($(this).val());
        });
        
        var contentTypesString = contentTypes.length > 0 ? contentTypes.join(',') : '';

        jQuery.ajax(ajaxurl, {
            type: 'POST',
            data: {
                action: 'save_location_setting',
                nonce: jQuery('#multilocation_nonce').val(),
                llms_enabled: jQuery('#llms_enabled').is(':checked') ? 1 : 0,
                llms_content_types: contentTypesString,
                llms_max_posts: jQuery('#llms_max_posts').val(),
                llms_custom_urls: jQuery('#llms_custom_urls').val()
            },
            success: function(data, status) {
                if(data.success) {
                    $('.success_message').html("<?php _e('Content discovery settings saved successfully', 'cqp'); ?>").show();
                    setTimeout(function() {
                        $('.success_message').fadeOut();
                    }, 3000);
                } else {
                    alert('Error: ' + data.data);
                }
            }
        });
    });

    // Preview LLMS.txt content
    $('#preview-llms').click(function() {
        jQuery.ajax(ajaxurl, {
            type: 'POST',
            data: {
                action: 'preview_llms_txt',
                nonce: jQuery('#multilocation_nonce').val()
            },
            success: function(data, status) {
                if(data.success) {
                    $('#llms-preview').html('<pre style="background: #f1f1f1; padding: 10px; border: 1px solid #ccc; max-height: 400px; overflow-y: scroll; font-size: 12px;">' + data.data + '</pre>');
                } else {
                    alert('Error: ' + data.data);
                }
            }
        });
    });

    // Regenerate LLMS.txt
    $('#regenerate-llms').click(function() {
        jQuery.ajax(ajaxurl, {
            type: 'POST',
            data: {
                action: 'regenerate_llms_txt',
                nonce: jQuery('#multilocation_nonce').val()
            },
            success: function(data, status) {
                if(data.success) {
                    $('.success_message').html("<?php _e('LLMS.txt file regenerated successfully', 'cqp'); ?>").show();
                    setTimeout(function() {
                        $('.success_message').fadeOut();
                    }, 3000);
                } else {
                    alert('Error: ' + data.data);
                }
            }
        });
    });
});
</script>