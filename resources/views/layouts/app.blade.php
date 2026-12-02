<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="application-name" content="{{ config('branding.app_name', 'Safeguard Monitoring System') }} (HSSE PROJECT)">
    <title>{{ $title ?? config('branding.app_name', 'Safeguard Monitoring System') }} | {{ config('branding.project_title', 'Project Manajemen Geodipa Unit Dieng 2') }}</title>

    <!-- Favicon Geo Dipa -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#087c68">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Flatpickr for Date Range -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Shared HSSE Theme CSS -->
    <link rel="stylesheet" href="/css/hsse-theme.css">

    @stack('styles')
    <script>
        (function () {
            try {
                var rawPag = sessionStorage.getItem('hsse_pagination_scroll');
                if (rawPag) {
                    var savedPag = JSON.parse(rawPag);
                    sessionStorage.removeItem('hsse_pagination_scroll');
                    if (savedPag && savedPag.path === window.location.pathname && typeof savedPag.y === 'number') {
                        if ('scrollRestoration' in history) {
                            history.scrollRestoration = 'manual';
                        }
                        var restorePagScroll = function () {
                            window.scrollTo({ top: savedPag.y, left: 0, behavior: 'instant' });
                        };
                        if (document.readyState === 'loading') {
                            document.addEventListener('DOMContentLoaded', restorePagScroll, { once: true });
                        } else {
                            restorePagScroll();
                        }
                        window.addEventListener('load', restorePagScroll, { once: true });
                        return;
                    }
                }

                var navEntries = (typeof performance !== 'undefined' && performance.getEntriesByType)
                    ? performance.getEntriesByType('navigation')
                    : [];
                var isReload = navEntries.length > 0 && navEntries[0].type === 'reload';
                var rawCtx = sessionStorage.getItem('hsse_refresh_context');
                if (rawCtx) {
                    sessionStorage.removeItem('hsse_refresh_context');
                    if (isReload) {
                        var ctx = JSON.parse(rawCtx);
                        if (ctx && ctx.path === window.location.pathname) {
                            if ('scrollRestoration' in history) {
                                history.scrollRestoration = 'manual';
                            }
                            var restoreRefreshState = function () {
                                if (typeof ctx.y === 'number') {
                                    window.scrollTo({ top: ctx.y, left: 0, behavior: 'instant' });
                                }
                                if (ctx.selector && !@json($errors->any())) {
                                    try {
                                        var targetEl = document.querySelector(ctx.selector);
                                        if (targetEl
                                            && targetEl.offsetParent !== null
                                            && !targetEl.disabled
                                            && !targetEl.readOnly
                                            && !targetEl.closest('.modal:not(.show)')
                                        ) {
                                            targetEl.focus({ preventScroll: true });
                                        }
                                    } catch (err) {}
                                }
                            };
                            if (document.readyState === 'loading') {
                                document.addEventListener('DOMContentLoaded', restoreRefreshState, { once: true });
                            } else {
                                restoreRefreshState();
                            }
                            window.addEventListener('load', function () {
                                if (typeof ctx.y === 'number') {
                                    window.scrollTo({ top: ctx.y, left: 0, behavior: 'instant' });
                                }
                            }, { once: true });
                        }
                    }
                }
            } catch (e) {}
        })();
    </script>
