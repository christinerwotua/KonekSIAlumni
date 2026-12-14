{{-- Paginasi gaya Figma (kotak bersudut, halaman aktif teal gelap). Pakai: $items->links('partials.pagination') --}}
@if ($paginator->hasPages())
    @php
        $box = 'flex size-10 items-center justify-center rounded-lg border border-line text-sm font-semibold';
    @endphp
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-center gap-2">
        @if ($paginator->onFirstPage())
            <span class="{{ $box }} bg-white text-gray-400" aria-disabled="true" aria-label="Sebelumnya"><x-icon name="arrow-left" class="size-4" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $box }} bg-white text-ink hover:bg-surface" aria-label="Sebelumnya"><x-icon name="arrow-left" class="size-4" /></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-1 text-gray-500" aria-hidden="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="{{ $box }} border-primary-dark bg-primary-dark text-white" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $box }} bg-white text-ink hover:bg-surface" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $box }} bg-white text-ink hover:bg-surface" aria-label="Berikutnya"><x-icon name="arrow-right" class="size-4" /></a>
        @else
            <span class="{{ $box }} bg-white text-gray-400" aria-disabled="true" aria-label="Berikutnya"><x-icon name="arrow-right" class="size-4" /></span>
        @endif
    </nav>
@endif
