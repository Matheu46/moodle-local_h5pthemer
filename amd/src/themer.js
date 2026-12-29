// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Themer AMD module for local_h5pthemer.
 * Intercepts H5P iframes and injects custom CSS variables and applies density.
 *
 * @module     local_h5pthemer/themer
 * @copyright  2026 Matheus Mathias
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax'], function(ajax) {
    const H5P_IFRAME_SELECTOR = 'iframe.h5p-iframe, iframe.h5p-player';
    const VALID_DENSITY_CLASSES = ['h5p-large', 'h5p-medium', 'h5p-small'];
    const CSS_VAR_REGEX = /^--h5p-theme-[a-z0-9-]+$/i;
    const DANGEROUS_CSS_REGEX = /[;{}<>"\x27\\]|(javascript|expression|url|@import|behavior|eval)/i;

    const RGB_PATTERN = '^rgba?\\(\\s*(?:(?:\\d{1,3}(?:\\.\\d+)?%?|\\.\\d+%?)\\s*[, ]\\s*){2}' +
        '(?:\\d{1,3}(?:\\.\\d+)?%?|\\.\\d+%?)' +
        '(?:\\s*(?:,\\s*|\\/\\s*)(?:0|1|0?\\.\\d+|\\d{1,3}%))?\\s*\\)$';
    const HSL_PATTERN = '^hsla?\\(\\s*(?:\\d{1,3}(?:\\.\\d+)?(?:deg|rad|turn)?|\\.\\d+(?:deg|rad|turn)?)\\s*[, ]\\s*' +
        '\\d{1,3}(?:\\.\\d+)?%\\s*[, ]\\s*\\d{1,3}(?:\\.\\d+)?%' +
        '(?:\\s*(?:,\\s*|\\/\\s*)(?:0|1|0?\\.\\d+|\\d{1,3}%))?\\s*\\)$';
    const RGB_REGEX = new RegExp(RGB_PATTERN, 'i');
    const HSL_REGEX = new RegExp(HSL_PATTERN, 'i');

    /**
     * Validates if a string is a safe and valid CSS value for H5P.
     *
     * @param {string} val
     * @returns {boolean}
     */
    function isValidCssValue(val) {
        if (typeof val !== 'string') {
            return false;
        }
        var trimmed = val.trim();
        if (trimmed === '' || DANGEROUS_CSS_REGEX.test(trimmed)) {
            return false;
        }

        return /^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(trimmed) ||
               /^-?\d+(?:\.\d+)?(?:px|rem|em|%|deg|turn|rad)?$/i.test(trimmed) ||
               RGB_REGEX.test(trimmed) ||
               HSL_REGEX.test(trimmed) ||
               /^var\(\s*--h5p-theme-[a-z0-9-]+\s*\)$/i.test(trimmed) ||
               /^color-mix\(\s*in\s+[a-z0-9-]+\s*,\s*[^,;{}]+\s*,\s*[^,;{}]+\s*\)$/i.test(trimmed) ||
               /^[a-z]{3,25}$/i.test(trimmed);
    }

    return {
        init: function(courseId, cacheKey, isLoggedIn) {
            var loginRequired = (typeof isLoggedIn === 'boolean') ? isLoggedIn : true;
            var onReady = function() {
                var config = null;
                var storageKey = 'h5pthemer_' + courseId;

                try {
                    var cachedRaw = sessionStorage.getItem(storageKey);
                    if (cachedRaw) {
                        var cachedEntry = JSON.parse(cachedRaw);
                        if (cachedEntry && cachedEntry.key === cacheKey) {
                            config = cachedEntry.data;
                        }
                    }
                } catch (e) {
                    // Ignore storage errors.
                }

                var fetchingPromise = null;

                /**
                 * Injects custom CSS variables into the iframe document's head.
                 *
                 * @param {HTMLDocument} doc The iframe document
                 * @param {Object} colors The colors configuration object
                 */
                function injectCustomColors(doc, colors) {
                    if (!colors || typeof colors !== 'object') {
                        return;
                    }
                    var styleId = 'h5p-themer-custom-colors';
                    var styleEl = doc.getElementById(styleId);

                    if (styleEl) {
                        return;
                    }

                    var css = ':root {\n';
                    var count = 0;
                    Object.entries(colors).forEach(function([key, value]) {
                        if (CSS_VAR_REGEX.test(key) && isValidCssValue(value)) {
                            css += '  ' + key + ': ' + value.trim() + ' !important;\n';
                            count++;
                        }
                    });
                    css += '}\n';

                    if (count === 0) {
                        return;
                    }

                    styleEl = doc.createElement('style');
                    styleEl.id = styleId;
                    styleEl.type = 'text/css';
                    styleEl.appendChild(doc.createTextNode(css));
                    doc.head.appendChild(styleEl);
                }

                /**
                 * Applies density class and triggers H5P resize.
                 *
                 * @param {Window} win The iframe window object
                 * @param {HTMLElement} h5pContent The .h5p-content element
                 * @param {string} density The density setting
                 */
                function applyDensitySettings(win, h5pContent, density) {
                    var densityClass = density ? 'h5p-' + density : '';
                    if (densityClass === '' || !VALID_DENSITY_CLASSES.includes(densityClass)) {
                        return;
                    }
                    // Remove old density classes
                    VALID_DENSITY_CLASSES.forEach(function(cls) {
                        h5pContent.classList.remove(cls);
                    });
                    // Add new density class
                    h5pContent.classList.add(densityClass);

                    // Trigger resize so H5P adapts to the new density widths/heights
                    if (win.H5P && win.H5P.instances && win.H5P.instances[0]) {
                        win.H5P.instances[0].trigger('resize');
                    }
                }

                /**
                 * Processes an iframe to inject colors and density.
                 *
                 * @param {HTMLIFrameElement} iframe The iframe element to process
                 * @returns {boolean} True if completely processed, false otherwise
                 */
                function processIframe(iframe) {
                    try {
                        var doc = iframe.contentDocument || iframe.contentWindow.document;
                        var win = iframe.contentWindow;

                        if (!doc || !doc.head || !doc.body) {
                            return false; // Not fully ready
                        }

                        // Inject Colors
                        injectCustomColors(doc, config.colors);

                        // Inject Custom CSS
                        if (config.custom_css) {
                            var styleId = 'h5p-themer-custom-css';
                            var styleEl = doc.getElementById(styleId);
                            if (!styleEl) {
                                styleEl = doc.createElement('style');
                                styleEl.id = styleId;
                                doc.head.appendChild(styleEl);
                            }
                            if (styleEl.textContent !== config.custom_css) {
                                styleEl.textContent = config.custom_css;
                            }
                        }

                        // Look for nested iframes (e.g. core_h5p often nests h5p-iframe inside h5p-player)
                        var innerIframes = doc.querySelectorAll(H5P_IFRAME_SELECTOR);
                        for (var i = 0; i < innerIframes.length; i++) {
                            handleIframe(innerIframes[i]);
                        }

                        // Apply Density
                        var density = config.density || '';
                        var densityClass = density ? 'h5p-' + density : '';

                        var h5pContent = doc.querySelector('.h5p-content');
                        if (!h5pContent) {
                            // Stop polling this outer wrapper iframe if inner iframes were found.
                            if (innerIframes.length > 0) {
                                return true;
                            }
                            return false; // The h5p-content is not created yet and no inner iframes found.
                        }

                        // Check if density is already applied correctly
                        var hasCorrectDensity = false;
                        if (densityClass === '') {
                            hasCorrectDensity = true; // Nothing to apply
                        } else if (h5pContent.classList.contains(densityClass)) {
                            hasCorrectDensity = true; // Already applied
                        }

                        // Also verify if we've explicitly marked it as processed
                        if (h5pContent.h5pThemerApplied && hasCorrectDensity) {
                            return true; // We are completely done with this iframe
                        }

                        applyDensitySettings(win, h5pContent, density);

                        h5pContent.h5pThemerApplied = true;

                        return true;

                    } catch (e) {
                        return false;
                    }
                }

                /**
                 * Clears active polling timers for an iframe.
                 *
                 * @param {HTMLIFrameElement} iframe The iframe element
                 */
                function stopPolling(iframe) {
                    if (iframe.h5pThemerInterval) {
                        clearInterval(iframe.h5pThemerInterval);
                        iframe.h5pThemerInterval = null;
                    }
                    if (iframe.h5pThemerTimeout) {
                        clearTimeout(iframe.h5pThemerTimeout);
                        iframe.h5pThemerTimeout = null;
                    }
                }

                /**
                 * Ensures a load listener is attached once to re-apply theming if the iframe reloads.
                 *
                 * @param {HTMLIFrameElement} iframe The iframe element
                 */
                function bindLoadListener(iframe) {
                    if (iframe.h5pThemerLoadBound) {
                        return;
                    }
                    iframe.h5pThemerLoadBound = true;
                    iframe.addEventListener('load', function() {
                        iframe.h5pThemerDone = false;
                        if (processIframe(iframe)) {
                            iframe.h5pThemerDone = true;
                            stopPolling(iframe);
                        } else {
                            setupPolling(iframe);
                        }
                    });
                }

                /**
                 * Sets up polling to check if an iframe is ready and process it.
                 *
                 * @param {HTMLIFrameElement} iframe The iframe element to poll
                 */
                function setupPolling(iframe) {
                    if (iframe.h5pThemerDone || iframe.h5pThemerInterval) {
                        return; // Already processed or polling this iframe
                    }

                    // Poll the iframe during its load
                    iframe.h5pThemerInterval = setInterval(function() {
                        if (processIframe(iframe)) {
                            iframe.h5pThemerDone = true;
                            stopPolling(iframe);
                        }
                    }, 250);

                    // Failsafe: stop polling after 15 seconds to save CPU
                    iframe.h5pThemerTimeout = setTimeout(function() {
                        stopPolling(iframe);
                    }, 15000);

                    bindLoadListener(iframe);
                }

                /**
                 * Processes an iframe immediately or starts polling if not yet ready.
                 *
                 * @param {HTMLIFrameElement} iframe The iframe element
                 */
                function handleIframe(iframe) {
                    if (iframe.h5pThemerDone) {
                        return;
                    }
                    if (processIframe(iframe)) {
                        iframe.h5pThemerDone = true;
                        stopPolling(iframe);
                        bindLoadListener(iframe);
                        return;
                    }
                    setupPolling(iframe);
                }

                var processAllIframes = function() {
                    var iframes = document.querySelectorAll(H5P_IFRAME_SELECTOR);
                    if (iframes.length === 0) {
                        return; // No iframes found yet.
                    }

                    var pendingIframes = [];
                    for (var i = 0; i < iframes.length; i++) {
                        if (!iframes[i].h5pThemerDone) {
                            pendingIframes.push(iframes[i]);
                        }
                    }

                    if (pendingIframes.length === 0) {
                        return;
                    }

                    if (!config) {
                        if (!fetchingPromise) {
                            fetchingPromise = Promise.resolve(ajax.call([{
                                methodname: 'local_h5pthemer_get_config',
                                args: {courseid: courseId}
                            }], true, loginRequired)[0]).then(function(response) {
                                try {
                                    config = typeof response === 'string' ? JSON.parse(response) : response;

                                    if (cacheKey) {
                                        try {
                                            sessionStorage.setItem(storageKey, JSON.stringify({
                                                key: cacheKey,
                                                data: config
                                            }));
                                        } catch (e) {
                                            // Ignore storage errors.
                                        }
                                    }
                                } catch (e) {
                                    config = {};
                                }
                                return config;
                            }).catch(function() {
                                config = {};
                                return config;
                            });
                        }

                        fetchingPromise.then(function() {
                            for (var j = 0; j < pendingIframes.length; j++) {
                                handleIframe(pendingIframes[j]);
                            }
                            return null;
                        }).catch(function() {
                            // Errors are already handled above.
                        });
                        return;
                    }

                    // Config is already loaded, process normally.
                    for (var k = 0; k < pendingIframes.length; k++) {
                        handleIframe(pendingIframes[k]);
                    }
                };

                processAllIframes();

                var scheduledCheck = null;
                var scheduleProcessAllIframes = function() {
                    if (scheduledCheck !== null) {
                        return;
                    }
                    scheduledCheck = window.requestAnimationFrame(function() {
                        scheduledCheck = null;
                        processAllIframes();
                    });
                };

                // Watch for dynamically added iframes using optimized native DOM traversal
                var observer = new MutationObserver(function(mutations) {
                    var hasNewIframe = false;
                    for (var i = 0; i < mutations.length; i++) {
                        var addedNodes = mutations[i].addedNodes;
                        for (var j = 0; j < addedNodes.length; j++) {
                            var node = addedNodes[j];
                            if (node.nodeType !== 1) {
                                continue;
                            }
                            if (node.tagName === 'IFRAME' &&
                                (node.classList.contains('h5p-iframe') || node.classList.contains('h5p-player'))) {
                                hasNewIframe = true;
                                break;
                            }
                            if (node.childElementCount > 0 && node.querySelector &&
                                node.querySelector(H5P_IFRAME_SELECTOR) !== null) {
                                hasNewIframe = true;
                                break;
                            }
                        }
                        if (hasNewIframe) {
                            break;
                        }
                    }

                    if (hasNewIframe) {
                        scheduleProcessAllIframes();
                    }
                });
                observer.observe(document.body, {childList: true, subtree: true});
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', onReady);
            } else {
                onReady();
            }
        }
    };
});