</head>
<body>
    <!-- Shared Sidebar -->
    <x-sidebar :active="$activeModule ?? ''" />
    <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

    <!-- Main Wrapper -->
    <div class="main-wrapper" id="mainWrapper">
        <!-- Shared Navbar -->
        <x-navbar />

        <!-- Main Page Content -->
        <main class="page-content">
            @yield('content')
        </main>
    </div>

    <!-- Core Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>

    <script>
        if (window.Chart && Chart.defaults && Chart.defaults.font) {
            Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif";
        }

        // Shared Responsive Sidebar Controller (Desktop collapse >= 992px, Offcanvas < 992px)
        (function () {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarBackdrop = document.getElementById('sidebarBackdrop');
            const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
            const sidebarEl = document.getElementById('sidebar');
            const desktopMq = window.matchMedia('(min-width: 992px)');

            function triggerChartReflow() {
                setTimeout(function () {
                    window.dispatchEvent(new Event('resize'));
                }, 270);
            }

            function closeMobileSidebar() {
                document.body.classList.remove('sidebar-open');
            }

            function syncSidebarStateForViewport() {
                if (desktopMq.matches) {
                    document.body.classList.remove('sidebar-open');
                } else {
                    document.body.classList.remove('sidebar-collapsed');
                }
                triggerChartReflow();
            }

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function () {
                    if (desktopMq.matches) {
                        document.body.classList.toggle('sidebar-collapsed');
                        document.body.classList.remove('sidebar-open');
                        triggerChartReflow();
                    } else {
                        document.body.classList.toggle('sidebar-open');
                        document.body.classList.remove('sidebar-collapsed');
                    }
                });
            }

            if (sidebarBackdrop) {
                sidebarBackdrop.addEventListener('click', closeMobileSidebar);
            }

            if (sidebarCloseBtn) {
                sidebarCloseBtn.addEventListener('click', closeMobileSidebar);
            }

            if (sidebarEl) {
                sidebarEl.addEventListener('click', function (e) {
                    const link = e.target.closest('a[href]');
                    if (!link) return;
                    if (link.hasAttribute('data-bs-toggle') || link.getAttribute('href') === '#') return;
                    if (!desktopMq.matches) {
                        closeMobileSidebar();
                    }
                });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
                    closeMobileSidebar();
                }
            });

            if (typeof desktopMq.addEventListener === 'function') {
                desktopMq.addEventListener('change', syncSidebarStateForViewport);
            } else if (typeof desktopMq.addListener === 'function') {
                desktopMq.addListener(syncSidebarStateForViewport);
            }
        })();
    </script>

    <script>
        (function () {
            var navigatingAway = false;
            var lastFocusedSelector = null;

            function buildSafeFocusSelector(el) {
                if (!el || !el.matches || !el.matches('input, select, textarea')) return null;
                var type = (el.type || '').toLowerCase();
                if (['password', 'file', 'hidden', 'submit', 'button', 'reset', 'image'].indexOf(type) !== -1) return null;
                if (el.classList.contains('standard-jump-input') || el.disabled || el.readOnly) return null;
                if (el.closest('.modal:not(.show)')) return null;

                if (el.id) {
                    return '#' + CSS.escape(el.id);
                }
                if (el.name) {
                    var form = el.closest('form');
                    if (form && form.id) {
                        return '#' + CSS.escape(form.id) + ' [name="' + CSS.escape(el.name) + '"]';
                    }
                    return el.tagName.toLowerCase() + '[name="' + CSS.escape(el.name) + '"]';
                }
                return null;
            }

            window.hsseFocusFirstError = function (container) {
                var root = container || document;
                var errorKeys = @json($errors->keys());
                var target = root.querySelector('.is-invalid:not([disabled]):not([type="hidden"]), [aria-invalid="true"]:not([disabled])');

                if (!target && Array.isArray(errorKeys) && errorKeys.length > 0) {
                    for (var i = 0; i < errorKeys.length; i++) {
                        var candidate = root.querySelector('[name="' + CSS.escape(errorKeys[i]) + '"]:not([disabled]):not([type="hidden"])');
                        if (candidate && candidate.offsetParent !== null) {
                            target = candidate;
                            break;
                        }
                    }
                }

                if (target && target.offsetParent !== null) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(function () {
                        target.focus({ preventScroll: true });
                    }, 120);
                    return true;
                }
                return false;
            };

            document.addEventListener('focusin', function (e) {
                var sel = buildSafeFocusSelector(e.target);
                if (sel) {
                    lastFocusedSelector = sel;
                }
            });

            document.addEventListener('click', function (e) {
                var pagLink = e.target.closest('.pagination a.page-link');
                if (pagLink && !pagLink.closest('[data-ajax-pagination-container]')) {
                    var href = pagLink.getAttribute('href') || '';
                    if (href && !href.startsWith('#')) {
                        try {
                            var url = new URL(pagLink.href, window.location.origin);
                            sessionStorage.setItem('hsse_pagination_scroll', JSON.stringify({
                                path: url.pathname,
                                y: window.scrollY
                            }));
                        } catch (err) {}
                    }
                    return;
                }

                var normalLink = e.target.closest('a[href]');
                if (normalLink && !normalLink.getAttribute('href').startsWith('#') && !normalLink.getAttribute('href').startsWith('javascript:')) {
                    navigatingAway = true;
                }
            });

            window.addEventListener('beforeunload', function () {
                if (navigatingAway || sessionStorage.getItem('hsse_pagination_scroll')) {
                    return;
                }
                try {
                    sessionStorage.setItem('hsse_refresh_context', JSON.stringify({
                        path: window.location.pathname,
                        y: window.scrollY,
                        selector: lastFocusedSelector
                    }));
                } catch (err) {}
            });

            document.addEventListener('invalid', function (e) {
                var firstInvalid = e.target && e.target.form
                    ? e.target.form.querySelector(':invalid:not([disabled]):not([type="hidden"])')
                    : e.target;
                if (firstInvalid === e.target && firstInvalid.offsetParent !== null) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, true);

            @if($errors->any())
                document.addEventListener('DOMContentLoaded', function () {
                    window.hsseFocusFirstError(document);
                });
            @endif
        })();
    </script>

    @stack('scripts')
</body>
</html>

