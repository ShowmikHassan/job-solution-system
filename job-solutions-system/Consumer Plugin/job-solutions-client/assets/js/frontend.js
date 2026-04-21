/**
 * Job Solutions System - Frontend JavaScript
 * Supports both highlight and text answer modes
 * @version 3.5.0
 */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initDesktopToolbar();
        initMobileOffCanvas();
        initAnswerToggle();
        initShowAllToggle();
    });

    function initDesktopToolbar() {
        var toolbar = document.querySelector('.jss-toolbar-desktop');
        if (!toolbar) return;

        var examSelect = document.getElementById('jss-exam-filter');
        var editionSelect = document.getElementById('jss-edition-filter');
        var subjectSelect = document.getElementById('jss-subject-filter');
        var filterBtn = document.getElementById('jss-filter-button');

        var hierarchy = {};
        try {
            hierarchy = JSON.parse(toolbar.dataset.hierarchy || '{}');
        } catch (e) {
            hierarchy = {};
        }

        if (examSelect && editionSelect) {
            examSelect.addEventListener('change', function () {
                var selectedExam = this.value;
                editionSelect.innerHTML = '<option value="">All</option>';

                if (selectedExam && hierarchy[selectedExam]) {
                    hierarchy[selectedExam].forEach(function (child) {
                        var option = document.createElement('option');
                        option.value = child.slug;
                        option.textContent = child.name;
                        editionSelect.appendChild(option);
                    });
                }
            });
        }

        if (filterBtn) {
            filterBtn.addEventListener('click', function () {
                var exam = examSelect ? examSelect.value : '';
                var edition = editionSelect ? editionSelect.value : '';
                var subject = subjectSelect ? subjectSelect.value : '';
                applyFilter(exam, edition, subject);
            });
        }
    }

    function initMobileOffCanvas() {
        var openBtn = document.getElementById('jss-open-offcanvas');
        var closeBtn = document.getElementById('jss-close-offcanvas');
        var overlay = document.getElementById('jss-offcanvas-overlay');
        var offcanvas = document.getElementById('jss-offcanvas');
        var applyBtn = document.getElementById('jss-mobile-filter-button');

        var mobileExam = document.getElementById('jss-mobile-exam-filter');
        var mobileEdition = document.getElementById('jss-mobile-edition-filter');
        var mobileSubject = document.getElementById('jss-mobile-subject-filter');

        if (!offcanvas) return;

        var body = document.querySelector('.jss-offcanvas-body');
        var hierarchy = {};
        if (body) {
            try {
                hierarchy = JSON.parse(body.dataset.hierarchy || '{}');
            } catch (e) {
                hierarchy = {};
            }
        }

        if (openBtn) {
            openBtn.addEventListener('click', function () {
                offcanvas.classList.add('active');
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        }

        function closeOffCanvas() {
            offcanvas.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        if (closeBtn) closeBtn.addEventListener('click', closeOffCanvas);
        if (overlay) overlay.addEventListener('click', closeOffCanvas);

        if (mobileExam && mobileEdition) {
            mobileExam.addEventListener('change', function () {
                var selectedExam = this.value;
                mobileEdition.innerHTML = '<option value="">All</option>';

                if (selectedExam && hierarchy[selectedExam]) {
                    hierarchy[selectedExam].forEach(function (child) {
                        var option = document.createElement('option');
                        option.value = child.slug;
                        option.textContent = child.name;
                        mobileEdition.appendChild(option);
                    });
                }
            });
        }

        if (applyBtn) {
            applyBtn.addEventListener('click', function () {
                var exam = mobileExam ? mobileExam.value : '';
                var edition = mobileEdition ? mobileEdition.value : '';
                var subject = mobileSubject ? mobileSubject.value : '';
                applyFilter(exam, edition, subject);
            });
        }

        // Mobile toggle button - in toolbar bar
        var mobileToggle = document.getElementById('jss-mobile-toggle-answers');
        if (mobileToggle) {
            mobileToggle.addEventListener('click', function () {
                toggleAllAnswers(this);
            });
        }
    }

    function applyFilter(exam, edition, subject) {
        // Consumer Plugin: Use path-based URLs like Main Plugin
        // Format: /job-solution/exam/edition/?subject=X
        var baseUrl = (typeof JSSC_Config !== 'undefined' && JSSC_Config.base_url)
            ? JSSC_Config.base_url
            : '/job-solution/';

        // Build path-based URL
        var url = baseUrl;

        // Add exam to path if selected
        if (exam && exam !== '' && exam !== 'all') {
            // Ensure no double slashes
            if (!url.endsWith('/')) url += '/';
            url += encodeURIComponent(exam) + '/';
        }

        // Add edition to path if selected (only if exam is also selected)
        if (edition && edition !== '' && edition !== 'all') {
            // Ensure no double slashes
            if (!url.endsWith('/')) url += '/';
            url += encodeURIComponent(edition) + '/';
        }

        // Add subject as query parameter
        if (subject && subject !== '' && subject !== 'all') {
            url += '?subject=' + encodeURIComponent(subject);
        }

        window.location.href = url;
    }

    function initAnswerToggle() {
        // Use event delegation for better performance with large lists
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.jss-answer-btn');
            if (btn) {
                e.preventDefault();
                toggleSingleAnswer(btn);
            }
        });
    }

    function toggleSingleAnswer(btn) {
        var card = btn.closest('.jss-question-card');
        if (!card) return;

        var options = card.querySelector('.jss-options');
        var answerText = card.querySelector('.jss-answer-text');
        var correctAnswer = options ? options.dataset.answer : null;
        var isActive = btn.classList.contains('jss-active');
        var noAnswer = btn.dataset.noAnswer === '1';
        var mode = btn.dataset.mode || 'highlight';

        if (isActive) {
            // Hide answer
            btn.classList.remove('jss-active');
            btn.setAttribute('aria-expanded', 'false');

            // Remove highlight from correct option (both modes)
            var correctOpts = card.querySelectorAll('.jss-option.jss-correct');
            correctOpts.forEach(function (el) {
                el.classList.remove('jss-correct');
            });

            // Hide answer text box if exists
            if (answerText) {
                answerText.classList.remove('jss-visible');
                answerText.setAttribute('aria-hidden', 'true');
            }
        } else {
            // Show answer
            btn.classList.add('jss-active');
            btn.setAttribute('aria-expanded', 'true');

            // In highlight mode: highlight correct option (if there is one)
            if (mode === 'highlight' && correctAnswer && correctAnswer !== '0' && !noAnswer) {
                var opt = card.querySelector('.jss-option[data-option="' + correctAnswer + '"]');
                if (opt) opt.classList.add('jss-correct');
            }

            // In text mode: always show answer text box
            // In highlight mode: only show if no correct answer
            if (answerText) {
                if (mode === 'text' || noAnswer) {
                    answerText.classList.add('jss-visible');
                    answerText.setAttribute('aria-hidden', 'false');
                }
            }

            // In text mode, also highlight the correct option
            if (mode === 'text' && correctAnswer && correctAnswer !== '0' && !noAnswer) {
                var opt = card.querySelector('.jss-option[data-option="' + correctAnswer + '"]');
                if (opt) opt.classList.add('jss-correct');
            }
        }

        updateShowAllState();
    }

    function initShowAllToggle() {
        var toggleBtn = document.getElementById('jss-toggle-all-answers');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                toggleAllAnswers(this);
            });
        }
    }

    function toggleAllAnswers(toggleBtn) {
        var isAllVisible = toggleBtn.classList.contains('jss-all-visible');
        var buttons = document.querySelectorAll('.jss-answer-btn');

        buttons.forEach(function (btn) {
            var card = btn.closest('.jss-question-card');
            if (!card) return;

            var options = card.querySelector('.jss-options');
            var answerText = card.querySelector('.jss-answer-text');
            var correctAnswer = options ? options.dataset.answer : null;
            var noAnswer = btn.dataset.noAnswer === '1';
            var mode = btn.dataset.mode || 'highlight';

            if (isAllVisible) {
                // Hide all answers
                btn.classList.remove('jss-active');
                btn.setAttribute('aria-expanded', 'false');

                // Remove highlights
                var correctOpts = card.querySelectorAll('.jss-option.jss-correct');
                correctOpts.forEach(function (el) {
                    el.classList.remove('jss-correct');
                });

                // Hide answer text
                if (answerText) {
                    answerText.classList.remove('jss-visible');
                }
            } else {
                // Show all answers
                btn.classList.add('jss-active');
                btn.setAttribute('aria-expanded', 'true');

                // Highlight correct option
                if (correctAnswer && correctAnswer !== '0' && !noAnswer) {
                    var opt = card.querySelector('.jss-option[data-option="' + correctAnswer + '"]');
                    if (opt) opt.classList.add('jss-correct');
                }

                // Show answer text in text mode or when no answer
                if (answerText && (mode === 'text' || noAnswer)) {
                    answerText.classList.add('jss-visible');
                }
            }
        });

        toggleBtn.classList.toggle('jss-all-visible');

        // Sync both toggles
        var mobileToggle = document.getElementById('jss-mobile-toggle-answers');
        var desktopToggle = document.getElementById('jss-toggle-all-answers');

        if (mobileToggle && toggleBtn !== mobileToggle) {
            mobileToggle.classList.toggle('jss-all-visible', !isAllVisible);
        }
        if (desktopToggle && toggleBtn !== desktopToggle) {
            desktopToggle.classList.toggle('jss-all-visible', !isAllVisible);
        }
    }

    function updateShowAllState() {
        var allButtons = document.querySelectorAll('.jss-answer-btn');
        var activeButtons = document.querySelectorAll('.jss-answer-btn.jss-active');
        var isAllVisible = (activeButtons.length === allButtons.length && allButtons.length > 0);

        var desktopToggle = document.getElementById('jss-toggle-all-answers');
        var mobileToggle = document.getElementById('jss-mobile-toggle-answers');

        if (desktopToggle) desktopToggle.classList.toggle('jss-all-visible', isAllVisible);
        if (mobileToggle) mobileToggle.classList.toggle('jss-all-visible', isAllVisible);
    }
})();
