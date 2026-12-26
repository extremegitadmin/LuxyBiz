@props(['url'])
{{-- The logo travels inside the email (cid:luxybiz-logo, attached by AppServiceProvider), so it shows on localhost and when the mail app blocks outside images.
     Set MAIL_LOGO_URL to a public https address to load it from the web instead. --}}
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ config('mail.logo_url') ?: 'cid:luxybiz-logo' }}" width="120" height="120" alt="LuxyBiz Tours &amp; Wellness" style="display:block;margin:0 auto;border:0;width:120px;height:120px;max-width:120px;">
</a>
</td>
</tr>
