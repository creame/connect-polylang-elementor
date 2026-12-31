/**
 * AutoPoly Helper - Centralized JavaScript for AutoPoly actions
 * Handles install/activate button clicks across all admin pages
 *
 * @package Connect_Polylang_Elementor
 * @since   1.0.0
 */

(function ($) {
    'use strict';

    /**
     * AutoPoly configuration - centralized URLs and settings
     */
    // Translated texts from PHP (wp_localize_script), with English fallbacks.
    var i18n = $.extend(
        {
            installing: 'Installing...',
            activating: 'Activating...',
            activated: 'Activated',
            settings: 'Go to Settings',
            failed: 'Installation failed. Please try again.',
            network: 'Network error. Please check your connection.',
            installed: false
        },
        window.cpelAutoPolyHelper || {}
    );

    var AutoPolyConfig = {
        autopolySettingsUrl: 'admin.php?page=polylang-atfp-dashboard',

        /**
         * Processing text: Activating when AutoPoly is already installed, otherwise Installing.
         * Based on the plugin status, so it also works with translated button texts.
         */
        getProcessingText: function () {
            return i18n.installed ? i18n.activating : i18n.installing;
        }
    };

    /**
     * AutoPoly Action Handler
     * Single handler for all Install/Activate buttons
     */
    var AutoPolyHandler = {

        /**
         * Initialize event handlers
         */
        init: function () {
            this.bindEvents();
        },

        /**
         * Bind click events to buttons
         */
        bindEvents: function () {
            $(document).on('click', '.cpel-autopoly-action-btn', this.handleAction);
        },

        /**
         * Handle Install/Activate action
         */
        handleAction: function (event) {
            var $btn = $(this);

            // The floating switcher app (React) handles its own button.
            if ($btn.closest('#cpel-floater-app-root').length) {
                return;
            }

            event.preventDefault();
            AutoPolyHandler.clearMessage($btn);

            var originalText = $btn.text();
            var context = $btn.data('context') || 'default';
            var nonce = $btn.data('nonce');
            var processingText = AutoPolyConfig.getProcessingText(originalText);

            // Update button state
            $btn.text(processingText).prop('disabled', true).css('opacity', '0.6');

            // Send AJAX request
            $.ajax(
                {
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'cpel_install_autopoly',
                        nonce: nonce
                    },
                    success: function (response) {
                        if (response.success) {
                            AutoPolyHandler.handleSuccess($btn, context, response);
                        } else {
                            AutoPolyHandler.handleError($btn, originalText, response);
                        }
                    },
                    error: function () {
                        AutoPolyHandler.handleNetworkError($btn, originalText);
                    }
                }
            );
        },

         /**
          * Handle successful installation/activation
          */
        handleSuccess: function ($btn, context, response) {
            if ($btn.closest('.cpel-promo-box').length) {
                // The promo box stays on the page: same link as after a page reload.
                $btn.replaceWith(
                    $('<a class="button button-primary cpel-promo-button" target="_blank" rel="noopener noreferrer"></a>')
                        .attr('href', (response.data && response.data.settingsUrl) || AutoPolyConfig.autopolySettingsUrl)
                        .text(i18n.settings)
                );
            } else {
                // Show success message briefly
                $btn.text(i18n.activated).prop('disabled', true).css('opacity', '1');
            }

            // Trigger custom event for other scripts to listen
            // This will cause the notice to be dismissed automatically
            $(document).trigger('autopoly-success', [context, response]);

            // Hide the notice immediately (it shows no settings button)
            setTimeout(
                function () {
                    $btn.closest('.notice, .e-notice').fadeOut();
                }, 1000
            ); // Brief delay to show success message
        },

        /**
         * Handle error response
         */
        handleError: function ($btn, originalText, response) {
            $btn.text(originalText).prop('disabled', false).css('opacity', '1');

            var errorMsg = (response.data && response.data.message)
                ? response.data.message
                : i18n.failed;

            AutoPolyHandler.showMessage($btn, errorMsg);
        },

        /**
         * Handle network error
         */
        handleNetworkError: function ($btn, originalText) {
            $btn.text(originalText).prop('disabled', false).css('opacity', '1');
            AutoPolyHandler.showMessage($btn, i18n.network);
        },

        /**
         * Show an error next to the button (text only, never HTML).
         */
        showMessage: function ($btn, message) {
            AutoPolyHandler.clearMessage($btn);
            $('<span class="cpel-autopoly-error" role="alert"></span>')
                .text(String(message))
                .css({ display: 'inline-block', marginLeft: '8px', color: '#d63638' })
                .insertAfter($btn);
        },

        /**
         * Remove an earlier error next to the button.
         */
        clearMessage: function ($btn) {
            $btn.nextAll('.cpel-autopoly-error').remove();
        }
    };

    /**
     * Get Started - Apply Now button (AJAX + fade out)
     */
    function initGetStartedApplyNow() {
        var $form = $('.cpel-gs-notice-apply-form');

        if ( ! $form.length || typeof window.cpelGetStartedApply === 'undefined' ) {
            return;
        }

        $form.on(
            'submit',
            function (event) {
                event.preventDefault();

                var $currentForm = $(this);
                var $btn = $currentForm.find('.cpel-gs-notice-apply');
                var originalText = $btn.text();

                $btn
                    .prop('disabled', true)
                    .text(window.cpelGetStartedApply.applying)
                    .addClass('cpel-gs-notice-apply--busy');

                var nonce = $currentForm
                    .find("input[name='_wpnonce_cpel_set_default_language_elementor_library']")
                    .val();

                var resetButton = function () {
                    $btn
                        .prop('disabled', false)
                        .removeClass('cpel-gs-notice-apply--busy')
                        .text(originalText);
                };

                // Large sites are done in several requests: status 3 means more templates are left.
                var runBatch = function (round) {
                    $.post(
                        window.cpelGetStartedApply.ajax_url,
                        {
                            action: window.cpelGetStartedApply.action,
                            _wpnonce_cpel_set_default_language_elementor_library: nonce
                        }
                    )
                        .done(
                            function (response) {
                                var status = response && response.success && response.data ? parseInt(response.data.status, 10) : 0;

                                if (3 === status && round < 100) {
                                    runBatch(round + 1);
                                    return;
                                }

                                if (1 !== status && 2 !== status) {
                                    resetButton();
                                    return;
                                }

                                var $notice  = $currentForm.closest('.cpel-gs-notice');
                                var $message = $notice.find('.cpel-gs-notice-text');

                                if (window.cpelGetStartedApply.success) {
                                    $message.text(window.cpelGetStartedApply.success);
                                }

                                // Mark notice as success state and hide the button.
                                $notice.addClass('cpel-gs-notice--success');
                                $btn.hide();

                                // Keep the green success message visible briefly, then fade out.
                                setTimeout(
                                    function () {
                                        $notice.fadeOut(
                                            1000,
                                            function () {
                                                $notice.remove();
                                            }
                                        );
                                    },
                                    2000
                                );
                            }
                        )
                        .fail(resetButton);
                };

                runBatch(1);
            }
        );
    }

    // Initialize on document ready
    $(document).ready(
        function () {
            AutoPolyHandler.init();
            initGetStartedApplyNow();
        }
    );

    // Expose config globally for other scripts if needed
    window.AutoPolyConfig = AutoPolyConfig;

})(jQuery);
