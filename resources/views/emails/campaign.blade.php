<x-mail::message>
{!! $html !!}

@if ($buttonLabel && $buttonUrl)
<x-mail::button :url="$buttonUrl">
{{ $buttonLabel }}
</x-mail::button>
@endif

<x-mail::subcopy>
{{ __('emails.campaign_footer') }} [{{ __('emails.campaign_unsubscribe') }}]({{ $unsubscribeUrl }})
@if ($pixelUrl)
<img src="{{ $pixelUrl }}" width="1" height="1" alt="" style="display:block;border:0;width:1px;height:1px">
@endif
</x-mail::subcopy>
</x-mail::message>
