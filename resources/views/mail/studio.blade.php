<!doctype html>
<html lang="{{ $locale }}" xmlns="http://www.w3.org/1999/xhtml"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="x-apple-disable-message-reformatting"><title>{{ $subject }}</title>
<style>body{margin:0;padding:0;width:100%!important;-webkit-text-size-adjust:100%;}table{border-collapse:collapse;mso-table-lspace:0;mso-table-rspace:0;}img{border:0;outline:none;}@media only screen and (max-width:620px){.container{width:100%!important}.px{padding-left:22px!important;padding-right:22px!important}.stack{display:block!important;width:100%!important;text-align:left!important;padding-top:12px!important}.h1{font-size:23px!important;line-height:30px!important}}</style>
</head><body style="background:#EEF3F0;font-family:Arial,Helvetica,sans-serif;color:#13261B;">
<div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">{{ $preheader }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:28px 12px;">
<table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" style="width:600px;max-width:600px;background:#FFFFFF;border:1px solid #DEE7E1;">
<tr><td><table role="presentation" width="100%"><tr><td width="82%" height="5" style="background:{{ $brand['primary'] }}"></td><td height="5" style="background:{{ $brand['accent'] }}"></td></tr></table></td></tr>
<tr><td class="px" style="padding:26px 40px;"><table role="presentation" width="100%"><tr><td class="stack">
@if($logoUrl)<img src="{{ $logoUrl }}" alt="Halal Correct Certification" height="48" style="height:48px;max-width:240px;">

@else
<table role="presentation"><tr><td width="44" height="44" align="center" style="background:{{ $brand['primary'] }};border-radius:22px;color:white;font:bold 15px Georgia,serif;letter-spacing:1px;">HCC</td><td style="padding-left:12px;"><div style="font-size:13px;font-weight:bold;letter-spacing:1.5px;">HALAL CORRECT</div><div style="font-size:13px;letter-spacing:2.5px;color:{{ $brand['primary'] }};">CERTIFICATION</div></td></tr></table>
@endif

</td><td align="right" class="stack" style="font-size:13px;"><table role="presentation" align="right"><tr><td style="padding-right:8px;"><img src="{{ $flagUrl }}" alt="{{ $flagLabel }}" width="{{ $flagWidth }}" height="{{ $flagHeight }}" style="display:block;width:{{ $flagWidth }}px;height:{{ $flagHeight }}px;border:0;outline:none;text-decoration:none;"></td><td style="font-weight:bold;">{{ $brand['name'] }}</td></tr></table><div style="clear:both;color:#5B6B61;padding-top:5px;">{{ $brand['country'] }} · ES</div></td></tr></table></td></tr>
<tr><td class="px" style="padding:30px 40px;background:#F1F7F3;border-top:1px solid #E6ECE8;border-bottom:1px solid #E6ECE8;"><div style="font-size:13px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase;color:{{ $brand['primary'] }};">{{ $labels[$audience === 'internal' ? 'internal' : 'external'] }}</div><h1 class="h1" style="margin:10px 0 0;font:28px/36px Georgia,'Times New Roman',serif;">{{ $heading }}</h1></td></tr>
@if(count($paragraphs))<tr><td class="px" style="padding:24px 40px 12px;">@foreach($paragraphs as $paragraph)<p style="margin:0 0 14px;font-size:15px;line-height:24px;">{!! nl2br(e($paragraph)) !!}</p>
@endforeach
</td></tr>
@endif

@if(count($rows))<tr><td class="px" style="padding:12px 40px;"><div style="padding-bottom:8px;font-size:13px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase;color:{{ $brand['primary'] }};">{{ $labels['details'] }}</div><table role="presentation" width="100%" style="border:1px solid #E6ECE8;">@foreach($rows as $index=>$row)<tr><td width="38%" valign="top" style="padding:10px 14px;font-size:13px;line-height:20px;color:#5B6B61;background:{{ $index%2 ? '#FFFFFF' : '#F7F9F8' }};border-bottom:1px solid #E6ECE8;">{{ $row['label'] }}</td><td valign="top" style="padding:10px 14px;font-size:14px;line-height:20px;font-weight:bold;overflow-wrap:anywhere;background:{{ $index%2 ? '#FFFFFF' : '#F7F9F8' }};border-bottom:1px solid #E6ECE8;">@if($row['url'])<a href="{{ $row['url'] }}" style="color:{{ $brand['primary'] }};">{{ $row['value'] }}</a>
@else
{!! nl2br(e($row['value'])) !!}
@endif
</td></tr>
@endforeach
</table></td></tr>
@endif

@if($message !== '')<tr><td class="px" style="padding:14px 40px;"><div style="padding-bottom:8px;font-size:13px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase;color:{{ $brand['primary'] }};">{{ $labels['message'] }}</div><div style="padding:16px;background:#F4F7F5;border-left:3px solid {{ $brand['primary'] }};font-size:14px;line-height:23px;">{!! nl2br(e($message)) !!}</div></td></tr>
@endif

@if($cta && $ctaUrl)<tr><td class="px" style="padding:18px 40px 26px;"><table role="presentation"><tr><td bgcolor="{{ $brand['primary'] }}" style="border-radius:2px;"><a href="{{ $ctaUrl }}" style="display:inline-block;padding:13px 28px;background:{{ $brand['primary'] }};color:white;text-decoration:none;font-size:14px;font-weight:bold;">{{ $cta }}</a></td></tr></table></td></tr>
@endif

@if($reason !== '')<tr><td class="px" style="padding:12px 40px 30px;"><div style="border-top:1px solid #E1E9E4;padding-top:18px;font-size:12px;line-height:19px;color:#5B6B61;"><strong>{{ $labels['why'] }}</strong><br>{!! nl2br(e($reason)) !!}</div></td></tr>
@endif

<tr><td class="px" style="background:#103120;padding:28px 40px;color:#BDCFBF;font-size:12px;line-height:20px;"><div style="font:17px Georgia,serif;color:white;">Halal Correct Certification</div><div style="margin-bottom:14px;">{{ $brand['name'] }} · {{ $brand['country'] }}</div>
<table role="presentation" style="color:white;font-size:12px;line-height:20px;">@foreach([[$labels['address'],$brand['address']],[$labels['phone'],$brand['phone']],['Email',$brand['email']],[$labels['website'],$brand['website']]] as [$label,$value])@if($value)<tr><td valign="top" style="padding-right:16px;color:#BDCFBF;">{{ $label }}</td><td>{!! nl2br(e($value)) !!}</td></tr>
@endif

@endforeach
</table>
<div style="border-top:1px solid #244632;margin-top:18px;padding-top:16px;">{{ $brand['footer'] }}<br>{{ $labels['official'] }}<br>© {{ now()->year }} Halal Correct Certification. {{ $labels['rights'] }}</div></td></tr>
</table></td></tr></table></body></html>
