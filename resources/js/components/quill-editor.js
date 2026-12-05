/**
 * Quill Rich Text Editor Alpine Component
 * Integrates Quill with Livewire entangled models in CSP-safe mode.
 */
export function quillEditorComponent(config = {}) {
    return {
        content: config.content ?? '',
        quill: null,

        init: function() {
            this.initQuill();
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

                    this.quill.root.innerHTML = this.content || '';

                    this.quill.on('text-change', () => {
                        this.content = this.quill.root.innerHTML;
                    });

                    if (this.$watch) {
                        this.$watch('content', (val) => {
                            if (this.quill && this.quill.root.innerHTML !== val) {
                                this.quill.root.innerHTML = val || '';
                            }
                        });
                    }

                    window.addEventListener('quillSetContent', (e) => {
                        if (e.detail && e.detail.content && this.quill) {
                            this.quill.root.innerHTML = e.detail.content;
                        }
                    });
                }
            } else {
                setTimeout(() => this.initQuill(), 150);
            }
        },
    };
}
