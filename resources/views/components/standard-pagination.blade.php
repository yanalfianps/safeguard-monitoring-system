@if ($paginator->total() > 0)
    @php
        $last = max(1, (int) $paginator->lastPage());
        $current = max(1, min($last, (int) $paginator->currentPage()));
        $windowStart = max(1, min($current - 2, $last - 4));
        $windowEnd = min($last, $windowStart + 4);
        $pageName = method_exists($paginator, 'getPageName') ? $paginator->getPageName() : 'page';
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top standard-pagination-bar" data-page-name="{{ $pageName }}">
        <div class="small text-muted">
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong>
            dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> data
            <span class="mx-1 text-secondary">&bull;</span>
            Halaman <strong>{{ $current }}</strong> dari <strong>{{ $last }}</strong>
        </div>

        @if ($paginator->hasPages())
            <div class="d-flex flex-wrap align-items-center gap-2">
                <nav aria-label="Navigasi Halaman">
                    <ul class="pagination pagination-sm mb-0">
                        {{-- Previous --}}
                        @if ($paginator->onFirstPage())
                            <li class="page-item disabled" aria-disabled="true" aria-label="Previous">
                                <span class="page-link" aria-hidden="true">&lsaquo; Prev</span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link standard-page-link" href="{{ $paginator->previousPageUrl() }}" data-page="{{ $current - 1 }}" rel="prev" aria-label="Previous">&lsaquo; Prev</a>
                            </li>
                        @endif

                        {{-- 5-Page Sliding Window --}}
                        @for ($page = $windowStart; $page <= $windowEnd; $page++)
                            @if ($page === $current)
                                <li class="page-item active" aria-current="page">
                                    <span class="page-link" style="background-color: #059669; border-color: #059669; color: #fff;">{{ $page }}</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link standard-page-link" href="{{ $paginator->url($page) }}" data-page="{{ $page }}">{{ $page }}</a>
                                </li>
                            @endif
                        @endfor

                        {{-- Next --}}
                        @if ($paginator->hasMorePages())
                            <li class="page-item">
                                <a class="page-link standard-page-link" href="{{ $paginator->nextPageUrl() }}" data-page="{{ $current + 1 }}" rel="next" aria-label="Next">Next &rsaquo;</a>
                            </li>
                        @else
                            <li class="page-item disabled" aria-disabled="true" aria-label="Next">
                                <span class="page-link" aria-hidden="true">Next &rsaquo;</span>
                            </li>
                        @endif
                    </ul>
                </nav>

                {{-- Jump to Page --}}
                <form class="d-inline-flex align-items-center gap-1 standard-jump-form"
                      data-page-name="{{ $pageName }}"
                      data-last-page="{{ $last }}"
                      data-base-url="{{ $paginator->url(1) }}">
                    <label class="small text-muted text-nowrap mb-0 ms-1">Hal:</label>
                    <input type="number"
                           class="form-control form-control-sm text-center standard-jump-input"
                           min="1"
                           max="{{ $last }}"
                           value="{{ $current }}"
                           style="width: 58px;"
                           aria-label="Lompat ke halaman"
                           required>
                    <button type="submit" class="btn btn-sm btn-outline-success px-2 text-nowrap fw-semibold">Pergi</button>
                </form>
            </div>
        @endif
    </div>

    @once
        <script>
            if (!window.__standardPaginationInitialized) {
                window.__standardPaginationInitialized = true;

                const saveFullPagePaginationScroll = (targetUrl) => {
                    try {
                        const parsed = new URL(targetUrl, window.location.origin);
                        sessionStorage.setItem('hsse_pagination_scroll', JSON.stringify({
                            path: parsed.pathname,
                            y: window.scrollY
                        }));
                    } catch (err) {}
                };

                const preserveAjaxContainerScroll = (container, savedY) => {
                    let restored = false;
                    const restore = () => {
                        if (restored) return;
                        restored = true;
                        observer.disconnect();
                        requestAnimationFrame(() => {
                            window.scrollTo({ top: savedY, left: 0, behavior: 'instant' });
                        });
                    };
                    const observer = new MutationObserver(() => restore());
                    observer.observe(container, { childList: true, subtree: true });
                    setTimeout(() => {
                        if (!restored) observer.disconnect();
                    }, 8000);
                };

                document.addEventListener('submit', function (e) {
                    const form = e.target.closest('.standard-jump-form');
                    if (!form) return;
                    e.preventDefault();

                    const input = form.querySelector('.standard-jump-input');
                    const lastPage = Math.max(1, parseInt(form.dataset.lastPage || '1', 10));
                    const pageName = form.dataset.pageName || 'page';
                    const rawVal = parseInt(input?.value || '1', 10);

                    if (isNaN(rawVal) || rawVal < 1 || rawVal > lastPage) {
                        const clamped = isNaN(rawVal) ? 1 : Math.max(1, Math.min(lastPage, rawVal));
                        if (input) input.value = clamped;
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Halaman Tidak Valid',
                                text: `Masukkan nomor halaman antara 1 sampai ${lastPage}.`,
                                timer: 1800,
                                showConfirmButton: false
                            });
                        }
                        return;
                    }

                    const baseUrl = form.dataset.baseUrl || window.location.href;
                    const url = new URL(baseUrl, window.location.origin);
                    url.searchParams.set(pageName, String(rawVal));

                    const ajaxContainer = form.closest('[data-ajax-pagination-container]');
                    if (ajaxContainer) {
                        const savedY = window.scrollY;
                        preserveAjaxContainerScroll(ajaxContainer, savedY);
                        ajaxContainer.dispatchEvent(new CustomEvent('standard-pagination:navigate', {
                            bubbles: true,
                            detail: { url: url.toString(), page: rawVal, pageName: pageName }
                        }));
                    } else {
                        saveFullPagePaginationScroll(url.toString());
                        window.location.href = url.toString();
                    }
                });

                document.addEventListener('click', function (e) {
                    const link = e.target.closest('.standard-page-link');
                    if (!link) return;

                    const ajaxContainer = link.closest('[data-ajax-pagination-container]');
                    if (!ajaxContainer) {
                        saveFullPagePaginationScroll(link.href);
                        return;
                    }

                    e.preventDefault();
                    const savedY = window.scrollY;
                    preserveAjaxContainerScroll(ajaxContainer, savedY);
                    const page = parseInt(link.dataset.page || '1', 10);
                    const bar = link.closest('.standard-pagination-bar');
                    const pageName = bar?.dataset.pageName || 'page';

                    ajaxContainer.dispatchEvent(new CustomEvent('standard-pagination:navigate', {
                        bubbles: true,
                        detail: { url: link.href, page: page, pageName: pageName }
                    }));
                });
            }
        </script>
    @endonce
@endif
