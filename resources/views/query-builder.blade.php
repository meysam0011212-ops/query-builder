<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Query Builder</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/query-builder.css') }}">
    <script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
    <script>
        window.pusher = new Pusher('a7651640835f79aa963a', {
            cluster: 'ap2',
            authEndpoint: '/broadcasting/auth',
            auth: {
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                }
            }
        });
    </script>
</head>
<body>
<div id="app">
    <!-- Sidebar: Sources -->
    <aside id="sidebar">
        <div class="sidebar-tabs" role="tablist" aria-label="Sidebar views">
            <button type="button" class="sidebar-tab is-active" data-sidebar-tab="builder" role="tab" aria-selected="true">منابع</button>
            <button type="button" class="sidebar-tab" data-sidebar-tab="queries" role="tab" aria-selected="false">کوئری‌ها</button>
            <button type="button" class="sidebar-tab" data-sidebar-tab="reports" role="tab" aria-selected="false">گزارش‌ها</button>
        </div>

        <div class="sidebar-panel is-active" data-sidebar-panel="builder" role="tabpanel">
            <div class="sidebar-header">
                <span class="sidebar-icon">⬡</span>
                <h2>منابع داده</h2>
            </div>
            <div id="source-list">
                <div class="skeleton-loader"></div>
                <div class="skeleton-loader"></div>
                <div class="skeleton-loader"></div>
            </div>
        </div>

        <div class="sidebar-panel" data-sidebar-panel="queries" role="tabpanel">
            <div class="sidebar-panel-header">
                <div class="sidebar-panel-header-title-wrap">
                    <h2 class="sidebar-panel-title">کوئری‌های ذخیره‌شده</h2>
                    <div class="saved-query-search">
                        <input type="text" id="saved-query-search-input" class="saved-query-search-input" placeholder="جستجو در عنوان کوئری" aria-label="جستجو در عنوان کوئری">
                        <button type="button" id="btn-search-saved-queries" class="btn btn-ghost btn-sm" aria-label="جستجو در کوئری‌های ذخیره‌شده">جستجو</button>
                    </div>
                </div>
                <button type="button" id="btn-refresh-saved-queries" class="btn btn-ghost btn-sm" aria-label="بارگذاری مجدد کوئری‌های ذخیره‌شده">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                    تازه‌سازی
                </button>
            </div>
            <div id="saved-query-list" class="saved-query-list">
                <div class="saved-query-empty">هنوز کوئری ذخیره نشده است</div>
            </div>
        </div>

        <div class="sidebar-panel" data-sidebar-panel="reports" role="tabpanel">
            <div class="sidebar-panel-header">
                <h2 class="sidebar-panel-title">گزارش‌ها</h2>
                <button type="button" id="btn-refresh-reports" class="btn btn-ghost btn-sm" aria-label="بارگذاری مجدد گزارش‌ها">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                    تازه‌سازی
                </button>
            </div>
            <div class="reports-table-wrap">
                <table class="reports-table">
                    <thead>
                    <tr>
                        <th>id</th>
                        <th>نام کاربر</th>
                        <th>تعداد دانلود</th>
                        <th>وضعیت</th>
                        <th>زمان شروع</th>
                        <th>زمان پایان</th>
                    </tr>
                    </thead>
                    <tbody id="reports-tbody">
                        <tr><td colspan="7" class="reports-table-empty">هنوز گزارشی بارگذاری نشده است</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </aside>

    <!-- Main Canvas -->
    <main id="canvas">

        <!-- Top Bar -->
        <header id="topbar">
            <div class="topbar-brand">
                <span class="brand-dot"></span>
                <span id="topbar-title">Query Builder</span>
                <button type="button" id="btn-copy-query-url" class="topbar-copy-btn" aria-label="کپی لینک کوئری" title="کپی لینک کوئری" style="display:none;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="9" y="9" width="11" height="11" rx="2" ry="2"></rect>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                    </svg>
                </button>
            </div>
            <div class="topbar-actions">
                <button id="btn-reset" class="btn btn-ghost">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                     جدید
                </button>
                <button id="btn-run" class="btn btn-primary" disabled>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                    اجرای کوئری
                </button>
                <button id="btn-save" class="btn btn-ghost" disabled>
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M13.353 1.146L14.853 2.646L15 3V14.5L14.5 15H1.5L1 14.5V1.5L1.5 1H13L13.353 1.146ZM2 2V14H14V3.208L12.793 2H11V6H4V2H2ZM8 2V5H10V2H8Z" fill="#C5C5C5"/>
                    </svg>
                    ذخیره کوئری
                </button>
                <button id="btn-export" class="btn btn-secondary" disabled>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    خروجی Excel
                </button>
            </div>
        </header>

        <!-- Builder Area -->
        <div id="builder">

            <!-- Zone 1: FROM -->
            <section class="zone" id="zone-from">
                <div class="zone-label">
                    <span class="zone-badge badge-from">FROM</span>
                    <span class="zone-hint">جدول یا ویوی اصلی را اینجا رها کنید</span>
                </div>
                <div id="drop-from" class="drop-area drop-single" data-zone="from">
                    <div class="drop-placeholder">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                        <span>منبع داده اصلی</span>
                    </div>
                </div>
            </section>

            <!-- Zone 2: SELECT columns -->
            <section class="zone" id="zone-select">
                <div class="zone-label">
                    <span class="zone-badge badge-select">SELECT</span>
                    <span class="zone-hint">ستون‌های موردنظر را رها کنید (خالی = همه ستون‌ها)</span>
                </div>
                <div id="drop-select" class="drop-area drop-multi" data-zone="select">
                    <div class="drop-placeholder">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                        <span>ستون‌های انتخابی</span>
                    </div>
                </div>
            </section>

            <!-- Zone 3: JOINs -->
            <section class="zone" id="zone-join">
                <div class="zone-label">
                    <span class="zone-badge badge-join">JOIN</span>
                    <span class="zone-hint">حداکثر ۳ جدول برای join</span>
                    <button id="btn-add-join" class="btn-add-zone" disabled>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        افزودن Join
                    </button>
                </div>
                <div id="join-list"></div>
            </section>

            <!-- Zone 4: WHERE conditions -->
            <section class="zone" id="zone-where">
                <div class="zone-label">
                    <span class="zone-badge badge-where">WHERE</span>
                    <span class="zone-hint">شرط‌های فیلتر</span>
                    <button id="btn-add-condition" class="btn-add-zone" disabled>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        افزودن شرط
                    </button>
                </div>
                <div id="condition-list"></div>
            </section>

            <!-- Zone 5: ORDER BY -->
            <section class="zone" id="zone-orderby">
                <div class="zone-label">
                    <span class="zone-badge badge-order">ORDER BY</span>
                    <span class="zone-hint">ستونی برای مرتب‌سازی رها کنید</span>
                </div>
                <div id="drop-orderby" class="drop-area drop-single" data-zone="orderby">
                    <div class="drop-placeholder">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
                        <span>مرتب‌سازی</span>
                    </div>
                </div>
                <div id="orderby-controls">
                    <label class="radio-group">
                        <input type="radio" name="order_dir" value="ASC" checked> صعودی
                    </label>
                    <label class="radio-group">
                        <input type="radio" name="order_dir" value="DESC"> نزولی
                    </label>
                </div>
            </section>

        </div><!-- /#builder -->

        <!-- DSL Preview -->
        <details id="dsl-preview-wrap">
            <summary>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                نمایش JSON DSL
            </summary>
            <pre id="dsl-preview"></pre>
        </details>

        <!-- Results -->
        <section id="results-section">
            <div id="results-header">
                <span id="results-count"></span>
                <button id="btn-close-results" class="btn btn-ghost btn-sm">بستن</button>
            </div>
            <div id="results-table-wrap">
                <table id="results-table">
                    <thead id="results-thead"></thead>
                    <tbody id="results-tbody"></tbody>
                </table>
            </div>
            <div id="results-pagination"></div>
        </section>

        <!-- Error Toast -->
        <div id="toast" class="toast" aria-live="polite"></div>

    </main>

