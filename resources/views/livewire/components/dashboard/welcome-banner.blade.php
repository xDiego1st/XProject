<div class="row mb-4">
    <div class="col-12">
        <div class="border-0 card rounded-4 welcome-box-modern shadow-sm {{ $roleClass }}">
            <div class="px-4 px-md-5 card-body py-4 py-md-5 position-relative">
                <div class="row align-items-center">
                    <div class="col-md-8 col-xl-9 text-center text-md-start">
                        <h2 class="text-white fw-bold mb-2">Selamat Datang, <span
                                class="text-warning">{{ $user->name }}!</span></h2>
                        @php
                            $userRole = $user->roles->first()->name ?? 'USER';
                            $defaultMsg = $userRole === 'USER' 
                                ? 'Selamat datang! Ayo ajukan layanan layanan Anda sekarang untuk lingkungan yang lebih sehat.' 
                                : 'Pantau dan Kelola Data Pengajuan Layanan Terjadwal secara real-time.';
                            $welcomeMessage = \App\Models\WebSettings::get('welcome_message_' . $userRole, $defaultMsg);
                        @endphp
                        <p class="text-light fs-15px mb-0 opacity-75">{{ $welcomeMessage }}</p>
                    </div>
                    <div class="col-md-4 col-xl-3 text-center text-md-end mt-4 mt-md-0">
                        <img src="{{ asset('assets/images/welcome-2.gif') }}" class="img-fluid rounded"
                            style="max-height: 120px; opacity: 0.9;" alt="welcome">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
