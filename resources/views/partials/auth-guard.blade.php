{{-- Portal pages are for signed-in website customers. The server knows the session, so it decides (not the browser's localStorage). --}}
@unless (\App\Http\Controllers\Site\SiteAuthController::publicUser(auth()->user()))
<script>location.replace('{{ route('auth') }}?next='+encodeURIComponent(location.pathname.split('/').pop()+location.search)+'#login')</script>
@endunless
