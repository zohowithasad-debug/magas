@props(['action', 'button' => 'Send', 'type' => null, 'id' => null, 'source' => null, 'message' => null])
<form method="post" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($type)<input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $id }}">@endif
    @if ($source)<input type="hidden" name="source" value="{{ $source }}">@endif
    <x-ui.field name="name" label="Your name" :required="true" autocomplete="name" />
    <x-ui.field name="email" label="Email" type="email" :required="true" autocomplete="email" />
    <x-ui.field name="phone" label="Phone" type="tel" autocomplete="tel" />
    <x-ui.field name="message" label="Message" type="textarea" :required="true" :value="$message" />
    <x-ui.button type="submit" class="w-full">{{ $button }}</x-ui.button>
</form>
