<script>window.LUXY_DB = {!! json_encode(\App\Support\TourCatalog::data(), JSON_HEX_TAG) !!};</script>
@php
    $current = request()->route();
    $luxyRoute = $current ? \Illuminate\Support\Arr::only($current->parameters(), ['category', 'subcategory', 'package', 'tier']) : [];
    if (isset($luxyRoute['package'])) {
        $luxyRoute['combo'] = $luxyRoute['package'];
    }
@endphp
<script>window.LUXY_ROUTE = {!! json_encode((object) $luxyRoute, JSON_HEX_TAG) !!};</script>
<script src="{{ asset('frontend/assets/js/luxy-urls.js') }}"></script>
@stack('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-store.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-api.js') }}"></script>
@stack('service_scripts')
<script src="{{ asset('frontend/assets/js/luxy-currency.js') }}" defer></script>
@if ($site ?? false)
    <script src="{{ asset('frontend/assets/js/site-shell.js') }}"></script>
    <script src="{{ asset('frontend/assets/js/gate.js') }}"></script>
@endif
@stack('scripts')
