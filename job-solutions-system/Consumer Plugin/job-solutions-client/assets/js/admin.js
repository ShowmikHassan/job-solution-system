/**
 * Job Solutions Client - Admin JavaScript
 * @version 1.1.0
 */

(function ($) {
    'use strict';

    // Toast notification system
    var jsscToast = {
        container: null,

        init: function () {
            if (!this.container) {
                this.container = $('<div class="jssc-toast-container"></div>');
                $('body').append(this.container);
            }
        },

        show: function (type, title, message, duration) {
            this.init();
            duration = duration || 5000;

            var icons = {
                success: 'dashicons-yes-alt',
                error: 'dashicons-warning',
                warning: 'dashicons-flag',
                info: 'dashicons-info'
            };

            var toast = $(`
                <div class="jssc-toast jssc-toast-${type}">
                    <div class="jssc-toast-icon">
                        <span class="dashicons ${icons[type]}"></span>
                    </div>
                    <div class="jssc-toast-content">
                        <div class="jssc-toast-title">${title}</div>
                        <div class="jssc-toast-message">${message}</div>
                    </div>
                    <button class="jssc-toast-close">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
            `);

            this.container.append(toast);

            var closeToast = function () {
                toast.addClass('toast-closing');
                setTimeout(function () {
                    toast.remove();
                }, 300);
            };

            toast.find('.jssc-toast-close').on('click', closeToast);

            if (duration > 0) {
                setTimeout(closeToast, duration);
            }

            return toast;
        },

        success: function (title, message) {
            return this.show('success', title, message);
        },

        error: function (title, message) {
            return this.show('error', title, message);
        },

        warning: function (title, message) {
            return this.show('warning', title, message);
        },

        info: function (title, message) {
            return this.show('info', title, message);
        }
    };

    // Make globally available
    window.jsscToast = jsscToast;

    $(document).ready(function () {
        initTogglePassword();
        initTestConnection();
        initClearCache();
        initFlushPermalinks();
        initColorPickers();
        initRadioCards();

        // Show save notification if URL has settings-updated
        if (window.location.search.indexOf('settings-updated=true') !== -1) {
            jsscToast.success('Settings Saved', 'Your settings have been saved successfully.');
        }
    });

    $(window).on('load', function () {
        initColorPickers();
    });

    /**
     * Toggle password visibility
     */
    function initTogglePassword() {
        $('#jssc-toggle-key').on('click', function () {
            var input = $('#jssc_api_key');
            var icon = $(this).find('.dashicons');

            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
            } else {
                input.attr('type', 'password');
                icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
            }
        });
    }

    /**
     * Initialize Radio Cards & Pagination Options
     */
    function initRadioCards() {
        // Radio Cards
        $(document).on('change', '.jssc-radio-card input[type="radio"]', function () {
            var name = $(this).attr('name');
            $('.jssc-radio-card input[name="' + name + '"]').each(function () {
                $(this).closest('.jssc-radio-card').removeClass('selected');
            });
            $(this).closest('.jssc-radio-card').addClass('selected');
        });

        // Pagination Options (Small Buttons)
        $(document).on('click', '.jssc-pagination-option', function (e) {
            // Prevent recursive loop if clicking directly on the input
            if (e.target.tagName === 'INPUT') return;

            e.preventDefault();
            $(this).find('input[type="radio"]').prop('checked', true).trigger('change');
        });

        $(document).on('change', '.jssc-pagination-option input[type="radio"]', function () {
            var name = $(this).attr('name');
            $('.jssc-pagination-option input[name="' + name + '"]').each(function () {
                $(this).closest('.jssc-pagination-option').removeClass('active');
            });
            $(this).closest('.jssc-pagination-option').addClass('active');
        });
    }

    /**
     * Test API connection
     */
    function initTestConnection() {
        var testBtn = $('#jssc-test-connection');
        var modal = $('#jssc-test-modal');
        var closeBtn = $('#jssc-close-test-modal');

        testBtn.on('click', function () {
            // Show modal with loading state
            modal.fadeIn();
            $('#jssc-test-icon').html('<span class="dashicons dashicons-update jssc-spin"></span>');
            $('#jssc-test-title').text(jsscAdmin.i18n.testing);
            $('#jssc-test-message').text('');
            $('#jssc-test-data').html('').hide();
            closeBtn.hide();

            // Make AJAX request
            $.post(jsscAdmin.ajaxUrl, {
                action: 'jssc_test_connection',
                nonce: jsscAdmin.nonce
            }, function (response) {
                if (response.success) {
                    $('#jssc-test-icon').html('<span class="dashicons dashicons-yes-alt" style="color: #10b981;"></span>');
                    $('#jssc-test-title').text(jsscAdmin.i18n.success);

                    if (response.data.data) {
                        var html = '';
                        if (response.data.data.client_name) {
                            html += '<div class="jssc-data-item"><strong>Client:</strong> <span>' + escapeHtml(response.data.data.client_name) + '</span></div>';
                        }
                        if (response.data.data.access_level) {
                            var accessLevel = response.data.data.access_level;
                            accessLevel = accessLevel.charAt(0).toUpperCase() + accessLevel.slice(1);
                            html += '<div class="jssc-data-item"><strong>Access:</strong> <span>' + escapeHtml(accessLevel) + '</span></div>';
                        }
                        if (response.data.data.rate_limit) {
                            html += '<div class="jssc-data-item"><strong>Rate Limit:</strong> <span>' + response.data.data.rate_limit + ' req/min</span></div>';
                        }
                        if (response.data.data.allowed_exams && response.data.data.allowed_exams.length) {
                            html += '<div class="jssc-data-item"><strong>Allowed Exams:</strong> <span>' + escapeHtml(response.data.data.allowed_exams.join(', ')) + '</span></div>';
                        }

                        if (html) {
                            $('#jssc-test-data').html(html).show();
                        }
                    }

                    // Also show toast
                    jsscToast.success('Connection Successful', 'API connection verified successfully.');
                } else {
                    var status = response.data.status || 'error';

                    if (status === 'blocked') {
                        $('#jssc-test-icon').html('<span class="dashicons dashicons-shield" style="color: #dc2626;"></span>'); // Red shield
                        $('#jssc-test-title').text('Firewall Block Detected');
                    } else {
                        $('#jssc-test-icon').html('<span class="dashicons dashicons-warning" style="color: #ef4444;"></span>');
                        $('#jssc-test-title').text(jsscAdmin.i18n.failed);
                    }

                    // Use HTML to allow formatting from server
                    $('#jssc-test-message').html(response.data.message || 'Unknown error');

                    // Show error toast
                    jsscToast.error('Connection Failed', response.data.message ? 'Check the error message for details.' : 'Unknown error occurred');
                }

                closeBtn.show();
            }).fail(function () {
                $('#jssc-test-icon').html('<span class="dashicons dashicons-warning" style="color: #ef4444;"></span>');
                $('#jssc-test-title').text(jsscAdmin.i18n.failed);
                $('#jssc-test-message').text('Network error');
                closeBtn.show();

                jsscToast.error('Network Error', 'Failed to connect to the server');
            });
        });

        closeBtn.on('click', function () {
            modal.fadeOut();
        });

        // Close on overlay click
        modal.on('click', function (e) {
            if (e.target === this) {
                modal.fadeOut();
            }
        });
    }

    /**
     * Clear cache
     */
    function initClearCache() {
        $('#jssc-clear-cache').on('click', function () {
            var btn = $(this);
            var originalText = btn.html();

            btn.prop('disabled', true).html('<span class="dashicons dashicons-update jssc-spin"></span> ' + jsscAdmin.i18n.clearing);

            $.post(jsscAdmin.ajaxUrl, {
                action: 'jssc_clear_cache',
                nonce: jsscAdmin.nonce
            }, function (response) {
                btn.prop('disabled', false);

                if (response.success) {
                    btn.html('<span class="dashicons dashicons-yes"></span> ' + jsscAdmin.i18n.cleared);
                    jsscToast.success('Cache Cleared', 'All cached API responses have been cleared.');
                    setTimeout(function () {
                        btn.html(originalText);
                    }, 2000);
                } else {
                    btn.html(originalText);
                    jsscToast.error('Error', response.data.message || 'Failed to clear cache');
                }
            }).fail(function () {
                btn.prop('disabled', false).html(originalText);
                jsscToast.error('Network Error', 'Failed to connect to the server');
            });
        });
    }

    /**
     * Flush Permalinks
     */
    function initFlushPermalinks() {
        $('#jssc-flush-permalinks').on('click', function () {
            var btn = $(this);
            var originalText = btn.html();

            btn.prop('disabled', true).html('<span class="dashicons dashicons-update jssc-spin"></span> Flushing...');

            $.post(jsscAdmin.ajaxUrl, {
                action: 'jssc_flush_permalinks',
                nonce: jsscAdmin.nonce
            }, function (response) {
                btn.prop('disabled', false);

                if (response.success) {
                    btn.html('<span class="dashicons dashicons-yes"></span> Flushed!');
                    jsscToast.success('Permalinks Flushed', 'Rewrite rules have been flushed successfully.');
                    setTimeout(function () {
                        btn.html(originalText);
                    }, 2000);
                } else {
                    btn.html(originalText);
                    jsscToast.error('Error', response.data.message || 'Failed to flush permalinks');
                }
            }).fail(function () {
                btn.prop('disabled', false).html(originalText);
                jsscToast.error('Network Error', 'Failed to connect to the server');
            });
        });
    }

    /**
     * Initialize Color Pickers
     */
    function initColorPickers() {
        if ($.fn.wpColorPicker) {
            $('.jssc-color-picker').wpColorPicker();
        }
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        if (!text) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

})(jQuery);

