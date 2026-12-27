@props(['url', 'message' => null])
@php
    $company = app(\App\Domain\Settings\CompanySettingsService::class)->all();
    $companyName = strtoupper((string) ($company['company_name'] ?? config('app.name', 'YUM IT SOLUTIONS LIMITED')));
    $tagline = (string) ($company['tagline'] ?? 'Smart Solutions, Bold Innovations');
    $rcNumber = (string) ($company['rc_number'] ?? '');
    $logoPath = $company['logo_path'] ?? null;

    $hasUploadedLogo = filled($logoPath) && \Illuminate\Support\Facades\Storage::disk('public')->exists((string) $logoPath);
    $localLogoFile = $hasUploadedLogo
        ? \Illuminate\Support\Facades\Storage::disk('public')->path((string) $logoPath)
        : public_path('images/yum-logo.png');

    if ($message instanceof \Illuminate\Mail\Message && file_exists($localLogoFile)) {
        $logoUrl = $message->embed($localLogoFile);
    } elseif ($hasUploadedLogo) {
        $logoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url((string) $logoPath);
    } else {
        $logoUrl = url('images/yum-logo.png');
    }

    $targetUrl = filled($company['website_url'] ?? null) ? (string) $company['website_url'] : ($url ?? config('app.url'));
@endphp
<tr>
<td style="padding: 0; background-color: #f97316; height: 4px; font-size: 0; line-height: 0;">&nbsp;</td>
</tr>
<tr>
<td class="email-header-cell" style="padding: 18px 28px; background-color: #ffffff; border-bottom: 2px solid #0f172a;">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="email-logo-cell" style="width: 64px; vertical-align: middle; padding-right: 12px;">
<a href="{{ $targetUrl }}" style="text-decoration: none; display: inline-block;">
<img class="email-logo-img" src="{{ $logoUrl }}" alt="{{ $companyName }}" width="56" style="display: block; width: 56px; height: auto; border: 0;" />
</a>
</td>
<td style="vertical-align: middle;">
<a class="email-company-name" href="{{ $targetUrl }}" style="text-decoration: none; color: #0f172a; font-size: 16px; font-weight: 800; letter-spacing: 0.3px; line-height: 1.25; display: block;">
{{ $companyName }}
</a>
<div class="email-tagline" style="font-size: 11.5px; font-weight: 600; color: #ea580c; margin-top: 2px;">
{{ $tagline }}
</div>
@if($rcNumber !== '')
<div class="email-rc" style="font-size: 10.5px; color: #64748b; margin-top: 2px;">
RC: <strong style="color: #0f172a;">{{ $rcNumber }}</strong>
</div>
@endif
</td>
</tr>
</table>
</td>
</tr>
