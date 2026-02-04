jQuery(document).ready(function ($) {
    // Single generate button
    $(document).on('click', '.generate-summary', function (e) {
        e.preventDefault();
        const btn = $(this);
        const postId = btn.data('post-id');

        btn.prop('disabled', true).text('Generating...');

        $.post(aagAjax.ajaxurl, {
            action: 'aag_generate_summary',
            post_id: postId,
            nonce: aagAjax.nonce
        }, function (response) {
            if (response.success) {
                btn.text('Regenerate');
                $('.summary-status-' + postId).html('✓ Generated');
                alert('Summary generated successfully!');
                location.reload();
            } else {
                alert('Error: ' + response.data.message);
            }
        }).always(function () {
            btn.prop('disabled', false);
        });
    });

    // Toggle visibility
    $(document).on('click', '.toggle-visibility', function (e) {
        e.preventDefault();
        const btn = $(this);
        const postId = btn.data('post-id');

        $.post(aagAjax.ajaxurl, {
            action: 'aag_toggle_summary',
            post_id: postId,
            nonce: aagAjax.nonce
        }, function (response) {
            if (response.success) {
                const icon = response.data.hidden ? '👁️ LLM Only' : '👥 Everyone';
                $('.visibility-status-' + postId).text(icon);
            }
        });
    });

    // Bulk generate
    $('#bulk-generate').click(function () {
        const selected = $('.post-checkbox:checked').map(function () {
            return $(this).val();
        }).get();

        if (selected.length === 0) {
            alert('Please select at least one post');
            return;
        }

        let completed = 0;
        selected.forEach(function (postId) {
            setTimeout(function () {
                $.post(aagAjax.ajaxurl, {
                    action: 'aag_generate_summary',
                    post_id: postId,
                    nonce: aagAjax.nonce
                }, function () {
                    completed++;
                    if (completed === selected.length) {
                        alert('All summaries generated!');
                        location.reload();
                    }
                });
            }, completed * 500);
        });
    });

    // Select all
    $('#select-all').change(function () {
        $('.post-checkbox').prop('checked', $(this).prop('checked'));
    });

    // Test API Connection
    $('#aag-test-api').click(function (e) {
        e.preventDefault();
        const btn = $(this);
        const status = $('#aag-test-status');
        const apiKey = $('#api_key').val();
        const apiModel = $('#api_model').val();

        if (!apiKey) {
            alert('Please enter an API Key first.');
            return;
        }

        btn.prop('disabled', true);
        status.html('<span class="spinner is-active" style="float:none; margin:0 5px;"></span>');

        $.post(aagAjax.ajaxurl, {
            action: 'aag_test_connection',
            api_key: apiKey,
            api_model: apiModel,
            nonce: aagAjax.nonce
        }, function (response) {
            if (response.success) {
                status.html('<span style="color: #46b450; font-size: 20px; line-height: 1; margin-left: 5px;" title="' + response.data.message + '">✔</span>');
            } else {
                status.html('<span style="color: #dc3232; font-size: 20px; line-height: 1; margin-left: 5px;" title="' + response.data.message + '">✘</span>');
                alert('Connection Failed: ' + response.data.message);
            }
        }).fail(function () {
            status.html('<span style="color: #dc3232; font-size: 20px; line-height: 1; margin-left: 5px;">✘</span>');
            alert('An error occurred while testing the connection.');
        }).always(function () {
            btn.prop('disabled', false);
        });
    });
});
