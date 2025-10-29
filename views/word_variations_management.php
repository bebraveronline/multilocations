<style type="text/css">
    .word-variations-container {
        max-width: 1200px;
        margin: 20px 0;
    }
    .variation-item {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        margin-bottom: 15px;
        padding: 20px;
    }
    .variation-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
    }
    .variation-word {
        font-size: 18px;
        font-weight: 600;
        color: #23282d;
        background: #f7f7f7;
        padding: 4px 12px;
        border-radius: 3px;
        font-family: monospace;
    }
    .variation-usage {
        font-size: 12px;
        color: #666;
        background: #e1f5fe;
        padding: 2px 8px;
        border-radius: 10px;
    }
    .variation-options {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 10px;
    }
    .variation-option {
        background: #4caf50;
        color: white;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 13px;
        position: relative;
        display: inline-flex;
        align-items: center;
        margin: 2px;
        cursor: pointer;
    }
    .variation-option:hover {
        background: #45a049;
    }
    .variation-delete {
        background: #f44336;
        color: white;
        border: none;
        border-radius: 50%;
        width: 18px;
        height: 18px;
        font-size: 10px;
        margin-left: 6px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .variation-delete:hover {
        background: #d32f2f;
    }
    .add-variation-input {
        background: #e3f2fd;
        border: 1px dashed #2196f3;
        color: #1976d2;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 13px;
        margin: 2px;
        min-width: 100px;
    }
    .add-variation-btn {
        background: #2196f3;
        color: white;
        border: none;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 13px;
        margin: 2px;
        cursor: pointer;
    }
    .add-variation-btn:hover {
        background: #1976d2;
    }
    .inline-edit {
        background: #fff3e0;
        border: 1px solid #ff9800;
        color: #f57c00;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 13px;
        margin: 2px;
        min-width: 80px;
    }
    .variation-stats {
        font-size: 13px;
        color: #666;
    }
    .add-variation-form {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 20px;
        margin-bottom: 30px;
    }
    .form-row {
        margin-bottom: 15px;
    }
    .form-row label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
    }
    .form-row input, .form-row textarea, .form-row select {
        width: 100%;
        max-width: 500px;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 3px;
    }
    .form-row textarea {
        height: 80px;
        resize: vertical;
    }
    .help-text {
        font-size: 13px;
        color: #666;
        margin-top: 5px;
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-card {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 20px;
        text-align: center;
    }
    .stat-number {
        font-size: 32px;
        font-weight: bold;
        color: #0073aa;
        display: block;
    }
    .stat-label {
        font-size: 14px;
        color: #666;
        margin-top: 5px;
    }
    .quick-examples {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 15px;
        margin-bottom: 20px;
    }
    .example-item {
        display: inline-block;
        margin: 5px 10px 5px 0;
        cursor: pointer;
    }
    .example-word {
        background: #0073aa;
        color: white;
        padding: 4px 8px;
        border-radius: 3px;
        font-family: monospace;
        font-size: 12px;
        border: none;
        cursor: pointer;
    }
    .example-word:hover {
        background: #005a87;
    }
    .suggestions-container {
        margin-top: 10px;
        padding: 10px;
        background: #f0f8ff;
        border: 1px solid #b3d9ff;
        border-radius: 3px;
        display: none;
    }
    .suggestion-item {
        display: inline-block;
        background: #e3f2fd;
        color: #1976d2;
        padding: 2px 8px;
        margin: 2px;
        border-radius: 10px;
        font-size: 12px;
        cursor: pointer;
    }
    .suggestion-item:hover {
        background: #bbdefb;
    }
</style>

<div class="wrap">

    <?php
    // Load word variations functionality
    if (!class_exists('MultiLocations_WordVariations')) {
        require_once __DIR__ . '/../includes/word-variations.php';
    }

    // Handle form submissions
    $message = '';
    $error = '';

    if ($_POST) {
        if (isset($_POST['action']) && $_POST['action'] === 'add_variation') {
            if (wp_verify_nonce($_POST['_wpnonce'], 'add_word_variation')) {
                $primary_word = sanitize_text_field($_POST['primary_word'] ?? '');
                $variations = sanitize_textarea_field($_POST['variations'] ?? '');
                $industry = sanitize_text_field($_POST['industry'] ?? 'general');

                if (!empty($primary_word) && !empty($variations)) {
                    if (MultiLocations_WordVariations::add_variation($primary_word, $variations, $industry)) {
                        $message = "Word variation for '{$primary_word}' created successfully!";
                    } else {
                        $error = 'Failed to save word variation. Word may already exist.';
                    }
                } else {
                    $error = 'Please fill in both the primary word and variations.';
                }
            }
        } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_variation') {
            if (wp_verify_nonce($_POST['_wpnonce'], 'delete_word_variation')) {
                $id = intval($_POST['variation_id'] ?? 0);
                if (MultiLocations_WordVariations::delete_variation($id)) {
                    $message = "Word variation deleted successfully!";
                } else {
                    $error = 'Failed to delete word variation.';
                }
            }
        }
    }

    // Get current variations and stats
    $variations = MultiLocations_WordVariations::get_all_variations();
    $stats = MultiLocations_WordVariations::get_statistics();
    ?>

    <?php if ($message): ?>
        <div class="notice notice-success"><p><?php echo esc_html($message); ?></p></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number"><?php echo $stats['total_words']; ?></span>
            <div class="stat-label">Total Words</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $stats['total_variations']; ?></span>
            <div class="stat-label">Total Variations</div>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?php echo $stats['most_used_count']; ?></span>
            <div class="stat-label">Most Used: <?php echo esc_html($stats['most_used_word']); ?></div>
        </div>
    </div>

    <!-- Quick Examples -->
    <div class="quick-examples">
        <h3><?php _e('Quick Add Common Words', 'cqp'); ?></h3>
        <p><?php _e('Click to add common words to the form:', 'cqp'); ?></p>
        <div class="example-item">
            <button class="example-word" onclick="fillForm('photographer', 'wedding photographer,photography specialist,photo expert,camera professional')">photographer</button>
        </div>
        <div class="example-item">
            <button class="example-word" onclick="fillForm('service', 'service,offering,solution,package,specialty')">service</button>
        </div>
        <div class="example-item">
            <button class="example-word" onclick="fillForm('beautiful', 'beautiful,stunning,gorgeous,breathtaking,magnificent')">beautiful</button>
        </div>
        <div class="example-item">
            <button class="example-word" onclick="fillForm('amazing', 'amazing,incredible,fantastic,wonderful,exceptional')">amazing</button>
        </div>
        <div class="example-item">
            <button class="example-word" onclick="fillForm('professional', 'professional,expert,specialist,practitioner')">professional</button>
        </div>
        <div class="example-item">
            <button class="example-word" onclick="fillForm('experience', 'experience,expertise,knowledge,skill,background')">experience</button>
        </div>
    </div>

    <!-- Add New Variation Form -->
    <div class="add-variation-form">
        <h2><?php _e('Add New Word Variation', 'cqp'); ?></h2>
        <form method="post" id="variation-form">
            <?php wp_nonce_field('add_word_variation'); ?>
            <input type="hidden" name="action" value="add_variation">
            
            <div class="form-row">
                <label for="primary_word"><?php _e('Primary Word', 'cqp'); ?></label>
                <input type="text" id="primary_word" name="primary_word" required 
                       placeholder="photographer" onblur="getSuggestions(this.value)">
                <div class="help-text">
                    <?php _e('The word you want to replace in content. Use [word] in your content to trigger replacement.', 'cqp'); ?>
                </div>
                <div id="suggestions-container" class="suggestions-container">
                    <strong>Suggestions:</strong>
                    <div id="suggestions-list"></div>
                </div>
            </div>
            
            <div class="form-row">
                <label for="variations"><?php _e('Variations', 'cqp'); ?></label>
                <textarea id="variations" name="variations" required 
                          placeholder="wedding photographer, photography specialist, photo expert, camera professional"></textarea>
                <div class="help-text">
                    <?php _e('Enter variations separated by commas. Each will be randomly chosen when [word] is used.', 'cqp'); ?>
                </div>
            </div>
            
            <div class="form-row">
                <label for="industry"><?php _e('Industry/Category', 'cqp'); ?></label>
                <select id="industry" name="industry">
                    <option value="general">General</option>
                    <option value="wedding">Wedding Photography</option>
                    <option value="realestate">Real Estate</option>
                    <option value="legal">Legal Services</option>
                    <option value="healthcare">Healthcare</option>
                    <option value="restaurant">Restaurant</option>
                    <option value="custom">Custom</option>
                </select>
                <div class="help-text">
                    <?php _e('Categorize your variations for better organization.', 'cqp'); ?>
                </div>
            </div>
            
            <button type="submit" class="button button-primary"><?php _e('Add Word Variation', 'cqp'); ?></button>
        </form>
    </div>

    <!-- Existing Variations -->
    <div class="word-variations-container">
        <h2><?php _e('Existing Word Variations', 'cqp'); ?></h2>
        
        <?php if (empty($variations)): ?>
            <p><?php _e('No word variations created yet. Create your first variation above!', 'cqp'); ?></p>
        <?php else: ?>
            <?php foreach ($variations as $variation): ?>
                <div class="variation-item">
                    <div class="variation-header">
                        <div>
                            <span class="variation-word">[<?php echo esc_html($variation['primary_word']); ?>]</span>
                            <?php if ($variation['usage_count'] > 0): ?>
                                <span class="variation-usage"><?php echo $variation['usage_count']; ?> uses</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this word variation?');">
                                <?php wp_nonce_field('delete_word_variation'); ?>
                                <input type="hidden" name="action" value="delete_variation">
                                <input type="hidden" name="variation_id" value="<?php echo esc_attr($variation['id']); ?>">
                                <button type="submit" class="button button-secondary button-small">
                                    <?php _e('Delete', 'cqp'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="variation-options" id="variations-<?php echo $variation['id']; ?>">
                        <?php foreach ($variation['variations'] as $index => $option): ?>
                            <span class="variation-option" data-word-id="<?php echo $variation['id']; ?>" data-variation="<?php echo esc_attr(trim($option)); ?>" data-index="<?php echo $index; ?>">
                                <span class="variation-text" onclick="editVariation(this)"><?php echo esc_html(trim($option)); ?></span>
                                <button class="variation-delete" onclick="deleteVariation(<?php echo $variation['id']; ?>, '<?php echo esc_js(trim($option)); ?>', this)" title="Delete this variation">×</button>
                            </span>
                        <?php endforeach; ?>
                        <input type="text" class="add-variation-input" placeholder="Add new..." onkeypress="handleAddVariation(event, <?php echo $variation['id']; ?>)" style="display: none;">
                        <button class="add-variation-btn" onclick="showAddVariation(<?php echo $variation['id']; ?>)">+ Add</button>
                    </div>
                    
                    <div class="variation-stats">
                        <?php printf(__('%d variations available • Industry: %s • Created: %s', 'cqp'), 
                            count($variation['variations']), 
                            esc_html($variation['industry']), 
                            date('M j, Y', strtotime($variation['created']))
                        ); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Usage Instructions -->
    <div class="postbox">
        <h2 class="hndle"><span><?php _e('How to Use Word Variations', 'cqp'); ?></span></h2>
        <div class="inside">
            <ol>
                <li><strong><?php _e('Add variations:', 'cqp'); ?></strong> <?php _e('Define a primary word like "photographer" and its variations', 'cqp'); ?></li>
                <li><strong><?php _e('Use in content:', 'cqp'); ?></strong> <?php _e('Type [photographer] anywhere in your content', 'cqp'); ?></li>
                <li><strong><?php _e('Automatic replacement:', 'cqp'); ?></strong> <?php _e('Each page generation will randomly pick a variation', 'cqp'); ?></li>
            </ol>
            
            <h4><?php _e('Example Usage:', 'cqp'); ?></h4>
            <p><code>We are [NAME]\'s premier [photographer] offering [quality] [service].</code></p>
            <p><?php _e('Results in:', 'cqp'); ?> <em>We are Belfast's premier wedding photographer offering premium photography services.</em></p>
            
            <h4><?php _e('Benefits:', 'cqp'); ?></h4>
            <ul>
                <li>✅ No more repetitive content across location pages</li>
                <li>✅ Faster than manual spin groups for common words</li>
                <li>✅ Works with both pages and subdomains</li>
                <li>✅ Industry-agnostic - works for any business type</li>
            </ul>
        </div>
    </div>
</div>

<script>
function fillForm(word, variations) {
    document.getElementById('primary_word').value = word;
    document.getElementById('variations').value = variations;
    document.getElementById('primary_word').focus();
}

function getSuggestions(word) {
    if (!word || word.length < 3) {
        document.getElementById('suggestions-container').style.display = 'none';
        return;
    }
    
    // Simple client-side suggestions for common words
    const suggestions = {
        'photographer': ['wedding photographer', 'photography specialist', 'photo expert', 'camera professional'],
        'venue': ['location', 'wedding venue', 'reception hall', 'celebration space', 'event space'],
        'service': ['offering', 'solution', 'package', 'specialty', 'option'],
        'beautiful': ['stunning', 'gorgeous', 'breathtaking', 'magnificent', 'spectacular'],
        'amazing': ['incredible', 'fantastic', 'wonderful', 'exceptional', 'remarkable'],
        'professional': ['expert', 'specialist', 'practitioner', 'skilled professional'],
        'quality': ['premium', 'superior', 'outstanding', 'excellent', 'top-tier'],
        'experience': ['expertise', 'knowledge', 'skill', 'background', 'proficiency']
    };
    
    const wordSuggestions = suggestions[word.toLowerCase()];
    if (wordSuggestions) {
        const container = document.getElementById('suggestions-container');
        const list = document.getElementById('suggestions-list');
        
        list.innerHTML = '';
        wordSuggestions.forEach(suggestion => {
            const span = document.createElement('span');
            span.className = 'suggestion-item';
            span.textContent = suggestion;
            span.onclick = function() {
                addSuggestionToVariations(suggestion);
            };
            list.appendChild(span);
        });
        
        container.style.display = 'block';
    } else {
        document.getElementById('suggestions-container').style.display = 'none';
    }
}

function addSuggestionToVariations(suggestion) {
    const variationsField = document.getElementById('variations');
    const currentValue = variationsField.value;
    
    if (currentValue) {
        if (!currentValue.includes(suggestion)) {
            variationsField.value = currentValue + ', ' + suggestion;
        }
    } else {
        variationsField.value = suggestion;
    }
}

// Individual variation management functions
function deleteVariation(wordId, variation, button) {
    if (!confirm('Delete "' + variation + '"?')) {
        return;
    }
    
    const data = new FormData();
    data.append('action', 'ml_delete_single_variation');
    data.append('word_id', wordId);
    data.append('variation', variation);
    data.append('nonce', '<?php echo wp_create_nonce('ml_word_variations'); ?>');
    
    fetch(ajaxurl, {
        method: 'POST',
        body: data
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            button.parentElement.remove();
            showMessage('Variation deleted successfully', 'success');
            updateVariationCount(wordId);
        } else {
            showMessage('Failed to delete variation: ' + result.data, 'error');
        }
    })
    .catch(error => {
        showMessage('Error: ' + error.message, 'error');
    });
}

