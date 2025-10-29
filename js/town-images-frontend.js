/**
 * Town Images Frontend JavaScript
 * Handles frontend functionality for town images
 */

(function($) {
    'use strict';
    
    var TownImagesFrontend = {
        
        init: function() {
            this.enhanceImages();
            this.addLazyLoading();
        },
        
        enhanceImages: function() {
            $('.town-image').each(function() {
                var $img = $(this);
                var townId = $img.data('town-id');
                var imageId = $img.data('image-id');
                
                // Add data attributes for analytics
                $img.attr('data-ml-type', 'town-image');
                $img.attr('data-ml-town', townId);
                
                // Add error handling
                $img.on('error', function() {
                    console.log('Town image failed to load:', imageId);
                    // Could trigger fallback image loading here
                });
                
                // Add load success tracking
                $img.on('load', function() {
                    $img.addClass('town-image-loaded');
                });
            });
        },
        
        addLazyLoading: function() {
            // Simple lazy loading for town images
            if ('IntersectionObserver' in window) {
                var imageObserver = new IntersectionObserver(function(entries, observer) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            var img = entry.target;
                            if (img.dataset.src) {
                                img.src = img.dataset.src;
                                img.classList.remove('lazy');
                                imageObserver.unobserve(img);
                            }
                        }
                    });
                });
                
                $('.town-image.lazy').each(function() {
                    imageObserver.observe(this);
                });
            }
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        TownImagesFrontend.init();
    });
    
})(jQuery);