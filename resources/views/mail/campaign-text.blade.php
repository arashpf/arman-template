{{ $bodyText }}

--
این ایمیل از طرف {{ $siteName ?: config('app.name') }} ارسال شده است.
@if($unsubscribeUrl)
لغو اشتراک: {{ $unsubscribeUrl }}
@endif
