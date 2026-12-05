<div class="row g-4 mb-4">
    @foreach ($data as $metric)
        <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
            <div class="card h-100 rounded-4 card-hover-modern shadow-sm border-0 bg-white">
                <div class="card-inner p-4 position-relative overflow-hidden h-100 d-flex flex-column">
                    
                    <!-- Simple Absolute Icon Button (View More) -->
                    <!-- Nantinya bisa di-custom dengan: wire:click="$dispatch('openModal', ...)" -->
                    <a href="#" class="position-absolute text-secondary d-flex align-items-center justify-content-center rounded-circle"
                       style="top: 12px; right: 12px; width: 34px; height: 34px; z-index: 5; transition: all 0.3s ease; text-decoration: none;"
                       onmouseover="this.style.backgroundColor='rgba(0,0,0,0.06)'; this.style.color='#364a63';"
                       onmouseout="this.style.backgroundColor='transparent'; this.style.color='';"
                       wire:click="$dispatch('toastMagic', { status: 'info', title: 'Segera Hadir', message: 'Fitur melihat detail data ini belum tersedia.' })"
                       title="Opsi Lainnya">
                        <em class="icon ni ni-more-h" style="font-size: 20px;"></em>
                    </a>

                    <div class="d-flex align-items-start">
                        <div
                            class="icon-circle-modern bg-{{ $metric['color'] ?? 'primary' }}-dim text-{{ $metric['color'] ?? 'primary' }} mt-1">
                            <em class="icon ni {{ $metric['icon'] ?? 'ni-file-docs' }}"></em>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="title text-secondary text-uppercase fw-bold mb-2"
                                style="font-size: 0.8rem; letter-spacing: 0.5px;">{{ $metric['title'] }}</h6>
                            <div class="data-group mb-0">
                                <h3 class="amount text-dark fw-bolder mb-0"
                                    style="font-size: 2rem; letter-spacing: -0.5px;">
                                    {{ number_format($metric['value'], 0, ',', '.') }}</h3>
                            </div>
                        </div>
                    </div>

                    <div class="mt-auto position-relative" style="z-index: 2;">
                        <div class="d-flex align-items-start mt-3">
                            <em class="icon ni ni-info text-{{ $metric['color'] ?? 'primary' }} me-2"
                                style="font-size: 1rem; line-height: 1.4; opacity: 0.9;"></em>
                            <p class="text-secondary mb-0 w-100"
                                style="font-size: 0.75rem; line-height: 1.4; opacity: 0.85; text-align: left;">
                                {{ $metric['description'] ?? '' }}
                            </p>
                        </div>
                    </div>

                    <!-- Decorative background icon -->
                    <em class="icon ni {{ $metric['icon'] ?? 'ni-file-docs' }} position-absolute text-{{ $metric['color'] ?? 'primary' }}"
                        style="font-size: 110px; opacity: 0.03; right: -15px; bottom: -15px; transform: rotate(-15deg); pointer-events: none; transition: all 0.4s ease;"></em>
                </div>
            </div>
        </div>
    @endforeach
</div>