function editVariation(textElement) {
    const currentText = textElement.textContent;
    const wordId = textElement.parentElement.dataset.wordId;
    
    const input = document.createElement('input');
    input.type = 'text';
    input.value = currentText;
    input.className = 'inline-edit';
    input.onblur = function() { saveVariation(this, textElement, wordId, currentText); };
    input.onkeypress = function(e) {
        if (e.key === 'Enter') {
            saveVariation(this, textElement, wordId, currentText);
        } else if (e.key === 'Escape') {
            textElement.textContent = currentText;
            textElement.style.display = 'inline';
            this.remove();
        }
    };
    
    textElement.style.display = 'none';
    textElement.parentElement.insertBefore(input, textElement);
    input.focus();
    input.select();
}

function saveVariation(input, textElement, wordId, originalText) {
    const newText = input.value.trim();
    
    if (newText === originalText) {
        textElement.style.display = 'inline';
        input.remove();
        return;
    }
    
    if (!newText) {
        showMessage('Variation cannot be empty', 'error');
        textElement.style.display = 'inline';
        input.remove();
        return;
    }
    
    const data = new FormData();
    data.append('action', 'ml_update_single_variation');
    data.append('word_id', wordId);
    data.append('old_variation', originalText);
    data.append('new_variation', newText);
    data.append('nonce', '<?php echo wp_create_nonce('ml_word_variations'); ?>');
    
    fetch(ajaxurl, {
        method: 'POST',
        body: data
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            textElement.textContent = newText;
            textElement.parentElement.dataset.variation = newText;
            textElement.style.display = 'inline';
            input.remove();
            showMessage('Variation updated successfully', 'success');
        } else {
            showMessage('Failed to update variation: ' + result.data, 'error');
            textElement.style.display = 'inline';
            input.remove();
        }
    })
    .catch(error => {
        showMessage('Error: ' + error.message, 'error');
        textElement.style.display = 'inline';
        input.remove();
    });
}

