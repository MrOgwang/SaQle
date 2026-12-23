/*!
 * SaQle Request v1.0.0
 * Declarative AJAX for HTML forms and elements. No dependencies.
 * Include once in a page; initialization is automatic.
 */
(() => {
    'use strict';

    const doc = document;
    const marker = '[data-request]';
    const installed = Symbol.for('saqle.request.installed');
    if (doc[installed]) return;
    doc[installed] = true;

    const pending = new WeakSet();
    const methods = new Set(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS']);

    class RequestError extends Error {
        constructor(kind, message, cause) {
            super(message);
            this.name = 'RequestError';
            this.kind = kind;
            this.cause = cause;
        }
    }

    const isForm = element => element instanceof HTMLFormElement;
    const isFile = value => value instanceof Blob;

    // A submit button can override a setting on its marked form.
    function attr(detail, name) {
        return detail.submitter?.getAttribute(name) ??
            detail.element.getAttribute(name);
    }

    function enabled(value, fallback = false) {
        return value === null ? fallback : value.toLowerCase() !== 'false';
    }

    function emit(detail, name, cancelable = false) {
        return detail.element.dispatchEvent(new CustomEvent('request:' + name, {
            bubbles: true,
            composed: true,
            cancelable,
            detail
        }));
    }

    function notify(type, message) {
        // The toast implementation may load after this script, or not at all.
        try {
            const api = typeof toast !== 'undefined' ? toast : window.toast;
            if (typeof api?.[type] === 'function') api[type](message);
        } catch (error) {
            console.warn('[SaQle Request] Toast failed:', error);
        }
    }

    function message(detail, type) {
        const preference = attr(detail, 'data-request-' + type);
        if (!enabled(preference, true)) return;
        const custom = preference && preference.toLowerCase() !== 'true' ? preference : null;
        const server = typeof detail.data?.message === 'string'
            ? detail.data.message.trim()
            : '';
        notify(type, custom || (type === 'success'
            ? server || 'Request completed successfully'
            : detail.error?.message || 'Something went wrong'));
    }

    function resolveForm(element) {
        if (isForm(element)) return element;

        const selector = element.getAttribute('data-request-form');
        if (selector !== null) {
            const form = doc.querySelector(selector);
            if (!isForm(form)) {
                throw new RequestError('configuration',
                    'data-request-form must reference a form.');
            }
            return form;
        }

        return element.form || element.closest('form') || null;
    }

    function validate(detail) {
        const { form, submitter, element } = detail;
        if (!form || form.noValidate || submitter?.formNoValidate ||
            (element.form === form && element.formNoValidate)) return true;
        return form.reportValidity();
    }

    function collect(detail) {
        const { form, submitter, element } = detail;
        const data = form
            ? submitter && submitter.form === form
                ? new FormData(form, submitter)
                : new FormData(form)
            : new FormData();

        // Support standalone controls used with data-request-trigger="change".
        // If the control already belongs to the form, FormData includes it.
        if (!form && element.name && !element.disabled &&
            element.matches('input:not([type=button]):not([type=submit]):not([type=reset]), select, textarea')) {
            if (element.type === 'file') {
                for (const file of element.files) data.append(element.name, file);
            } else if (element instanceof HTMLSelectElement && element.multiple) {
                for (const option of element.selectedOptions) {
                    if (!option.disabled && !option.closest('optgroup[disabled]')) {
                        data.append(element.name, option.value);
                    }
                }
            } else if (!['checkbox', 'radio'].includes(element.type) || element.checked) {
                data.append(element.name, element.value);
            }
        }

        // Optional static values (e.g. a record ID for a standalone button).
        // These override form entries with the same name.
        const extra = attr(detail, 'data-request-data');
        if (extra !== null) {
            let values;
            try { values = JSON.parse(extra); }
            catch (error) {
                throw new RequestError('configuration', 'Invalid data-request-data JSON.', error);
            }
            if (!values || typeof values !== 'object' || Array.isArray(values)) {
                throw new RequestError('configuration', 'data-request-data must be a JSON object.');
            }
            for (const [key, value] of Object.entries(values)) {
                data.delete(key);
                for (const item of Array.isArray(value) ? value : [value]) {
                    if (item !== null && typeof item === 'object') {
                        throw new RequestError('configuration',
                            'data-request-data values must be scalars or arrays of scalars.');
                    }
                    data.append(key, item === null ? '' : String(item));
                }
            }
        }
        return data;
    }

    function prepare(detail) {
        const { form, submitter, element } = detail;
        const url = attr(detail, 'data-url') ??
            submitter?.getAttribute('formaction') ??
            form?.getAttribute('action') ??
            (element instanceof HTMLAnchorElement ? element.getAttribute('href') : null) ??
            (form ? location.href : null);
        if (url === null) {
            throw new RequestError('configuration', 'No request URL was specified.');
        }

        return {
            url,
            method: attr(detail, 'data-method') ??
                submitter?.getAttribute('formmethod') ??
                form?.getAttribute('method') ?? 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: collect(detail),
            json: enabled(attr(detail, 'data-request-json'))
        };
    }

    function sameOriginURL(value, base = doc.baseURI) {
        const url = new URL(value || location.href, base);
        if (!['http:', 'https:'].includes(url.protocol) ||
            url.origin !== location.origin || url.username || url.password) {
            throw new RequestError('configuration', 'Only same-origin HTTP(S) URLs are supported.');
        }
        return url;
    }

    function asJSON(data) {
        const result = Object.create(null);
        for (const [key, value] of data) {
            if (isFile(value)) {
                throw new RequestError('configuration', 'File uploads require FormData, not JSON.');
            }
            if (!Object.hasOwn(result, key)) result[key] = value;
            else if (Array.isArray(result[key])) result[key].push(value);
            else result[key] = [result[key], value];
        }
        return result;
    }

    function encode(request) {
        const url = sameOriginURL(request.url);
        const method = String(request.method).trim().toUpperCase();
        if (!methods.has(method)) {
            throw new RequestError('configuration', 'Unsupported HTTP method: ' + method);
        }
        const headers = new Headers(request.headers);
        const options = {
            method,
            headers,
            credentials: 'same-origin',
            mode: 'same-origin',
            // AJAX endpoints must report errors with HTTP statuses, not redirect to HTML.
            redirect: 'error'
        };

        const data = request.data;
        if (method === 'GET' || method === 'HEAD') {
            if (!(data instanceof FormData || data instanceof URLSearchParams)) {
                throw new RequestError('configuration', 'GET and HEAD data must be FormData or URLSearchParams.');
            }
            for (const [key, value] of data) {
                if (isFile(value)) {
                    throw new RequestError('configuration', 'Files cannot be sent with GET or HEAD.');
                }
                url.searchParams.append(key, value);
            }
            headers.delete('Content-Type');
        } else if (request.json) {
            if (!headers.has('Content-Type')) headers.set('Content-Type', 'application/json');
            options.body = JSON.stringify(data instanceof FormData || data instanceof URLSearchParams
                ? asJSON(data) : data);
        } else if (data instanceof FormData) {
            // Fetch must generate the multipart boundary itself.
            headers.delete('Content-Type');
            options.body = data;
        } else if (data instanceof URLSearchParams) {
            options.body = data;
        } else {
            throw new RequestError('configuration', 'Non-JSON request data must be FormData or URLSearchParams.');
        }

        if (request.signal) options.signal = request.signal;
        return { url: url.href, options };
    }

    function startLoading(detail) {
        const { element, submitter, form } = detail;
        const control = submitter || (!isForm(element) ? element : null);
        const target = control || form || element;
        const label = attr(detail, 'data-request-loading');
        const oldBusy = target.getAttribute('aria-busy');
        const hadLoading = target.classList.contains('is-loading');
        const canDisable = control && 'disabled' in control;
        const oldDisabled = canDisable ? control.disabled : false;
        const oldAriaDisabled = control?.getAttribute('aria-disabled');
        let oldLabel;
        let oldNodes;
        let changedValue = false;

        target.setAttribute('aria-busy', 'true');
        target.classList.add('is-loading');
        if (canDisable) control.disabled = true;
        else if (control) control.setAttribute('aria-disabled', 'true');

        if (label && control) {
            if (control instanceof HTMLInputElement &&
                ['submit', 'button', 'reset'].includes(control.type)) {
                oldLabel = control.value;
                changedValue = true;
                control.value = label;
            } else if (control.matches('button, a')) {
                // Keep original nodes (and their attached event handlers).
                oldNodes = [...control.childNodes];
                control.textContent = label;
            }
        }

        return () => {
            if (!hadLoading) target.classList.remove('is-loading');
            restoreAttribute(target, 'aria-busy', oldBusy);
            if (canDisable) control.disabled = oldDisabled;
            else if (control) restoreAttribute(control, 'aria-disabled', oldAriaDisabled);
            if (changedValue) control.value = oldLabel;
            if (oldNodes) control.replaceChildren(...oldNodes);
        };
    }

    function restoreAttribute(element, name, value) {
        if (value === null) element.removeAttribute(name);
        else element.setAttribute(name, value);
    }

    async function parseResponse(detail) {
        const { response } = detail;
        if ([204, 205].includes(response.status) || detail.sentMethod === 'HEAD') return null;

        const text = await response.text();
        const contentType = response.headers.get('Content-Type') || '';
        const isJSON = /(?:\/|\+)json(?:\s*;|\s*$)/i.test(contentType);
        if (isJSON || /^\s*[\[{]/.test(text)) {
            try { return JSON.parse(text); }
            catch (error) {
                if (isJSON && response.ok) {
                    throw new RequestError('response', 'The server returned invalid JSON.', error);
                }
                // Preserve HTTP errors and non-JSON text even if parsing fails.
            }
        }
        return text === '' ? null : text;
    }

    function httpMessage(detail) {
        const server = detail.data?.message;
        return typeof server === 'string' && server.trim()
            ? server.trim()
            : 'Request failed (HTTP ' + detail.status + ').';
    }

    async function execute(element, submitter = null) {
        const detail = {
            element, submitter, form: null, request: null,
            response: null, data: null, status: null, error: null,
            ok: false, canceled: false
        };

        if (pending.has(element)) return;
        pending.add(element);
        let lockedForm = null;
        let stopLoading = () => {};
        let started = false;

        try {
            detail.form = resolveForm(element);
            if (detail.form && detail.form !== element) {
                if (pending.has(detail.form)) return;
                lockedForm = detail.form;
                pending.add(lockedForm);
            }

            if (!validate(detail)) return;
            if (!detail.form && typeof element.reportValidity === 'function' &&
                !element.reportValidity()) return;

            const confirmation = attr(detail, 'data-request-confirm');
            if (confirmation && !window.confirm(confirmation)) return;

            started = true;
            detail.request = prepare(detail);

            if (!emit(detail, 'before', true)) {
                detail.canceled = true;
                return;
            }

            const { url, options } = encode(detail.request);
            detail.sentURL = url;
            detail.sentMethod = options.method;
            stopLoading = startLoading(detail);

            try {
                detail.response = await fetch(url, options);
            } catch (error) {
                throw new RequestError(error?.name === 'AbortError' ? 'abort' : 'network',
                    error?.name === 'AbortError' ? 'Request canceled.' :
                        'Could not complete the request. Check your connection and try again.',
                    error);
            }

            detail.status = detail.response.status;
            detail.data = await parseResponse(detail);

            if (!detail.response.ok) {
                throw new RequestError('http', httpMessage(detail));
            }
            detail.ok = true;
        } catch (error) {
            started = true;
            detail.error = error instanceof RequestError ? error :
                new RequestError(detail.response ? 'response' : 'configuration',
                    detail.response ? 'Could not read the server response.' :
                        'Could not prepare the request. Check its configuration.', error);
        } finally {
            // Unlock before notifying application code.
            try { stopLoading(); }
            finally {
                pending.delete(element);
                if (lockedForm) pending.delete(lockedForm);
            }
            if (started) {
                if (!detail.canceled) {
                    const type = detail.ok ? 'success' : 'error';
                    message(detail, type);
                    emit(detail, type);
                }
                emit(detail, 'complete');

                if (detail.ok && enabled(attr(detail, 'data-request-redirect'))) {
                    const redirect = detail.data?.data?.redirect;
                    if (typeof redirect === 'string' && redirect.trim()) {
                        try { location.replace(sameOriginURL(redirect, location.href).href); }
                        catch (error) { console.warn('[SaQle Request] Invalid redirect:', error); }
                    }
                }
            }
        }
    }

    // Delegation means dynamically inserted forms and controls work immediately.
    doc.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || !isForm(form) || !form.matches(marker)) return;
        event.preventDefault();
        void execute(form, event.submitter || null);
    });

    function handleTrigger(event) {
        if (event.defaultPrevented || !(event.target instanceof Element)) return;
        const element = event.target.closest(marker);
        if (!element || isForm(element)) return;
        const trigger = element.getAttribute('data-request-trigger') || 'click';
        if (trigger.toLowerCase() !== event.type) return;

        // Preserve normal modified-click behavior for real links.
        if (event.type === 'click' && element instanceof HTMLAnchorElement &&
            (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0)) return;

        if (element.matches(':disabled, [aria-disabled="true"]')) {
            event.preventDefault();
            return;
        }

        // Keep normal checkbox/radio toggling and file-picker behavior.
        if (!(event.type === 'click' && element.matches('input[type=checkbox], input[type=radio], input[type=file]'))) {
            event.preventDefault();
        }
        const submitter = element.matches('button[type=submit], button:not([type]), input[type=submit], input[type=image]')
            && element.form ? element : null;
        void execute(element, submitter);
    }

    doc.addEventListener('click', handleTrigger);
    doc.addEventListener('change', handleTrigger);
})();
