<div id="imagePreviewOverlay" class="image-preview-overlay">
    <span class="image-preview-close" data-csp-call="closeImagePreview">×</span>
    <img id="imagePreviewContent" />
</div>

@once
    @push('scripts')
        <script @nonce>
            function openImagePreview(src) {
                const overlay = document.getElementById('imagePreviewOverlay');
                const image = document.getElementById('imagePreviewContent');

                image.src = src;
                overlay.style.display = 'flex';
            }

            function closeImagePreview() {
                document.getElementById('imagePreviewOverlay').style.display = 'none';
            }

            // Klik luar gambar untuk close
            document.getElementById('imagePreviewOverlay')
                .addEventListener('click', function(e) {
                    if (e.target === this) {
                        closeImagePreview();
                    }
                });

            // ESC untuk close
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeImagePreview();
                }
            });
        </script>
    @endpush
    
@endonce
