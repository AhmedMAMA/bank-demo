@props([
    'type',
    'name'
])
<flux:input
    name='{{$name}}'
    type="{{$type}}"
    :value="old('{{$name}}', 1)"
    min="1"
    step="1"
    class="w-16!"
    required
/>
