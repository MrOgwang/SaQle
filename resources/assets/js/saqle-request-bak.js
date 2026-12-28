/*!
 * SaQle Request v2.0.0
 * Declarative AJAX for HTML forms and elements.
 * Dependency-free. Same-origin requests only.
 */
(() => {
    'use strict';

    const doc = document;
    const marker = '[data-saqle-request]';
    const prefix = 'data-saqle-request-';
    const installed = Symbol.for('saqle.request.installed');

    if (doc[installed]) return;
    doc[installed] = true;

    const methods = new Set(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS']);
    const swaps = new Set([
        'innerHTML', 'outerHTML', 'textContent',
        'beforebegin', 'afterbegin', 'beforeend', 'afterend'
    ]);

    // Every trigger element has independent request state.
    const states = new WeakMap();

    // Shared loading targets can be used by concurrent requests.
    const loadingTargets = new WeakMap();

    class RequestError extends Error {
        constructor(kind, message, cause = null) {
            super(message);
            this.name = 'RequestError';
            this.kind = kind;
            this.cause = cause;
        }
    }

    const isForm = el => el instanceof HTMLFormElement;
    const isControl = el => el instanceof HTMLInputElement ||
        el instanceof HTMLSelectElement ||
        el instanceof HTMLTextAreaElement;

    const isFile = value => value instanceof Blob;

    function stateFor(element) {
        let state = states.get(element);

        if (!state) {
            state = {
                timer: null,
                controller: null,
                request_id: 0,
                cleanup: null
            };
            states.set(element, state);
        }

        return state;
    }

    function attr(detail, name) {
        // A submit button can override a setting on its marked form.
        return detail.submitter?.getAttribute(prefix + name) ??
            detail.element.getAttribute(prefix + name);
    }

    function enabled(value, fallback = false) {
        return value === null ? fallback : value.toLowerCase() !== 'false';
    }

    function emit(detail, name, cancelable = false) {
        return detail.element.dispatchEvent(new CustomEvent(
            'saqle:request:' + name,
            {
                bubbles: true,
                composed: true,
                cancelable,
                detail
            }
        ));
    }

    function notify(type, text) {
        try {
            const api = typeof toast !== 'undefined' ? toast : window.toast;
            if (typeof api?.[type] === 'function') api[type](text);
        } catch (error) {
            console.warn('[SaQle Request] Toast failed:', error);
        }
    }

    function message(detail, type) {
        const preference = attr(detail, type);

        if (!enabled(preference, true)) return;

        const custom = preference && preference.toLowerCase() !== 'true'
            ? preference
            : null;

        const server = typeof detail.data?.message === 'string'
            ? detail.data.message.trim()
            : '';

        notify(type, custom || (type === 'success'
            ? server || 'Request completed successfully'
            : detail.error?.message || 'Something went wrong'));
    }

    function resolveForm(element) {
        if (isForm(element)) return element;

        const selector = element.getAttribute(prefix + 'form');

        if (selector !== null) {
            let form;

            try {
                form = doc.querySelector(selector);
            } catch (error) {
                throw new RequestError('configuration', 'Invalid form selector.', error);
            }

            if (!isForm(form)) {
                throw new RequestError(
                    'configuration',
                    'data-saqle-request-form must reference a form.'
                );
            }

            return form;
        }

        return element.form || element.closest('form') || null;
    }

    function restoreAttribute(element, name, value) {
        if (value === null) element.removeAttribute(name);
        else element.setAttribute(name, value);
    }

    function validateNative(detail) {
        const { form, submitter, element } = detail;

        if (form) {
            if (form.noValidate || submitter?.formNoValidate) return true;
            return form.reportValidity();
        }

        return typeof element.reportValidity !== 'function' ||
            element.reportValidity();
    }

    function appendControl(data, control) {
        if (!control.name || control.disabled) return;

        if (control instanceof HTMLInputElement &&
            ['button', 'submit', 'reset', 'image'].includes(control.type)) {
            return;
        }

        if (control instanceof HTMLInputElement && control.type === 'file') {
            for (const file of control.files) data.append(control.name, file);
            return;
        }

        if (control instanceof HTMLSelectElement && control.multiple) {
            for (const option of control.selectedOptions) {
                if (!option.disabled && !option.closest('optgroup[disabled]')) {
                    data.append(control.name, option.value);
                }
            }
            return;
        }

        if (control instanceof HTMLInputElement &&
            ['checkbox', 'radio'].includes(control.type) && !control.checked) {
            return;
        }

        data.append(control.name, control.value);
    }

    function collectField(control) {
        const data = new FormData();

        if (isControl(control)) appendControl(data, control);

        return data;
    }

    function collect(detail) {
        const { element, form, submitter } = detail;
        const scope = (attr(detail, 'scope') || (form ? 'form' : 'field')).toLowerCase();

        let data;

        if (scope === 'none') {
            data = new FormData();
        } else if (scope === 'field') {
            data = collectField(element);
        } else if (scope === 'form') {
            if (!form) {
                throw new RequestError(
                    'configuration',
                    'The form data scope requires an associated form.'
                );
            }

            data = submitter && submitter.form === form
                ? new FormData(form, submitter)
                : new FormData(form);
        } else {
            throw new RequestError(
                'configuration',
                'Request scope must be field, form, or none.'
            );
        }

        // Additional static values override existing values.
        const extra = attr(detail, 'data');

        if (extra !== null) {
            let values;

            try {
                values = JSON.parse(extra);
            } catch (error) {
                throw new RequestError(
                    'configuration',
                    'Invalid data-saqle-request-data JSON.',
                    error
                );
            }

            if (!values || typeof values !== 'object' || Array.isArray(values)) {
                throw new RequestError(
                    'configuration',
                    'Request data must be a JSON object.'
                );
            }

            for (const [key, value] of Object.entries(values)) {
                data.delete(key);

                for (const item of Array.isArray(value) ? value : [value]) {
                    if (item !== null && typeof item === 'object') {
                        throw new RequestError(
                            'configuration',
                            'Static request data must contain scalar values.'
                        );
                    }

                    data.append(key, item === null ? '' : String(item));
                }
            }
        }

        return data;
    }

    function prepare(detail) {
        const { element, form, submitter } = detail;

        const url = attr(detail, 'url') ??
            submitter?.getAttribute('formaction') ??
            form?.getAttribute('action') ??
            (element instanceof HTMLAnchorElement
                ? element.getAttribute('href')
                : null) ??
            (form ? location.href : null);

        if (url === null) {
            throw new RequestError('configuration', 'No request URL was specified.');
        }

        const method = (
            attr(detail, 'method') ??
            submitter?.getAttribute('formmethod') ??
            form?.getAttribute('method') ??
            'GET'
        ).trim().toUpperCase();

        if (!methods.has(method)) {
            throw new RequestError('configuration', 'Unsupported HTTP method: ' + method);
        }

        return {
            url,
            method,
            data: collect(detail),
            json: enabled(attr(detail, 'json')),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': attr(detail, 'accept') ?? 'application/json, text/html;q=0.9, */*;q=0.8'
            }
        };
    }

    function sameOriginURL(value, base = doc.baseURI) {
        let url;

        try {
            url = new URL(value || location.href, base);
        } catch (error) {
            throw new RequestError('configuration', 'Invalid request URL.', error);
        }

        if (!['http:', 'https:'].includes(url.protocol) ||
            url.origin !== location.origin ||
            url.username ||
            url.password) {
            throw new RequestError(
                'configuration',
                'Only same-origin HTTP(S) URLs are supported.'
            );
        }

        return url;
    }

    function asJSON(data) {
        const result = Object.create(null);

        for (const [key, value] of data) {
            if (isFile(value)) {
                throw new RequestError(
                    'configuration',
                    'File uploads require FormData, not JSON.'
                );
            }

            if (!Object.hasOwn(result, key)) {
                result[key] = value;
            } else if (Array.isArray(result[key])) {
                result[key].push(value);
            } else {
                result[key] = [result[key], value];
            }
        }

        return result;
    }

    function encode(request, signal) {
        const url = sameOriginURL(request.url);
        const method = request.method;
        const headers = new Headers(request.headers);

        const options = {
            method,
            headers,
            credentials: 'same-origin',
            mode: 'same-origin',
            redirect: 'error',
            signal
        };

        const data = request.data;

        if (method === 'GET' || method === 'HEAD') {
            for (const [key, value] of data) {
                if (isFile(value)) {
                    throw new RequestError(
                        'configuration',
                        'Files cannot be sent with GET or HEAD.'
                    );
                }

                url.searchParams.append(key, value);
            }

            headers.delete('Content-Type');
        } else if (request.json) {
            headers.set('Content-Type', 'application/json');
            options.body = JSON.stringify(asJSON(data));
        } else {
            // Let the browser set the multipart boundary.
            headers.delete('Content-Type');
            options.body = data;
        }

        return { url: url.href, options };
    }

    function acquireLoadingTarget(target) {
        let state = loadingTargets.get(target);

        if (!state) {
            state = {
                count: 0,
                hidden: target.hidden,
                ariaBusy: target.getAttribute('aria-busy'),
                hadClass: target.classList.contains('saqle-request-loading')
            };
            loadingTargets.set(target, state);
        }

        state.count++;

        target.hidden = false;
        target.setAttribute('aria-busy', 'true');
        target.classList.add('saqle-request-loading');

        let released = false;

        return () => {
            if (released) return;
            released = true;

            state.count--;

            if (state.count > 0) return;

            target.hidden = state.hidden;
            restoreAttribute(target, 'aria-busy', state.ariaBusy);

            if (!state.hadClass) {
                target.classList.remove('saqle-request-loading');
            }

            loadingTargets.delete(target);
        };
    }

    function startLoading(detail) {
        const { element, submitter, form } = detail;
        const control = submitter || (!isForm(element) ? element : null);
        const visual = control || form || element;

        const oldBusy = visual.getAttribute('aria-busy');
        const hadPending = visual.classList.contains('saqle-request-pending');

        visual.setAttribute('aria-busy', 'true');
        visual.classList.add('saqle-request-pending');

        // Only disable buttons and button-like inputs.
        const canDisable = control && (
            control instanceof HTMLButtonElement ||
            (control instanceof HTMLInputElement &&
                ['button', 'submit', 'reset', 'image'].includes(control.type))
        );

        const oldDisabled = canDisable ? control.disabled : false;

        if (canDisable) control.disabled = true;

        const label = attr(detail, 'loading');
        let oldValue;
        let oldNodes;

        if (label && control) {
            if (control instanceof HTMLInputElement && canDisable) {
                oldValue = control.value;
                control.value = label;
            } else if (control instanceof HTMLButtonElement) {
                oldNodes = [...control.childNodes];
                control.textContent = label;
            }
        }

        let releaseTarget = () => {};
        const targetSelector = attr(detail, 'loading_target');

        if (targetSelector) {
            let target;

            try {
                target = doc.querySelector(targetSelector);
            } catch (error) {
                throw new RequestError(
                    'configuration',
                    'Invalid loading target selector.',
                    error
                );
            }

            if (!target) {
                throw new RequestError(
                    'configuration',
                    'The configured loading target was not found.'
                );
            }

            releaseTarget = acquireLoadingTarget(target);
        }

        let released = false;

        return () => {
            if (released) return;
            released = true;

            releaseTarget();

            if (!hadPending) visual.classList.remove('saqle-request-pending');
            restoreAttribute(visual, 'aria-busy', oldBusy);

            if (canDisable) control.disabled = oldDisabled;

            if (oldValue !== undefined) control.value = oldValue;
            if (oldNodes) control.replaceChildren(...oldNodes);
        };
    }

    async function parseResponse(response, method) {
        if ([204, 205].includes(response.status) || method === 'HEAD') {
            return { data: null, type: 'empty' };
        }

        const text = await response.text();

        if (!text) return { data: null, type: 'empty' };

        const contentType = response.headers.get('Content-Type') || '';

        if (/(?:\/|\+)json(?:\s*;|\s*$)/i.test(contentType) ||
            /^\s*[\[{]/.test(text)) {
            try {
                return { data: JSON.parse(text), type: 'json' };
            } catch (error) {
                if (/(?:\/|\+)json/i.test(contentType)) {
                    throw new RequestError(
                        'response',
                        'The server returned invalid JSON.',
                        error
                    );
                }
            }
        }

        if (/text\/html/i.test(contentType) || /^\s*</.test(text)) {
            return { data: text, type: 'html' };
        }

        return { data: text, type: 'text' };
    }

    function serverMessage(detail) {
        const message = detail.data?.message ??
            detail.data?.data?.message;

        return typeof message === 'string' && message.trim()
            ? message.trim()
            : 'Request failed (HTTP ' + detail.status + ').';
    }

    function responsePayload(detail) {
        const value = detail.data;

        return value && typeof value === 'object'
            ? (value.data && typeof value.data === 'object' ? value.data : value)
            : {};
    }

    function validationResult(detail) {
        const payload = responsePayload(detail);
        const errors = detail.data?.errors ?? payload.errors ?? null;
        const valid = detail.data?.valid ?? payload.valid;

        if (detail.status === 422 || valid === false || errors) {
            return { valid: false, errors: errors || {} };
        }

        if (valid === true) return { valid: true, errors: {} };

        return null;
    }

    function fieldName(element) {
        return isControl(element) ? element.name : '';
    }

    function feedbackTarget(detail) {
        const selector = attr(detail, 'validate');

        if (selector) {
            try {
                return doc.querySelector(selector);
            } catch (error) {
                throw new RequestError(
                    'configuration',
                    'Invalid validation feedback selector.',
                    error
                );
            }
        }

        const name = fieldName(detail.element);

        if (!name) return null;

        // The data attribute is preferred over building a CSS selector
        // from a potentially arbitrary field name.
        return [...doc.querySelectorAll('[data-saqle-error-for]')]
            .find(node => node.getAttribute('data-saqle-error-for') === name) || null;
    }

    function clearValidation(detail) {
        if (!isControl(detail.element)) return;

        detail.element.removeAttribute('aria-invalid');
        detail.element.classList.remove('saqle-request-invalid');

        const target = feedbackTarget(detail);

        if (target) {
            target.textContent = '';
            target.hidden = true;
        }
    }

    function showValidation(detail, result) {
        if (!isControl(detail.element)) return;

        const element = detail.element;
        const name = fieldName(detail);
        const errors = result.errors || {};

        let error = errors[name] ?? errors[0] ?? errors;
        if (Array.isArray(error)) error = error[0];

        const text = typeof error === 'string'
            ? error
            : error && typeof error.message === 'string'
                ? error.message
                : 'This value is invalid.';

        element.setAttribute('aria-invalid', result.valid ? 'false' : 'true');
        element.classList.toggle('saqle-request-invalid', !result.valid);

        const target = feedbackTarget(detail);

        if (target) {
            target.textContent = result.valid ? '' : text;
            target.hidden = result.valid;
        }
    }

    function applyHTML(detail) {
        const selector = attr(detail, 'target');

        if (!selector || detail.responseType !== 'html') return false;

        let target;

        try {
            target = doc.querySelector(selector);
        } catch (error) {
            throw new RequestError(
                'configuration',
                'Invalid HTML response target selector.',
                error
            );
        }

        if (!target) {
            throw new RequestError(
                'configuration',
                'The configured HTML response target was not found.'
            );
        }

        const strategy = attr(detail, 'swap') || 'innerHTML';

        if (!swaps.has(strategy)) {
            throw new RequestError(
                'configuration',
                'Unsupported HTML swap strategy: ' + strategy
            );
        }

        if (strategy === 'textContent') {
            target.textContent = detail.data;
        } else {
            target.insertAdjacentHTML(strategy, detail.data);
        }

        return true;
    }

    function minimumLength(detail) {
        const value = attr(detail, 'min_length');

        if (value === null) return 0;

        const length = Number(value);

        if (!Number.isInteger(length) || length < 0) {
            throw new RequestError(
                'configuration',
                'Minimum input length must be a non-negative integer.'
            );
        }

        return length;
    }

    function currentValueLength(element) {
        if (!isControl(element)) return 0;

        if (element instanceof HTMLInputElement &&
            ['checkbox', 'radio', 'file'].includes(element.type)) {
            return element.value.length;
        }

        return String(element.value ?? '').trim().length;
    }

    function supersede(element) {
        const state = stateFor(element);

        if (state.timer !== null) {
            clearTimeout(state.timer);
            state.timer = null;
        }

        // Increment first, so even a fetch implementation that ignores
        // AbortController cannot commit a stale response.
        state.request_id++;

        if (state.controller) {
            state.controller.abort();
            state.controller = null;
        }

        if (state.cleanup) {
            state.cleanup();
            state.cleanup = null;
        }

        return state;
    }

    async function execute(element, submitter = null) {
        const state = stateFor(element);
        const requestId = state.request_id;
        const controller = new AbortController();

        state.controller = controller;

        const detail = {
            element,
            submitter,
            form: null,
            trigger: null,
            requestId,
            request: null,
            response: null,
            responseType: null,
            data: null,
            status: null,
            error: null,
            ok: false,
            canceled: false,
            validation: null,
            htmlUpdated: false
        };

        const isCurrent = () =>
            state.request_id === requestId &&
            !controller.signal.aborted;

        let started = false;

        try {
            detail.form = resolveForm(element);

            if (!validateNative(detail)) return;

            const confirmation = attr(detail, 'confirm');

            if (confirmation && !window.confirm(confirmation)) return;

            const minLength = minimumLength(detail);

            if (minLength && currentValueLength(element) < minLength) {
                clearValidation(detail);
                emit(detail, 'skip');
                return;
            }

            detail.request = prepare(detail);

            if (!emit(detail, 'before', true)) {
                detail.canceled = true;
                return;
            }

            if (!isCurrent()) return;

            const { url, options } = encode(detail.request, controller.signal);

            detail.sentURL = url;
            detail.sentMethod = options.method;

            state.cleanup = startLoading(detail);
            started = true;

            detail.response = await fetch(url, options);

            if (!isCurrent()) return;

            detail.status = detail.response.status;

            const parsed = await parseResponse(detail.response, options.method);

            if (!isCurrent()) return;

            detail.data = parsed.data;
            detail.responseType = parsed.type;

            const validationRequested = attr(detail, 'validate') !== null;

            if (validationRequested) {
                detail.validation = validationResult(detail);

                if (detail.validation) {
                    showValidation(detail, detail.validation);

                    if (!detail.validation.valid) {
                        detail.error = new RequestError(
                            'validation',
                            serverMessage(detail)
                        );

                        emit(detail, 'invalid');
                        return;
                    }

                    emit(detail, 'valid');
                }
            }

            if (!detail.response.ok) {
                throw new RequestError('http', serverMessage(detail));
            }

            detail.ok = true;
            detail.htmlUpdated = applyHTML(detail);

            if (!isCurrent()) return;

            if (!validationRequested) {
                message(detail, 'success');
            }

            emit(detail, 'success');

        } catch (error) {
            if (!isCurrent()) return;

            detail.error = error instanceof RequestError
                ? error
                : new RequestError(
                    error?.name === 'AbortError' ? 'abort' : 'network',
                    error?.name === 'AbortError'
                        ? 'Request canceled.'
                        : 'Could not complete the request. Check your connection and try again.',
                    error
                );

            // Validation failures have their own event and feedback.
            if (detail.error.kind !== 'validation') {
                if (!attr(detail, 'validate') || detail.error.kind !== 'http') {
                    message(detail, 'error');
                }

                emit(detail, 'error');
            }

        } finally {
            if (isCurrent()) {
                if (state.cleanup) {
                    state.cleanup();
                    state.cleanup = null;
                }

                state.controller = null;

                if (started) emit(detail, 'complete');

                if (detail.ok && enabled(attr(detail, 'redirect'))) {
                    const redirect = detail.data?.data?.redirect ??
                        detail.data?.redirect;

                    if (typeof redirect === 'string' && redirect.trim()) {
                        try {
                            location.replace(
                                sameOriginURL(redirect, location.href).href
                            );
                        } catch (error) {
                            console.warn('[SaQle Request] Invalid redirect:', error);
                        }
                    }
                }
            }
        }
    }

    function schedule(element, submitter = null, eventType = 'click') {
        const state = supersede(element);

        const detail = { element, submitter };

        // Input and blur requests are debounced. Click and form submit
        // requests execute immediately unless configured otherwise.
        const configured = attr(detail, 'debounce');
        const defaultDelay = ['input', 'blur'].includes(eventType) ? 300 : 0;
        const delay = configured === null ? defaultDelay : Number(configured);

        if (!Number.isInteger(delay) || delay < 0 || delay > 60000) {
            console.error('[SaQle Request] Invalid debounce value.');
            return;
        }

        const requestId = state.request_id;

        const run = () => {
            state.timer = null;

            if (state.request_id !== requestId) return;

            void execute(element, submitter);
        };

        if (delay > 0) {
            state.timer = setTimeout(run, delay);
        } else {
            run();
        }
    }

    // Marked forms retain native submit semantics until intercepted here.
    doc.addEventListener('submit', event => {
        const form = event.target;

        if (event.defaultPrevented || !isForm(form) || !form.matches(marker)) return;

        event.preventDefault();
        schedule(form, event.submitter || null, 'submit');
    });

    function handleTrigger(event) {
        if (event.defaultPrevented || !(event.target instanceof Element)) return;

        const element = event.target.closest(marker);

        if (!element || isForm(element)) return;

        const trigger = (element.getAttribute(prefix + 'trigger') || 'click')
            .toLowerCase();

        if (trigger !== event.type) return;

        if (event.type === 'click' &&
            element instanceof HTMLAnchorElement &&
            (event.ctrlKey || event.metaKey || event.shiftKey ||
                event.altKey || event.button !== 0)) {
            return;
        }

        if (element.matches(':disabled, [aria-disabled="true"]')) {
            if (event.type === 'click') event.preventDefault();
            return;
        }

        // Do not interfere with checkbox/radio toggling or file pickers.
        const nativeControlClick = event.type === 'click' &&
            element.matches(
                'input[type=checkbox], input[type=radio], input[type=file]'
            );

        if (event.type === 'click' && !nativeControlClick) {
            event.preventDefault();
        }

        const submitter = element.matches(
            'button[type=submit], button:not([type]), input[type=submit], input[type=image]'
        ) && element.form ? element : null;

        if (isControl(element) && event.type === 'input') {
            // Clear old remote feedback as the user edits the value.
            const detail = { element };
            clearValidation(detail);
        }

        schedule(element, submitter, event.type);
    }

    doc.addEventListener('click', handleTrigger);
    doc.addEventListener('change', handleTrigger);
    doc.addEventListener('input', handleTrigger);
    doc.addEventListener('blur', handleTrigger, true);

})();