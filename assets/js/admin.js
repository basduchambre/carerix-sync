(function($) {
    'use strict';

    let fetchedVacancies = [];

    $(document).ready(function() {
        // Test Connection button (settings page)
        $('#carerix-sync-test-connection').on('click', function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const $status = $('#carerix-sync-test-status');
            const $result = $('#carerix-sync-test-result');
            
            // Disable button and show loading state
            $button.prop('disabled', true);
            $status.html('<span class="spinner is-active" style="float:none;margin:0;"></span> ' + carerixSync.strings.testing);
            $result.html('');
            
            // Make REST API request
            $.ajax({
                url: carerixSync.restUrl + 'test-connection',
                type: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', carerixSync.nonce);
                },
                contentType: 'application/json',
                data: JSON.stringify({}),
                success: function(response) {
                    $button.prop('disabled', false);
                    
                    if (response.success) {
                        $status.html('<span style="color: #46b450;">✓</span> ' + carerixSync.strings.success);
                        $result.html(
                            '<div class="notice notice-success is-dismissible">' +
                            '<p><strong>' + carerixSync.strings.success + '</strong></p>' +
                            '<p>' + (response.message || response.data?.message || 'Connection successful') + '</p>' +
                            '</div>'
                        );
                    } else {
                        $status.html('<span style="color: #dc3232;">✗</span> ' + carerixSync.strings.error);
                        $result.html(
                            '<div class="notice notice-error is-dismissible">' +
                            '<p><strong>' + carerixSync.strings.error + '</strong></p>' +
                            '<p>' + (response.message || response.data?.message || 'Unknown error occurred') + '</p>' +
                            '</div>'
                        );
                    }
                },
                error: function(xhr, status, error) {
                    $button.prop('disabled', false);
                    $status.html('<span style="color: #dc3232;">✗</span> ' + carerixSync.strings.error);
                    $result.html(
                        '<div class="notice notice-error is-dismissible">' +
                        '<p><strong>' + carerixSync.strings.error + '</strong></p>' +
                        '<p>' + error + '</p>' +
                        '</div>'
                    );
                }
            });
        });

        // Sync Vacancies button (main page)
        $('#carerix-sync-vacancies').on('click', function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const $status = $('#carerix-sync-status');
            const $result = $('#carerix-sync-result');
            const $preview = $('#carerix-sync-preview');
            const $debug = $('#carerix-sync-debug');
            
            // Reset state
            $button.prop('disabled', true);
            $status.html('<span class="spinner is-active" style="float:none;margin:0;"></span> ' + carerixSync.strings.fetching);
            $result.html('<div class="notice notice-info"><p><span class="spinner is-active" style="float:none;margin:0;"></span> Identifying active vacancies and fetching details (this may take a moment)...</p></div>');
            $preview.hide();
            $debug.hide();
            fetchedVacancies = [];
            
            // Make REST API request to fetch vacancies
            $.ajax({
                url: carerixSync.restUrl + 'fetch-vacancies',
                type: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', carerixSync.nonce);
                },
                contentType: 'application/json',
                data: JSON.stringify({}),
                success: function(response) {
                    $button.prop('disabled', false);
                    
                    if (response.success && response.vacancies) {
                        fetchedVacancies = response.vacancies;
                        const totalCount = response.total_count || fetchedVacancies.length;
                        const activeCount = response.active_count || totalCount;
                        const totalAvailable = response.total_available || totalCount;
                        
                        $status.html('<span style="color: #46b450;">✓</span> ' + totalCount + ' active vacancies found');
                        
                        // Show debug panel with raw response
                        if (response.raw_response) {
                            $('#carerix-sync-debug-content').text(response.raw_response);
                            $debug.show();
                        }
                        
                        // Show preview
                        displayPreview(fetchedVacancies);
                        $preview.show();
                        
                        let message = '<div class="notice notice-success is-dismissible">' +
                            '<p><strong>' + totalCount + ' active vacancies fetched successfully!</strong></p>';
                        
                        if (totalAvailable > activeCount) {
                            message += '<p><em>Note: Found ' + activeCount + ' active vacancies (publicationEnd in the future) out of ' + totalAvailable + ' total vacancies.</em></p>';
                        }
                        
                        message += '<p>Review the preview below and click "Confirm & Create Posts" to create WordPress posts.</p>' +
                            '</div>';
                        
                        $result.html(message);
                    } else {
                        $status.html('<span style="color: #dc3232;">✗</span> Failed');
                        $result.html(
                            '<div class="notice notice-error is-dismissible">' +
                            '<p><strong>Error fetching vacancies</strong></p>' +
                            '<p>' + (response.message || 'Unknown error occurred') + '</p>' +
                            '</div>'
                        );
                    }
                },
                error: function(xhr, status, error) {
                    $button.prop('disabled', false);
                    $status.html('<span style="color: #dc3232;">✗</span> Failed');
                    
                    let errorMsg = error;
                    if (status === 'timeout') {
                        errorMsg = 'Request timed out. The sync may still be processing. Please try again or check if posts were created.';
                    }
                    
                    $result.html(
                        '<div class="notice notice-error is-dismissible">' +
                        '<p><strong>Error fetching vacancies</strong></p>' +
                        '<p>' + errorMsg + '</p>' +
                        '</div>'
                    );
                }
            });
        });

        // Confirm & Create Posts button
        $('#carerix-sync-confirm-create').on('click', function(e) {
            e.preventDefault();
            
            if (fetchedVacancies.length === 0) {
                alert('No vacancies to create.');
                return;
            }
            
            const $button = $(this);
            const $result = $('#carerix-sync-result');
            
            $button.prop('disabled', true);
            $button.text(carerixSync.strings.creating);
            $result.html('<div class="notice notice-info"><p><span class="spinner is-active" style="float:none;margin:0;"></span> Creating posts...</p></div>');
            
            $.ajax({
                url: carerixSync.restUrl + 'create-posts',
                type: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', carerixSync.nonce);
                },
                contentType: 'application/json',
                data: JSON.stringify({
                    vacancies: fetchedVacancies
                }),
                success: function(response) {
                    $button.prop('disabled', false);
                    $button.text(carerixSync.strings.confirmCreate);
                    
                    if (response.success) {
                        let message = '<div class="notice notice-success is-dismissible">' +
                            '<p><strong>Posts created successfully!</strong></p>' +
                            '<ul>' +
                            '<li>Created: ' + response.created + ' posts</li>' +
                            '<li>Skipped: ' + response.skipped + ' posts (already exist)</li>';
                        
                        if (response.errors && response.errors.length > 0) {
                            message += '<li>Errors: ' + response.errors.length + '</li>';
                        }
                        message += '</ul>';
                        
                        if (response.errors && response.errors.length > 0) {
                            message += '<p><strong>Errors:</strong></p><ul>';
                            response.errors.forEach(function(error) {
                                message += '<li>' + error + '</li>';
                            });
                            message += '</ul>';
                        }
                        
                        message += '</div>';
                        
                        $result.html(message);
                        $('#carerix-sync-preview').hide();
                        fetchedVacancies = [];
                    } else {
                        $result.html(
                            '<div class="notice notice-error is-dismissible">' +
                            '<p><strong>Error creating posts</strong></p>' +
                            '<p>' + (response.message || 'Unknown error occurred') + '</p>' +
                            '</div>'
                        );
                    }
                },
                error: function(xhr, status, error) {
                    $button.prop('disabled', false);
                    $button.text(carerixSync.strings.confirmCreate);
                    $result.html(
                        '<div class="notice notice-error is-dismissible">' +
                        '<p><strong>Error creating posts</strong></p>' +
                        '<p>' + error + '</p>' +
                        '</div>'
                    );
                }
            });
        });

        // Cancel button
        $('#carerix-sync-cancel').on('click', function(e) {
            e.preventDefault();
            $('#carerix-sync-preview').hide();
            fetchedVacancies = [];
        });

        // Display preview function
        function displayPreview(vacancies) {
            if (vacancies.length === 0) {
                $('#carerix-sync-preview-content').html('<p>No vacancies found.</p>');
                return;
            }

            let html = '<table class="wp-list-table widefat fixed striped">' +
                '<thead>' +
                '<tr>' +
                '<th style="width: 50px;">#</th>' +
                '<th>Title</th>' +
                '<th>Publication ID</th>' +
                '<th>Company</th>' +
                '<th>Location</th>' +
                '</tr>' +
                '</thead>' +
                '<tbody>';

            vacancies.forEach(function(vacancy, index) {
                // Get title from toVacancy, fallback to company + location
                let title = 'N/A';
                if (vacancy.toVacancy && vacancy.toVacancy.jobTitle) {
                    title = vacancy.toVacancy.jobTitle;
                } else {
                    const parts = [];
                    if (vacancy.toCompany && vacancy.toCompany.name) {
                        parts.push(vacancy.toCompany.name);
                    }
                    if (vacancy.workLocation) {
                        parts.push(vacancy.workLocation);
                    }
                    title = parts.length > 0 ? parts.join(' - ') : 'N/A';
                }
                
                const company = (vacancy.toCompany && vacancy.toCompany.name) || 'N/A';
                const location = vacancy.workLocation || (vacancy.toRegion && vacancy.toRegion.label) || 'N/A';
                
                html += '<tr>' +
                    '<td>' + (index + 1) + '</td>' +
                    '<td><strong>' + title + '</strong></td>' +
                    '<td>' + (vacancy.publicationID || 'N/A') + '</td>' +
                    '<td>' + company + '</td>' +
                    '<td>' + location + '</td>' +
                    '</tr>';
            });

            html += '</tbody></table>';
            html += '<p><strong>Total: ' + vacancies.length + ' vacancies</strong></p>';

            $('#carerix-sync-preview-content').html(html);
        }
    });
})(jQuery);

