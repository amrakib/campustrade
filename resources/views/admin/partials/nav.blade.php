{{-- Admin sub-navigation. $current is "reports", "payouts", "users" or "log". --}}
@php
    $links = ['reports' => ['Reports', route('admin.reports.index')], 'payouts' => ['Payouts', route('admin.payouts.index')], 'users' => ['Suspended', route('admin.users.index')], 'log' => ['Audit log', route('admin.log.index')]];
@endphp
<nav class="mb-6 flex flex-wrap gap-2" aria-label="Admin sections">
    @foreach ($links as $key => [$label, $href])
        <a href="{{ $href }}" class="chip" @if ($current === $key) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</nav>