function showAddVariation(wordId) {
    const container = document.getElementById('variations-' + wordId);
    const input = container.querySelector('.add-variation-input');
    const button = container.querySelector('.add-variation-btn');
    
    input.style.display = 'inline-block';
    button.style.display = 'none';
    input.focus();
}

function handleAddVariation(event, wordId) {
    if (event.key === 'Enter') {
        const input = event.target;
        const newVariation = input.value.trim();
        
        if (!newVariation) {
            hideAddVariation(wordId);
            return;
        }
        
        const data = new FormData();
        data.append('action', 'ml_add_single_variation');
        data.append('word_id', wordId);
        data.append('variation', newVariation);
        data.append('nonce', '<?php echo wp_create_nonce('ml_word_variations'); ?>');
        
        fetch(ajaxurl, {
            method: 'POST',
            body: data
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                addVariationElement(wordId, newVariation);
                input.value = '';
                hideAddVariation(wordId);
                showMessage('Variation added successfully', 'success');
                updateVariationCount(wordId);
            } else {
                showMessage('Failed to add variation: ' + result.data, 'error');
            }
        })
        .catch(error => {
            showMessage('Error: ' + error.message, 'error');
        });
    } else if (event.key === 'Escape') {
        hideAddVariation(wordId);
    }
}

