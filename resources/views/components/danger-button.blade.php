<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-paint bg-danger text-white']) }}>
    {{ $slot }}
</button>
