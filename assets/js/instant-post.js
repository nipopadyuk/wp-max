jQuery(document).ready(function($) {
    $('.wp-max-instant-send').on('click', function() {
        var $button = $(this);
        var postId = $button.data('post-id');
        
        if (!$button.prop('disabled')) {
            $button.prop('disabled', true).text(wpMaxInstant.strings.sending);
            
            $.ajax({
                url: wpMaxInstant.ajaxurl,
                type: 'POST',
                data: {
                    action: 'wp_max_instant_send',
                    nonce: wpMaxInstant.nonce,
                    post_id: postId
                },
                success: function(response) {
                    if (response.success) {
                        $button.replaceWith('<span class="wp-max-instant-sent" title="' + wpMaxInstant.strings.success + '">✓</span>');
                    } else {
                        $button.prop('disabled', false).text(wpMaxInstant.strings.error);
                        alert(response.data.message || wpMaxInstant.strings.error);
                    }
                },
                error: function() {
                    $button.prop('disabled', false).text(wpMaxInstant.strings.error);
                    alert(wpMaxInstant.strings.error);
                }
            });
        }
    });
});

