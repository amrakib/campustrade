@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'field field-input h-12 w-full text-base font-medium disabled:cursor-not-allowed disabled:bg-tin']) }}>
