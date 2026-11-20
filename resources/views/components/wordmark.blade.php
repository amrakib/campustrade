{{--
    CampusTrade emblem: the riveted name plate with a graduation cap tipped on its corner.
    Motion: the cap drops onto the sign on load; on hover it tips off the corner and falls with a bounce (it hops back on when you leave), the plate tilts and a glint sweeps.
--}}
<span {{ $attributes->merge(['class' => 'wordmark relative inline-flex items-center']) }}>
    <svg class="wordmark-hat pointer-events-none absolute -left-[18px] -top-[22px] z-10 h-[38px] w-[46px]" viewBox="0 0 48 40" aria-hidden="true" focusable="false">
        <g stroke="#16120f" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round">
            <path d="M12 17v9c0 5.5 24 5.5 24 0v-9" fill="#963a4e" />
            <path d="M24 4 46 13 24 22 2 13Z" fill="#f7c531" />
            <path d="M24 13 39 17v11" fill="none" />
        </g>
        <rect x="35.5" y="27" width="7" height="8" rx="1.5" fill="#b9475f" stroke="#16120f" stroke-width="2" />
    </svg>
    <span class="wordmark-plate relative inline-flex overflow-hidden rounded-[var(--radius-control)] border-2 border-ink leading-none">
        <span class="sign bg-rani py-1.5 pl-3.5 pr-2.5 text-lg text-white">Campus</span>
        <span class="sign bg-marigold px-2.5 py-1.5 text-lg text-ink">Trade</span>
    </span>
</span>
