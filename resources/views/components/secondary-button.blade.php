<button {{ $attributes->merge(['type' => 'button', 'class' => 'sc-btn sc-btn--ghost']) }}>
    {{ $slot }}
</button>
