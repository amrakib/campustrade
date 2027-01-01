{{-- One link of the site menus. $link: [label, route name, current routes, badge]; the lists are in layouts/site. --}}
@php [$label, $route, $current, $badge] = $link; @endphp
<a href="{{ route($route) }}" @if (request()->routeIs($current)) aria-current="page" @endif class="{{ $class }}">{{ $label }}@if ($badge) @include('partials.nav-badge', ['key' => $badge[0], 'count' => $nav[$badge[0]], 'label' => $badge[1]])@endif</a>
