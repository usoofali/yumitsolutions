@props(['url'])
@php
    $company = app(\App\Domain\Settings\CompanySettingsService::class)->all();
    $companyName = strtoupper((string) ($company['company_name'] ?? config('app.name', 'YUM IT SOLUTIONS LIMITED')));
    $tagline = (string) ($company['tagline'] ?? 'Smart Solutions, Bold Innovations');
    $rcNumber = (string) ($company['rc_number'] ?? '');
    $logoPath = $company['logo_path'] ?? null;
    $logoUrl = filled($logoPath)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url((string) $logoPath)
        : url('images/yum-logo.png');
    $targetUrl = filled($company['website_url'] ?? null) ? (string) $company['website_url'] : ($url ?? config('app.url'));
@endphp
<tr>
<td style="padding: 0; background-color: #f97316; height: 5px; font-size: 0; line-height: 0;">&nbsp;</td>
</tr>
<tr>
<td style="padding: 20px 32px; background-color: #ffffff; border-bottom: 2px solid #0f172a;">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td style="width: 72px; vertical-align: middle; padding-right: 14px;">
<a href="{{ $targetUrl }}" style="text-decoration: none; display: inline-block;">
<img src="{{ $logoUrl }}" alt="{{ $companyName }}" width="64" style="display: block; width: 64px; height: auto; border: 0;" />
</a>
</td>
<td style="vertical-align: middle;">
<a href="{{ $targetUrl }}" style="text-decoration: none; color: #0f172a; font-size: 18px; font-weight: 800; letter-spacing: 0.4px; line-height: 1.25; display: block;">
{{ $companyName }}
</a>
<div style="font-size: 12px; font-weight: 600; color: #ea580c; margin-top: 2px;">
{{ $tagline }}
</div>
@if($rcNumber !== '')
<div style="font-size: 11px; color: #64748b; margin-top: 2px;">
RC: <strong style="color: #0f172a;">{{ $rcNumber }}</strong>
</div>
@endif
</td>
</tr>
</table>
</td>
</tr>
