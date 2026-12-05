<div class="container-fluid">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <x-custom.forms.dinamis-form :fields="$fields" :field-details="$field_details" :formdata="$formdata" :ids="$ids"
                :locked-hide="$this->lockedFields('hide')" :locked-disable="$this->lockedFields('disable')" />
        </div>
    </div>

    @push('scripts')
        <script @nonce src="{{ asset('assets/js/dinamis-form-alpine-v2.js') . '?v=' . (file_exists(public_path('assets/js/dinamis-form-alpine-v2.js')) ? filemtime(public_path('assets/js/dinamis-form-alpine-v2.js')) : '1') }}"></script>
    @endpush
</div>
