<?php

namespace App\Domain\Settings;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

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

        $countryCode = $this->detectCountryCode($request);

        if ($countryCode !== null && $countryCode !== 'NG') {
            return $this->format('USD', $countryCode);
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

        $ip = $request->ip();
        if (! is_string($ip) || $ip === '') {
            return null;
        }

        $isPublicIp = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;

        if (! $isPublicIp) {
            if (app()->runningUnitTests()) {
                return null;
            }

            return $this->lookupCountryFromIp(null, 'geo_country:local', 60);
        }

        return $this->lookupCountryFromIp($ip, "geo_country:{$ip}", 21600);
    }

    private function lookupCountryFromIp(?string $ip, string $cacheKey, int $ttlSeconds): ?string
    {
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $url = $ip !== null
                ? "http://ip-api.com/json/{$ip}?fields=status,countryCode"
                : 'http://ip-api.com/json/?fields=status,countryCode';

            $response = Http::timeout(2)->get($url);
            if ($response->successful() && $response->json('status') === 'success') {
                $country = strtoupper(trim((string) $response->json('countryCode', '')));
                if (strlen($country) === 2) {
                    Cache::put($cacheKey, $country, $ttlSeconds);

                    return $country;
                }
            }
        } catch (\Throwable) {
            return null;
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
