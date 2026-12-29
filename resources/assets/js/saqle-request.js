/*!
 * SaQle Request v2.2.0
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

        const plainText = detail.responseType === 'text' &&
            typeof detail.data === 'string' &&
            detail.data.trim().length <= 300
                ? detail.data.trim()
                : '';

        notify(type, custom || (type === 'success'
            ? server || plainText || 'Request completed successfully'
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
        const { form, submitter, element, trigger } = detail;

        // Remote field validation/search must not trigger validation of
        // every required control in the containing form.
        if (['input', 'change', 'blur'].includes(trigger)) return true;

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

    function normalizedContentType(header) {
        return String(header || '')
            .split(';', 1)[0]
            .trim()
            .toLowerCase();
    }

    function isJSONType(type) {
        return type === 'application/json' || type.endsWith('+json');
    }

    function isXMLType(type) {
        return type === 'application/xml' ||
            type === 'text/xml' ||
            type.endsWith('+xml');
    }

    function looksLikeJSON(text) {
        const value = text.trim();

        // Object/array sniffing avoids mistaking ordinary text such as
        // "123" or "true" for JSON when the server omitted Content-Type.
        return value.startsWith('{') || value.startsWith('[');
    }

    function looksLikeHTML(text) {
        return /^\s*(?:<!doctype\s+html\b|<html\b|<!--|<(?:!|\/?[a-z][\w:-]*(?:\s|\/?>)))/i
            .test(text);
    }

    function looksLikeXML(text) {
        return /^\s*<\?xml\b/i.test(text);
    }

    function parseXML(text) {
        // application/xml is a universally supported DOMParser input type.
        // The original media type is retained separately in response metadata.
        const document = new DOMParser().parseFromString(text, 'application/xml');

        if (
            document.documentElement?.localName === 'parsererror' ||
            document.getElementsByTagName('parsererror').length > 0
        ) {
            throw new RequestError(
                'response',
                'The server returned invalid XML.'
            );
        }

        return document;
    }

    function parseJSONSequence(text, separator = '\n') {
        const records = text
            .split(separator)
            .map(record => record.replace(/^\u001e/, '').trim())
            .filter(Boolean);

        try {
            return records.map(record => JSON.parse(record));
        } catch (error) {
            throw new RequestError(
                'response',
                'The server returned an invalid JSON sequence.',
                error
            );
        }
    }

    async function parseResponse(response, method) {
        const contentTypeHeader = response.headers.get('Content-Type') || '';
        const contentType = normalizedContentType(contentTypeHeader);
        const contentDisposition = response.headers.get('Content-Disposition') || '';

        const metadata = {
            contentType,
            contentTypeHeader,
            contentDisposition,
            filename: responseFilename(contentDisposition)
        };

        if (
            [204, 205, 304].includes(response.status) ||
            method === 'HEAD' ||
            !response.body
        ) {
            return { data: null, type: 'empty', ...metadata };
        }

        // Streaming responses are deliberately not consumed here. The
        // caller receives the ReadableStream through detail.data.
        if (contentType === 'text/event-stream') {
            return {
                data: response.body,
                type: 'stream',
                ...metadata
            };
        }

        if (contentType === 'multipart/form-data') {
            try {
                return {
                    data: await response.formData(),
                    type: 'formdata',
                    ...metadata
                };
            } catch (error) {
                throw new RequestError(
                    'response',
                    'The server returned invalid multipart form data.',
                    error
                );
            }
        }

        if (contentType === 'application/x-www-form-urlencoded') {
            return {
                data: new URLSearchParams(await response.text()),
                type: 'urlencoded',
                ...metadata
            };
        }

        if (contentType === 'application/x-ndjson' ||
            contentType === 'application/ndjson') {
            return {
                data: parseJSONSequence(await response.text()),
                type: 'jsonl',
                ...metadata
            };
        }

        if (contentType === 'application/json-seq') {
            return {
                data: parseJSONSequence(await response.text(), '\u001e'),
                type: 'json-seq',
                ...metadata
            };
        }

        if (isJSONType(contentType)) {
            const text = await response.text();

            if (!text.trim()) {
                return { data: null, type: 'empty', ...metadata };
            }

            try {
                return {
                    data: JSON.parse(text),
                    type: 'json',
                    rawText: text,
                    ...metadata
                };
            } catch (error) {
                throw new RequestError(
                    'response',
                    'The server declared JSON but returned invalid JSON.',
                    error
                );
            }
        }

        if (
            contentType === 'text/html' ||
            contentType === 'application/xhtml+xml'
        ) {
            return {
                data: await response.text(),
                type: 'html',
                ...metadata
            };
        }

        if (isXMLType(contentType)) {
            const text = await response.text();

            try {
                return {
                    data: parseXML(text),
                    rawText: text,
                    type: 'xml',
                    ...metadata
                };
            } catch (error) {
                if (error instanceof RequestError) throw error;

                throw new RequestError(
                    'response',
                    'The server returned invalid XML.',
                    error
                );
            }
        }

        // These application/* media types are textual, even though their
        // MIME type does not begin with text/.
        const textualApplicationTypes = new Set([
            'application/javascript',
            'application/ecmascript',
            'application/sql',
            'application/graphql',
            'application/yaml',
            'application/x-yaml',
            'application/toml',
            'application/rtf'
        ]);

        if (contentType.startsWith('text/') ||
            textualApplicationTypes.has(contentType)) {
            return {
                data: await response.text(),
                type: 'text',
                ...metadata
            };
        }

        // If Content-Type is absent, make a conservative text/JSON/HTML
        // guess. If a non-text MIME type was explicitly supplied, preserve
        // the body as a Blob instead of corrupting binary data as text.
        if (!contentType) {
            const text = await response.text();

            if (!text) {
                return { data: null, type: 'empty', ...metadata };
            }

            if (looksLikeJSON(text)) {
                try {
                    return {
                        data: JSON.parse(text),
                        type: 'json',
                        rawText: text,
                        ...metadata
                    };
                } catch {
                    // Without a JSON Content-Type, malformed JSON-looking
                    // content is retained as ordinary text.
                }
            }

            if (looksLikeXML(text)) {
                return {
                    data: parseXML(text),
                    rawText: text,
                    type: 'xml',
                    ...metadata
                };
            }

            if (looksLikeHTML(text)) {
                return {
                    data: text,
                    type: 'html',
                    ...metadata
                };
            }

            return {
                data: text,
                type: 'text',
                ...metadata
            };
        }

        // Images, PDFs, archives, office documents, audio, video,
        // octet-stream and unknown non-text media are retained as Blob.
        return {
            data: await response.blob(),
            type: 'blob',
            ...metadata
        };
    }

    function responseFilename(contentDisposition) {
        if (!contentDisposition) return null;

        let filename = null;

        // RFC 5987 / RFC 6266 encoded filename.
        const encoded = contentDisposition.match(
            /filename\*\s*=\s*(?:UTF-8'[^']*')?([^;]+)/i
        );

        if (encoded) {
            const value = encoded[1].trim().replace(/^"|"$/g, '');

            try {
                filename = decodeURIComponent(value);
            } catch {
                filename = value;
            }
        }

        if (!filename) {
            const ordinary = contentDisposition.match(
                /filename\s*=\s*(?:"([^"]+)"|([^;]+))/i
            );

            if (ordinary) {
                filename = (ordinary[1] || ordinary[2] || '').trim();
            }
        }

        if (!filename) return null;

        // Never allow a server-provided filename to contain path segments
        // or control characters.
        return filename
            .replace(/[\/\\\0-\x1f\x7f]/g, '_')
            .replace(/^\.+/, '')
            .trim() || null;
    }

    // ---------------------------------------------------------
    // SaQle response assets
    // ---------------------------------------------------------

    // Cache promises rather than booleans so concurrent requests share
    // the same in-flight asset load and a failed load can be retried.
    const responseAssets = {
        css: new Map(),
        js: new Map()
    };

    function assetURL(value, base) {
        let url;

        try {
            url = new URL(value, base);
        } catch (error) {
            throw new RequestError(
                'assets',
                'Invalid response asset URL.',
                error
            );
        }

        if (
            !['http:', 'https:'].includes(url.protocol) ||
            url.origin !== location.origin ||
            url.username ||
            url.password
        ) {
            throw new RequestError(
                'assets',
                'Only same-origin HTTP(S) response assets are supported.'
            );
        }

        return url.href;
    }

    function existingStylesheet(url) {
        return [...doc.querySelectorAll('link[rel~="stylesheet"][href]')]
            .find(link => link.href === url) || null;
    }

    function existingScript(url) {
        return [...doc.querySelectorAll('script[src]')]
            .find(script => script.src === url) || null;
    }

    function loadCSS(value, base) {
        const url = assetURL(value, base);

        if (responseAssets.css.has(url)) {
            return responseAssets.css.get(url);
        }

        const existing = existingStylesheet(url);

        if (existing) {
            // A stylesheet already present in the document is reused.
            // If it is still loading, wait for its terminal event.
            if (existing.sheet) {
                const promise = Promise.resolve();
                responseAssets.css.set(url, promise);
                return promise;
            }

            const promise = new Promise((resolve, reject) => {
                existing.addEventListener('load', resolve, { once: true });
                existing.addEventListener('error', () => {
                    responseAssets.css.delete(url);
                    reject(new Error('Failed to load stylesheet: ' + url));
                }, { once: true });
            });

            responseAssets.css.set(url, promise);
            return promise;
        }

        const promise = new Promise((resolve, reject) => {
            const link = doc.createElement('link');

            link.rel = 'stylesheet';
            link.href = url;
            link.onload = resolve;
            link.onerror = () => {
                responseAssets.css.delete(url);
                reject(new Error('Failed to load stylesheet: ' + url));
            };

            doc.head.appendChild(link);
        });

        responseAssets.css.set(url, promise);
        return promise;
    }

    function loadJS(value, base, type = 'classic') {
        const url = assetURL(value, base);

        if (!['classic', 'module'].includes(type)) {
            throw new RequestError(
                'assets',
                'Unsupported JavaScript asset type: ' + type
            );
        }

        const key = type + ':' + url;

        if (responseAssets.js.has(key)) {
            return responseAssets.js.get(key);
        }

        const existing = existingScript(url);

        if (existing) {
            const existingType =
                existing.type.toLowerCase() === 'module'
                    ? 'module'
                    : 'classic';

            if (existingType !== type) {
                throw new RequestError(
                    'assets',
                    'JavaScript asset was already included with a different script type: ' + url
                );
            }

            // Existing page scripts are treated as already registered. This
            // avoids executing an asset a second time when it was included
            // by the original page response.
            const promise = Promise.resolve();
            responseAssets.js.set(key, promise);
            return promise;
        }

        const promise = new Promise((resolve, reject) => {
            const script = doc.createElement('script');

            if (type === 'module') {
                script.type = 'module';
            } else {
                // Preserve the order in which classic scripts are appended.
                script.async = false;
            }

            // Reuse a page nonce when the application uses nonce-based CSP.
            const nonceSource = doc.querySelector('script[nonce]');
            if (nonceSource?.nonce) script.nonce = nonceSource.nonce;

            script.src = url;
            script.onload = resolve;
            script.onerror = () => {
                responseAssets.js.delete(key);
                reject(new Error('Failed to load JavaScript: ' + url));
            };

            doc.head.appendChild(script);
        });

        responseAssets.js.set(key, promise);
        return promise;
    }

    function parseResponseAssets(response) {
        const header = response.headers.get('X-Saqle-Assets');

        if (!header) {
            return { css: [], js: [] };
        }

        let assets;

        try {
            assets = JSON.parse(header);
        } catch (error) {
            throw new RequestError(
                'assets',
                'The server returned invalid X-Saqle-Assets metadata.',
                error
            );
        }

        if (!assets || typeof assets !== 'object' || Array.isArray(assets)) {
            throw new RequestError('assets', 'Invalid X-Saqle-Assets structure.');
        }

        for (const type of ['css', 'js']) {
            if (assets[type] === undefined) assets[type] = [];

            if (
                !Array.isArray(assets[type]) ||
                !assets[type].every(url => typeof url === 'string' && url.trim())
            ) {
                throw new RequestError(
                    'assets',
                    'The ' + type + ' asset list must be an array of URLs.'
                );
            }
        }

        return assets;
    }

    // X-Saqle-Assets intentionally remains a pair of URL arrays. Since a
    // URL cannot tell the browser whether a file is a classic script or an
    // ES module, module assets may be declared in this optional companion
    // header: { "/path/to/file.js": "module" }. Unlisted scripts are classic.
    function parseResponseJSTypes(response, base) {
        const header = response.headers.get('X-Saqle-JS-Types');

        if (!header) return {};

        let types;

        try {
            types = JSON.parse(header);
        } catch (error) {
            throw new RequestError(
                'assets',
                'Invalid X-Saqle-JS-Types metadata.',
                error
            );
        }

        if (!types || typeof types !== 'object' || Array.isArray(types)) {
            throw new RequestError(
                'assets',
                'Invalid JavaScript asset type metadata.'
            );
        }

        const normalized = {};

        for (const [value, type] of Object.entries(types)) {
            if (!['classic', 'module'].includes(type)) {
                throw new RequestError(
                    'assets',
                    'Invalid JavaScript asset type for ' + value
                );
            }

            normalized[assetURL(value, base)] = type;
        }

        return normalized;
    }

    async function loadResponseCSS(detail) {
        if (!detail.assets) return;

        const base = detail.response.url || location.href;

        await Promise.all(
            detail.assets.css.map(url => loadCSS(url, base))
        );
    }

    async function loadResponseJS(detail) {
        if (!detail.assets) return;

        const base = detail.response.url || location.href;

        // Sequential loading preserves the order of classic component
        // scripts and ensures each script has executed before the next.
        for (const value of detail.assets.js) {
            const url = assetURL(value, base);
            await loadJS(url, base, detail.jsTypes[url] || 'classic');
        }
    }

    function serverMessage(detail) {
        const message = detail.data?.message ??
            detail.data?.data?.message;

        if (typeof message === 'string' && message.trim()) {
            return message.trim();
        }

        // Plain-text error bodies can provide a useful message. Do not put
        // arbitrary HTML, XML or binary data into a toast.
        if (
            detail.responseType === 'text' &&
            typeof detail.data === 'string' &&
            detail.data.trim().length > 0 &&
            detail.data.trim().length <= 500
        ) {
            return detail.data.trim();
        }

        return 'Request failed (HTTP ' + detail.status + ').';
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

    function responseTarget(detail) {
        const selector = attr(detail, 'target');

        if (!selector) return null;

        let target;

        try {
            target = doc.querySelector(selector);
        } catch (error) {
            throw new RequestError(
                'configuration',
                'Invalid response target selector.',
                error
            );
        }

        if (!target) {
            throw new RequestError(
                'configuration',
                'The configured response target was not found.'
            );
        }

        return target;
    }

    function responseSwap(detail) {
        const strategy = attr(detail, 'swap') || 'innerHTML';

        if (!swaps.has(strategy)) {
            throw new RequestError(
                'configuration',
                'Unsupported response swap strategy: ' + strategy
            );
        }

        return strategy;
    }

    function applyHTML(detail) {
        if (detail.responseType !== 'html') return false;

        const target = responseTarget(detail);
        if (!target) return false;

        const strategy = responseSwap(detail);
        const html = String(detail.data ?? '');

        switch (strategy) {
            case 'innerHTML':
                target.innerHTML = html;
                break;

            case 'outerHTML':
                target.outerHTML = html;
                break;

            case 'textContent':
                target.textContent = html;
                break;

            default:
                // insertAdjacentHTML accepts only the four positional
                // values, not innerHTML/outerHTML.
                target.insertAdjacentHTML(strategy, html);
                break;
        }

        return true;
    }

    function applyText(detail) {
        if (detail.responseType !== 'text') return false;

        const target = responseTarget(detail);
        if (!target) return false;

        const strategy = responseSwap(detail);
        const text = String(detail.data ?? '');

        switch (strategy) {
            case 'innerHTML':
            case 'textContent':
                // Plain text must never be interpreted as markup.
                target.textContent = text;
                break;

            case 'outerHTML':
                target.replaceWith(doc.createTextNode(text));
                break;

            default:
                target.insertAdjacentText(strategy, text);
                break;
        }

        return true;
    }

    function applyResponse(detail) {
        switch (detail.responseType) {
            case 'html':
                return applyHTML(detail);

            case 'text':
                return applyText(detail);

            // JSON, XML, FormData, URLSearchParams, Blob and streams are
            // exposed through detail.data for application-specific handling.
            default:
                return false;
        }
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

    async function execute(element, submitter = null, trigger = 'click') {
        const state = stateFor(element);
        const requestId = state.request_id;
        const controller = new AbortController();

        state.controller = controller;

        const detail = {
            element,
            submitter,
            form: null,
            trigger,
            requestId,
            request: null,
            response: null,
            responseType: null,
            contentType: null,
            contentTypeHeader: null,
            contentDisposition: null,
            filename: null,
            rawText: null,
            data: null,
            assets: null,
            jsTypes: {},
            status: null,
            error: null,
            ok: false,
            canceled: false,
            validation: null,
            contentUpdated: false,
            // Backward-compatible alias for existing event listeners.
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
            detail.contentType = parsed.contentType;
            detail.contentTypeHeader = parsed.contentTypeHeader;
            detail.contentDisposition = parsed.contentDisposition;
            detail.filename = parsed.filename;
            detail.rawText = parsed.rawText ?? null;

            if (detail.responseType === 'html') {
                const assetBase = detail.response.url || location.href;
                detail.assets = parseResponseAssets(detail.response);
                detail.jsTypes = parseResponseJSTypes(detail.response, assetBase);

                // CSS must be ready before the returned fragment is shown.
                await loadResponseCSS(detail);

                if (!isCurrent()) return;
            }

            const validationRequested = attr(detail, 'validate') !== null;

            // The built-in field validation protocol expects a JSON
            // envelope. HTML validation fragments are handled as HTML
            // responses and plain text remains plain text.
            if (validationRequested && detail.responseType === 'json') {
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

            // A non-2xx response can still contain useful HTML or text
            // (for example, a 422 validation fragment or a 500 error
            // fragment). Apply it before reporting the HTTP failure.
            detail.contentUpdated = applyResponse(detail);
            detail.htmlUpdated =
                detail.responseType === 'html' && detail.contentUpdated;

            if (!isCurrent()) return;

            if (detail.responseType === 'html' && detail.contentUpdated) {
                // Component scripts may need to query the inserted fragment,
                // so execute them only after the target has been updated.
                await loadResponseJS(detail);

                if (!isCurrent()) return;
            }

            if (!detail.response.ok) {
                throw new RequestError('http', serverMessage(detail));
            }

            detail.ok = true;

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
                // If an HTML/text error fragment has already been placed
                // in the target, avoid duplicating it with a generic toast.
                if (!detail.contentUpdated) {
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

            void execute(element, submitter, eventType);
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