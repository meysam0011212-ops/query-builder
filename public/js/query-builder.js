/**
 * Query Builder — Frontend JS
 * =========================================================
 * Architecture: Module-based with Central State
 * No external dependencies (Pure Vanilla JS)
 */

(() => {
    'use strict';

    // =========================================================
    // Central State
    // =========================================================
    const State = {
        sources:    [],       // Sources received from the server
        operators:  {},       // Operators grouped by type
        joinTypes:  [],
        maxJoins:   3,
        savedQueries: [],
        activeSavedQueryId: null,

        from:       null,     // { source, label }
        select:     [],       // [{ source, column, label }]
        joins:      [],       // [{ id, type, source, on: { leftSource, leftCol, rightSource, rightCol } }]
        conditions: [],       // [{ type:'condition', id, source, column, colType, operator, value, logic } | { type:'group', id, logic, conditions:[...] }]
        groupBy:     [],       // [{ source, column, label }]
        having:      [],       // [{ aggregate, column, operator, value }]
        orderBy:    null,     // { source, column, label, direction }

        joinIdSeq:  0,
        condIdSeq:  0,
        groupIdSeq: 0,

        sourceOccurrences: {}, // { sourceName: count } — tracks how many times each source appears (FROM + JOINs)
    };

    // =========================================================
    // DOM References
    // =========================================================
    const $ = id => document.getElementById(id);

    const DOM = {
        sourceList:       $('source-list'),
        sourceSearchInput:$('source-search-input'),
        savedQueryList:   $('saved-query-list'),
        dropFrom:         $('drop-from'),
        dropSelect:       $('drop-select'),
        orderbySelect:    $('orderby-select'),
        orderbyControls:  $('orderby-controls'),
        dropGroupby:      $('drop-groupby'),
        zoneGroupby:      $('zone-groupby'),
        havingConditions: $('having-conditions'),
        btnAddHaving:     $('btn-add-having'),
        zoneHaving:       $('zone-having'),
        joinList:         $('join-list'),
        conditionList:    $('condition-list'),
        btnAddJoin:       $('btn-add-join'),
        btnAddCondition:  $('btn-add-condition'),
        btnAddGroup:      $('btn-add-group'),
        btnRun:           $('btn-run'),
        btnSave:           $('btn-save'),
        btnExport:        $('btn-export'),
        btnEditTitle:     $('btn-edit-title'),
        btnDeleteQuery:   $('btn-delete-query'),
        btnSaveAs:        $('btn-save-as'),
        btnReset:         $('btn-reset'),
        btnCloseResults:  $('btn-close-results'),
        btnRefreshReports: $('btn-refresh-reports'),
        btnRefreshSavedQueries: $('btn-refresh-saved-queries'),
        btnSearchSavedQueries: $('btn-search-saved-queries'),
        savedQuerySearchInput: $('saved-query-search-input'),
        topbarTitle:      $('topbar-title'),
        copyQueryUrlBtn:  $('btn-copy-query-url'),
        dslPreview:       $('dsl-preview'),
        resultsSection:   $('results-section'),
        resultsThead:     $('results-thead'),
        resultsTbody:     $('results-tbody'),
        resultsCount:     $('results-count'),
        toast:            $('toast'),
        resultsPagination: $('results-pagination'),
        rawSqlWrap:        $('raw-sql-wrap'),
        rawSqlCode:        $('raw-sql-code'),
        btnCopyRawSql:     $('btn-copy-raw-sql'),
        reportsTbody:     $('reports-tbody'),
        requestLoadingOverlay: $('request-loading-overlay'),
        requestLoadingText: $('request-loading-text'),
        reportModal:      $('report-modal'),
        reportModalClose:  $('report-modal-close'),
        reportModalStatusIcon: $('report-modal-status-icon'),
        reportModalStatusline: $('report-modal-statusline'),
        reportModalId:     $('report-modal-id'),
        reportModalQueryId: $('report-modal-query-id'),
        reportModalUserName: $('report-modal-user-name'),
        reportModalFilename: $('report-modal-filename'),
        reportModalStatus: $('report-modal-status'),
        reportModalTotal:  $('report-modal-total'),
        reportModalProcessed: $('report-modal-processed'),
        reportModalSize:   $('report-modal-size'),
        reportModalStarted: $('report-modal-started'),
        reportModalCompleted: $('report-modal-completed'),
        reportModalTimeCalculation: $('report-modal-time-calculation'),
        reportModalMessage: $('report-modal-message'),
        reportModalDownload: $('report-modal-download'),
        ongoingJobsCount: $('ongoing-jobs-count'),
    };

    const CURRENT_USER_ID = parseInt(document.querySelector('meta[name="auth-user-id"]')?.content, 10) || null;

    // =========================================================
    // Pagination state
    State.results = {
        rows: [],
        total: 0,
        page: 1,
        perPage: 100,
        lastPage: 1,
    };

    State.reports = [];
    State.activeReportId = null;
    State.activeReportChannel = null;
    State.requestLoadingCount = 0;
    State.reportPendingTimerStart = null;
    State.reportPendingTimerHandle = null;

    // =========================================================
    // Templates
    // =========================================================
    const Templates = {
        sourceCard:      document.getElementById('tpl-source-card').content,
        columnChip:      document.getElementById('tpl-column-chip').content,
        droppedTag:      document.getElementById('tpl-dropped-tag').content,
        joinRow:         document.getElementById('tpl-join-row').content,
        conditionRow:    document.getElementById('tpl-condition-row').content,
        conditionGroup:  document.getElementById('tpl-condition-group').content,
    };

    // =========================================================
    // Drag state (data being dragged)
    // =========================================================
    let dragData = null; // { type: 'source'|'column', source, column?, label?, colType?, occurrence? }

    // =========================================================
    // Self-join occurrence helpers
    // =========================================================
    function computeSourceOccurrences() {
        const counts = {};
        if (State.from) {
            counts[State.from.source] = (counts[State.from.source] || 0) + 1;
        }
        State.joins.forEach(j => {
            if (j.source) {
                counts[j.source] = (counts[j.source] || 0) + 1;
            }
        });
        State.sourceOccurrences = counts;
    }

    function isSelfJoin() {
        return Object.values(State.sourceOccurrences).some(c => c > 1);
    }

    function getSourceLabelWithOccurrence(sourceName, occurrence) {
        if (!isSelfJoin() || !State.sourceOccurrences[sourceName] || State.sourceOccurrences[sourceName] <= 1) {
            return getSourceLabel(sourceName);
        }
        return `${getSourceLabel(sourceName)} (${occurrence + 1})`;
    }

    // =========================================================
    // Init
    // =========================================================
    async function init() {
        try {
            const res  = await apiFetch('GET', '/api/query-builder/sources', null, 'Loading sources');
            State.sources   = res.sources;
            State.operators = res.metadata.operators;
            State.joinTypes = res.metadata.join_types;
            State.maxJoins  = res.metadata.max_joins;
            renderSidebar();
        } catch (e) {
            showToast('Error loading data sources', 'error');
        }

        try {
            await loadSavedQueries();
        } catch (e) {
                    showToast('Error loading saved queries', 'error');
        }

        const initialQueryId = new URL(window.location.href).searchParams.get('query');
        if (initialQueryId) {
            await loadSavedQuery(initialQueryId).catch(() => {
                showToast('Requested query could not be loaded', 'error');
            });
        }

        await loadReports().catch(() => {
                    showToast('Error loading reports', 'error');
        });

        bindGlobalEvents();
        subscribeToUserPendingCount();
    }

    // =========================================================
    // Render Sidebar
    // =========================================================
    function renderSidebar() {
        DOM.sourceList.innerHTML = '';
        computeSourceOccurrences();

        State.sources.forEach(src => {
            const occurrences = State.sourceOccurrences[src.name] || 1;

            for (let occ = 0; occ < occurrences; occ++) {
                const card = Templates.sourceCard.cloneNode(true);

                const el = card.querySelector('.source-card');
                el.dataset.source = src.name;
                el.dataset.occurrence = occ;
                el.classList.add('is-collapsed');

                card.querySelector('.source-type-badge').textContent = src.type;

                const label = occurrences > 1
                    ? `${src.label} (${occ + 1})`
                    : src.label;
                card.querySelector('.source-card-label').textContent = label;

                const colsWrap = card.querySelector('.source-card-columns');
                src.columns.forEach(col => {
                    const chip = Templates.columnChip.cloneNode(true);
                    const chipEl = chip.querySelector('.column-chip');
                    chipEl.dataset.source     = src.name;
                    chipEl.dataset.column     = col.name;
                    chipEl.dataset.colType    = col.type;
                    chipEl.dataset.label      = col.label;
                    chipEl.dataset.occurrence = occ;
                    chip.querySelector('.col-type-dot').dataset.type = col.type;
                    chip.querySelector('.col-label').textContent     = col.label;
                    colsWrap.appendChild(chip);
                });

                DOM.sourceList.appendChild(card);

                // drag events on source card
                el.addEventListener('dragstart', e => {
                    dragData = { type: 'source', source: src.name, label: label, occurrence: occ };
                    e.dataTransfer.effectAllowed = 'copy';
                });

                el.addEventListener('click', e => {
                    if (e.target.closest('.column-chip')) return;

                    const isExpanded = el.classList.contains('is-expanded');
                    const shouldExpand = !isExpanded;

                    document.querySelectorAll('#source-list .source-card').forEach(item => {
                        item.classList.toggle('is-expanded', shouldExpand && item === el);
                        item.classList.toggle('is-collapsed', !(shouldExpand && item === el));
                        item.setAttribute('aria-expanded', String(shouldExpand && item === el));
                        if (item !== el) {
                            item.classList.add('is-collapsed');
                        }
                    });
                });

                // drag events on column chips
                el.querySelectorAll('.column-chip').forEach(chip => {
                    chip.addEventListener('dragstart', e => {
                        e.stopPropagation();
                        dragData = {
                            type:       'column',
                            source:     chip.dataset.source,
                            column:     chip.dataset.column,
                            colType:    chip.dataset.colType,
                            label:      chip.dataset.label,
                            occurrence: parseInt(chip.dataset.occurrence, 10) || 0,
                        };
                        e.dataTransfer.effectAllowed = 'copy';
                    });
                });
            }
        });
    }

    async function loadSavedQueries() {
        const res = await apiFetch('GET', '/api/query-builder/saved', null, 'Loading queries');
        State.savedQueries = res.data || [];
        renderSavedQueries();
    }

    async function searchSavedQueries(term = '') {
        const searchTerm = String(term ?? '').trim();
        const url = searchTerm
            ? `/api/query-builder/saved/search?query=${encodeURIComponent(searchTerm)}`
            : '/api/query-builder/saved';

        const res = await apiFetch('GET', url, null, 'Searching queries');
        State.savedQueries = res.data || [];
        renderSavedQueries();
    }

    function renderSavedQueries() {
        if (!DOM.savedQueryList) return;

        DOM.savedQueryList.innerHTML = '';

        if (!State.savedQueries.length) {
            DOM.savedQueryList.innerHTML = '<div class="saved-query-empty">No queries saved yet</div>';
            updateQueryLabel();
            updateButtons();
            return;
        }

        State.savedQueries.forEach(query => {
            const item = document.createElement('div');
            item.className = 'saved-query-item';
            item.dataset.id = query.id;
            item.dataset.userId = query.user_id ?? '';
            if (String(State.activeSavedQueryId) === String(query.id)) {
                item.classList.add('is-active');
            }

            const title = document.createElement('div');
            title.className = 'saved-query-title';
            title.textContent = query.title || 'Saved Query';

            const meta = document.createElement('div');
            meta.className = 'saved-query-meta';
            meta.innerHTML = `
                <span>${escapeHtml(query.user_name || '—')}</span>
                <span>${formatSavedQueryDate(query.created_at)}</span>
            `;

            item.append(title, meta);
            item.addEventListener('click', () => loadSavedQuery(query.id));
            DOM.savedQueryList.appendChild(item);
        });

        updateQueryLabel();
        updateButtons();
    }

    // =========================================================
    // Bind Drop Areas
    // =========================================================
    function bindDropArea(el, onDrop) {
        el.addEventListener('dragover', e => {
            e.preventDefault();
            el.classList.add('drag-over');
        });
        el.addEventListener('dragleave', () => el.classList.remove('drag-over'));
        el.addEventListener('drop', e => {
            e.preventDefault();
            el.classList.remove('drag-over');
            if (dragData) onDrop(dragData, el);
            dragData = null;
        });
    }

    // =========================================================
    // FROM zone
    // =========================================================
    function bindFromZone() {
        bindDropArea(DOM.dropFrom, (data) => {
            if (data.type !== 'source') {
                showToast('You must drop a table or view here', 'error');
                return;
            }

            State.from   = { source: data.source, label: data.label };
            State.select = [];
            State.joins  = [];
            State.conditions = [];
            State.groupIdSeq = 0;
            State.orderBy = null;

            renderFromTag();
            renderSelectTags();
            renderJoins();
            renderConditions();
            syncOrderbyControls();
            computeSourceOccurrences();
            renderSidebar();
            updateButtons();
            updateDslPreview();
        });
    }

    function renderFromTag() {
        DOM.dropFrom.innerHTML = '';

        if (!State.from) {
            DOM.dropFrom.classList.remove('has-content');
            DOM.dropFrom.innerHTML = `
                <div class="drop-placeholder">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                    <span>Main data source</span>
                </div>`;
            return;
        }

        DOM.dropFrom.classList.add('has-content');
        const tag = makeDroppedTag(State.from.source, '', State.from.label, () => {
            State.from = null;
            State.select = [];
            State.joins  = [];
            State.conditions = [];
            State.groupIdSeq = 0;
            State.orderBy = null;
            renderFromTag();
            renderSelectTags();
            renderJoins();
            renderConditions();
            syncOrderbyControls();
            computeSourceOccurrences();
            renderSidebar();
            updateButtons();
            updateDslPreview();
        });
        // For FROM, we only show the source label
        tag.querySelector('.tag-source').textContent = State.from.label;
        tag.querySelector('.tag-sep').style.display  = 'none';
        tag.querySelector('.tag-col').textContent    = '';
        DOM.dropFrom.appendChild(tag);
    }

    // =========================================================
    // SELECT zone
    // =========================================================
    function isColumnAllowedForSelect(sourceName) {
        if (!State.from) return false;

        const allowedSources = new Set([State.from.source]);
        State.joins.forEach(join => {
            if (join.source) {
                allowedSources.add(join.source);
            }
        });

        return allowedSources.has(sourceName);
    }

    function isColumnAllowedForCondition(sourceName) {
        return isColumnAllowedForSelect(sourceName);
    }

    function bindSelectZone() {
        bindDropArea(DOM.dropSelect, (data) => {
            if (!State.from) { showToast('Please set the main table (FROM) first', 'error'); return; }
            if (data.type !== 'column') { showToast('You must drop a column here', 'error'); return; }
            if (!isColumnAllowedForSelect(data.source)) {
                showToast('This column is from a table not in FROM or JOINs and cannot be dropped in the Select section.', 'error');
                return;
            }

            // Prevent duplicates
            const exists = State.select.some(s => s.source === data.source && s.column === data.column && (s.occurrence || 0) === (data.occurrence || 0));
            if (exists) { showToast('This column has already been added', 'error'); return; }

            State.select.push({ source: data.source, column: data.column, label: data.label, aggregate: null, occurrence: data.occurrence || 0 });
            renderSelectTags();
            updateDslPreview();
        });
    }

    function renderSelectTags() {
        DOM.dropSelect.innerHTML = '';

        if (!State.select.length) {
            DOM.dropSelect.classList.remove('has-content');
            DOM.dropSelect.innerHTML = `
                <div class="drop-placeholder">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/></svg>
                    <span>Selected columns</span>
                </div>`;
            return;
        }

        const hasGroupBy = State.groupBy.length > 0;

        DOM.dropSelect.classList.add('has-content');
        State.select.forEach((item, i) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'select-tag-wrap';

            const displayLabel = getSourceLabelWithOccurrence(item.source, item.occurrence || 0)
                + '.' + (item.label || item.column);

            const tag = makeDroppedTag(item.source, item.column, displayLabel, () => {
                State.select.splice(i, 1);
                renderSelectTags();
                updateDslPreview();
            });

            if (hasGroupBy || item.aggregate) {
                const aggSel = document.createElement('select');
                aggSel.className = 'select-aggregate';
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = '—';
                if (!(item.aggregate)) placeholder.selected = true;
                aggSel.appendChild(placeholder);
                const groups = [
                    { label: 'Most Used', fns: ['COUNT', 'COUNT DISTINCT', 'SUM', 'AVG', 'MIN', 'MAX', 'GROUP_CONCAT'] },
                    { label: 'Others',    fns: ['BIT_AND', 'BIT_OR', 'BIT_XOR', 'JSON_ARRAYAGG', 'JSON_OBJECTAGG', 'STD', 'STDDEV', 'STDDEV_POP', 'STDDEV_SAMP', 'VAR_POP', 'VAR_SAMP', 'VARIANCE'] },
                ];
                groups.forEach(grp => {
                    const og = document.createElement('optgroup');
                    og.label = grp.label;
                    grp.fns.forEach(fn => {
                        const opt = document.createElement('option');
                        opt.value = fn;
                        opt.textContent = fn;
                        if ((item.aggregate || '') === fn) opt.selected = true;
                        og.appendChild(opt);
                    });
                    aggSel.appendChild(og);
                });
                aggSel.addEventListener('change', () => {
                    State.select[i].aggregate = aggSel.value || null;
                    if (State.select[i].aggregate) {
                        State.groupBy = State.groupBy.filter(g => !(g.source === item.source && g.column === item.column));
                    }
                    renderSelectTags();
                    renderGroupbyTags();
                    updateGroupbyZone();
                    updateDslPreview();
                });
                wrapper.append(tag, aggSel);
            } else {
                wrapper.append(tag);
            }

            DOM.dropSelect.appendChild(wrapper);
        });

        renderOrderbyOptions();
    }

    // =========================================================
    // JOIN zone
    // =========================================================
    function bindJoinControls() {
        DOM.btnAddJoin.addEventListener('click', () => {
            if (!State.from) return;
            if (State.joins.length >= State.maxJoins) {
                showToast(`Maximum ${State.maxJoins} joins allowed`, 'error');
                return;
            }

            const id = ++State.joinIdSeq;
            State.joins.push({
                id, type: 'LEFT JOIN',
                source: null,
                on: { leftSource: null, leftCol: null, rightSource: null, rightCol: null }
            });
            renderJoins();
            updateDslPreview();
        });
    }

    function renderJoins() {
        DOM.joinList.innerHTML = '';

        State.joins.forEach((join, i) => {
            const row = Templates.joinRow.cloneNode(true);
            const rowEl = row.querySelector('.join-row');
            rowEl.dataset.index = i;

            // Join Type select
            const typeSelect = row.querySelector('.select-join-type');
            typeSelect.value = join.type;
            typeSelect.addEventListener('change', () => {
                State.joins[i].type = typeSelect.value;
                updateDslPreview();
            });

            // Drop area for join table
            const dropArea = row.querySelector('.drop-area');
            if (join.source) {
                const src = State.sources.find(s => s.name === join.source);
                dropArea.innerHTML = '';
                dropArea.classList.add('has-content');
                const tag = makeDroppedTag(join.source, '', src?.label || join.source, () => {
                    State.joins[i].source = null;
                    State.joins[i].on.rightSource = null;
                    State.joins[i].on.rightCol = null;
                    renderJoins();
                    updateDslPreview();
                });
                tag.querySelector('.tag-source').textContent = src?.label || join.source;
                tag.querySelector('.tag-sep').style.display  = 'none';
                tag.querySelector('.tag-col').textContent    = '';
                dropArea.appendChild(tag);
            }

            bindDropArea(dropArea, (data) => {
                if (data.type !== 'source') { showToast('You must place a table/view here', 'error'); return; }
                State.joins[i].source = data.source;
                renderJoins();
                updateDslPreview();
            });

            // Column selects for ON
            const leftSel  = row.querySelector('.select-join-left-col');
            const rightSel = row.querySelector('.select-join-right-col');

            populateColSelect(leftSel,  getAllAvailableColumns(i), join.on.leftSource,  join.on.leftCol);
            populateColSelect(rightSel, join.source ? [getSourceColumnsGrouped(join.source)] : [], join.on.rightSource, join.on.rightCol);

            leftSel.addEventListener('change', () => {
                const [src, col] = (leftSel.value || '').split('::');
                State.joins[i].on.leftSource = src || null;
                State.joins[i].on.leftCol    = col || null;
                updateDslPreview();
            });

            rightSel.addEventListener('change', () => {
                const [src, col] = (rightSel.value || '').split('::');
                State.joins[i].on.rightSource = src || null;
                State.joins[i].on.rightCol    = col || null;
                updateDslPreview();
            });

            // Remove
            row.querySelector('.btn-remove-row').addEventListener('click', () => {
                State.joins.splice(i, 1);
                renderJoins();
                updateDslPreview();
            });

            DOM.joinList.appendChild(row);
        });

        updateGroupbyZone();
        computeSourceOccurrences();
        renderSidebar();
    }

    function getAllAvailableColumns(upToJoinIndex) {
        const groups = [];
        if (State.from) groups.push(getSourceColumnsGrouped(State.from.source));
        State.joins.slice(0, upToJoinIndex).forEach(j => {
            if (j.source) groups.push(getSourceColumnsGrouped(j.source));
        });
        return groups;
    }

    function getSourceColumnsGrouped(sourceName) {
        const src = State.sources.find(s => s.name === sourceName);
        if (!src) return null;
        return {
            source:  sourceName,
            label:   src.label || sourceName,
            columns: src.columns.map(c => ({
                source: sourceName, column: c.name, label: c.label, colType: c.type
            })),
        };
    }

    function populateColSelect(sel, groups, selSource, selCol) {
        sel.innerHTML = '<option value="">— Select column —</option>';

        const nonEmpty = groups.filter(g => g && g.columns.length);
        if (nonEmpty.length === 0) return;

        if (nonEmpty.length === 1) {
            nonEmpty[0].columns.forEach(c => {
                const opt = document.createElement('option');
                opt.value = `${c.source}::${c.column}`;
                opt.textContent = c.label;
                if (c.source === selSource && c.column === selCol) opt.selected = true;
                sel.appendChild(opt);
            });
        } else {
            nonEmpty.forEach(group => {
                const optgroup = document.createElement('optgroup');
                optgroup.label = group.label;
                group.columns.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = `${c.source}::${c.column}`;
                    opt.textContent = c.label;
                    if (c.source === selSource && c.column === selCol) opt.selected = true;
                    optgroup.appendChild(opt);
                });
                sel.appendChild(optgroup);
            });
        }
    }

    // =========================================================
    // WHERE conditions
    // =========================================================

    // WeakMap to associate "Add Condition in group" buttons with their group object
    const groupBtnMap = new WeakMap();

    function makeNewCondition() {
        return {
            type: 'condition',
            id: ++State.condIdSeq,
            source: null, column: null, colType: null,
            operator: null, value: null,
            logic: 'AND',
            occurrence: 0,
        };
    }

    function makeNewGroup() {
        return {
            type: 'group',
            id: ++State.groupIdSeq,
            logic: 'AND',
            conditions: [makeNewCondition()]
        };
    }

    function bindConditionControls() {
        DOM.btnAddCondition.addEventListener('click', () => {
            if (!State.from) return;
            State.conditions.push(makeNewCondition());
            renderConditions();
            updateDslPreview();
        });

        DOM.btnAddGroup.addEventListener('click', () => {
            if (!State.from) return;
            State.conditions.push(makeNewGroup());
            renderConditions();
            updateDslPreview();
        });
    }

    function renderConditions() {
        DOM.conditionList.innerHTML = '';
        renderConditionItems(State.conditions, DOM.conditionList);
    }

    function renderConditionItems(items, container) {
        items.forEach((item, i) => {
            const isFirst = (i === 0);
            if (item.type === 'group') {
                renderConditionGroup(item, i, items, container, isFirst);
            } else {
                renderConditionRow(item, i, items, container, isFirst);
            }
        });
    }

    function renderConditionRow(cond, index, parentArray, container, isFirst) {
        const row = Templates.conditionRow.cloneNode(true);
        const rowEl = row.querySelector('.condition-row');

        // Logic (AND/OR) — hidden for first item in container
        const logicSel = row.querySelector('.select-logic');
        if (isFirst) {
            logicSel.classList.add('is-hidden');
        } else {
            logicSel.classList.remove('is-hidden');
            logicSel.value = cond.logic || 'AND';
            logicSel.addEventListener('change', () => {
                cond.logic = logicSel.value;
                updateDslPreview();
            });
        }

        // Drop area for column
        const dropArea = row.querySelector('.drop-area');
        if (cond.source && cond.column) {
            dropArea.innerHTML = '';
            dropArea.classList.add('has-content');
            const tag = makeDroppedTag(cond.source, cond.column, cond.label || cond.column, () => {
                cond.source   = null;
                cond.column   = null;
                cond.colType  = null;
                cond.operator = null;
                cond.value    = null;
                renderConditions();
                updateDslPreview();
            });
            dropArea.appendChild(tag);
        }

        bindDropArea(dropArea, (data) => {
            if (data.type !== 'column') { showToast('You must drop a column', 'error'); return; }
            if (!State.from) { showToast('Please set the main table (FROM) first', 'error'); return; }
            if (!isColumnAllowedForCondition(data.source)) {
                showToast('This column is from a table not in FROM or JOINs and cannot be used in the WHERE condition.', 'error');
                return;
            }
            cond.source    = data.source;
            cond.column    = data.column;
            cond.colType   = data.colType;
            cond.label     = data.label;
            cond.occurrence = data.occurrence || 0;
            cond.operator  = null;
            cond.value     = null;
            renderConditions();
            updateDslPreview();
        });

        // Operator select
        const opSel = row.querySelector('.select-operator');
        if (cond.colType && State.operators[cond.colType]) {
            opSel.innerHTML = '<option value="">— Operator —</option>';
            State.operators[cond.colType].forEach(op => {
                const opt = document.createElement('option');
                opt.value = op.value;
                opt.textContent = op.label;
                if (op.value === cond.operator) opt.selected = true;
                opSel.appendChild(opt);
            });
            opSel.addEventListener('change', () => {
                cond.operator = opSel.value || null;
                cond.value    = null;
                renderConditionValue(opSel.nextElementSibling, cond);
                updateDslPreview();
            });
        } else {
            opSel.innerHTML = '<option value="">—</option>';
            opSel.disabled = true;
        }

        // Value input
        renderConditionValue(row.querySelector('.condition-value-wrap'), cond);

        // Remove
        row.querySelector('.btn-remove-row').addEventListener('click', () => {
            const idx = parentArray.indexOf(cond);
            if (idx !== -1) parentArray.splice(idx, 1);
            renderConditions();
            updateDslPreview();
        });

        container.appendChild(row);
    }

    function renderConditionGroup(group, index, parentArray, container, isFirst) {
        const frag = Templates.conditionGroup.cloneNode(true);
        const groupEl = frag.querySelector('.condition-group');
        groupEl.dataset.groupId = group.id;

        // Logic selector
        const logicSel = frag.querySelector('.condition-group-logic');
        if (isFirst) {
            logicSel.classList.add('is-hidden');
        } else {
            logicSel.classList.remove('is-hidden');
            logicSel.value = group.logic || 'AND';
            logicSel.addEventListener('change', () => {
                group.logic = logicSel.value;
                updateDslPreview();
            });
        }

        // "Add Condition" button inside group
        const addCondBtn = frag.querySelector('.btn-add-condition-in-group');
        groupBtnMap.set(addCondBtn, group);
        addCondBtn.addEventListener('click', () => {
            if (!State.from) return;
            group.conditions.push(makeNewCondition());
            renderConditions();
            updateDslPreview();
        });

        // Remove group button
        frag.querySelector('.btn-remove-group').addEventListener('click', () => {
            const idx = parentArray.indexOf(group);
            if (idx !== -1) parentArray.splice(idx, 1);
            renderConditions();
            updateDslPreview();
        });

        // Render nested conditions
        const listEl = frag.querySelector('.condition-group-list');
        renderConditionItems(group.conditions, listEl);

        container.appendChild(frag);
    }

    function renderConditionValue(wrap, cond) {
        wrap.innerHTML = '';
        if (!cond.operator) return;

        const op      = cond.operator.toUpperCase();
        const colType = cond.colType;
        const inputType = colType === 'date' ? 'date' : colType === 'datetime' ? 'datetime-local' : colType === 'number' ? 'number' : 'text';
        const isBoolean = colType === 'boolean';
        const isSuggestable = !isBoolean && op !== 'BETWEEN' && cond.source && cond.column && (colType === 'string' || colType === 'number');

        if (op === 'BETWEEN') {
            const div = document.createElement('div');
            div.className = 'input-between';
            const from = makeInput(inputType, cond.value?.from ?? '', v => {
                if (!cond.value) cond.value = {};
                cond.value.from = v;
                updateDslPreview();
            });
            const to = makeInput(inputType, cond.value?.to ?? '', v => {
                if (!cond.value) cond.value = {};
                cond.value.to = v;
                updateDslPreview();
            });
            const sep = document.createElement('span');
            sep.textContent = 'to';
            div.append(from, sep, to);
            wrap.appendChild(div);

        } else if (op === 'IN') {
            const currentVal = Array.isArray(cond.value) ? cond.value.join(', ') : '';
            const inp = makeInput('text', currentVal, v => {
                cond.value = v.split(',').map(s => s.trim()).filter(Boolean);
                updateDslPreview();
            });
            inp.placeholder = 'Separate values with commas';
            inp.style.minWidth = '200px';

            if (isSuggestable) {
                attachSuggestions(inp, wrap, cond, true);
            }

            wrap.appendChild(inp);

        } else if (isBoolean) {
            const select = document.createElement('select');
            ['true', 'false'].forEach(val => {
                const option = document.createElement('option');
                option.value = val;
                option.textContent = val;
                if (String(cond.value) === val) {
                    option.selected = true;
                }
                select.appendChild(option);
            });
            if (cond.value === undefined || cond.value === null) {
                select.value = 'true';
                cond.value = 'true';
            }
            select.addEventListener('change', () => {
                cond.value = select.value;
                updateDslPreview();
            });
            wrap.appendChild(select);

        } else {
            const inp = makeInput(inputType, cond.value ?? '', v => {
                cond.value = v;
                updateDslPreview();
            });

            if (isSuggestable) {
                attachSuggestions(inp, wrap, cond, false);
            }

            wrap.appendChild(inp);
        }
    }

    function attachSuggestions(input, wrap, cond, isInMode) {
        let dropdown = null;
        let debounceTimer = null;
        let abortController = null;
        let activeIndex = -1;
        let currentPage = 1;
        let totalPages = 1;
        let searchTerm = '';
        const perPage = 50;

        function createDropdown() {
            closeDropdown();
            dropdown = document.createElement('div');
            dropdown.className = 'suggestion-dropdown';
            dropdown.innerHTML = '<div class="suggestion-loading">Loading...</div>';
            wrap.appendChild(dropdown);

            document.addEventListener('mousedown', onOutsideClick);
        }

        function closeDropdown() {
            if (dropdown) {
                dropdown.remove();
                dropdown = null;
            }
            document.removeEventListener('mousedown', onOutsideClick);
            activeIndex = -1;
        }

        function onOutsideClick(e) {
            if (dropdown && !wrap.contains(e.target)) {
                closeDropdown();
            }
        }

        async function fetchValues(search, page) {
            if (abortController) abortController.abort();
            abortController = new AbortController();

            const body = {
                source: cond.source,
                column: cond.column,
                page: page,
                limit: perPage,
            };
            if (search) body.search = search;

            const otherConditions = collectOtherConditions(cond);
            if (otherConditions.length) body.filters = otherConditions;

            try {
                const res = await fetch('/api/query-builder/suggested-values', {
                    method: 'POST',
                    credentials: 'include',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(body),
                    signal: abortController.signal,
                });

                if (!res.ok) return;
                const data = await res.json();
                currentPage = data.pagination.current_page;
                totalPages = data.pagination.total_pages;
                renderDropdownItems(data.values);
            } catch (e) {
                if (e.name !== 'AbortError' && dropdown) {
                    dropdown.innerHTML = '<div class="suggestion-empty">Failed to load</div>';
                }
            }
        }

        function renderDropdownItems(values) {
            if (!dropdown) return;
            dropdown.innerHTML = '';

            if (!values.length) {
                dropdown.innerHTML = '<div class="suggestion-empty">No values found</div>';
                return;
            }

            const list = document.createElement('ul');
            list.className = 'suggestion-list';
            activeIndex = -1;

            values.forEach((item, i) => {
                const li = document.createElement('li');
                li.className = 'suggestion-item';
                li.textContent = item.label;
                li.dataset.value = item.value;
                li.addEventListener('mousedown', e => {
                    e.preventDefault();
                    selectValue(item.value);
                });
                li.addEventListener('mouseenter', () => {
                    setActive(i);
                });
                list.appendChild(li);
            });

            dropdown.appendChild(list);

            if (totalPages > 1) {
                const footer = document.createElement('div');
                footer.className = 'suggestion-footer';

                const prevBtn = document.createElement('button');
                prevBtn.type = 'button';
                prevBtn.textContent = '← Prev';
                prevBtn.disabled = currentPage <= 1;
                prevBtn.addEventListener('mousedown', e => {
                    e.preventDefault();
                    e.stopPropagation();
                    if (currentPage > 1) {
                        currentPage--;
                        fetchValues(searchTerm, currentPage);
                    }
                });

                const pageInfo = document.createElement('span');
                pageInfo.textContent = `${currentPage} / ${totalPages}`;

                const nextBtn = document.createElement('button');
                nextBtn.type = 'button';
                nextBtn.textContent = 'Next →';
                nextBtn.disabled = currentPage >= totalPages;
                nextBtn.addEventListener('mousedown', e => {
                    e.preventDefault();
                    e.stopPropagation();
                    if (currentPage < totalPages) {
                        currentPage++;
                        fetchValues(searchTerm, currentPage);
                    }
                });

                footer.append(prevBtn, pageInfo, nextBtn);
                dropdown.appendChild(footer);
            }
        }

        function setActive(index) {
            if (!dropdown) return;
            const items = dropdown.querySelectorAll('.suggestion-item');
            items.forEach(el => el.classList.remove('is-active'));
            activeIndex = index;
            if (items[activeIndex]) {
                items[activeIndex].classList.add('is-active');
                items[activeIndex].scrollIntoView({ block: 'nearest' });
            }
        }

        function selectValue(value) {
            if (isInMode) {
                const current = Array.isArray(cond.value) ? [...cond.value] : [];
                if (!current.includes(value)) {
                    current.push(value);
                }
                cond.value = current;
                input.value = current.join(', ');
            } else {
                cond.value = value;
                input.value = value;
            }
            updateDslPreview();
            closeDropdown();
        }

        function onKeydown(e) {
            if (!dropdown) return;
            const items = dropdown.querySelectorAll('.suggestion-item');
            const count = items.length;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                setActive(count ? (activeIndex + 1) % count : 0);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                setActive(count ? (activeIndex - 1 + count) % count : count - 1);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeIndex >= 0 && items[activeIndex]) {
                    selectValue(items[activeIndex].dataset.value);
                }
            } else if (e.key === 'Escape') {
                closeDropdown();
            }
        }

        input.addEventListener('focus', () => {
            searchTerm = '';
            currentPage = 1;
            createDropdown();
            fetchValues('', 1);
        });

        input.addEventListener('input', () => {
            searchTerm = input.value.trim();
            currentPage = 1;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                if (dropdown) fetchValues(searchTerm, 1);
            }, 300);
        });

        input.addEventListener('keydown', onKeydown);
    }

    function collectOtherConditions(targetCond) {
        const filters = [];
        function walk(items) {
            for (const item of items) {
                if (item.type === 'group') {
                    walk(item.conditions);
                } else if (item !== targetCond && item.source && item.column && item.operator && item.value != null && item.value !== '') {
                    filters.push({
                        source:   item.source,
                        column:   item.column,
                        operator: item.operator,
                        value:    item.value,
                    });
                }
            }
        }
        walk(State.conditions);
        return filters;
    }

    function makeInput(type, value, onChange) {
        const inp = document.createElement('input');
        inp.type  = type;
        inp.value = value;
        inp.addEventListener('input', () => onChange(inp.value));
        return inp;
    }

    // =========================================================
    // GROUP BY zone
    // =========================================================
    function bindGroupbyZone() {
        bindDropArea(DOM.dropGroupby, (data) => {
            if (!State.from) { showToast('Please set the main table (FROM) first', 'error'); return; }
            if (data.type !== 'column') { showToast('You must drop a column', 'error'); return; }
            if (!isColumnAllowedForCondition(data.source)) {
                showToast('This column is from a table not in FROM or JOINs and cannot be used in GROUP BY.', 'error');
                return;
            }

            const inSelect = State.select.some(s => s.source === data.source && s.column === data.column && (s.occurrence || 0) === (data.occurrence || 0));
            if (!inSelect) {
                showToast('A column must be in the SELECT section before it can be added to GROUP BY.', 'error');
                return;
            }

            const selectItem = State.select.find(s => s.source === data.source && s.column === data.column && (s.occurrence || 0) === (data.occurrence || 0));
            if (selectItem && selectItem.aggregate) {
                showToast('Columns with an aggregate function cannot be added to GROUP BY.', 'error');
                return;
            }

            const exists = State.groupBy.some(g => g.source === data.source && g.column === data.column && (g.occurrence || 0) === (data.occurrence || 0));
            if (exists) { showToast('This column has already been added to GROUP BY', 'error'); return; }

            State.groupBy.push({ source: data.source, column: data.column, label: data.label, occurrence: data.occurrence || 0 });
            renderGroupbyTags();
            renderSelectTags();
            updateHavingZone();
            updateDslPreview();
        });
    }

    function renderGroupbyTags() {
        DOM.dropGroupby.innerHTML = '';

        if (!State.groupBy.length) {
            DOM.dropGroupby.classList.remove('has-content');
            DOM.dropGroupby.innerHTML = `
                <div class="drop-placeholder">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                    <span>Group by columns</span>
                </div>`;
            return;
        }

        DOM.dropGroupby.classList.add('has-content');
        State.groupBy.forEach((item, i) => {
            const tag = makeDroppedTag(item.source, item.column, item.label, () => {
                State.groupBy.splice(i, 1);
                State.having = State.having.filter(h => !(h.source === item.source && h.column === item.column && (h.occurrence || 0) === (item.occurrence || 0)));
                renderGroupbyTags();
                renderSelectTags();
                renderHavingConditions();
                updateHavingZone();
                updateDslPreview();
            });
            DOM.dropGroupby.appendChild(tag);
        });
    }

    function updateGroupbyZone() {
        const enabled = !!State.from;
        if (DOM.zoneGroupby) {
            DOM.zoneGroupby.classList.toggle('is-disabled', !enabled);
        }
        const hint = DOM.zoneGroupby?.querySelector('.zone-hint-groupby');
        if (hint) {
            hint.classList.toggle('is-hidden', enabled);
        }
        if (!enabled && State.groupBy.length) {
            State.groupBy = [];
            State.having = [];
            renderGroupbyTags();
            renderHavingConditions();
            updateHavingZone();
            updateDslPreview();
        }
    }

    // =========================================================
    // HAVING zone
    // =========================================================
    const HAVING_AGGREGATES = [
        'AVG', 'BIT_AND', 'BIT_OR', 'BIT_XOR',
        'COUNT', 'COUNT DISTINCT',
        'GROUP_CONCAT', 'JSON_ARRAYAGG', 'JSON_OBJECTAGG',
        'MAX', 'MIN', 'STD', 'STDDEV', 'STDDEV_POP', 'STDDEV_SAMP',
        'SUM', 'VAR_POP', 'VAR_SAMP', 'VARIANCE',
    ];
    const HAVING_OPERATORS = ['=', '!=', '>', '<', '>=', '<=', 'LIKE', 'NOT LIKE'];

    function havingColumns() {
        const cols = State.select.map(s => ({
            source: s.source,
            column: s.column,
            label: s.label || `${s.source}.${s.column}`,
            occurrence: s.occurrence || 0,
        }));
        const hasCount = State.select.some(s => s.aggregate === 'COUNT');
        if (hasCount) {
            cols.push({ source: '*', column: '*', label: 'COUNT(*)' });
        }
        return cols;
    }

    function updateHavingZone() {
        const enabled = State.groupBy.length > 0;
        if (DOM.zoneHaving) {
            DOM.zoneHaving.classList.toggle('is-disabled', !enabled);
        }
        const hint = DOM.zoneHaving?.querySelector('.zone-hint-having');
        if (hint) {
            hint.classList.toggle('is-hidden', enabled);
        }
        if (DOM.btnAddHaving) {
            DOM.btnAddHaving.style.display = enabled ? '' : 'none';
        }
    }

    function renderHavingConditions() {
        DOM.havingConditions.innerHTML = '';

        if (!State.having.length) {
            updateHavingZone();
            return;
        }

        State.having.forEach((cond, i) => {
            const row = document.createElement('div');
            row.className = 'having-row';
            const inner = document.createElement('div');
            inner.className = 'having-row-inner';

            const aggSel = document.createElement('select');
            aggSel.className = 'having-agg-sel';
            HAVING_AGGREGATES.forEach(fn => {
                const opt = document.createElement('option');
                opt.value = fn;
                opt.textContent = fn;
                if (cond.aggregate === fn) opt.selected = true;
                aggSel.appendChild(opt);
            });
            aggSel.addEventListener('change', () => {
                State.having[i].aggregate = aggSel.value;
                updateDslPreview();
            });

            const colSel = document.createElement('select');
            colSel.className = 'having-col-sel';
            havingColumns().forEach(c => {
                const opt = document.createElement('option');
                opt.value = JSON.stringify({ source: c.source, column: c.column, occurrence: c.occurrence });
                opt.textContent = c.label;
                if (cond.source === c.source && cond.column === c.column && (cond.occurrence || 0) === (c.occurrence || 0)) opt.selected = true;
                colSel.appendChild(opt);
            });
            colSel.addEventListener('change', () => {
                const parsed = JSON.parse(colSel.value);
                State.having[i].source = parsed.source;
                State.having[i].column = parsed.column;
                State.having[i].occurrence = parsed.occurrence || 0;
                updateDslPreview();
            });

            const opSel = document.createElement('select');
            opSel.className = 'having-op-sel';
            HAVING_OPERATORS.forEach(op => {
                const opt = document.createElement('option');
                opt.value = op;
                opt.textContent = op;
                if (cond.operator === op) opt.selected = true;
                opSel.appendChild(opt);
            });
            opSel.addEventListener('change', () => {
                State.having[i].operator = opSel.value;
                updateDslPreview();
            });

            const valInput = document.createElement('input');
            valInput.type = 'text';
            valInput.placeholder = 'Value';
            valInput.value = cond.value ?? '';
            valInput.addEventListener('input', () => {
                State.having[i].value = valInput.value;
                updateDslPreview();
            });

            const removeBtn = document.createElement('button');
            removeBtn.className = 'btn-remove-row';
            removeBtn.type = 'button';
            removeBtn.setAttribute('aria-label', 'Remove');
            removeBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
            removeBtn.addEventListener('click', () => {
                State.having.splice(i, 1);
                renderHavingConditions();
                updateDslPreview();
            });

            inner.append(aggSel, colSel, opSel, valInput, removeBtn);
            row.appendChild(inner);
            DOM.havingConditions.appendChild(row);
        });
    }

    function bindHavingControls() {
        DOM.btnAddHaving.addEventListener('click', () => {
            if (!State.groupBy.length) return;
            const cols = havingColumns();
            if (!cols.length) return;
            State.having.push({
                aggregate: HAVING_AGGREGATES[0],
                source: cols[0].source,
                column: cols[0].column,
                operator: HAVING_OPERATORS[0],
                value: '',
                occurrence: cols[0].occurrence || 0,
            });
            renderHavingConditions();
            updateDslPreview();
        });
    }

    // =========================================================
    // ORDER BY zone
    // =========================================================
    function renderOrderbyOptions() {
        const sel = DOM.orderbySelect;
        if (!sel) return;
        const prevVal = sel.value;
        sel.innerHTML = '<option value="">— Select —</option>';

        State.select.forEach((s, i) => {
            const opt = document.createElement('option');
            if (s.aggregate) {
                const slug = `agg_${i}`;
                opt.value = slug;
                opt.textContent = `${s.aggregate}(${s.column}) — ${getSourceLabelWithOccurrence(s.source, s.occurrence || 0)}.${s.label}`;
            } else {
                opt.value = `col_${s.source}::${s.column}::${s.occurrence || 0}`;
                opt.textContent = `${getSourceLabelWithOccurrence(s.source, s.occurrence || 0)}.${s.label}`;
            }
            sel.appendChild(opt);
        });

        if (prevVal) sel.value = prevVal;
    }

    function bindOrderbyControls() {
        DOM.orderbySelect.addEventListener('change', () => {
            const val = DOM.orderbySelect.value;
            if (!val) {
                State.orderBy = null;
                updateDslPreview();
                return;
            }

            const dir = document.querySelector('input[name="order_dir"]:checked')?.value || 'ASC';

            if (val.startsWith('agg_')) {
                const idx = parseInt(val.replace('agg_', ''), 10);
                const item = State.select[idx];
                if (item) {
                    State.orderBy = {
                        source:    item.source,
                        column:    item.column,
                        aggregate: item.aggregate,
                        direction: dir,
                        occurrence: item.occurrence || 0,
                    };
                }
            } else {
                const [, srcColOcc] = val.split('col_');
                const [source, column, occurrence] = (srcColOcc || '').split('::');
                State.orderBy = {
                    source,
                    column,
                    aggregate: null,
                    direction: dir,
                    occurrence: parseInt(occurrence, 10) || 0,
                };
            }
            updateDslPreview();
        });

        document.querySelectorAll('input[name="order_dir"]').forEach(r => {
            r.addEventListener('change', () => {
                if (State.orderBy) {
                    State.orderBy.direction = r.value;
                    updateDslPreview();
                }
            });
        });
    }

    function syncOrderbyControls() {
        if (!State.orderBy) {
            DOM.orderbySelect.value = '';
            return;
        }

        const ob = State.orderBy;
        if (ob.aggregate) {
            const idx = State.select.findIndex(s => s.source === ob.source && s.column === ob.column && s.aggregate === ob.aggregate && (s.occurrence || 0) === (ob.occurrence || 0));
            if (idx >= 0) DOM.orderbySelect.value = `agg_${idx}`;
        } else {
            DOM.orderbySelect.value = `col_${ob.source}::${ob.column}::${ob.occurrence || 0}`;
        }

        const dirRadio = document.querySelector(`input[name="order_dir"][value="${ob.direction}"]`);
        if (dirRadio) dirRadio.checked = true;
    }

    // =========================================================
    // DSL Builder
    // =========================================================

    function isValidCondition(c) {
        return c.source && c.column && c.operator &&
            c.value !== null && c.value !== '' &&
            !(c.operator === 'BETWEEN' && (!c.value?.from || !c.value?.to)) &&
            !(c.operator === 'IN' && (!Array.isArray(c.value) || !c.value.length));
    }

    function serializeConditionItems(items) {
        const result = [];
        items.forEach((item, idx) => {
            if (item.type === 'group') {
                const inner = serializeConditionItems(item.conditions);
                if (inner.length) {
                    const obj = { group: inner };
                    if (idx > 0) obj.logic = item.logic || 'AND';
                    result.push(obj);
                }
            } else if (isValidCondition(item)) {
                const obj = {
                    source:   item.source,
                    column:   item.column,
                    operator: item.operator,
                    value:    item.value,
                };
                if (item.occurrence) obj.occurrence = item.occurrence;
                if (idx > 0) obj.logic = item.logic || 'AND';
                result.push(obj);
            }
        });
        return result;
    }

    function buildDsl() {
        if (!State.from) return null;

        const dsl = { from: State.from.source };

        if (State.select.length) {
            dsl.select = State.select.map(s => {
                const item = { source: s.source, column: s.column };
                if (s.aggregate) item.aggregate = s.aggregate;
                if (s.occurrence) item.occurrence = s.occurrence;
                return item;
            });
        }

        if (State.joins.length) {
            dsl.joins = State.joins
                .filter(j => j.source && j.on.leftSource && j.on.leftCol && j.on.rightSource && j.on.rightCol)
                .map(j => ({
                    type:   j.type,
                    source: j.source,
                    on: {
                        left_source:   j.on.leftSource,
                        left_column:   j.on.leftCol,
                        right_source:  j.on.rightSource,
                        right_column:  j.on.rightCol,
                    }
                }));
        }

        if (State.conditions.length) {
            const serialized = serializeConditionItems(State.conditions);
            if (serialized.length) {
                dsl.conditions = serialized;
            }
        }

        if (State.groupBy.length) {
            dsl.group_by = State.groupBy.map(g => {
                const item = { source: g.source, column: g.column };
                if (g.occurrence) item.occurrence = g.occurrence;
                return item;
            });
        }

        if (State.having.length) {
            const validHaving = State.having.filter(h =>
                h.aggregate && h.column && h.operator && h.value !== '' && h.value !== null
            );
            if (validHaving.length) {
                dsl.having = validHaving.map(h => {
                    const item = {
                        aggregate: h.aggregate,
                        source:    h.source,
                        column:    h.column,
                        operator:  h.operator,
                        value:     h.value,
                    };
                    if (h.occurrence) item.occurrence = h.occurrence;
                    return item;
                });
            }
        }

        if (State.orderBy) {
            dsl.order_by = {
                source:    State.orderBy.source,
                column:    State.orderBy.column,
                direction: State.orderBy.direction,
            };
            if (State.orderBy.aggregate) dsl.order_by.aggregate = State.orderBy.aggregate;
            if (State.orderBy.occurrence) dsl.order_by.occurrence = State.orderBy.occurrence;
        }

        return dsl;
    }

    function updateDslPreview() {
        const dsl = buildDsl();
        DOM.dslPreview.textContent = dsl ? JSON.stringify({ query: dsl }, null, 2) : '';
    }

    function parseDslConditions(items) {
        return items.map(item => {
            if (item.group) {
                return {
                    type: 'group',
                    id: ++State.groupIdSeq,
                    logic: item.logic || 'AND',
                    conditions: parseDslConditions(item.group),
                };
            }
            return {
                type: 'condition',
                id: ++State.condIdSeq,
                source:   item.source || null,
                column:   item.column || null,
                colType:  getColumnType(item.source, item.column),
                label:    getColumnLabel(item.source, item.column),
                operator: item.operator || null,
                value:    item.value ?? null,
                logic:    item.logic || 'AND',
                occurrence: item.occurrence || 0,
            };
        });
    }

    function applyDslToState(dsl) {
        State.from = dsl.from
            ? { source: dsl.from, label: getSourceLabel(dsl.from) }
            : null;

        State.select = (dsl.select || []).map(item => ({
            source: item.source,
            column: item.column,
            label: getColumnLabel(item.source, item.column),
            aggregate: item.aggregate || null,
            occurrence: item.occurrence || 0,
        }));

        State.joins = (dsl.joins || []).map((join, index) => ({
            id: index + 1,
            type: join.type || 'LEFT JOIN',
            source: join.source || null,
            on: {
                leftSource: join.on?.left_source || null,
                leftCol: join.on?.left_column || null,
                rightSource: join.on?.right_source || null,
                rightCol: join.on?.right_column || null,
            },
        }));

        State.conditions = parseDslConditions(dsl.conditions || []);

        State.groupBy = (dsl.group_by || []).map(item => ({
            source: item.source,
            column: item.column,
            label: getColumnLabel(item.source, item.column),
            occurrence: item.occurrence || 0,
        }));

        State.having = (dsl.having || []).map(item => ({
            aggregate: item.aggregate || 'SUM',
            source:    item.source || '',
            column:    item.column || '',
            operator:  item.operator || '=',
            value:     item.value ?? '',
            occurrence: item.occurrence || 0,
        }));

        State.orderBy = dsl.order_by
            ? {
                source:    dsl.order_by.source,
                column:    dsl.order_by.column,
                aggregate: dsl.order_by.aggregate || null,
                direction: dsl.order_by.direction || 'ASC',
                occurrence: dsl.order_by.occurrence || 0,
            }
            : null;

        State.joinIdSeq = State.joins.length;
        State.condIdSeq = State.conditions.length;

        renderFromTag();
        renderSelectTags();
        renderJoins();
        renderConditions();
        renderGroupbyTags();
        renderHavingConditions();
        syncOrderbyControls();
        updateGroupbyZone();
        updateHavingZone();
        computeSourceOccurrences();
        renderSidebar();
        updateButtons();
        updateDslPreview();
    }

    async function loadSavedQuery(queryId) {
        const savedQuery = State.savedQueries.find(query => String(query.id) === String(queryId));
        if (!savedQuery || !savedQuery.query) {
            showToast('Saved query not found', 'error');
            return;
        }

        State.activeSavedQueryId = savedQuery.id;
        updateQueryUrlParam(savedQuery.id);
        applyDslToState(savedQuery.query);
        renderSavedQueries();
        updateQueryLabel();
        updateButtons();
        DOM.resultsSection.style.display = 'none';
        showToast('Query loaded', 'success');
        bindFromZone();
        // bindGlobalEvents();
    }

    // =========================================================
    // Run & Export
    // =========================================================
    function bindRunExport() {
        DOM.btnRun.addEventListener('click', async () => {
            const dsl = buildDsl();
            if (!dsl) return;

            State.results.page = 1;
            await fetchResults(dsl);
        });

        DOM.btnExport.addEventListener('click', async () => {
            const dsl = buildDsl();
            if (!dsl) return;

            if (!State.activeSavedQueryId) {
                showToast('To generate a report, please save or load a query first', 'error');
                return;
            }

            setButtonLoading(DOM.btnExport, true);
            try {
                const res = await apiFetch(
                    'POST',
                    '/api/query-builder/reports/generate',
                    { query: dsl, query_id: State.activeSavedQueryId },
                    'Generating report'
                );
                const report = normalizeReportRecord(res.data || res.report || res);

                if (!report || report.id === null || report.id === undefined) {
                    throw new Error('Invalid report response');
                }

                State.activeReportId = report.id;
                openReportModal(report, true);
                subscribeToReport(report.id);
                upsertReport(report);
                renderReports();
                showToast(res.message || 'Report queued for processing', 'success');
            } catch (e) {
                showToast(e.message || 'Error exporting to Excel', 'error');
            } finally {
                setButtonLoading(DOM.btnExport, false);
            }
        });

        DOM.btnSave.addEventListener('click', async () => {
            const dsl = buildDsl();
            if (!dsl) return;

            let trimmedTitle = '';

            if (State.activeSavedQueryId) {
                const activeQuery = State.savedQueries.find(query => String(query.id) === String(State.activeSavedQueryId));
                trimmedTitle = activeQuery?.title?.trim() || '';
            }

            if (!trimmedTitle) {
                const defaultTitle = suggestQueryTitle(dsl);
                const title = window.prompt('Enter query title', defaultTitle);
                if (title === null) return;

                trimmedTitle = title.trim();
                if (!trimmedTitle) {
                    showToast('Query title is required', 'error');
                    return;
                }
            }

            setButtonLoading(DOM.btnSave, true);
            try {
                const res = await apiFetch('POST', '/api/query-builder/save', {
                    query: dsl,
                    title: trimmedTitle,
                    query_id: State.activeSavedQueryId || null,
                }, 'Saving query');
                const savedQuery = res.data;

                if (savedQuery) {
                    State.activeSavedQueryId = savedQuery.id;
                    updateQueryUrlParam(savedQuery.id);
                    await loadSavedQueries();
                    updateQueryLabel();
                    updateButtons();
                }

                showToast(res.message || 'Query saved', 'success');
            } catch (e) {
                showToast(e.message || 'Error saving query', 'error');
            } finally {
                setButtonLoading(DOM.btnSave, false);
            }
        });

        DOM.btnReset.addEventListener('click', () => {
            State.activeSavedQueryId = null;
            resetBuilderState();
            updateQueryUrlParam(null);
            updateQueryLabel();
            updateButtons();
            DOM.resultsSection.style.display = 'none';
        });

        DOM.btnCloseResults.addEventListener('click', () => {
            DOM.resultsSection.style.display = 'none';
        });

        if (DOM.btnRefreshReports) {
            DOM.btnRefreshReports.addEventListener('click', () => loadReports());
        }

        if (DOM.btnRefreshSavedQueries) {
            DOM.btnRefreshSavedQueries.addEventListener('click', () => {
                if (DOM.savedQuerySearchInput) {
                    DOM.savedQuerySearchInput.value = '';
                }
                loadSavedQueries().catch(() => {
            showToast('Error loading saved queries', 'error');
                });
            });
        }

        if (DOM.btnSearchSavedQueries) {
            DOM.btnSearchSavedQueries.addEventListener('click', () => {
                searchSavedQueries(DOM.savedQuerySearchInput?.value || '').catch(() => {
                    showToast('Error searching saved queries', 'error');
                });
            });
        }

        if (DOM.savedQuerySearchInput) {
            DOM.savedQuerySearchInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    searchSavedQueries(DOM.savedQuerySearchInput.value).catch(() => {
                        showToast('Error searching saved queries', 'error');
                    });
                }
            });
        }

        if (DOM.btnEditTitle) {
            DOM.btnEditTitle.addEventListener('click', handleEditTitle);
        }

        if (DOM.btnDeleteQuery) {
            DOM.btnDeleteQuery.addEventListener('click', handleDeleteQuery);
        }

        if (DOM.btnSaveAs) {
            DOM.btnSaveAs.addEventListener('click', handleSaveAs);
        }
    }

    function setButtonLoading(btn, on) {
        if (!btn) return;

        if (!btn.dataset.originalHtml) {
            btn.dataset.originalHtml = btn.innerHTML;
        }

        btn.disabled = on;
        btn.innerHTML = on
            ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="request-loading-spinner"><circle cx="12" cy="12" r="9" opacity="0.25"></circle><path d="M21 12a9 9 0 0 0-9-9"></path></svg> Processing'
            : btn.dataset.originalHtml;
    }

    async function fetchResults(dsl) {
        setButtonLoading(DOM.btnRun, true);
        try {
            const res = await apiFetch('POST', '/api/query-builder/execute?time='+Date.now(), {
                query: dsl,
                page: State.results.page,
                per_page: State.results.perPage,
            }, 'Running query');

            State.results.rows = res.data || [];
            State.results.total = res.total || 0;
            State.results.page = res.page || State.results.page;
            State.results.perPage = res.per_page || State.results.perPage;
            State.results.lastPage = res.last_page || 1;
            State.results.rawSql = res.raw_sql || '';

            renderResults(State.results.rows, State.results.total);
            renderRawSql(State.results.rawSql);
            renderResultsPagination();
        } catch (e) {
            showToast(e.message || 'Error running query', 'error');
        } finally {
            setButtonLoading(DOM.btnRun, false);
        }
    }

    // =========================================================
    // Results Table
    // =========================================================
    function renderResults(rows, count) {
        DOM.resultsSection.style.display = 'flex';
        DOM.resultsCount.textContent     = `${count} rows`;
        DOM.resultsThead.innerHTML       = '';
        DOM.resultsTbody.innerHTML       = '';

        if (!rows.length) {
            DOM.resultsTbody.innerHTML = '<tr><td style="color:var(--text-muted);padding:16px">No results found</td></tr>';
            renderResultsPagination();
            return;
        }

        // Header
        const tr = document.createElement('tr');
        Object.keys(rows[0]).forEach(key => {
            const th = document.createElement('th');
            th.textContent = key;
            tr.appendChild(th);
        });
        DOM.resultsThead.appendChild(tr);

        // Rows
        const frag = document.createDocumentFragment();
        rows.forEach(row => {
            const tr = document.createElement('tr');
            Object.values(row).forEach(val => {
                const td = document.createElement('td');
                td.textContent = val === null ? '—' : val;
                tr.appendChild(td);
            });
            frag.appendChild(tr);
        });
        DOM.resultsTbody.appendChild(frag);
        renderResultsPagination();
    }

    function renderResultsPagination() {
        if (!DOM.resultsPagination) {
            return;
        }

        DOM.resultsPagination.innerHTML = '';

        if (State.results.lastPage <= 1) {
            return;
        }

        const nav = document.createElement('div');
        nav.className = 'results-pagination';

        const createButton = (label, page, disabled = false) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `btn btn-sm ${disabled ? 'btn-ghost' : 'btn-secondary'}`;
            btn.textContent = label;
            btn.disabled = disabled;
            btn.addEventListener('click', async () => {
                if (disabled || State.results.page === page) return;
                State.results.page = page;
                const dsl = buildDsl();
                if (!dsl) return;
                await fetchResults(dsl);
            });
            return btn;
        };

        nav.appendChild(createButton('« Previous', Math.max(1, State.results.page - 1), State.results.page <= 1));

        const pageInfo = document.createElement('span');
        pageInfo.className = 'results-page-info';
        pageInfo.textContent = `${State.results.page} / ${State.results.lastPage}`;
        nav.appendChild(pageInfo);

        nav.appendChild(createButton('Next »', Math.min(State.results.lastPage, State.results.page + 1), State.results.page >= State.results.lastPage));

        DOM.resultsPagination.appendChild(nav);
    }

    function renderRawSql(sql) {
        if (!DOM.rawSqlWrap) return;
        DOM.rawSqlCode.textContent = sql || '';
        DOM.rawSqlWrap.open = false;
    }

    if (DOM.btnCopyRawSql) {
        DOM.btnCopyRawSql.addEventListener('click', () => {
            const text = DOM.rawSqlCode.textContent;
            if (!text) return;

            const showDone = () => {
                DOM.btnCopyRawSql.innerHTML =
                    '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg> Copied';
                setTimeout(() => {
                    DOM.btnCopyRawSql.innerHTML =
                        '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="11" height="11" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg> Copy';
                }, 2000);
            };

            if (navigator.clipboard?.writeText) {
                navigator.clipboard.writeText(text).then(showDone).catch(() => fallbackCopyRawSql(text, showDone));
                return;
            }

            fallbackCopyRawSql(text, showDone);
        });
    }

    function fallbackCopyRawSql(text, onDone) {
        const tmp = document.createElement('textarea');
        tmp.value = text;
        tmp.setAttribute('readonly', '');
        tmp.style.position = 'fixed';
        tmp.style.left = '-9999px';
        document.body.appendChild(tmp);
        tmp.select();
        try {
            document.execCommand('copy');
            onDone();
        } catch (e) {
            showToast('Failed to copy SQL', 'error');
        } finally {
            tmp.remove();
        }
    }

    // =========================================================
    // Update Buttons
    // =========================================================
    function updateButtons() {
        const hasFrom = !!State.from;
        const hasQueryId = !!State.activeSavedQueryId;
        DOM.btnRun.disabled         = !hasFrom;
        DOM.btnSave.disabled         = !hasFrom;
        DOM.btnExport.disabled      = !hasFrom || !hasQueryId;
        DOM.btnAddJoin.disabled     = !hasFrom;
        DOM.btnAddCondition.disabled = !hasFrom;
        DOM.btnAddGroup.disabled     = !hasFrom;

        const activeQuery = hasQueryId
            ? State.savedQueries.find(q => String(q.id) === String(State.activeSavedQueryId))
            : null;
        const isOwner = activeQuery && CURRENT_USER_ID !== null && Number(activeQuery.user_id) === CURRENT_USER_ID;

        if (DOM.btnEditTitle) {
            DOM.btnEditTitle.style.display = hasQueryId ? 'inline-flex' : 'none';
            DOM.btnEditTitle.disabled = !hasQueryId || !isOwner;
        }
        if (DOM.btnDeleteQuery) {
            DOM.btnDeleteQuery.style.display = hasQueryId ? 'inline-flex' : 'none';
            DOM.btnDeleteQuery.disabled = !hasQueryId || !isOwner;
        }
        if (DOM.btnSaveAs) {
            DOM.btnSaveAs.style.display = hasQueryId && !isOwner ? 'inline-flex' : 'none';
            DOM.btnSaveAs.disabled = !hasQueryId || isOwner;
        }
    }

    function updateQueryUrlParam(queryId = State.activeSavedQueryId) {
        const url = new URL(window.location.href);

        if (queryId) {
            url.searchParams.set('query', String(queryId));
        } else {
            url.searchParams.delete('query');
        }

        window.history.replaceState({}, '', url.toString());
    }

    function copyCurrentQueryUrl() {
        const url = new URL(window.location.href);
        const copyText = url.toString();

        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(copyText)
                .then(() => showToast('Query link copied to clipboard', 'success'))
                .catch(() => fallbackCopyQueryUrl(copyText));
            return;
        }

        fallbackCopyQueryUrl(copyText);
    }

    function fallbackCopyQueryUrl(text) {
        const tmp = document.createElement('textarea');
        tmp.value = text;
        tmp.setAttribute('readonly', '');
        tmp.style.position = 'fixed';
        tmp.style.left = '-9999px';
        document.body.appendChild(tmp);
        tmp.select();

        try {
            document.execCommand('copy');
            showToast('Query link copied to clipboard', 'success');
        } catch (e) {
            showToast('Failed to copy link', 'error');
        } finally {
            tmp.remove();
        }
    }

    function updateCopyQueryButtonVisibility() {
        if (DOM.copyQueryUrlBtn) {
            DOM.copyQueryUrlBtn.style.display = State.activeSavedQueryId ? 'inline-flex' : 'none';
        }
    }

    function updateQueryLabel() {
        const activeQuery = State.activeSavedQueryId
            ? State.savedQueries.find(query => String(query.id) === String(State.activeSavedQueryId))
            : null;
        const title = activeQuery?.title?.trim();
        const label = title
            ? `query[${title}]`
            : State.activeSavedQueryId
                ? `query[${State.activeSavedQueryId}]`
                : 'Query Builder';

        if (DOM.topbarTitle) {
            DOM.topbarTitle.textContent = label;
        }

        document.title = label;
        updateCopyQueryButtonVisibility();
    }

    // =========================================================
    // Reports
    // =========================================================
    async function loadReports() {
        const res = await apiFetch('GET', '/api/query-builder/reports', null, 'Loading reports');
        const reports = extractReportList(res);
        State.reports = reports.map(normalizeReportRecord).filter(report => report && report.id !== null && report.id !== undefined);
        renderReports();
        syncActiveReport(State.activeReportId);
    }

    function extractReportList(res) {
        if (Array.isArray(res)) return res;
        if (Array.isArray(res?.data)) return res.data;
        if (Array.isArray(res?.reports)) return res.reports;
        if (Array.isArray(res?.data?.data)) return res.data.data;
        return [];
    }

    function normalizeReportRecord(report) {
        if (!report || typeof report !== 'object') return null;

        return {
            ...report,
            id: report.id ?? report.report_id ?? report.uuid ?? null,
            query_id: report.query_id ?? report.queryId ?? report.q?.id ?? null,
            query_name: report.query_name ?? report.q?.name ?? report.q?.title ?? report.q?.query_name ?? '—',
            name: report.name ?? report.user?.name ?? report.user_name ?? '—',
            filename: report.filename ?? report.file_name ?? '—',
            user_name: report.user?.name ?? report.name ?? report.user_name ?? '—',
            status: report.status ?? 'pending',
            started_at: report.started_at ?? report.startedAt ?? null,
            created_at: report.created_at ?? report.createdAt ?? null,
            completed_at: report.completed_at ?? report.completedAt ?? null,
            total_records: report.total_records ?? report.totalRecords ?? 0,
            processed_records: report.processed_records ?? report.processedRecords ?? 0,
            file_size: report.file_size ?? report.fileSize ?? null,
            message: report.message ?? report.error_message ?? report.errorMessage ?? null,
            download_count: report.download_count ?? 0,
        };
    }

    function upsertReport(reportLike) {
        const report = normalizeReportRecord(reportLike);
        if (!report || report.id === null || report.id === undefined) return;

        const index = State.reports.findIndex(item => String(item.id) === String(report.id));
        if (index >= 0) {
            State.reports[index] = { ...State.reports[index], ...report };
        } else {
            State.reports.unshift(report);
        }
    }

    function renderReports() {
        if (!DOM.reportsTbody) return;

        DOM.reportsTbody.innerHTML = '';

        if (!State.reports.length) {
            DOM.reportsTbody.innerHTML = '<tr><td colspan="7" style="padding:16px;color:var(--text-muted, #9ca3af)">No reports generated yet</td></tr>';
            return;
        }

        const frag = document.createDocumentFragment();
        State.reports.forEach(report => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(report.id)}</td>
                <td>${escapeHtml(report.name)}</td>
                <td><span class="report-status ${statusClass(report.status)}">${statusIconInline(report.status)} ${escapeHtml(report.status)}</span></td>
                <td>${escapeHtml(formatReportDate(report.created_at))}</td>
                <td>${escapeHtml(report.download_count)}</td>
            `;
            tr.addEventListener('click', () => {
                State.activeReportId = report.id;
                openReportModal(report, true);
                subscribeToReport(report.id);
            });
            frag.appendChild(tr);
        });

        DOM.reportsTbody.appendChild(frag);
    }

    function syncActiveReport(reportId) {
        if (reportId === null || reportId === undefined) return;
        const report = State.reports.find(item => String(item.id) === String(reportId));
        if (report) {
            openReportModal(report);
        }
    }

    function subscribeToReport(reportId) {
        if (!window.Echo || !reportId) return;

        // Echo adds the `private-` prefix automatically; store the base name.
        const channelName = `reports.${reportId}`;
        if (State.activeReportChannel === channelName) return;

        if (State.activeReportChannel) {
            try {
                window.Echo.leaveChannel(`private-${State.activeReportChannel}`);
            } catch (e) {
                // ignore stale channel teardown
            }
        }

        State.activeReportChannel = channelName;
        State.activeReportId = reportId;

        const handleUpdate = payload => {
            console.log('handleUpdate', payload);
            const report = normalizeReportRecord(payload?.report || payload?.data || payload);
            if (!report) return;

            upsertReport(report);
            renderReports();
            if (String(report.id) === String(State.activeReportId)) {
                openReportModal(report);
            }
        };

        // `broadcastAs()` sets the wire event name to `reports.update`; Echo
        // expects a leading dot for custom names. Keep both as a fallback.
        window.Echo.private(channelName)
            .listen('.reports.update', handleUpdate)
            .listen('reports.update', handleUpdate);
    }

    function subscribeToUserPendingCount() {
        if (!window.Echo || !CURRENT_USER_ID) return;

        const channelName = `user.${CURRENT_USER_ID}`;

        window.Echo.private(channelName)
            .listen('.pending.reports.count', payload => {
                const count = parseInt(payload?.count, 10) || 0;
                if (DOM.ongoingJobsCount) {
                    if (count > 0) {
                        DOM.ongoingJobsCount.textContent = `${count} ongoing`;
                        DOM.ongoingJobsCount.style.display = '';
                    } else {
                        DOM.ongoingJobsCount.style.display = 'none';
                    }
                }
            });
    }

    function openReportModal(reportLike, force = false) {
        const report = normalizeReportRecord(reportLike);
        if (!report) return;

        if (!force && DOM.reportModal.dataset.dismissed === 'true' && String(State.activeReportId) === String(report.id)) {
            return;
        }

        DOM.reportModal.dataset.dismissed = 'false';
        DOM.reportModal.classList.add('is-visible');
        DOM.reportModal.setAttribute('aria-hidden', 'false');

        const status = String(report.status || 'pending').toLowerCase();
        const label = reportStatusLabel(status);
        const message = report.message || reportStatusMessage(status);

        if (status === 'pending') {
            startPendingProcessingTimer();
        } else if (status === 'processing') {
            const elapsedMs = State.reportPendingTimerStart !== null
                ? Date.now() - State.reportPendingTimerStart
                : null;
            stopPendingProcessingTimer(elapsedMs);
        } else {
            clearPendingProcessingTimer();
        }

        if (DOM.reportModalStatusIcon) {
            DOM.reportModalStatusIcon.className = `report-status-icon ${status === 'pending' || status === 'processing' ? 'is-spinning' : ''}`;
            DOM.reportModalStatusIcon.innerHTML = statusIconInline(status);
        }

        if (DOM.reportModalStatusline) {
            DOM.reportModalStatusline.innerHTML = `
                <span class="report-status ${statusClass(status)}">${statusIconInline(status)} ${escapeHtml(label)}</span>
            `;
        }

        if (DOM.reportModalId) DOM.reportModalId.textContent = safeText(report.id);
        if (DOM.reportModalQueryId) DOM.reportModalQueryId.textContent = safeText(report.query_id);
        if (DOM.reportModalUserName) DOM.reportModalUserName.textContent = safeText(report.user_name);
        if (DOM.reportModalFilename) DOM.reportModalFilename.textContent = safeText(report.filename);
        if (DOM.reportModalStatus) DOM.reportModalStatus.textContent = safeText(label);
        if (DOM.reportModalTotal) DOM.reportModalTotal.textContent = safeText(report.total_records);
        if (DOM.reportModalProcessed) DOM.reportModalProcessed.textContent = safeText(report.processed_records);
        if (DOM.reportModalSize) DOM.reportModalSize.textContent = safeText(formatFileSize(report.file_size));
        if (DOM.reportModalStarted) DOM.reportModalStarted.textContent = safeText(formatReportDate(report.started_at));
        if (DOM.reportModalCompleted) DOM.reportModalCompleted.textContent = safeText(formatReportDate(report.completed_at));
        if (DOM.reportModalTimeCalculation) {
            if (status === 'processing' && State.reportPendingTimerHandle === null && State.reportPendingTimerStart === null) {
                DOM.reportModalTimeCalculation.textContent = safeText(formatDurationSeconds(Math.max(0, Math.floor((Date.now() - (report.started_at ? new Date(report.started_at).getTime() : Date.now())) / 1000))));
            } else if (status === 'completed') {
                DOM.reportModalTimeCalculation.textContent = safeText(formatReportDuration(report.started_at, report.completed_at, status));
            } else if (status !== 'pending') {
                DOM.reportModalTimeCalculation.textContent = safeText('—');
            }
        }
        if (DOM.reportModalMessage) DOM.reportModalMessage.textContent = safeText(message);
        if (DOM.reportModalDownload) {
            const isCompleted = String(status).toLowerCase() === 'completed';
            DOM.reportModalDownload.disabled = !report.id || !isCompleted;
            DOM.reportModalDownload.dataset.reportId = report.id ?? '';
            DOM.reportModalDownload.dataset.filename = report.filename ?? '';
        }
    }

    function closeReportModal() {
        clearPendingProcessingTimer();
        DOM.reportModal.classList.remove('is-visible');
        DOM.reportModal.setAttribute('aria-hidden', 'true');
        DOM.reportModal.dataset.dismissed = 'true';
    }

    function clearPendingProcessingTimer() {
        if (State.reportPendingTimerHandle) {
            clearInterval(State.reportPendingTimerHandle);
            State.reportPendingTimerHandle = null;
        }
        State.reportPendingTimerStart = null;
    }

    function startPendingProcessingTimer() {
        clearPendingProcessingTimer();
        State.reportPendingTimerStart = Date.now();
        updatePendingProcessingTimerDisplay(0);
        State.reportPendingTimerHandle = window.setInterval(() => {
            if (!State.reportPendingTimerStart) return;
            updatePendingProcessingTimerDisplay(Date.now() - State.reportPendingTimerStart);
        }, 1000);
    }

    function stopPendingProcessingTimer(elapsedMs) {
        if (State.reportPendingTimerHandle) {
            clearInterval(State.reportPendingTimerHandle);
            State.reportPendingTimerHandle = null;
        }
        if (elapsedMs !== null && elapsedMs !== undefined) {
            updatePendingProcessingTimerDisplay(elapsedMs);
        }
        State.reportPendingTimerStart = null;
    }

    function updatePendingProcessingTimerDisplay(elapsedMs) {
        if (!DOM.reportModalTimeCalculation) return;

        if (elapsedMs === null || elapsedMs === undefined) {
            DOM.reportModalTimeCalculation.textContent = '—';
            return;
        }

        DOM.reportModalTimeCalculation.textContent = formatDurationSeconds(Math.max(0, Math.floor(elapsedMs / 1000)));
    }

    function reportStatusLabel(status) {
        const map = {
            pending: 'Pending',
            processing: 'Processing',
            completed: 'Completed',
            cancelled: 'Cancelled',
        };
        return map[status] || status || '—';
    }

    function reportStatusMessage(status) {
        const map = {
            pending: 'Report has been queued and is waiting to be processed.',
            processing: 'Report is being generated.',
            completed: 'Final file is ready.',
            cancelled: 'Report generation has been stopped.',
        };
        return map[status] || '—';
    }

    function statusClass(status) {
        return `is-${String(status || 'pending').toLowerCase()}`;
    }

    function statusIconInline(status) {
        const normalized = String(status || 'pending').toLowerCase();
        if (normalized === 'completed') {
            return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>';
        }
        if (normalized === 'cancelled') {
            return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>';
        }
        return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9" opacity="0.25"></circle><path d="M21 12a9 9 0 0 0-9-9"></path></svg>';
    }

    function formatReportDate(value) {
        if (!value) return '—';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return String(value);
        return new Intl.DateTimeFormat('en-US', {
            dateStyle: 'medium',
            timeStyle: 'medium',
        }).format(date);
    }

    function formatFileSize(value) {
        if (value === null || value === undefined || value === '') return '—';
        const size = Number(value);
        if (!Number.isFinite(size)) return String(value);
        if (size < 1024) return `${size} B`;
        if (size < 1024 * 1024) return `${(size / 1024).toFixed(1)} KB`;
        return `${(size / (1024 * 1024)).toFixed(1)} MB`;
    }

    function formatReportDuration(startedAt, completedAt, status) {
        if (String(status || '').toLowerCase() !== 'completed') return '—';
        if (!startedAt || !completedAt) return '—';

        const start = new Date(startedAt);
        const end = new Date(completedAt);
        if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) return '—';

        const diffSeconds = Math.max(0, Math.floor((end.getTime() - start.getTime()) / 1000));
        return formatDurationSeconds(diffSeconds);
    }

    function formatDurationSeconds(totalSeconds) {
        const duration = Math.max(0, Number(totalSeconds) || 0);
        const units = [
            { key: 'day', seconds: 86400, label: 'day' },
            { key: 'hour', seconds: 3600, label: 'hour' },
            { key: 'minute', seconds: 60, label: 'minute' },
            { key: 'second', seconds: 1, label: 'second' },
        ];

        let remaining = duration;
        const parts = [];

        units.forEach(unit => {
            const value = unit.seconds > 1 ? Math.floor(remaining / unit.seconds) : remaining;
            if (value > 0 || (unit.key === 'second' && parts.length === 0)) {
                parts.push(`${toEnglishNumber(value)} ${unit.label}`);
            }
            remaining %= unit.seconds;
        });

        return parts.join(' ');
    }

    function toEnglishNumber(value) {
        return new Intl.NumberFormat('en-US', { useGrouping: false }).format(Number(value) || 0);
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[ch]));
    }

    function safeText(value) {
        if (value === null || value === undefined || value === '') return '—';
        return String(value);
    }

    function suggestQueryTitle(dsl) {
        const from = dsl?.from ? getSourceLabel(dsl.from) : 'Query';
        const selectCount = Array.isArray(dsl?.select) ? dsl.select.length : 0;
        const suffix = selectCount ? `(${selectCount})` : '';
        return `${from} ${suffix}`.trim();
    }

    // =========================================================
    // Helpers
    // =========================================================
    function getSourceLabel(sourceName) {
        return State.sources.find(source => source.name === sourceName)?.label || sourceName || 'Query';
    }

    function getColumnMeta(sourceName, columnName) {
        const source = State.sources.find(item => item.name === sourceName);
        return source?.columns.find(column => column.name === columnName) || null;
    }

    function getColumnLabel(sourceName, columnName) {
        return getColumnMeta(sourceName, columnName)?.label || columnName || '';
    }

    function getColumnType(sourceName, columnName) {
        return getColumnMeta(sourceName, columnName)?.type || null;
    }

    function formatSavedQueryDate(value) {
        if (!value) return 'No date';

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return value;

        return new Intl.DateTimeFormat('en-US', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(date);
    }

    function makeDroppedTag(source, column, label, onRemove) {
        const tag = Templates.droppedTag.cloneNode(true);
        const el  = tag.querySelector('.dropped-tag');

        tag.querySelector('.tag-source').textContent = source;
        tag.querySelector('.tag-col').textContent    = label || column;
        tag.querySelector('.tag-remove').addEventListener('click', onRemove);

        return tag;
    }

    function showToast(message, type = 'error') {
        const el = DOM.toast;
        el.textContent = message;
        el.className   = `toast show ${type}`;
        clearTimeout(el._timer);
        el._timer = setTimeout(() => el.classList.remove('show'), 3500);
    }

    async function apiFetch(method, url, body = null, loadingLabel = 'Processing') {
        const opts = {
            method,
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept':       'application/json',
            },
        };
        if (body) opts.body = JSON.stringify(body);

        beginRequestLoading(loadingLabel);
        try {
            const res = await fetch(url, opts);

            if (!res.ok) {
                const err = await res.json().catch(() => ({}));
                throw new Error(err.message || `HTTP ${res.status}`);
            }

            return await res.json();
        } finally {
            endRequestLoading();
        }
    }

    async function downloadFile(url, body) {
        beginRequestLoading('Downloading file');
        try {
            const res = await fetch(url, {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify(body),
            });

            if (!res.ok) {
                const err = await res.json().catch(() => ({}));
                throw new Error(err.message || `HTTP ${res.status}`);
            }

            const blob     = await res.blob();
            const blobUrl  = URL.createObjectURL(blob);
            const a        = document.createElement('a');
            a.href         = blobUrl;
            a.download     = `query_result_${Date.now()}.xlsx`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(blobUrl);
        } finally {
            endRequestLoading();
        }
    }

    async function downloadReport(reportId, filename) {
        beginRequestLoading('Downloading file');
        try {
            const res = await fetch(`/api/query-builder/reports/${encodeURIComponent(reportId)}/download`, {
                method: 'GET',
                credentials: 'include',
                headers: {
                    'Accept': 'application/octet-stream,application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });

            if (!res.ok) {
                const errText = await res.text().catch(() => '');
                let message = `HTTP ${res.status}`;
                try {
                    const errJson = JSON.parse(errText);
                    message = errJson.message || message;
                } catch (e) {
                    if (errText) message = errText;
                }
                throw new Error(message);
            }

            const blob = await res.blob();
            const blobUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = blobUrl;
            a.download = filename || `report_${reportId}`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(blobUrl);
        } finally {
            endRequestLoading();
        }
    }

    function beginRequestLoading(message = 'Processing') {
        State.requestLoadingCount += 1;
        if (DOM.requestLoadingText) {
            DOM.requestLoadingText.textContent = message;
        }
        if (DOM.requestLoadingOverlay) {
            DOM.requestLoadingOverlay.classList.add('is-visible');
            DOM.requestLoadingOverlay.setAttribute('aria-hidden', 'false');
        }
    }

    function endRequestLoading() {
        State.requestLoadingCount = Math.max(0, State.requestLoadingCount - 1);
        if (State.requestLoadingCount > 0) return;
        if (DOM.requestLoadingOverlay) {
            DOM.requestLoadingOverlay.classList.remove('is-visible');
            DOM.requestLoadingOverlay.setAttribute('aria-hidden', 'true');
        }
    }

    // =========================================================
    // Edit Title / Delete / Save As
    // =========================================================
    async function handleEditTitle() {
        if (!State.activeSavedQueryId) return;

        const activeQuery = State.savedQueries.find(q => String(q.id) === String(State.activeSavedQueryId));
        if (!activeQuery) return;

        const defaultTitle = activeQuery.title || '';
        const newTitle = window.prompt('Enter new query title', defaultTitle);
        if (newTitle === null) return;

        const trimmed = newTitle.trim();
        if (!trimmed) {
            showToast('Query title is required', 'error');
            return;
        }

        setButtonLoading(DOM.btnEditTitle, true);
        try {
            const res = await apiFetch('PUT', `/api/query-builder/saved/${State.activeSavedQueryId}/title`, {
                title: trimmed,
            }, 'Updating title');

            const idx = State.savedQueries.findIndex(q => String(q.id) === String(State.activeSavedQueryId));
            if (idx >= 0) {
                State.savedQueries[idx].title = trimmed;
            }

            renderSavedQueries();
            updateQueryLabel();
            showToast(res.message || 'Title updated', 'success');
        } catch (e) {
            showToast(e.message || 'Error updating title', 'error');
        } finally {
            setButtonLoading(DOM.btnEditTitle, false);
        }
    }

    async function handleDeleteQuery() {
        if (!State.activeSavedQueryId) return;

        const activeQuery = State.savedQueries.find(q => String(q.id) === String(State.activeSavedQueryId));
        if (!activeQuery) return;

        const confirmed = window.confirm(`Delete query "${activeQuery.title || 'Untitled'}"? This cannot be undone.`);
        if (!confirmed) return;

        setButtonLoading(DOM.btnDeleteQuery, true);
        try {
            await apiFetch('DELETE', `/api/query-builder/saved/${State.activeSavedQueryId}`, null, 'Deleting query');

            State.savedQueries = State.savedQueries.filter(q => String(q.id) !== String(State.activeSavedQueryId));
            State.activeSavedQueryId = null;

            resetBuilderState();
            await loadSavedQueries();
            updateQueryLabel();
            updateButtons();
            updateQueryUrlParam(null);
            DOM.resultsSection.style.display = 'none';
            showToast('Query deleted', 'success');
        } catch (e) {
            showToast(e.message || 'Error deleting query', 'error');
        } finally {
            setButtonLoading(DOM.btnDeleteQuery, false);
        }
    }

    async function handleSaveAs() {
        if (!State.activeSavedQueryId) return;

        const dsl = buildDsl();
        if (!dsl) return;

        const activeQuery = State.savedQueries.find(q => String(q.id) === String(State.activeSavedQueryId));
        const defaultTitle = activeQuery?.title ? `${activeQuery.title} (copy)` : suggestQueryTitle(dsl);

        const newTitle = window.prompt('Enter title for the copy', defaultTitle);
        if (newTitle === null) return;

        const trimmed = newTitle.trim();
        if (!trimmed) {
            showToast('Query title is required', 'error');
            return;
        }

        setButtonLoading(DOM.btnSaveAs, true);
        try {
            const res = await apiFetch('POST', '/api/query-builder/save', {
                query: dsl,
                title: trimmed,
                query_id: null,
            }, 'Saving copy');

            const savedQuery = res.data;
            if (savedQuery) {
                State.activeSavedQueryId = savedQuery.id;
                updateQueryUrlParam(savedQuery.id);
                await loadSavedQueries();
                updateQueryLabel();
                updateButtons();
            }

            showToast(res.message || 'Query saved as copy', 'success');
        } catch (e) {
            showToast(e.message || 'Error saving query', 'error');
        } finally {
            setButtonLoading(DOM.btnSaveAs, false);
        }
    }

    function resetBuilderState() {
        Object.assign(State, {
            from: null, select: [], joins: [], conditions: [], groupBy: [], having: [], orderBy: null,
            joinIdSeq: 0, condIdSeq: 0, groupIdSeq: 0,
        });
        renderFromTag();
        renderSelectTags();
        renderJoins();
        renderConditions();
        renderGroupbyTags();
        renderHavingConditions();
        syncOrderbyControls();
        updateGroupbyZone();
        updateHavingZone();
        computeSourceOccurrences();
        renderSidebar();
        updateDslPreview();
    }

    // =========================================================
    // Source Column Search
    // =========================================================
    function bindSourceSearch() {
        if (!DOM.sourceSearchInput) return;

        DOM.sourceSearchInput.addEventListener('input', () => {
            const term = DOM.sourceSearchInput.value.trim().toLowerCase();
            const chips = DOM.sourceList.querySelectorAll('.column-chip');

            chips.forEach(chip => {
                const label = (chip.dataset.label || chip.querySelector('.col-label')?.textContent || '').toLowerCase();
                const colName = (chip.dataset.column || '').toLowerCase();

                chip.classList.remove('is-search-match', 'is-search-hidden');

                if (!term) return;

                if (label.includes(term) || colName.includes(term)) {
                    chip.classList.add('is-search-match');
                } else {
                    chip.classList.add('is-search-hidden');
                }
            });
        });
    }

    // =========================================================
    // Global Events
    // =========================================================
    function bindGlobalEvents() {
        bindFromZone();
        bindSelectZone();
        bindJoinControls();
        bindConditionControls();
        bindGroupbyZone();
        bindHavingControls();
        bindOrderbyControls();
        bindRunExport();
        bindSidebarTabs();
        bindSourceSearch();
        updateGroupbyZone();
        updateHavingZone();

        if (DOM.copyQueryUrlBtn) {
            DOM.copyQueryUrlBtn.addEventListener('click', copyCurrentQueryUrl);
        }

        if (DOM.reportModalClose) {
            DOM.reportModalClose.addEventListener('click', closeReportModal);
        }

        if (DOM.reportModalDownload) {
            DOM.reportModalDownload.addEventListener('click', async () => {
                const reportId = DOM.reportModalDownload.dataset.reportId;
                if (!reportId) return;

                try {
                    await downloadReport(reportId, DOM.reportModalDownload.dataset.filename || `report_${reportId}.xlsx`);
                } catch (e) {
                    showToast(e.message || 'Error downloading file', 'error');
                }
            });
        }

        if (DOM.reportModal) {
            DOM.reportModal.addEventListener('click', event => {
                if (event.target === DOM.reportModal) {
                    closeReportModal();
                }
            });
        }

        // Prevent drop on document
        document.addEventListener('dragover', e => e.preventDefault());
        document.addEventListener('drop',     e => e.preventDefault());
    }

    function bindSidebarTabs() {
        const tabs = document.querySelectorAll('[data-sidebar-tab]');
        const panels = document.querySelectorAll('[data-sidebar-panel]');

        const activate = tabName => {

            tabs.forEach(tab => {
                const active = tab.dataset.sidebarTab === tabName;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            panels.forEach(panel => {
                panel.classList.toggle('is-active', panel.dataset.sidebarPanel === tabName);
            });

            if (tabName === 'reports') {
                loadReports().catch(() => {
            showToast('Error loading reports', 'error');
                });
            }
        };

        tabs.forEach(tab => {
            tab.addEventListener('click', () => activate(tab.dataset.sidebarTab));
        });
    }

    // =========================================================
    // Bootstrap
    // =========================================================
    document.addEventListener('DOMContentLoaded', init);

})();
