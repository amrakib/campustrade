@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'field-input h-12 w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 text-base font-medium text-ink placeholder:text-ink-soft/80 focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger aria-[invalid=true]:bg-[#fff6f6] disabled:cursor-not-allowed disabled:bg-tin']) }}>
