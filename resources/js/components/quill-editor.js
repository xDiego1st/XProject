/**
 * Quill Rich Text Editor Alpine Component
 * Integrates Quill with Livewire entangled models in CSP-safe mode.
 */
function sanitizeQuillHtml(rawHtml) {
    if (typeof rawHtml !== 'string' || rawHtml === '') {
        return '';
    }

    if (typeof DOMParser === 'undefined') {
        return rawHtml
            .replace(/<(script|style|iframe|object|embed|applet|svg|math|template|form)\b[^<]*(?:(?!<\/\1>)<[^<]*)*<\/\1>/gi, '')
            .replace(/<(script|style|iframe|object|embed|applet|base|link|meta|svg|math|template|form)\b[^>]*\/?>/gi, '')
            .replace(/\s+(?:on\w+|srcdoc)\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '')
            .replace(
                /\s+(href|src|xlink:href|action|formaction|poster)\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+))/gi,
                (match, attrName, dqVal, sqVal, uqVal) => {
                    const rawVal = dqVal ?? sqVal ?? uqVal ?? '';
                    const decoded = rawVal
                        .replace(/&#(\d+);?/g, (_, dec) => String.fromCharCode(Number(dec)))
                        .replace(/&#x([0-9a-f]+);?/gi, (_, hex) => String.fromCharCode(parseInt(hex, 16)));
                    const normalized = decoded.replace(/[\u0000-\u0020]+/g, '').toLowerCase();
                    const isUnsafe =
                        normalized.startsWith('javascript:') ||
                        normalized.startsWith('vbscript:') ||
                        normalized.startsWith('data:text/html') ||
                        normalized.startsWith('data:application/xhtml') ||
                        normalized.startsWith('data:image/svg+xml') ||
                        (attrName.toLowerCase() === 'href' && normalized.startsWith('data:'));

                    return isUnsafe ? '' : match;
                }
            );
    }

    const parser = new DOMParser();
    const doc = parser.parseFromString(rawHtml, 'text/html');
    const blockedTags = 'script, style, iframe, object, embed, applet, base, link, meta, svg, math, template, form';

    doc.body.querySelectorAll(blockedTags).forEach((node) => node.remove());

    const uriAttributes = new Set(['href', 'src', 'xlink:href', 'action', 'formaction', 'poster']);

    doc.body.querySelectorAll('*').forEach((el) => {
        Array.from(el.attributes).forEach((attr) => {
            const attrName = attr.name.toLowerCase();

            if (attrName.startsWith('on') || attrName === 'srcdoc') {
                el.removeAttribute(attr.name);
                return;
            }

            if (uriAttributes.has(attrName)) {
                const normalized = attr.value.replace(/[\u0000-\u0020]+/g, '').toLowerCase();
                const isUnsafeUri =
                    normalized.startsWith('javascript:') ||
                    normalized.startsWith('vbscript:') ||
                    normalized.startsWith('data:text/html') ||
                    normalized.startsWith('data:application/xhtml') ||
                    normalized.startsWith('data:image/svg+xml') ||
                    (attrName === 'href' && normalized.startsWith('data:'));

                if (isUnsafeUri) {
                    el.removeAttribute(attr.name);
                }
                return;
            }

            if (attrName === 'style') {
                const styleVal = attr.value.replace(/[\u0000-\u0020]+/g, '').toLowerCase();
                if (
                    styleVal.includes('expression(') ||
                    styleVal.includes('javascript:') ||
                    styleVal.includes('vbscript:') ||
                    styleVal.includes('data:text/html')
                ) {
                    el.removeAttribute(attr.name);
                }
            }
        });
    });

    return doc.body.innerHTML;
}

export function quillEditorComponent(config = {}) {
    return {
        content: config.content ?? '',
        quill: null,

        init: function() {
            this.initQuill();
        },

        setEditorHtml: function(rawHtml) {
            if (!this.quill) {
                return;
            }
            const cleanHtml = sanitizeQuillHtml(rawHtml ?? '');
            if (this.quill.root.innerHTML !== cleanHtml) {
                this.quill.root.innerHTML = cleanHtml;
            }
        },

        initQuill: function() {
            if (typeof Quill !== 'undefined') {
                const toolbarOptions = [
                    [{ font: [] }, { size: ['small', false, 'large', 'huge'] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ color: [] }, { background: [] }],
                    [{ script: 'sub' }, { script: 'super' }],
                    [{ header: 1 }, { header: 2 }, 'blockquote', 'code-block'],
                    [{ list: 'ordered' }, { list: 'bullet' }, { indent: '-1' }, { indent: '+1' }],
                    [{ direction: 'rtl' }, { align: [] }],
                    ['link', 'image', 'video'],
                    ['clean'],
                ];

                if (this.$refs.quillEditor) {
                    const el = this.$refs.quillEditor;
                    if (el.dataset.quillInitialized === '1' || el.classList.contains('ql-container')) {
                        return;
                    }
                    if (el.previousElementSibling && el.previousElementSibling.classList.contains('ql-toolbar')) {
                        el.previousElementSibling.remove();
                    }
                    el.dataset.quillInitialized = '1';

                    this.quill = new Quill(el, {
                        theme: 'snow',
                        placeholder: config.placeholder || 'Ketik di sini...',
                        modules: {
                            toolbar: toolbarOptions,
                        },
                    });

                    this.setEditorHtml(this.content || '');

                    this.quill.on('text-change', () => {
                        this.content = sanitizeQuillHtml(this.quill.root.innerHTML);
                    });

                    if (this.$watch) {
                        this.$watch('content', (val) => {
                            this.setEditorHtml(val || '');
                        });
                    }

                    window.addEventListener('quillSetContent', (e) => {
                        if (e.detail && e.detail.content !== undefined && e.detail.content !== null && this.quill) {
                            this.setEditorHtml(e.detail.content);
                        }
                    });
                }
            } else {
                setTimeout(() => this.initQuill(), 150);
            }
        },
    };
}
