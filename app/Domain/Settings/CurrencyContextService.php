<?php

namespace App\Domain\Settings;

use Illuminate\Http\Request;

class CurrencyContextService
{
    /**
     * Resolve the visitor's localized currency (NGN for Nigeria, USD for international visitors).
     *
     * @return array{code: 'NGN'|'USD', symbol: '₦'|'$', isNigeria: bool, country: string}
     */
    public function resolve(Request $request): array
    {
        $queryCurrency = strtoupper($request->string('currency')->toString());
        if (in_array($queryCurrency, ['NGN', 'USD'], true)) {
            $request->session()->put('yum_currency', $queryCurrency);

            return $this->format($queryCurrency, $queryCurrency === 'NGN' ? 'NG' : 'INTL');
        }

        $sessionCurrency = strtoupper((string) $request->session()->get('yum_currency', ''));
        if (in_array($sessionCurrency, ['NGN', 'USD'], true)) {
            return $this->format($sessionCurrency, $sessionCurrency === 'NGN' ? 'NG' : 'INTL');
        }

        $countryHeader = $this->detectCountryCode($request);

        if ($countryHeader !== null && $countryHeader !== 'NG') {
            return $this->format('USD', $countryHeader);
        }

        return $this->format('NGN', 'NG');
    }

    private function detectCountryCode(Request $request): ?string
    {
        foreach (['CF-IPCountry', 'CloudFront-Viewer-Country', 'X-Country-Code', 'X-Geo-Country'] as $header) {
            $value = strtoupper(trim((string) $request->header($header, '')));
            if ($value !== '' && $value !== 'XX' && $value !== 'T1') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  'NGN'|'USD'  $code
     * @return array{code: 'NGN'|'USD', symbol: '₦'|'$', isNigeria: bool, country: string}
     */
    private function format(string $code, string $country): array
    {
        return [
            'code' => $code,
            'symbol' => $code === 'USD' ? '$' : '₦',
            'isNigeria' => $code === 'NGN',
            'country' => $country,
        ];
    }
}
