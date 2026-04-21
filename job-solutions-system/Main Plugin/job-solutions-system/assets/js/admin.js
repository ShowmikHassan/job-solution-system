/**
 * Job Solutions System - Premium Admin JavaScript
 * Modern interactions with toast notifications and smooth animations
 * @version 4.0.0
 */

(function ($) {
    'use strict';

    // Global variables
    var parsedPasteData = null;
    var parsedCsvData = null;
    var importCancelled = false;

    // ==========================================================================
    // Toast Notification System
    // ==========================================================================

    window.jssToast = {
        container: null,

        init: function () {
            if (!this.container) {
                this.container = $('<div class="jss-toast-container"></div>');
                $('body').append(this.container);
            }
        },

        show: function (type, title, message, duration) {
            this.init();
            duration = duration || 5000;

            var icons = {
                success: 'dashicons-yes-alt',
                error: 'dashicons-dismiss',
                warning: 'dashicons-warning',
                info: 'dashicons-info'
            };

            var toast = $('<div class="jss-toast jss-toast-' + type + '">' +
                '<div class="jss-toast-icon"><span class="dashicons ' + icons[type] + '"></span></div>' +
                '<div class="jss-toast-content">' +
                '<div class="jss-toast-title">' + title + '</div>' +
                '<div class="jss-toast-message">' + message + '</div>' +
                '</div>' +
                '<button class="jss-toast-close"><span class="dashicons dashicons-no-alt"></span></button>' +
                '</div>');

            this.container.append(toast);

            // Close button
            toast.find('.jss-toast-close').on('click', function () {
                toast.addClass('hiding');
                setTimeout(function () { toast.remove(); }, 300);
            });

            // Auto dismiss
            setTimeout(function () {
                if (toast.length && !toast.hasClass('hiding')) {
                    toast.addClass('hiding');
                    setTimeout(function () { toast.remove(); }, 300);
                }
            }, duration);

            return toast;
        },

        success: function (title, message, duration) {
            return this.show('success', title, message || '', duration);
        },

        error: function (title, message, duration) {
            return this.show('error', title, message || '', duration || 8000);
        },

        warning: function (title, message, duration) {
            return this.show('warning', title, message || '', duration || 6000);
        },

        info: function (title, message, duration) {
            return this.show('info', title, message || '', duration);
        }
    };

    // ==========================================================================
    // Modal System
    // ==========================================================================

    window.jssModal = {
        show: function (modalId) {
            var modal = $('#' + modalId);
            modal.css('display', 'flex');
            setTimeout(function () { modal.addClass('show'); }, 10);

            // ESC to close
            $(document).on('keydown.jssModal', function (e) {
                if (e.key === 'Escape') {
                    jssModal.hide(modalId);
                }
            });
        },

        hide: function (modalId) {
            var modal = $('#' + modalId);
            modal.removeClass('show');
            setTimeout(function () { modal.css('display', 'none'); }, 300);
            $(document).off('keydown.jssModal');
        }
    };

    // ==========================================================================
    // Document Ready
    // ==========================================================================

    $(document).ready(function () {
        initCsvUpload();
        initPasteImport();
        initDeleteTab();
        initRadioCards();
        initColorReset();
        initAPIClientManagement();
        initFlushPermalinks();
        initAnalytics();

        // Show save notification if URL has settings-updated
        if (window.location.search.indexOf('settings-updated=true') !== -1) {
            jssToast.success('Settings Saved', 'Your changes have been saved successfully.');
        }
    });

    // ==========================================================================
    // Radio Cards Enhancement
    // ==========================================================================

    function initRadioCards() {
        // Radio Cards
        $(document).on('change', '.jss-radio-card input[type="radio"]', function () {
            var name = $(this).attr('name');
            $('.jss-radio-card input[name="' + name + '"]').each(function () {
                $(this).closest('.jss-radio-card').removeClass('selected');
            });
            $(this).closest('.jss-radio-card').addClass('selected');
        });

        // Pagination Options (Small Buttons)
        $(document).on('click', '.jss-pagination-option', function (e) {
            // Prevent recursive loop if clicking directly on the input
            if (e.target.tagName === 'INPUT') return;

            e.preventDefault();
            $(this).find('input[type="radio"]').prop('checked', true).trigger('change');
        });

        $(document).on('change', '.jss-pagination-option input[type="radio"]', function () {
            var name = $(this).attr('name');
            $('.jss-pagination-option input[name="' + name + '"]').each(function () {
                $(this).closest('.jss-pagination-option').removeClass('active');
            });
            $(this).closest('.jss-pagination-option').addClass('active');
        });
    }

    // ==========================================================================
    // Flush Permalinks
    // ==========================================================================

    function initFlushPermalinks() {
        $('#jss-flush-permalinks').on('click', function () {
            var btn = $(this);
            var originalText = btn.html();

            btn.prop('disabled', true).html('<span class="dashicons dashicons-update jss-spin"></span> Flushing...');

            $.post(JSS_Admin.ajax_url, {
                action: 'jss_flush_permalinks',
                nonce: JSS_Admin.nonce
            }, function (response) {
                btn.prop('disabled', false);

                if (response.success) {
                    btn.html('<span class="dashicons dashicons-yes"></span> Flushed!');
                    jssToast.success('Permalinks Flushed', 'Rewrite rules have been flushed successfully.');
                    setTimeout(function () {
                        btn.html(originalText);
                    }, 2000);
                } else {
                    btn.html(originalText);
                    jssToast.error('Error', response.data.message || 'Failed to flush permalinks');
                }
            }).fail(function () {
                btn.prop('disabled', false).html(originalText);
                jssToast.error('Network Error', 'Failed to connect to the server');
            });
        });
    }

    // ==========================================================================
    // Color Reset
    // ==========================================================================

    function initColorReset() {
        $('#jss-reset-colors').on('click', function () {
            if (!confirm('Reset all colors to default values?')) return;

            var defaults = {
                'primary': '#6016ff',
                'primary_dark': '#3b1078',
                'success': '#10b981',
                'success_bg': '#ecfdf5',
                'orange': '#f97316',
                'orange_dark': '#ea580c',
                'text': '#1f2937',
                'text_light': '#6b7280',
                'border': '#e5e7eb',
                'bg': '#f9fafb',
                'white': '#ffffff',
                'warning': '#f59e0b',
                'warning_bg': '#fffbeb'
            };

            $.each(defaults, function (key, value) {
                var id = '#jss_color_' + key;
                if ($(id).length) {
                    $(id).wpColorPicker('color', value);
                }
            });

            jssToast.success('Colors Reset', 'All colors have been reset to defaults.');
        });
    }

    // ==========================================================================
    // CSV File Upload
    // ==========================================================================

    function initCsvUpload() {
        var fileInput = document.getElementById('jss-csv-file');
        var preview = document.getElementById('jss-csv-preview');
        var status = document.getElementById('jss-csv-status');
        var importBtn = document.getElementById('jss-csv-import-btn');
        var importBtnText = document.getElementById('jss-csv-import-btn-text');
        var clearBtn = document.getElementById('jss-csv-clear-btn');

        if (!fileInput) return;

        // Drag and drop enhancement
        var uploadLabel = $(fileInput).next('label');

        uploadLabel.on('dragover dragenter', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('dragging');
        });

        uploadLabel.on('dragleave dragend drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('dragging');
        });

        // File input change
        fileInput.addEventListener('change', function () {
            var file = this.files[0];
            if (!file) return;

            var label = this.parentElement.querySelector('.jss-file-text');
            if (label) label.textContent = file.name;

            showStatus(status, 'info', '⏳ Parsing CSV file...');
            preview.innerHTML = '';
            importBtn.disabled = true;

            var formData = new FormData();
            formData.append('action', 'jss_parse_csv');
            formData.append('nonce', JSS_Admin.nonce);
            formData.append('csv_file', file);

            $.ajax({
                url: JSS_Admin.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    if (response.success) {
                        parsedCsvData = {
                            header: response.data.header,
                            rows: response.data.rows
                        };

                        preview.innerHTML = buildPreviewTable(parsedCsvData.header, parsedCsvData.rows);
                        showStatus(status, 'success', '✓ Found ' + response.data.count + ' rows ready for import.');
                        importBtn.disabled = false;
                        importBtnText.textContent = 'Import ' + response.data.count + ' Questions';
                        if (clearBtn) clearBtn.style.display = 'inline-flex';

                        jssToast.success('CSV Parsed', response.data.count + ' rows ready for import.');
                    } else {
                        showStatus(status, 'error', response.data.message || 'Failed to parse CSV file.');
                        parsedCsvData = null;
                        jssToast.error('Parse Failed', response.data.message || 'Could not parse CSV file.');
                    }
                },
                error: function () {
                    showStatus(status, 'error', 'Failed to parse CSV file. Please try again.');
                    parsedCsvData = null;
                    jssToast.error('Parse Failed', 'Could not parse CSV file.');
                }
            });
        });

        // Clear button
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                fileInput.value = '';
                var label = fileInput.parentElement.querySelector('.jss-file-text');
                if (label) label.textContent = 'Choose CSV file or drag here';
                preview.innerHTML = '';
                status.className = 'jss-status-message';
                status.textContent = '';
                importBtn.disabled = true;
                importBtnText.textContent = 'Import CSV File';
                clearBtn.style.display = 'none';
                parsedCsvData = null;
            });
        }

        // Import button
        if (importBtn) {
            importBtn.addEventListener('click', function () {
                if (!parsedCsvData || parsedCsvData.rows.length === 0) {
                    jssToast.warning('No Data', 'Please select a CSV file first.');
                    return;
                }
                startBatchImport(parsedCsvData.header, parsedCsvData.rows);
            });
        }
    }

    // ==========================================================================
    // Paste Import
    // ==========================================================================

    function initPasteImport() {
        var pasteArea = document.getElementById('jss-paste-area');
        var preview = document.getElementById('jss-paste-preview');
        var status = document.getElementById('jss-paste-status');
        var importBtn = document.getElementById('jss-import-btn');
        var importBtnText = document.getElementById('jss-import-btn-text');

        if (!pasteArea) return;

        var debounceTimer = null;

        pasteArea.addEventListener('paste', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                processPasteData();
            }, 200);
        });

        pasteArea.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                processPasteData();
            }, 500);
        });

        function processPasteData() {
            var text = pasteArea.value;

            if (!text || !text.trim()) {
                preview.innerHTML = '';
                parsedPasteData = null;
                status.className = 'jss-status-message';
                status.textContent = '';
                if (importBtn) importBtn.disabled = true;
                return;
            }

            showStatus(status, 'info', '⏳ Parsing data...');
            preview.innerHTML = '';
            importBtn.disabled = true;

            $.ajax({
                url: JSS_Admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'jss_parse_paste',
                    nonce: JSS_Admin.nonce,
                    data: text
                },
                success: function (response) {
                    if (response.success) {
                        parsedPasteData = {
                            header: response.data.header,
                            rows: response.data.rows
                        };

                        preview.innerHTML = buildPreviewTable(parsedPasteData.header, parsedPasteData.rows);
                        showStatus(status, 'success', '✓ Found ' + response.data.count + ' rows ready for import.');
                        importBtn.disabled = false;
                        importBtnText.textContent = 'Import ' + response.data.count + ' Questions';
                    } else {
                        showStatus(status, 'error', response.data.message || 'Failed to parse data.');
                        parsedPasteData = null;
                    }
                },
                error: function () {
                    showStatus(status, 'error', 'Failed to parse data. Please try again.');
                    parsedPasteData = null;
                }
            });
        }

        if (importBtn) {
            importBtn.addEventListener('click', function () {
                if (!parsedPasteData || parsedPasteData.rows.length === 0) {
                    jssToast.warning('No Data', 'Please paste data first.');
                    return;
                }
                startBatchImport(parsedPasteData.header, parsedPasteData.rows);
            });
        }
    }

    // ==========================================================================
    // Preview Table Builder
    // ==========================================================================

    function buildPreviewTable(header, rows) {
        var html = '<table><thead><tr>';
        header.forEach(function (h) {
            html += '<th>' + escapeHtml(h) + '</th>';
        });
        html += '</tr></thead><tbody>';

        rows.forEach(function (row) {
            html += '<tr>';
            for (var j = 0; j < header.length; j++) {
                var cell = row[j] || '';
                var display = cell.length > 60 ? cell.substring(0, 60) + '...' : cell;
                html += '<td title="' + escapeHtml(cell) + '">' + escapeHtml(display) + '</td>';
            }
            html += '</tr>';
        });

        html += '</tbody></table>';
        return html;
    }

    // ==========================================================================
    // Batch Import
    // ==========================================================================

    function startBatchImport(header, rows) {
        var modal = document.getElementById('jss-import-modal');
        var progressBar = document.getElementById('jss-import-progress');
        var progressText = document.getElementById('jss-import-progress-text');
        var detailText = document.getElementById('jss-import-detail');
        var cancelBtn = document.getElementById('jss-import-cancel');
        var resultModal = document.getElementById('jss-import-result-modal');
        var statsDiv = document.getElementById('jss-import-stats');
        var resultClose = document.getElementById('jss-import-result-close');

        importCancelled = false;

        jssModal.show('jss-import-modal');
        progressBar.style.width = '0%';
        progressText.textContent = '0%';
        detailText.textContent = 'Preparing import...';

        var totalRows = rows.length;
        var batchSize = 20;
        var currentBatch = 0;
        var totalImported = 0;
        var totalFailed = 0;

        cancelBtn.onclick = function () {
            importCancelled = true;
            detailText.textContent = 'Cancelling...';
        };

        function processBatch() {
            if (importCancelled) {
                jssModal.hide('jss-import-modal');
                statsDiv.innerHTML = '<p>⚠️ Import cancelled by user</p>' +
                    '<p>✓ Imported before cancel: <span class="jss-stat-success">' + totalImported + '</span></p>' +
                    '<p>✗ Failed: <span class="jss-stat-failed">' + totalFailed + '</span></p>';
                jssModal.show('jss-import-result-modal');
                jssToast.warning('Import Cancelled', totalImported + ' questions were imported before cancellation.');
                return;
            }

            $.ajax({
                url: JSS_Admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'jss_batch_import',
                    nonce: JSS_Admin.nonce,
                    header: JSON.stringify(header),
                    rows: JSON.stringify(rows),
                    batch_index: currentBatch
                },
                success: function (response) {
                    if (importCancelled) {
                        jssModal.hide('jss-import-modal');
                        statsDiv.innerHTML = '<p>⚠️ Import cancelled by user</p>' +
                            '<p>✓ Imported before cancel: <span class="jss-stat-success">' + totalImported + '</span></p>';
                        jssModal.show('jss-import-result-modal');
                        return;
                    }

                    if (response.success) {
                        totalImported += response.data.imported;
                        totalFailed += response.data.failed;

                        var processed = response.data.processed;
                        var percent = Math.round((processed / totalRows) * 100);

                        progressBar.style.width = percent + '%';
                        progressText.textContent = percent + '%';
                        detailText.textContent = 'Imported ' + processed + ' of ' + totalRows + ' rows...';

                        if (response.data.complete) {
                            setTimeout(function () {
                                jssModal.hide('jss-import-modal');
                                statsDiv.innerHTML =
                                    '<div class="jss-result-stat success">' +
                                    '<span class="jss-result-stat-value">' +
                                    '<span class="dashicons dashicons-yes-alt"></span> ' + totalImported +
                                    '</span>' +
                                    '<span class="jss-result-stat-label">Imported</span>' +
                                    '</div>' +
                                    '<div class="jss-result-stat error">' +
                                    '<span class="jss-result-stat-value">' +
                                    '<span class="dashicons dashicons-warning"></span> ' + totalFailed +
                                    '</span>' +
                                    '<span class="jss-result-stat-label">Failed</span>' +
                                    '</div>';
                                jssModal.show('jss-import-result-modal');
                                jssToast.success('Import Complete!', totalImported + ' questions imported successfully.');
                            }, 500);
                        } else {
                            currentBatch++;
                            processBatch();
                        }
                    } else {
                        jssModal.hide('jss-import-modal');
                        jssToast.error('Import Error', response.data.message || 'Unknown error');
                    }
                },
                error: function () {
                    jssModal.hide('jss-import-modal');
                    jssToast.error('Import Failed', 'Could not connect to server. Please try again.');
                }
            });
        }

        processBatch();

        resultClose.onclick = function () {
            jssModal.hide('jss-import-result-modal');
            location.reload();
        };
    }

    // ==========================================================================
    // Delete Tab
    // ==========================================================================

    function initDeleteTab() {
        var examSelect = document.getElementById('jss-delete-exam');
        var editionSelect = document.getElementById('jss-delete-edition');
        var subjectSelect = document.getElementById('jss-delete-subject');
        var countDisplay = document.getElementById('jss-delete-count');
        var deleteBtn = document.getElementById('jss-delete-btn');
        var deleteBtnText = document.getElementById('jss-delete-btn-text');

        if (!examSelect || !deleteBtn) return;

        var hierarchy = (typeof jssExamHierarchy !== 'undefined') ? jssExamHierarchy : {};

        examSelect.addEventListener('change', function () {
            var selectedExam = this.value;
            editionSelect.innerHTML = '<option value="">All Editions</option>';

            if (selectedExam && hierarchy[selectedExam]) {
                hierarchy[selectedExam].forEach(function (child) {
                    var option = document.createElement('option');
                    option.value = child.slug;
                    option.textContent = child.name;
                    editionSelect.appendChild(option);
                });
            }
            updateCount();
        });

        editionSelect.addEventListener('change', updateCount);
        subjectSelect.addEventListener('change', updateCount);

        function updateCount() {
            countDisplay.textContent = '...';
            deleteBtnText.textContent = 'Delete Questions';

            $.ajax({
                url: JSS_Admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'jss_get_count',
                    nonce: JSS_Admin.nonce,
                    exam: examSelect.value,
                    edition: editionSelect.value,
                    subject: subjectSelect.value
                },
                success: function (response) {
                    if (response.success) {
                        var count = parseInt(response.data.count, 10);
                        countDisplay.textContent = count.toLocaleString();
                        deleteBtnText.textContent = 'Delete ' + count.toLocaleString() + ' Questions';
                    }
                }
            });
        }

        deleteBtn.addEventListener('click', function () {
            var count = parseInt(countDisplay.textContent.replace(/,/g, ''), 10);
            if (isNaN(count) || count === 0) {
                jssToast.warning('No Questions', 'No questions found to delete.');
                return;
            }

            var confirmText = document.getElementById('jss-delete-confirm-text');

            var filters = [];
            if (examSelect.value) filters.push(examSelect.options[examSelect.selectedIndex].text);
            if (editionSelect.value) filters.push(editionSelect.options[editionSelect.selectedIndex].text);
            if (subjectSelect.value) filters.push(subjectSelect.options[subjectSelect.selectedIndex].text);

            var filterStr = filters.length > 0 ? filters.join(' → ') : 'ALL questions';

            confirmText.innerHTML = 'Are you sure you want to delete <strong>' + count.toLocaleString() + '</strong> questions?<br><br>Filter: <strong>' + filterStr + '</strong>';
            jssModal.show('jss-delete-confirm-modal');
        });

        $('#jss-delete-cancel').on('click', function () {
            jssModal.hide('jss-delete-confirm-modal');
        });

        $('#jss-delete-confirm').on('click', function () {
            jssModal.hide('jss-delete-confirm-modal');
            startBatchDelete();
        });

        function startBatchDelete() {
            var progressBar = document.getElementById('jss-delete-progress');
            var progressText = document.getElementById('jss-delete-progress-text');
            var detailText = document.getElementById('jss-delete-detail');
            var resultModal = document.getElementById('jss-delete-result-modal');
            var resultText = document.getElementById('jss-delete-result-text');
            var resultClose = document.getElementById('jss-delete-result-close');

            jssModal.show('jss-delete-modal');
            progressBar.style.width = '0%';
            progressText.textContent = '0%';
            detailText.textContent = 'Getting posts to delete...';

            $.ajax({
                url: JSS_Admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'jss_get_delete_ids',
                    nonce: JSS_Admin.nonce,
                    exam: examSelect.value,
                    edition: editionSelect.value,
                    subject: subjectSelect.value
                },
                success: function (response) {
                    if (response.success && response.data.post_ids.length > 0) {
                        var postIds = response.data.post_ids;
                        var totalCount = postIds.length;
                        var currentBatch = 0;
                        var totalDeleted = 0;

                        function deleteBatch() {
                            $.ajax({
                                url: JSS_Admin.ajax_url,
                                type: 'POST',
                                data: {
                                    action: 'jss_batch_delete',
                                    nonce: JSS_Admin.nonce,
                                    post_ids: JSON.stringify(postIds),
                                    batch_index: currentBatch,
                                    total_count: totalCount
                                },
                                success: function (res) {
                                    if (res.success) {
                                        totalDeleted += res.data.deleted;
                                        var processed = res.data.processed;
                                        var percent = Math.round((processed / totalCount) * 100);

                                        progressBar.style.width = percent + '%';
                                        progressText.textContent = percent + '%';
                                        detailText.textContent = 'Deleted ' + processed + ' of ' + totalCount + ' questions...';

                                        if (res.data.complete) {
                                            setTimeout(function () {
                                                jssModal.hide('jss-delete-modal');
                                                resultText.innerHTML = '✓ Successfully deleted <strong>' + totalDeleted + '</strong> questions.';
                                                jssModal.show('jss-delete-result-modal');
                                                jssToast.success('Delete Complete', totalDeleted + ' questions deleted successfully.');
                                            }, 500);
                                        } else {
                                            currentBatch++;
                                            deleteBatch();
                                        }
                                    }
                                }
                            });
                        }

                        deleteBatch();
                    } else {
                        jssModal.hide('jss-delete-modal');
                        jssToast.warning('No Posts', 'No posts found to delete.');
                    }
                }
            });

            resultClose.onclick = function () {
                jssModal.hide('jss-delete-result-modal');
                location.reload();
            };
        }
    }

    // ==========================================================================
    // Helper Functions
    // ==========================================================================

    function showStatus(elem, type, message) {
        if (!elem) return;
        elem.className = 'jss-status-message ' + type;
        elem.textContent = message;
    }

    function escapeHtml(text) {
        if (!text) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Update connected clients count badge
     */
    function updateClientsCount() {
        var countBadge = $('#jss-clients-count');
        if (!countBadge.length) return;

        var rowCount = $('#jss-clients-tbody tr').length;
        var text = rowCount + ' client' + (rowCount !== 1 ? 's' : '');
        countBadge.text(text);
    }

    // ==========================================================================
    // API Client Management
    // ==========================================================================

    function initAPIClientManagement() {
        var addForm = $('#jss-add-client-form');
        if (!addForm.length) return;

        // Toggle exam selection based on access level
        $('input[name="access_level"]').on('change', function () {
            if ($(this).val() === 'limited') {
                $('.jss-exam-selection').slideDown();
            } else {
                $('.jss-exam-selection').slideUp();
            }
        });

        $('input[name="edit_access_level"]').on('change', function () {
            if ($(this).val() === 'limited') {
                $('.jss-edit-exam-selection').slideDown();
            } else {
                $('.jss-edit-exam-selection').slideUp();
            }
        });

        // Select all/deselect all exams
        $('#jss-select-all-exams').on('click', function () {
            $('input[name="allowed_exams[]"]').prop('checked', true);
        });

        $('#jss-deselect-all-exams').on('click', function () {
            $('input[name="allowed_exams[]"]').prop('checked', false);
        });

        // Add client form
        addForm.on('submit', function (e) {
            e.preventDefault();

            var btn = $(this).find('button[type="submit"]');
            btn.prop('disabled', true).find('.dashicons').addClass('jss-spin');

            $.post(JSS_Admin.ajax_url, $(this).serialize() + '&action=jss_add_client', function (response) {
                btn.prop('disabled', false).find('.dashicons').removeClass('jss-spin');

                if (response.success) {
                    // Show API key modal
                    $('#jss-new-api-key').val(response.data.api_key);
                    jssModal.show('jss-api-key-modal');

                    // Add row to table or reload
                    if ($('#jss-clients-tbody').length) {
                        var emptyState = $('.jss-empty-state');
                        if (emptyState.length) {
                            emptyState.closest('.jss-card-body').html(
                                '<table class="jss-table jss-clients-table"><thead><tr>' +
                                '<th>Client</th><th>API Key</th><th>Access</th><th>Status</th>' +
                                '<th>Requests</th><th>Last Access</th><th>Actions</th></tr></thead>' +
                                '<tbody id="jss-clients-tbody">' + response.data.client_html + '</tbody></table>'
                            );
                        } else {
                            $('#jss-clients-tbody').prepend(response.data.client_html);
                        }
                        updateClientsCount();
                    }

                    addForm[0].reset();
                    $('.jss-exam-selection').hide();
                    jssToast.success('Client Created', 'API client has been created successfully.');
                } else {
                    jssToast.error('Error', response.data.message || 'Failed to create client');
                }
            });
        });

        // Copy API key
        $('#jss-copy-new-key').on('click', function () {
            var input = $('#jss-new-api-key')[0];
            input.select();
            document.execCommand('copy');
            jssToast.success('Copied!', 'API key copied to clipboard.');
        });

        // Close API key modal
        $('#jss-close-api-key-modal').on('click', function () {
            jssModal.hide('jss-api-key-modal');
        });

        // Copy button
        $(document).on('click', '.jss-copy-btn', function () {
            var text = $(this).data('copy');
            navigator.clipboard.writeText(text);
            jssToast.success('Copied!', 'Text copied to clipboard.');
        });

        // Edit client
        $(document).on('click', '.jss-edit-client', function () {
            var clientId = $(this).data('id');

            $.post(JSS_Admin.ajax_url, {
                action: 'jss_get_client',
                nonce: JSS_Admin.nonce,
                client_id: clientId
            }, function (response) {
                if (response.success) {
                    var data = response.data;
                    $('#jss-edit-client-id').val(data.id);
                    $('#jss-edit-name').val(data.name);
                    $('#jss-edit-domain').val(data.domain);
                    $('input[name="edit_access_level"][value="' + data.access_level + '"]').prop('checked', true);
                    $('#jss-edit-rate').val(data.rate_limit || '');
                    $('#jss-edit-notes').val(data.notes);

                    $('input[name="edit_allowed_exams[]"]').prop('checked', false);
                    if (data.allowed_exams) {
                        data.allowed_exams.forEach(function (examId) {
                            $('input[name="edit_allowed_exams[]"][value="' + examId + '"]').prop('checked', true);
                        });
                    }

                    if (data.access_level === 'limited') {
                        $('.jss-edit-exam-selection').show();
                    } else {
                        $('.jss-edit-exam-selection').hide();
                    }

                    jssModal.show('jss-edit-client-modal');
                }
            });
        });

        // Close edit modal
        $('#jss-close-edit-modal, #jss-cancel-edit').on('click', function () {
            jssModal.hide('jss-edit-client-modal');
        });

        // Save edit
        $('#jss-edit-client-form').on('submit', function (e) {
            e.preventDefault();

            var btn = $(this).find('button[type="submit"]');
            btn.prop('disabled', true);

            $.post(JSS_Admin.ajax_url, $(this).serialize() + '&action=jss_update_client', function (response) {
                btn.prop('disabled', false);

                if (response.success) {
                    var clientId = $('#jss-edit-client-id').val();
                    $('tr[data-client-id="' + clientId + '"]').replaceWith(response.data.client_html);
                    jssModal.hide('jss-edit-client-modal');
                    jssToast.success('Client Updated', 'Changes have been saved.');
                } else {
                    jssToast.error('Error', response.data.message || 'Failed to update client');
                }
            });
        });

        // Delete client
        var deleteClientId = null;

        $(document).on('click', '.jss-delete-client', function () {
            deleteClientId = $(this).data('id');
            jssModal.show('jss-delete-client-modal');
        });

        $('#jss-cancel-delete-client').on('click', function () {
            jssModal.hide('jss-delete-client-modal');
            deleteClientId = null;
        });

        $('#jss-confirm-delete-client').on('click', function () {
            if (!deleteClientId) return;

            $.post(JSS_Admin.ajax_url, {
                action: 'jss_delete_client',
                nonce: JSS_Admin.nonce,
                client_id: deleteClientId
            }, function (response) {
                if (response.success) {
                    $('tr[data-client-id="' + deleteClientId + '"]').fadeOut(function () {
                        $(this).remove();
                        updateClientsCount();
                    });
                    jssToast.success('Client Deleted', 'API client has been removed.');
                }
                jssModal.hide('jss-delete-client-modal');
                deleteClientId = null;
            });
        });

        // Toggle client status
        $(document).on('click', '.jss-toggle-client', function () {
            var btn = $(this);
            var clientId = btn.data('id');
            var action = btn.data('action');

            $.post(JSS_Admin.ajax_url, {
                action: 'jss_toggle_client',
                nonce: JSS_Admin.nonce,
                client_id: clientId,
                toggle_action: action
            }, function (response) {
                if (response.success) {
                    $('tr[data-client-id="' + clientId + '"]').replaceWith(response.data.client_html);
                    jssToast.success('Status Updated', 'Client status has been changed.');
                }
            });
        });

        // Regenerate key - show confirmation modal
        $(document).on('click', '.jss-regenerate-key', function () {
            var clientId = $(this).data('id');
            $('#jss-regenerate-client-id').val(clientId);
            jssModal.show('jss-regenerate-key-modal');
        });

        // Cancel regenerate
        $('#jss-cancel-regenerate').on('click', function () {
            jssModal.hide('jss-regenerate-key-modal');
        });

        // Confirm regenerate
        $('#jss-confirm-regenerate').on('click', function () {
            var clientId = $('#jss-regenerate-client-id').val();
            jssModal.hide('jss-regenerate-key-modal');

            $.post(JSS_Admin.ajax_url, {
                action: 'jss_regenerate_key',
                nonce: JSS_Admin.nonce,
                client_id: clientId
            }, function (response) {
                if (response.success) {
                    $('#jss-new-api-key').val(response.data.api_key);
                    jssModal.show('jss-api-key-modal');
                    $('tr[data-client-id="' + clientId + '"]').replaceWith(response.data.client_html);
                    jssToast.success('Key Regenerated', 'New API key has been created.');
                } else {
                    jssToast.error('Error', response.data.message || 'Failed to regenerate key');
                }
            });
        });
    }

    // ==========================================================================
    // Sync Handler
    // ==========================================================================

    function initSyncHandler() {
        var syncBtn = $('#jss-sync-clients');
        var syncCount = $('#jss-pending-sync-count');

        if (!syncBtn.length) return;

        syncBtn.on('click', function () {
            var btn = $(this);

            // Don't sync if count is 0
            if (parseInt(syncCount.text()) === 0) {
                jssToast.info('Sync Status', 'All questions are already synced.');
                return;
            }

            if (!confirm('Are you sure you want to sync pending questions to all connected clients?')) {
                return;
            }

            btn.prop('disabled', true).addClass('jss-loading');
            var originalText = btn.html();
            btn.html('<span class="dashicons dashicons-update jss-spin"></span> Syncing...');

            function processSync() {
                $.post(JSS_Admin.ajax_url, {
                    action: 'jss_sync_clients',
                    nonce: JSS_Admin.nonce
                }, function (response) {
                    if (response.success) {
                        var remaining = response.data.remaining;
                        var synced = response.data.synced;

                        // Update count
                        syncCount.text(remaining);

                        if (remaining > 0) {
                            // Continue syncing if more items remain
                            processSync();
                        } else {
                            // Done
                            btn.prop('disabled', false).removeClass('jss-loading').html(originalText);
                            jssToast.success('Sync Complete', response.data.message);

                            // Reload page to update "Sync" icons in the list table if we are on that page
                            if ($('.wp-list-table').length) {
                                setTimeout(function () {
                                    window.location.reload();
                                }, 1500);
                            }
                        }
                    } else {
                        btn.prop('disabled', false).removeClass('jss-loading').html(originalText);
                        jssToast.error('Sync Error', response.data.message || 'Failed to sync questions.');
                    }
                }).fail(function () {
                    btn.prop('disabled', false).removeClass('jss-loading').html(originalText);
                    jssToast.error('Network Error', 'Could not connect to server.');
                });
            }

            processSync();
        });
    }

    $(document).ready(function () {
        initSyncHandler();
    });

    // ==========================================================================
    // Analytics
    // ==========================================================================

    function initAnalytics() {
        if (typeof Chart === 'undefined' || typeof jssChartData === 'undefined') return;

        // Configure Chart.js defaults
        Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, sans-serif";

        // Requests chart
        var requestsCtx = document.getElementById('jss-requests-chart');
        if (requestsCtx) {
            var requestsChart = new Chart(requestsCtx, {
                type: 'line',
                data: {
                    labels: jssChartData.requests.map(function (d) { return d.label; }),
                    datasets: [{
                        label: 'Requests',
                        data: jssChartData.requests.map(function (d) { return d.value; }),
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#6366f1',
                        pointBorderWidth: 0,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });

            // Period change
            $('#jss-chart-period').on('change', function () {
                var period = $(this).val();
                $.post(JSS_Admin.ajax_url, {
                    action: 'jss_get_chart_data',
                    nonce: JSS_Admin.nonce,
                    period: period
                }, function (response) {
                    if (response.success) {
                        requestsChart.data.labels = response.data.map(function (d) { return d.label; });
                        requestsChart.data.datasets[0].data = response.data.map(function (d) { return d.value; });
                        requestsChart.update();
                    }
                });
            });
        }

        // Clients chart
        var clientsCtx = document.getElementById('jss-clients-chart');
        if (clientsCtx && jssChartData.clients.length) {
            new Chart(clientsCtx, {
                type: 'doughnut',
                data: {
                    labels: jssChartData.clients.map(function (d) { return d.label; }),
                    datasets: [{
                        data: jssChartData.clients.map(function (d) { return d.value; }),
                        backgroundColor: ['#6366f1', '#10b981', '#f97316', '#ef4444', '#3b82f6'],
                        borderWidth: 0,
                        spacing: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { padding: 20 }
                        }
                    }
                }
            });
        }

        // Load logs
        var logsPage = 0;
        var logsTotal = 0;

        function loadLogs() {
            $.post(JSS_Admin.ajax_url, {
                action: 'jss_get_logs',
                nonce: JSS_Admin.nonce,
                client_id: $('#jss-logs-client').val(),
                status: $('#jss-logs-status').val(),
                date_from: $('#jss-logs-date-from').val(),
                date_to: $('#jss-logs-date-to').val(),
                offset: logsPage * 50
            }, function (response) {
                if (response.success) {
                    $('#jss-logs-tbody').html(response.data.html);
                    logsTotal = response.data.total;

                    var totalPages = Math.ceil(logsTotal / 50);
                    $('#jss-logs-page-info').text('Page ' + (logsPage + 1) + ' of ' + Math.max(1, totalPages));
                    $('#jss-logs-prev').prop('disabled', logsPage === 0);
                    $('#jss-logs-next').prop('disabled', logsPage >= totalPages - 1);
                }
            });
        }

        // Initial load
        if ($('#jss-logs-tbody').length) {
            loadLogs();
        }

        // Filter logs
        $('#jss-filter-logs').on('click', function () {
            logsPage = 0;
            loadLogs();
        });

        // Pagination
        $('#jss-logs-prev').on('click', function () {
            if (logsPage > 0) {
                logsPage--;
                loadLogs();
            }
        });

        $('#jss-logs-next').on('click', function () {
            logsPage++;
            loadLogs();
        });

        // Clear logs
        $('#jss-clear-logs-btn').on('click', function () {
            if (!confirm('Clear old logs based on retention setting?')) return;

            $.post(JSS_Admin.ajax_url, {
                action: 'jss_clear_logs',
                nonce: JSS_Admin.nonce
            }, function (response) {
                if (response.success) {
                    jssToast.success('Logs Cleared', response.data.message);
                    loadLogs();
                }
            });
        });
    }

})(jQuery);
