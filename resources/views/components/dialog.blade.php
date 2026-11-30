@props(['label'])

<dialog aria-label="{{ $label }}" {{ $attributes->class('storefront-dialog') }}>
    <div class="storefront-dialog__controls">
        <x-button variant="secondary" data-dialog-close autofocus>Tutup</x-button>
    </div>
    <div class="storefront-dialog__content" data-dialog-content>
        {{ $slot }}
    </div>
</dialog>