</div><!-- /#app -->

<div id="request-loading-overlay" class="request-loading-overlay" aria-live="polite" aria-hidden="true">
    <div class="request-loading-card">
        <svg class="request-loading-spinner" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="9" opacity="0.25"></circle>
            <path d="M21 12a9 9 0 0 0-9-9"></path>
        </svg>
        <span id="request-loading-text">در حال انجام عملیات</span>
    </div>
</div>

<div id="report-modal" class="report-modal" aria-hidden="true">
    <div class="report-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="report-modal-title">
        <div class="report-modal-header">
            <div class="report-modal-title" id="report-modal-title">
                <span id="report-modal-status-icon" class="report-status-icon"></span>
                <span>وضعیت گزارش</span>
            </div>
            <button type="button" id="report-modal-close" class="btn btn-ghost btn-sm" aria-label="بستن">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                بستن
            </button>
        </div>
        <div class="report-modal-body">
            <div id="report-modal-statusline" class="report-modal-statusline"></div>
            <div class="report-detail-grid">
                <div class="report-detail-item">
                    <div class="report-detail-label">شناسه</div>
                    <div class="report-detail-value" id="report-modal-id">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">شناسه کوئری</div>
                    <div class="report-detail-value" id="report-modal-query-id">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">نام کاربری</div>
                    <div class="report-detail-value" id="report-modal-user-name">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">نام فایل</div>
                    <div class="report-detail-value" id="report-modal-filename">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">وضعیت</div>
                    <div class="report-detail-value" id="report-modal-status">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">تعداد کل رکوردها</div>
                    <div class="report-detail-value" id="report-modal-total">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">رکوردهای پردازش شده</div>
                    <div class="report-detail-value" id="report-modal-processed">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">سایز فایل</div>
                    <div class="report-detail-value" id="report-modal-size">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">زمان شروع</div>
                    <div class="report-detail-value" id="report-modal-started">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">زمان پایان</div>
                    <div class="report-detail-value" id="report-modal-completed">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">مدت زمان اجرا</div>
                    <div class="report-detail-value" id="report-modal-time-calculation">—</div>
                </div>
                <div class="report-detail-item">
                    <div class="report-detail-label">پیام</div>
                    <div class="report-detail-value" id="report-modal-message">—</div>
                </div>
            </div>
        </div>
        <div class="report-modal-footer">
            <button type="button" id="report-modal-download" class="btn btn-download" disabled>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                دانلود
            </button>
        </div>
    </div>
