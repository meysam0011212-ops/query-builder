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

        // Enable pusher logging - don't include this in production
        Pusher.logToConsole = true;

        var pusher = new Pusher('a7651640835f79aa963a', {
            cluster: 'ap2',
            authEndpoint: '/broadcasting/auth',
            auth: {
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                }
            }
        });

        // Function to subscribe to a specific report
        function subscribeToReport(reportId) {
            // Private channel (requires authentication)
            const channel = pusher.subscribe(`private-reports.${reportId}`);

            channel.bind('reports.update', function(data) {
                console.log('Status update:', data);
                alert('Received status: ' + data);
            });

            return channel;
        }

        document.addEventListener('DOMContentLoaded', function () {
            console.log('ready mf');
            const reportId = document.getElementById('reportId')?.value;
            console.log('reportId:', reportId);
            subscribeToReport(reportId);
        }, false);
    </script>
</head>
<body>
<div id="sss"><input type="text" id="reportId" value="20"></div>
<div id="app">


    <!-- Sidebar: Sources -->
    <aside id="sidebar">
        <div class="sidebar-header">
            <span class="sidebar-icon">⬡</span>
            <h2>منابع داده</h2>
        </div>
        <div id="source-list">
            <div class="skeleton-loader"></div>
            <div class="skeleton-loader"></div>
            <div class="skeleton-loader"></div>
        </div>
        <div class="sidebar-header sidebar-header-sub">
            <span class="sidebar-icon">⌁</span>
            <h2>کوئری‌های ذخیره‌شده</h2>
        </div>
        <div id="saved-query-list" class="saved-query-list">
            <div class="saved-query-empty">هنوز کوئری ذخیره نشده است</div>
        </div>
    </aside>

    <!-- Main Canvas -->
    <main id="canvas">

        <!-- Top Bar -->
        <header id="topbar">
            <div class="topbar-brand">
                <span class="brand-dot"></span>
                <span>Query Builder</span>
            </div>
            <div class="topbar-actions">
                <button id="btn-reset" class="btn btn-ghost">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    پاک کردن
                </button>
                <button id="btn-export" class="btn btn-secondary" disabled>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    خروجی Excel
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
                <div id="orderby-controls" style="display:none">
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
        <section id="results-section" style="display:none">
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
            <select class="select-logic condition-logic" style="display:none">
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
