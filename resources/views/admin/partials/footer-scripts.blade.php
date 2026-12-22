<script>window.LUXY_DB = {!! json_encode(\App\Support\TourCatalog::data(), JSON_HEX_TAG) !!};</script>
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