function hideAddVariation(wordId) {
    const container = document.getElementById('variations-' + wordId);
    const input = container.querySelector('.add-variation-input');
    const button = container.querySelector('.add-variation-btn');
    
    input.style.display = 'none';
    input.value = '';
    button.style.display = 'inline-block';
}

function addVariationElement(wordId, variation) {
    const container = document.getElementById('variations-' + wordId);
    const addButton = container.querySelector('.add-variation-btn');
    
    const span = document.createElement('span');
    span.className = 'variation-option';
    span.dataset.wordId = wordId;
    span.dataset.variation = variation;
    
    span.innerHTML = `
        <span class="variation-text" onclick="editVariation(this)">${variation}</span>
        <button class="variation-delete" onclick="deleteVariation(${wordId}, '${variation}', this)" title="Delete this variation">×</button>
    `;
    
    container.insertBefore(span, addButton.previousElementSibling);
}

function updateVariationCount(wordId) {
    const container = document.getElementById('variations-' + wordId);
    const variations = container.querySelectorAll('.variation-option').length;
    const statsElement = container.parentElement.querySelector('.variation-stats');
    
    if (statsElement) {
        const currentText = statsElement.textContent;
        const newText = currentText.replace(/\d+ variations/, variations + ' variations');
        statsElement.textContent = newText;
    }
}

function showMessage(message, type) {
    const div = document.createElement('div');
    div.className = 'notice notice-' + type;
    div.innerHTML = '<p>' + message + '</p>';
    div.style.position = 'fixed';
    div.style.top = '50px';
    div.style.right = '20px';
    div.style.zIndex = '9999';
    div.style.minWidth = '300px';
    
    document.body.appendChild(div);
    
    setTimeout(() => {
        div.remove();
    }, 3000);
}
</script>