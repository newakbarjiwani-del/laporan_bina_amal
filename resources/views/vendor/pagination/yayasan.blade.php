@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $window = collect([
            1,
            max(1, $current - 1),
            $current,
            min($last, $current + 1),
            $last,
        ])->unique()->sort()->values();
    @endphp

    <nav role="navigation" aria-label="Navigasi halaman" class="pager-shell">
        <p class="text-xs text-[#78716c] dark:text-slate-400">
            Menampilkan
            <span class="font-semibold text-[#1c1917] dark:text-slate-100">{{ number_format($paginator->firstItem() ?? 0) }}</span>
            –
            <span class="font-semibold text-[#1c1917] dark:text-slate-100">{{ number_format($paginator->lastItem() ?? 0) }}</span>
            dari
            <span class="font-semibold text-[#1c1917] dark:text-slate-100">{{ number_format($paginator->total()) }}</span>
        </p>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
            <div class="flex flex-wrap items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span class="pager-btn is-disabled" aria-disabled="true">«</span>
                    <span class="pager-btn is-disabled" aria-disabled="true">‹</span>
                @else
                    <a href="{{ $paginator->url(1) }}" class="pager-btn" aria-label="Halaman pertama">«</a>
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="pager-btn" aria-label="Sebelumnya">‹</a>
                @endif

                @foreach ($window as $page)
                    @if ($page === $current)
                        <span class="pager-btn is-active" aria-current="page">{{ $page }}</span>
                    @else
                        @if ($loop->index > 0 && $page - $window[$loop->index - 1] > 1)
                            <span class="px-1 text-xs text-[#a8a29e]">…</span>
                        @endif
                        <a href="{{ $paginator->url($page) }}" class="pager-btn">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="pager-btn" aria-label="Berikutnya">›</a>
                    <a href="{{ $paginator->url($last) }}" class="pager-btn" aria-label="Halaman terakhir">»</a>
                @else
                    <span class="pager-btn is-disabled" aria-disabled="true">›</span>
                    <span class="pager-btn is-disabled" aria-disabled="true">»</span>
                @endif
            </div>

            <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2 rounded-md border border-[#e7e5e0] bg-[#fffcf8] px-2 py-1.5 dark:border-[#343a44] dark:bg-[#14171c]">
                @foreach (request()->except('page') as $key => $value)
                    @if (is_scalar($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="jump-page-{{ $paginator->getPageName() }}" class="whitespace-nowrap text-[11px] text-[#78716c] dark:text-slate-400">Ke halaman</label>
                <input
                    id="jump-page-{{ $paginator->getPageName() }}"
                    type="number"
                    name="{{ $paginator->getPageName() }}"
                    min="1"
                    max="{{ $last }}"
                    value="{{ $current }}"
                    class="w-14 border-0 bg-transparent px-1 py-0.5 text-center text-sm text-[#1c1917] outline-none dark:text-slate-100"
                    required
                >
                <span class="text-[11px] text-[#a8a29e]">/ {{ $last }}</span>
                <button type="submit" class="btn-primary px-2.5 py-1 text-[11px]">Go</button>
            </form>
        </div>
    </nav>
@endif
