@props(['id' => null, 'maxWidth' => null])

<x-modal :id="$id" :maxWidth="$maxWidth" {{ $attributes }}>
    <div class="px-6 py-4">
        <div class="text-lg font-medium text-gray-900 jetstream-modal-title">
            {{ $title }}
        </div>

        <div class="mt-4 text-sm text-gray-600 jetstream-modal-content">
            {{ $content }}
        </div>
    </div>

    <div class="flex flex-row justify-end px-6 py-4 jetstream-modal-footer text-right">
        {{ $footer }}
    </div>
</x-modal>
