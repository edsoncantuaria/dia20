{{-- Seletor de idioma: só bandeiras; o nome vai no rótulo acessível, no próprio idioma. --}}
<form class="idiomas" method="POST" action="{{ route('locale.update') }}">
    @csrf
    <span class="idiomas-grupo" role="group" aria-label="{{ __('Idioma') }}">
    @foreach (['en' => 'English', 'pt_BR' => 'Português (Brasil)', 'es' => 'Español'] as $code => $label)
        <button type="submit" name="locale" value="{{ $code }}" lang="{{ str_replace('_', '-', $code) }}" aria-label="{{ $label }}" title="{{ $label }}" @if (app()->getLocale() === $code) aria-current="true" @endif>
            <span class="bandeira bandeira-{{ config('dia20.locales.'.$code) }}" aria-hidden="true"></span>
        </button>
    @endforeach
    </span>
</form>
