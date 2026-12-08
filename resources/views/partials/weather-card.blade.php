{{-- Current weather + 5-day forecast, filled by initWeather() in resources/js/app.js from /integrations/weather. --}}
<div class="weather-card" data-weather data-url="{{ route('integrations.weather', [], false) }}" data-lat="{{ $lat }}" data-lon="{{ $lng }}">
    <div class="weather-head"><x-icon name="pin" :size="15" /><b>{{ $title }}</b></div>
    <div class="weather-now" data-weather-now>{{ __('Loading weather…') }}</div>
    <div class="weather-days" data-weather-days></div>
</div>