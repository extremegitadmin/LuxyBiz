<footer class="ft" id="contact"><div class="wrap">
    <div class="fgrid">
        <div><a class="logo footer-logo" href="{{ route('home') }}#top" aria-label="LuxyBiz, home"><img src="{{ asset('frontend/assets/images/luxy-biz-png.png') }}" width="200" height="200" alt="LuxyBiz logo"></a><p class="footer-description">Kerala journeys shaped around landscape, culture and rest.</p></div>
        <div><h3>Explore</h3><ul>
            <li><a href="{{ route('about') }}">About</a></li>
            <li><a href="{{ route('packages') }}">Packages</a></li>
            <li><a href="{{ route('customizable-packages') }}" data-customize>Customize a journey</a></li>
            <li><a href="{{ route('wellness-packages') }}">Wellness</a></li>
            <li><a href="{{ route('contact') }}#plan">Plan a journey</a></li>
        </ul></div>
        <div><h3>Contact</h3>
            <p><strong>{{ config('luxybiz.company') }}</strong><br>{!! implode('<br>', array_map('e', config('luxybiz.address'))) !!}</p>
            <p><a href="tel:{{ config('luxybiz.phone_tel') }}">{{ config('luxybiz.phone') }}</a></p>
            <p><a href="mailto:{{ config('luxybiz.email') }}">{{ config('luxybiz.email') }}</a></p>
        </div>
        <div><h3>Account &amp; legal</h3><ul>
            <li><a href="{{ route('auth') }}#login" data-acct-link>Login / Account</a></li>
            <li>
                <a href="{{ route('privacypolicy') }}">Privacy Policy</a>
            </li>

            <li>
                <a href="{{ route('cancellationpolicy') }}">Cancellation Policy</a>
            </li>

            <li>
                <a href="{{ route('termsconditions') }}">Terms and Conditions</a>
            </li>
        </ul></div>
    </div>
    <div class="fbase"><span>&copy; {{ date('Y') }} LuxyBiz Tours &amp; Wellness</span></div>
</div></footer>
