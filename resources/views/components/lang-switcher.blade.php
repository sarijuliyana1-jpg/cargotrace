@php($current = app()->getLocale())
<form class="lang-switch" method="POST" action="{{ route('locale.switch') }}" aria-label="{{ __('cargotrace.app.language') }}">
    @csrf
    <button type="submit" name="locale" value="id" class="{{ $current === 'id' ? 'active' : '' }}" title="{{ __('cargotrace.app.locale_id') }}">🇮🇩 ID</button>
    <button type="submit" name="locale" value="en" class="{{ $current === 'en' ? 'active' : '' }}" title="{{ __('cargotrace.app.locale_en') }}">🇬🇧 EN</button>
</form>
