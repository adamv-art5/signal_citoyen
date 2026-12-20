{{-- Indicateur d'étapes : @include('auth._steps', ['step' => 2]) --}}
@php $labels = [1 => 'E-mail', 2 => 'Code', 3 => 'Mot de passe']; @endphp
<ol class="steps-bar" aria-label="Étapes de la réinitialisation">
    @foreach($labels as $n => $label)
        <li class="steps-bar__item {{ $n < $step ? 'is-done' : '' }} {{ $n === $step ? 'is-current' : '' }}" @if($n === $step) aria-current="step" @endif>
            <span class="steps-bar__dot">
                @if($n < $step)<x-icon name="check" :size="14" />@else{{ $n }}@endif
            </span>
            <span class="steps-bar__label">{{ $label }}</span>
        </li>
    @endforeach
</ol>
