<div>
    <x-custom.shimmer.table
        :rows="$rows ?? 6"
        :cols="$cols ?? 5"
        :with-toolbar="$withToolbar ?? true"
        :with-header="$withHeader ?? false"
        :has-avatar="$hasAvatar ?? false"
        :has-checkbox="$hasCheckbox ?? false"
    />
</div>
