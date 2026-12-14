@props(['label' => null, 'name', 'type' => 'text', 'hint' => null, 'icon' => null, 'reveal' => false])

@php
    $inputId = $attributes->get('id', $name);
    $padding = ($icon ? 'pl-11' : 'pl-4') . ($reveal ? ' pr-11' : ' pr-4');
@endphp

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1.5 block text-sm font-semibold text-ink">{{ $label }}</label>
    @endif

    <div class="relative">
        @if ($icon)
            <x-icon :name="$icon" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-primary-dark" />
        @endif

        <input id="{{ $inputId }}" name="{{ $name }}" type="{{ $type }}"
               @if (! in_array($type, ['password', 'file'])) value="{{ old($name, $attributes->get('value')) }}" @endif
               {{ $attributes->except(['value', 'id'])->merge(['class' => 'w-full rounded-lg border bg-white ' . $padding . ' py-2.5 text-sm text-ink placeholder:text-gray-500 focus:border-primary-dark focus:ring-2 focus:ring-primary/20 focus:outline-none ' . ($errors->has($name) ? 'border-red-500' : 'border-line')]) }}>

        @if ($reveal)
            {{-- Tombol tampil/sembunyikan password (tanpa library tambahan) --}}
            <button type="button" aria-label="Tampilkan password" aria-pressed="false"
                    onclick="const i = document.getElementById('{{ $inputId }}'); const show = i.type === 'password'; i.type = show ? 'text' : 'password'; this.setAttribute('aria-pressed', show); this.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password'); this.querySelector('[data-eye]').classList.toggle('hidden', show); this.querySelector('[data-eye-off]').classList.toggle('hidden', ! show);"
                    class="absolute top-1/2 right-3 -translate-y-1/2 rounded-md p-1 text-primary-dark hover:bg-primary-dark/5">
                <span data-eye><x-icon name="eye" /></span>
                <span data-eye-off class="hidden"><x-icon name="eye-off" /></span>
            </button>
        @endif
    </div>

    @if ($hint)
        <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
