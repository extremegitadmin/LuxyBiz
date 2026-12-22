<dl class="ci-list">
    <div class="ci-row"><dt>Phone</dt><dd><a class="ci-big" href="tel:{{ config('luxybiz.phone_tel') }}">{{ config('luxybiz.phone') }}</a><a class="ci-sub" href="{{ config('luxybiz.whatsapp') }}" target="_blank" rel="noopener">Message us on WhatsApp</a></dd></div>
    <div class="ci-row"><dt>Email</dt><dd><a class="ci-big" href="mailto:{{ config('luxybiz.email') }}">{{ config('luxybiz.email') }}</a></dd></div>
    <div class="ci-row"><dt>Address</dt><dd><address><strong>{{ config('luxybiz.company') }}</strong><br>{!! implode('<br>', array_map('e', config('luxybiz.address'))) !!}</address></dd></div>
</dl>
