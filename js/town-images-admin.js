/**
 * Town Images Admin JavaScript
 * Handles town-specific image management and validation
 */

(function($) {
    'use strict';
    
    var TownImagesAdmin = {
        
        init: function() {
            this.bindEvents();
            this.loadImageStats();
            this.addValidationInfo();
        },
        
        bindEvents: function() {
            // Validate images button
            $(document).on('click', '.validate-town-images', this.validateImages);
            
            // Preview shortcode examples
            $(document).on('click', '.show-shortcode-examples', this.showShortcodeExamples);
            
            // Image upload validation
            $('input[name="images[]"]').on('change', this.preValidateUploads);
        },
        
        loadImageStats: function() {
            var townId = this.getCurrentTownId();
            if (!townId) return;
            
            $.post(ajaxurl, {
                action: 'ml_get_town_images',
                town_id: townId,
                nonce: mlTownImages.nonce
            }, function(response) {
                if (response.success) {
                    TownImagesAdmin.updateImageStats(response.data);
                }
            });
        },
        
        validateImages: function() {
            var townId = TownImagesAdmin.getCurrentTownId();
            
            $.post(ajaxurl, {
                action: 'ml_validate_image_sizes',
                town_id: townId,
                nonce: mlTownImages.nonce
            }, function(response) {
                if (response.success) {
                    TownImagesAdmin.displayValidationResults(response.data);
                }
            });
        },
        
        preValidateUploads: function() {
            var files = this.files;
            var warnings = [];
            var maxSize = 5 * 1024 * 1024; // 5MB
            
            for (var i = 0; i < files.length; i++) {
                var file = files[i];
                
                // Check file size
                if (file.size > maxSize) {
                    warnings.push('File "' + file.name + '" is larger than 5MB');
                }
                
                // Check file type
                if (!file.type.match(/^image\/(jpeg|jpg|png|gif|webp)$/)) {
                    warnings.push('File "' + file.name + '" is not a supported image format');
                }
            }
            
            if (warnings.length > 0) {
                alert('Upload warnings:\n' + warnings.join('\n'));
            }
        },
        
        updateImageStats: function(images) {
            var statsHtml = '<div class="town-image-stats">';
            statsHtml += '<strong>Current Images:</strong> ' + images.length;
            
            if (images.length > 0) {
                statsHtml += ' | <button type="button" class="button validate-town-images">Validate Sizes</button>';
                statsHtml += ' | <button type="button" class="button show-shortcode-examples">Show Usage Examples</button>';
            }
            
            statsHtml += '</div>';
            
            // Add after image description field
            $('textarea[name="img_description"]').closest('tr').after(
                '<tr><td colspan="2">' + statsHtml + '</td></tr>'
            );
        },
        
        displayValidationResults: function(validation) {
            var resultsHtml = '<div class="validation-results" style="margin: 15px 0; padding: 15px; border: 1px solid #ddd; background: #f9f9f9;">';
            resultsHtml += '<h4>🔍 Image Validation Results</h4>';
            
            if (validation.is_consistent) {
                resultsHtml += '<div style="color: green;">✅ All images have consistent dimensions</div>';
                
                if (Object.keys(validation.size_groups).length > 0) {
                    var dimensions = Object.keys(validation.size_groups)[0];
                    resultsHtml += '<div>📐 Standard size: ' + dimensions + '</div>';
                }
            } else {
                resultsHtml += '<div style="color: red;">⚠️ Image size issues detected:</div>';
                resultsHtml += '<ul>';
                
                validation.issues.forEach(function(issue) {
                    resultsHtml += '<li>' + issue.message + '</li>';
                });
                
                resultsHtml += '</ul>';
                
                if (validation.size_groups) {
                    resultsHtml += '<div><strong>Size Groups Found:</strong></div>';
                    Object.keys(validation.size_groups).forEach(function(size) {
                        resultsHtml += '<div>• ' + size + ': ' + validation.size_groups[size].length + ' images</div>';
                    });
                }
            }
            
            resultsHtml += '</div>';
            
            // Remove existing results and add new ones
            $('.validation-results').remove();
            $('.town-image-stats').after(resultsHtml);
        },
        
        showShortcodeExamples: function() {
            var townName = $('#town_name').val() || 'YourTown';
            
            var examplesHtml = '<div class="shortcode-examples" style="margin: 15px 0; padding: 15px; border: 1px solid #ddd; background: #f0f8ff;">';
            examplesHtml += '<h4>📋 Shortcode Usage Examples</h4>';
            examplesHtml += '<div style="font-family: monospace; margin: 10px 0;">';
            
            examplesHtml += '<div><strong>Basic random image:</strong><br>';
            examplesHtml += '<code>[town-image]</code></div><br>';
            
            examplesHtml += '<div><strong>With custom CSS class:</strong><br>';
            examplesHtml += '<code>[town-image class="hero-image"]</code></div><br>';
            
            examplesHtml += '<div><strong>With location-aware alt text:</strong><br>';
            examplesHtml += '<code>[town-image alt="Wedding venues in [TOWN]"]</code><br>';
            examplesHtml += '<small>Result: "Wedding venues in ' + townName + '"</small></div><br>';
            
            examplesHtml += '<div><strong>Truly random (changes each page load):</strong><br>';
            examplesHtml += '<code>[town-image-random]</code></div><br>';
            
            examplesHtml += '<div><strong>Consistent per service/page:</strong><br>';
            examplesHtml += '<code>[town-image seed="wedding-photography"]</code><br>';
            examplesHtml += '<small>Same image for all "wedding-photography" pages in ' + townName + '</small></div>';
            
            examplesHtml += '</div>';
            examplesHtml += '<div style="margin-top: 15px; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7;">';
            examplesHtml += '<strong>💡 Pro Tip:</strong> Upload 5-10 images per town for best variety. Ensure all images are the same size (e.g., 800×600px) for consistent layouts.';
            examplesHtml += '</div>';
            examplesHtml += '</div>';
            
            // Remove existing examples and add new ones
            $('.shortcode-examples').remove();
            $('.validation-results').length ? 
                $('.validation-results').after(examplesHtml) : 
                $('.town-image-stats').after(examplesHtml);
        },
        
        getCurrentTownId: function() {
            return $('input[name="townid"]').val();
        },
        
        addValidationInfo: function() {
            // Add helpful info about image requirements
            var infoHtml = '<div style="margin-top: 10px; padding: 10px; background: #e7f3ff; border-left: 4px solid #2196f3;">';
            infoHtml += '<strong>📸 Town Image System:</strong><br>';
            infoHtml += '• Upload multiple images for this town<br>';
            infoHtml += '• Use <code>[town-image]</code> shortcode in your content<br>';
            infoHtml += '• Each page will randomly select from this town\'s images<br>';
            infoHtml += '• Ensure all images are the same dimensions for best results';
            infoHtml += '</div>';
            
            $('textarea[name="img_description"]').closest('td').append(infoHtml);
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        TownImagesAdmin.init();
    });
    
})(jQuery);