@php
    $company = app(\App\Domain\Settings\CompanySettingsService::class)->all();
    $companyName = (string) ($company['company_name'] ?? config('app.name', 'YUM IT SOLUTIONS LIMITED'));
    $phone = (string) ($company['phone'] ?? '');
    $email = (string) ($company['email'] ?? '');
    $address = (string) ($company['address'] ?? '');
    $website = (string) ($company['website_url'] ?? config('app.url'));
@endphp
<tr>
<td class="email-footer-cell" style="background-color: #0f172a; padding: 18px 28px; color: #cbd5e1; font-size: 11.5px; line-height: 1.55;">
<div style="color: #ffffff; font-weight: 700; font-size: 12px; margin-bottom: 4px; letter-spacing: 0.3px;">
{{ strtoupper($companyName) }}
</div>
@if($address !== '')
<div style="color: #94a3b8; margin-bottom: 6px;">
{{ $address }}
</div>
@endif
<div style="color: #cbd5e1; margin-bottom: 8px;">
@if($phone !== '')
<span class="email-footer-contact-item">Tel: <a href="tel:{{ $phone }}" style="color: #fb923c; text-decoration: none;">{{ $phone }}</a></span>
@endif
@if($phone !== '' && $email !== '')
<span class="email-footer-contact-sep" style="color: #475569;"> &nbsp;|&nbsp; </span>
@endif
@if($email !== '')
<span class="email-footer-contact-item">Email: <a href="mailto:{{ $email }}" style="color: #fb923c; text-decoration: none;">{{ $email }}</a></span>
@endif
@if($website !== '')
<span class="email-footer-contact-sep" style="color: #475569;"> &nbsp;|&nbsp; </span>
<span class="email-footer-contact-item">Web: <a href="{{ $website }}" style="color: #fb923c; text-decoration: none;">{{ preg_replace('#^https?://#', '', $website) }}</a></span>
@endif
</div>
<div style="border-top: 1px solid #1e293b; padding-top: 8px; color: #64748b; font-size: 10.5px;">
&copy; {{ date('Y') }} {{ $companyName }}. {{ __('All rights reserved.') }}
</div>
</td>
</tr>
