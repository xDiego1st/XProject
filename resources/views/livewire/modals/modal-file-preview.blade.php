<div class="modal fade" tabindex="-1" id="modalFilePreview" wire:ignore.self>
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="text-center modal-title">Preview File {{ $collectionTitle }}</h5>
                <a href="#" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <em class="icon ni ni-cross"></em>
                </a>
            </div>

            <div class="text-center modal-body" style="padding: 2px">
                {{-- Sentinel: baru memicu load saat IDs sudah ada --}}
                @if ($ids && !$readyToLoad)
                    <div wire:init="loadPosts" wire:key="init-{{ $ids }}-{{ $collection }}"></div>
                @endif

                {{-- Saat belum ada ID --}}
                @if (!$ids)
                    <div class="py-5 text-muted">
                        <em class="icon ni ni-alert-circle"></em>
                        <p class="mt-2 mb-0">Silakan pilih dokumen terlebih dahulu.</p>
                    </div>

                    {{-- Saat loading --}}
                @elseif ($loadingMedia || !$readyToLoad)
                    <div class="py-5 text-muted">
                        <div class="mb-2 spinner-border" role="status"></div>
                        <p class="mb-0">Sedang memuat dokumen...</p>
                    </div>
                @else
                    @if (empty($media))
                        <div class="py-5 text-muted">
                            <em class="icon ni ni-alert-circle"></em>
                            <p class="mt-2 mb-0">Belum ada dokumen yang diunggah.</p>
                        </div>
                    @else
                        @foreach ($media as $file)
                            @php
                                $name = strtolower($file['name'] ?? '');
                                $url = $file['url'] ?? '#';
                            @endphp

                            @if (\Illuminate\Support\Str::endsWith($name, ['.jpg', '.jpeg', '.png', '.webp']))
                                <img src="{{ $url }}" class="mb-3 rounded img-fluid" alt="dokumen">
                            @elseif (\Illuminate\Support\Str::endsWith($name, ['.pdf']))
                                <iframe src="{{ $url }}" width="100%" height="600"
                                    style="border:0; border-radius:8px;"></iframe>
                            @else
                                <a href="{{ $url }}" target="_blank" class="btn btn-link">
                                    Download {{ $file['name'] ?? 'Berkas' }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
