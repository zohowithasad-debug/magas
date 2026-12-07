@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'required' => false, 'showOptional' => true, 'asterisk' => false])
@php
    $id = 'f-'.$name;
    $error = $errors->first($name);
    $control = 'field'.($error ? ' field-error' : '');
@endphp
<div>
    <label for="{{ $id }}" class="field-label">{{ $label }}@if ($required && $asterisk)<span class="text-red-600" aria-hidden="true"> *</span>@endif @if (! $required && $showOptional)<span class="font-normal text-ink-500"> (optional)</span>@endif</label>

    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="4" @required($required) {{ $attributes->merge(['class' => $control]) }}
                  @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-msg" @endif>{{ old($name, $value) }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes->merge(['class' => $control]) }}
                @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-msg" @endif>
            {{ $slot }}
        </select>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" @required($required)
               {{ $attributes->merge(['class' => $control]) }}
               @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-msg" @endif>
    @endif

    @if ($error)<p id="{{ $id }}-msg" class="field-message">{{ $error }}</p>
    @elseif ($help)<p class="field-help">{{ $help }}</p>@endif
</div>