</div>

<!-- Templates (hidden) -->
<template id="tpl-source-card">
    <div class="source-card" draggable="true">
        <div class="source-card-header">
            <span class="source-type-badge"></span>
            <span class="source-card-label"></span>
        </div>
        <div class="source-card-columns"></div>
    </div>
</template>

<template id="tpl-column-chip">
    <div class="column-chip" draggable="true">
        <span class="col-type-dot"></span>
        <span class="col-label"></span>
    </div>
</template>

<template id="tpl-dropped-tag">
    <div class="dropped-tag">
        <span class="tag-source"></span>
        <span class="tag-sep">.</span>
        <span class="tag-col"></span>
        <button class="tag-remove" aria-label="حذف">×</button>
    </div>
</template>

<template id="tpl-join-row">
    <div class="join-row" data-index="">
        <div class="join-row-inner">
            <select class="select-join-type">
                <option value="INNER JOIN">INNER JOIN</option>
                <option value="LEFT JOIN">LEFT JOIN</option>
                <option value="RIGHT JOIN">RIGHT JOIN</option>
            </select>
            <div class="drop-area drop-single drop-sm" data-zone="join-source">
                <span class="drop-ph-sm">جدول / ویو</span>
            </div>
            <span class="join-on-label">ON</span>
            <select class="select-join-left-col join-col-sel"></select>
            <span class="join-eq">=</span>
            <select class="select-join-right-col join-col-sel"></select>
            <button class="btn-remove-row" aria-label="حذف">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
    </div>
</template>

<template id="tpl-condition-row">
    <div class="condition-row" data-index="">
        <div class="condition-row-inner">
            <select class="select-logic condition-logic is-hidden">
                <option value="AND">AND</option>
                <option value="OR">OR</option>
            </select>
            <div class="drop-area drop-single drop-sm" data-zone="cond-source">
                <span class="drop-ph-sm">ستون</span>
            </div>
            <select class="select-operator condition-op"></select>
            <div class="condition-value-wrap"></div>
            <button class="btn-remove-row" aria-label="حذف">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
    </div>
</template>

<script src="{{ asset('js/query-builder.js') }}?t={{ time() }}"></script>
</body>
</html>
