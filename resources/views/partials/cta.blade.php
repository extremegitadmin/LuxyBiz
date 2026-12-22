<section class="cta-sec{{ ($compact ?? false) ? ' cta-sec-compact' : '' }}" aria-labelledby="cta-h"><div class="wrap"><div class="cta-card{{ ($compact ?? false) ? ' cta-compact' : '' }}">
    <div class="cta-copy">
        <p class="cta-kicker">Kerala, at your pace</p>
        <h2 id="cta-h">{!! $title ?? 'Let&rsquo;s Begin Your Journey' !!}</h2>
        <p class="cta-text">{!! $text ?? 'Tell us how you like to travel and rest. A planner will shape a Kerala journey around your dates, your pace and your budget.' !!}</p>
    </div>
    <a class="btn cta-btn" href="{{ $href ?? route('contact') . '#plan' }}">{!! $button ?? 'Book Your Journey' !!}</a>
</div></div></section>
