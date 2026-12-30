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
@php
    // The signed-in website customer and their bookings, printed by the server so the portal pages need no extra request.
    $luxyUser = auth()->user();
    $luxyMe = \App\Http\Controllers\Site\SiteAuthController::publicUser($luxyUser);
    $luxyMine = $luxyMe ? app(\App\Services\Site\SiteBookingService::class)->mine($luxyUser) : [];
@endphp
<script>window.LUXY_API_BASE = {!! json_encode(url('/api/site'), JSON_UNESCAPED_SLASHES) !!}; window.LUXY_ME = {!! json_encode($luxyMe, JSON_HEX_TAG) !!}; window.LUXY_MY_BOOKINGS = {!! json_encode($luxyMine, JSON_HEX_TAG) !!}; window.LUXY_MY_DOCS = {!! json_encode($luxyMe ? \App\Http\Controllers\Site\SiteAccountController::documentsFor($luxyUser) : [], JSON_HEX_TAG) !!};</script>
@stack('data_scripts')
<script src="{{ asset('frontend/assets/js/luxy-store.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-api.js') }}"></script>
@stack('service_scripts')
<script src="{{ asset('frontend/assets/js/luxy-live-api.js') }}"></script>
<script src="{{ asset('frontend/assets/js/luxy-currency.js') }}" defer></script>
@if ($site ?? false)
    <script src="{{ asset('frontend/assets/js/site-shell.js') }}"></script>
    <script src="{{ asset('frontend/assets/js/gate.js') }}"></script>
@endif
@stack('scripts')
