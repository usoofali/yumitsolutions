@php
    $company = app(\App\Domain\Settings\CompanySettingsService::class)->all();
    $companyName = $company['company_name'] ?? config('app.name', 'YUM IT SOLUTIONS LIMITED');
@endphp
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<title>{{ $companyName }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<style>
@media only screen and (max-width: 600px) {
.wrapper {
padding: 12px 8px !important;
}
.email-card,
.inner-body {
width: 100% !important;
max-width: 100% !important;
border-radius: 6px !important;
}
.email-header-cell {
padding: 14px 16px !important;
}
.email-logo-cell {
width: 52px !important;
padding-right: 10px !important;
}
.email-logo-img {
width: 46px !important;
}
.email-company-name {
font-size: 14px !important;
line-height: 1.25 !important;
}
.email-tagline {
font-size: 11px !important;
}
.email-rc {
font-size: 10px !important;
}
.content-cell {
padding: 18px 16px !important;
font-size: 13.5px !important;
line-height: 1.55 !important;
}
.content-cell h1 {
font-size: 15.5px !important;
margin-bottom: 10px !important;
}
.content-cell p,
.content-cell li {
font-size: 13.5px !important;
line-height: 1.55 !important;
}
.email-footer-cell {
padding: 16px !important;
font-size: 11px !important;
}
.email-footer-contact-sep {
display: none !important;
}
.email-footer-contact-item {
display: block !important;
margin-bottom: 2px !important;
}
.button {
width: 100% !important;
text-align: center !important;
box-sizing: border-box !important;
}
}
</style>
{!! $head ?? '' !!}
</head>
<body style="background-color: #f1f5f9; margin: 0; padding: 0; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%;">

<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color: #f1f5f9; padding: 24px 12px; width: 100%;">
<tr>
<td align="center">
<table class="email-card" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width: 600px; width: 100%; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
{!! $header ?? '' !!}

<!-- Email Body -->
<tr>
<td class="body" width="100%" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border: none;">
<table class="inner-body" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color: #ffffff; margin: 0 auto; width: 100%; max-width: 600px;">
<tr>
<td class="content-cell" style="padding: 24px 28px; color: #1e293b; font-size: 14px; line-height: 1.6; word-wrap: break-word; overflow-wrap: break-word;">
{!! Illuminate\Mail\Markdown::parse($slot) !!}

{!! $subcopy ?? '' !!}
</td>
</tr>
</table>
</td>
</tr>

{!! $footer ?? '' !!}
</table>
</td>
</tr>
</table>
</body>
</html>
