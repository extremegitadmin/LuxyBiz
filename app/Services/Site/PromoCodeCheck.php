<?php

namespace App\Services\Site;

/**
 * Promo codes typed on the website's booking page.
 *
 * NOT BUILT YET (waiting for the team): the Promocode master (Anakha) has only name, description, price and is_active,
 * so it cannot tell a typed code, a percent or a fixed amount, dates or a usage limit. Once it has those, return
 * ['valid' => true, 'percent' => 10.0, 'message' => '...'] here and the quote applies it before GST.
 * Until then every code is answered "not valid", so a customer is never given a discount we cannot honour.
 */
class PromoCodeCheck
{
    /** @return array{valid: bool, percent: float, message: string} */
    public function check(string $code): array
    {
        return ['valid' => false, 'percent' => 0.0, 'message' => 'Promo codes are not available yet.'];
    }
}
