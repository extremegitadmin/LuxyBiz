@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ config('mail.logo_url') ?: asset('frontend/assets/images/mail-logo.png') }}" width="120" height="120" alt="LuxyBiz Tours &amp; Wellness" style="display:block;margin:0 auto;border:0;width:120px;height:120px;max-width:120px;">
</a>
</td>
</tr>
