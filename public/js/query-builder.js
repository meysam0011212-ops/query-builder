/**
 * Query Builder — Frontend JS
 * =========================================================
 * معماری: ماژول‌محور با State مرکزی
 * هیچ وابستگی خارجی ندارد (Vanilla JS خالص)
 */

(() => {
    'use strict';

    // =========================================================
    // State مرکزی
    // =========================================================
    const State = {
        sources:    [],       // سورس‌های دریافتی از سرور
        operators:  {},       // عملگرها به تفکیک نوع
        joinTypes:  [],
        maxJoins:   3,
        savedQueries: [],
        activeSavedQueryId: null,

        from:       null,     // { source, label }
        select:     [],       // [{ source, column, label }]
        joins:      [],       // [{ id, type, source, on: { leftSource, leftCol, rightSource, rightCol } }]
        conditions: [],       // [{ id, source, column, colType, operator, value, logic }]
        orderBy:    null,     // { source, column, label, direction }

        joinIdSeq:  0,
        condIdSeq:  0,
    };

    // =========================================================
    // DOM References
    // =========================================================
    const $ = id => document.getElementById(id);

    const DOM = {
        sourceList:       $('source-list'),
        savedQueryList:   $('saved-query-list'),
        dropFrom:         $('drop-from'),
        dropSelect:       $('drop-select'),
        dropOrderby:      $('drop-orderby'),
        orderbyControls:  $('orderby-controls'),
        joinList:         $('join-list'),
        conditionList:    $('condition-list'),
        btnAddJoin:       $('btn-add-join'),
        btnAddCondition:  $('btn-add-condition'),
        btnRun:           $('btn-run'),
        btnSave:           $('btn-save'),
        btnExport:        $('btn-export'),
        btnReset:         $('btn-reset'),
        btnCloseResults:  $('btn-close-results'),
        dslPreview:       $('dsl-preview'),
        resultsSection:   $('results-section'),
        resultsThead:     $('results-thead'),
        resultsTbody:     $('results-tbody'),
        resultsCount:     $('results-count'),
        toast:            $('toast'),
        resultsPagination: $('results-pagination'),
    };

    // =========================================================
    // Pagination state
    State.results = {
        rows: [],
        total: 0,
        page: 1,
        perPage: 500,
        lastPage: 1,
    };

    // =========================================================
    // Templates
    // =========================================================
    const Templates = {
        sourceCard:    document.getElementById('tpl-source-card').content,
        columnChip:    document.getElementById('tpl-column-chip').content,
        droppedTag:    document.getElementById('tpl-dropped-tag').content,
        joinRow:       document.getElementById('tpl-join-row').content,
        conditionRow:  document.getElementById('tpl-condition-row').content,
    };

    // =========================================================
    // Drag state (داده در حال حرکت)
    // =========================================================
    let dragData = null; // { type: 'source'|'column', source, column?, label?, colType? }

    // =========================================================
    // Init
    // =========================================================
    async function init() {
        try {
            const res  = await apiFetch('GET', '/api/query-builder/sources');
            State.sources   = res.sources;
            State.operators = res.metadata.operators;
            State.joinTypes = res.metadata.join_types;
            State.maxJoins  = res.metadata.max_joins;
            renderSidebar();
        } catch (e) {
            showToast('خطا در دریافت منابع داده', 'error');
        }

        await loadSavedQueries().catch(() => {
            showToast('خطا در دریافت کوئری‌های ذخیره‌شده', 'error');
        });

        bindGlobalEvents();
    }

    // =========================================================
    // Render Sidebar
    // =========================================================
    function renderSidebar() {
        DOM.sourceList.innerHTML = '';

        State.sources.forEach(src => {
            const card = Templates.sourceCard.cloneNode(true);

            const el = card.querySelector('.source-card');
            el.dataset.source = src.name;

            card.querySelector('.source-type-badge').textContent = src.type;
            card.querySelector('.source-card-label').textContent  = src.label;

            const colsWrap = card.querySelector('.source-card-columns');
            src.columns.forEach(col => {
                const chip = Templates.columnChip.cloneNode(true);
                const chipEl = chip.querySelector('.column-chip');
                chipEl.dataset.source  = src.name;
                chipEl.dataset.column  = col.name;
                chipEl.dataset.colType = col.type;
                chipEl.dataset.label   = col.label;
                chip.querySelector('.col-type-dot').dataset.type = col.type;
                chip.querySelector('.col-label').textContent     = col.label;
                colsWrap.appendChild(chip);
            });

            DOM.sourceList.appendChild(card);

            // drag events روی source card
            el.addEventListener('dragstart', e => {
                dragData = { type: 'source', source: src.name, label: src.label };
                e.dataTransfer.effectAllowed = 'copy';
            });

            // extend the height
            el.addEventListener('click', e => {
                e.currentTarget.classList.toggle('overflow-visible');
            });

            // drag events روی column chips
            el.querySelectorAll('.column-chip').forEach(chip => {
                chip.addEventListener('dragstart', e => {
                    e.stopPropagation();
                    dragData = {
                        type:    'column',
                        source:  chip.dataset.source,
                        column:  chip.dataset.column,
                        colType: chip.dataset.colType,
                        label:   chip.dataset.label,
                    };
                    e.dataTransfer.effectAllowed = 'copy';
                });
            });
        });
    }

    async function loadSavedQueries() {
        const res = await apiFetch('GET', '/api/query-builder/saved');
        State.savedQueries = res.data || [];
        renderSavedQueries();
    }

    function renderSavedQueries() {
        if (!DOM.savedQueryList) return;

        DOM.savedQueryList.innerHTML = '';

        if (!State.savedQueries.length) {
            DOM.savedQueryList.innerHTML = '<div class="saved-query-empty">هنوز کوئری ذخیره نشده است</div>';
            return;
        }

        State.savedQueries.forEach(query => {
            const item = document.createElement('div');
            item.className = 'saved-query-item';
            item.dataset.id = query.id;
            if (String(State.activeSavedQueryId) === String(query.id)) {
                item.classList.add('is-active');
            }

            const title = document.createElement('div');
            title.className = 'saved-query-title';
            title.textContent = query.title || 'کوئری ذخیره‌شده';

            const meta = document.createElement('div');
            meta.className = 'saved-query-meta';
            meta.innerHTML = `
                <span>${formatSavedQueryDate(query.created_at)}</span>
                <span>بارگذاری</span>
            `;

            item.append(title, meta);
            item.addEventListener('click', () => loadSavedQuery(query.id));
            DOM.savedQueryList.appendChild(item);
        });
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
                showToast('اینجا باید یک جدول یا ویو رها کنید', 'error');
                return;
            }

            State.from   = { source: data.source, label: data.label };
            State.select = [];
            State.joins  = [];
            State.conditions = [];
            State.orderBy = null;

            renderFromTag();
            renderSelectTags();
            renderJoins();
            renderConditions();
            renderOrderbyTag();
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
                    <span>منبع داده اصلی</span>
                </div>`;
            return;
        }

        DOM.dropFrom.classList.add('has-content');
        const tag = makeDroppedTag(State.from.source, '', State.from.label, () => {
            State.from = null;
            State.select = [];
            State.joins  = [];
            State.conditions = [];
            State.orderBy = null;
            renderFromTag();
            renderSelectTags();
            renderJoins();
            renderConditions();
            renderOrderbyTag();
            updateButtons();
            updateDslPreview();
        });
        // برای FROM فقط source label نشان می‌دهیم
        tag.querySelector('.tag-source').textContent = State.from.label;
        tag.querySelector('.tag-sep').style.display  = 'none';
        tag.querySelector('.tag-col').textContent    = '';
        DOM.dropFrom.appendChild(tag);
    }

    // =========================================================
    // SELECT zone
    // =========================================================
    function bindSelectZone() {
        bindDropArea(DOM.dropSelect, (data) => {
            if (!State.from) { showToast('ابتدا جدول اصلی (FROM) را تعیین کنید', 'error'); return; }
            if (data.type !== 'column') { showToast('اینجا باید ستون رها کنید', 'error'); return; }

            // جلوگیری از تکرار
            const exists = State.select.some(s => s.source === data.source && s.column === data.column);
            if (exists) { showToast('این ستون قبلاً اضافه شده', 'error'); return; }

            State.select.push({ source: data.source, column: data.column, label: data.label });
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
                    <span>ستون‌های انتخابی</span>
                </div>`;
            return;
        }

        DOM.dropSelect.classList.add('has-content');
        State.select.forEach((item, i) => {
            const tag = makeDroppedTag(item.source, item.column, item.label, () => {
                State.select.splice(i, 1);
                renderSelectTags();
                updateDslPreview();
            });
            DOM.dropSelect.appendChild(tag);
        });
    }

    // =========================================================
    // JOIN zone
    // =========================================================
    function bindJoinControls() {
        DOM.btnAddJoin.addEventListener('click', () => {
            if (!State.from) return;
            if (State.joins.length >= State.maxJoins) {
                showToast(`حداکثر ${State.maxJoins} join مجاز است`, 'error');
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

            // Drop area برای جدول join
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
                if (data.type !== 'source') { showToast('باید جدول/ویو رها کنید', 'error'); return; }
                State.joins[i].source = data.source;
                renderJoins();
                updateDslPreview();
            });

            // Column selects برای ON
            const leftSel  = row.querySelector('.select-join-left-col');
            const rightSel = row.querySelector('.select-join-right-col');

            populateColSelect(leftSel,  getAllAvailableColumns(i), join.on.leftSource,  join.on.leftCol);
            populateColSelect(rightSel, join.source ? getSourceColumns(join.source) : [], join.on.rightSource, join.on.rightCol);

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
    }

    function getAllAvailableColumns(upToJoinIndex) {
        const cols = [];
        if (State.from) cols.push(...getSourceColumns(State.from.source));
        State.joins.slice(0, upToJoinIndex).forEach(j => {
            if (j.source) cols.push(...getSourceColumns(j.source));
        });
        return cols;
    }

    function getSourceColumns(sourceName) {
        const src = State.sources.find(s => s.name === sourceName);
        if (!src) return [];
        return src.columns.map(c => ({
            source: sourceName, column: c.name, label: c.label, colType: c.type
        }));
    }

    function populateColSelect(sel, cols, selSource, selCol) {
        sel.innerHTML = '<option value="">— انتخاب ستون —</option>';
        cols.forEach(c => {
            const opt = document.createElement('option');
            opt.value = `${c.source}::${c.column}`;
            opt.textContent = `${c.label}`;
            if (c.source === selSource && c.column === selCol) opt.selected = true;
            sel.appendChild(opt);
        });
    }

    // =========================================================
    // WHERE conditions
    // =========================================================
    function bindConditionControls() {
        DOM.btnAddCondition.addEventListener('click', () => {
            if (!State.from) return;

            const id = ++State.condIdSeq;
            State.conditions.push({
                id, source: null, column: null, colType: null,
                operator: null, value: null,
                logic: 'AND'
            });
            renderConditions();
            updateDslPreview();
        });
    }

    function renderConditions() {
        DOM.conditionList.innerHTML = '';

        console.log('renderConditions INIT');
        console.log('State.conditions', State.conditions);

        State.conditions.forEach((cond, i) => {
            console.log('renderConditions', cond, i);
            const row = Templates.conditionRow.cloneNode(true);
            const rowEl = row.querySelector('.condition-row');
            rowEl.dataset.index = i;

            // Logic (AND/OR) — فقط از شرط دوم به بعد
            const logicSel = row.querySelector('.select-logic');
            if (i > 0) {
                logicSel.style.display = '';
                logicSel.value = cond.logic || 'AND';
                logicSel.addEventListener('change', () => {
                    State.conditions[i].logic = logicSel.value;
                    updateDslPreview();
                });
            }

            // Drop area برای ستون
            const dropArea = row.querySelector('.drop-area');
            if (cond.source && cond.column) {
                dropArea.innerHTML = '';
                dropArea.classList.add('has-content');
                const tag = makeDroppedTag(cond.source, cond.column, cond.label || cond.column, () => {
                    State.conditions[i].source   = null;
                    State.conditions[i].column   = null;
                    State.conditions[i].colType  = null;
                    State.conditions[i].operator = null;
                    State.conditions[i].value    = null;
                    renderConditions();
                    updateDslPreview();
                });
                dropArea.appendChild(tag);
            }

            bindDropArea(dropArea, (data) => {
                if (data.type !== 'column') { showToast('باید ستون رها کنید', 'error'); return; }
                State.conditions[i].source   = data.source;
                State.conditions[i].column   = data.column;
                State.conditions[i].colType  = data.colType;
                State.conditions[i].label    = data.label;
                State.conditions[i].operator = null;
                State.conditions[i].value    = null;
                renderConditions();
                updateDslPreview();
            });

            // Operator select
            const opSel = row.querySelector('.select-operator');
            if (cond.colType && State.operators[cond.colType]) {
                opSel.innerHTML = '<option value="">— عملگر —</option>';
                State.operators[cond.colType].forEach(op => {
                    const opt = document.createElement('option');
                    opt.value = op.value;
                    opt.textContent = op.label;
                    if (op.value === cond.operator) opt.selected = true;
                    opSel.appendChild(opt);
                });
                console.log('0000', row, row.querySelector('.condition-value-wrap'));
                opSel.addEventListener('change', () => {
                    State.conditions[i].operator = opSel.value || null;
                    State.conditions[i].value    = null;
                    // TODO: change opSel.nextElementSibling if the position of the el changes
                    renderConditionValue(opSel.nextElementSibling, i);
                    updateDslPreview();
                });
            } else {
                opSel.innerHTML = '<option value="">—</option>';
                opSel.disabled = true;
            }

            console.log('2222', row, row.querySelector('.condition-value-wrap'));
            // Value input
            renderConditionValue(row.querySelector('.condition-value-wrap'), i);

            // Remove
            row.querySelector('.btn-remove-row').addEventListener('click', () => {
                State.conditions.splice(i, 1);
                renderConditions();
                updateDslPreview();
            });

            DOM.conditionList.appendChild(row);
        });
    }

    function renderConditionValue(wrap, i) {
        console.log('wrap', wrap, i);
        wrap.innerHTML = '';
        const cond = State.conditions[i];
        console.log('cond', cond);
        if (!cond.operator) return;

        const op      = cond.operator.toUpperCase();
        const colType = cond.colType;
        const inputType = colType === 'date' ? 'date' : colType === 'number' ? 'number' : 'text';
        const isBoolean = colType === 'boolean';

        console.log('inputType', inputType);

        if (op === 'BETWEEN') {
            const div = document.createElement('div');
            div.className = 'input-between';
            const from = makeInput(inputType, cond.value?.from ?? '', v => {
                if (!State.conditions[i].value) State.conditions[i].value = {};
                State.conditions[i].value.from = v;
                updateDslPreview();
            });
            const to = makeInput(inputType, cond.value?.to ?? '', v => {
                if (!State.conditions[i].value) State.conditions[i].value = {};
                State.conditions[i].value.to = v;
                updateDslPreview();
            });
            const sep = document.createElement('span');
            sep.textContent = 'تا';
            div.append(from, sep, to);
            wrap.appendChild(div);

        } else if (op === 'IN') {
            const inp = makeInput('text', Array.isArray(cond.value) ? cond.value.join(', ') : '', v => {
                State.conditions[i].value = v.split(',').map(s => s.trim()).filter(Boolean);
                updateDslPreview();
            });
            inp.placeholder = 'مقادیر را با کاما جدا کنید';
            inp.style.minWidth = '200px';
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
                State.conditions[i].value = 'true';
            }
            select.addEventListener('change', () => {
                State.conditions[i].value = select.value;
                updateDslPreview();
            });
            wrap.appendChild(select);

        } else {
            const inp = makeInput(inputType, cond.value ?? '', v => {
                State.conditions[i].value = v;
                updateDslPreview();
            });
            wrap.appendChild(inp);
        }
    }

    function makeInput(type, value, onChange) {
        const inp = document.createElement('input');
        inp.type  = type;
        inp.value = value;
        inp.addEventListener('input', () => onChange(inp.value));
        return inp;
    }

    // =========================================================
    // ORDER BY zone
    // =========================================================
    function bindOrderbyZone() {
        bindDropArea(DOM.dropOrderby, (data) => {
            if (!State.from) { showToast('ابتدا جدول اصلی (FROM) را تعیین کنید', 'error'); return; }
            if (data.type !== 'column') { showToast('باید ستون رها کنید', 'error'); return; }

            State.orderBy = {
                source: data.source, column: data.column,
                label: data.label,
                direction: document.querySelector('input[name="order_dir"]:checked')?.value || 'ASC'
            };
            renderOrderbyTag();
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

    function renderOrderbyTag() {
        DOM.dropOrderby.innerHTML = '';

        if (!State.orderBy) {
            DOM.dropOrderby.classList.remove('has-content');
            DOM.dropOrderby.innerHTML = `
                <div class="drop-placeholder">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
                    <span>مرتب‌سازی</span>
                </div>`;
            DOM.orderbyControls.style.display = 'none';
            return;
        }

        DOM.dropOrderby.classList.add('has-content');
        const tag = makeDroppedTag(State.orderBy.source, State.orderBy.column, State.orderBy.label, () => {
            State.orderBy = null;
            renderOrderbyTag();
            updateDslPreview();
        });
        DOM.dropOrderby.appendChild(tag);
        DOM.orderbyControls.style.display = 'flex';
    }

    // =========================================================
    // DSL Builder
    // =========================================================
    function buildDsl() {
        if (!State.from) return null;

        const dsl = { from: State.from.source };

        if (State.select.length) {
            dsl.select = State.select.map(s => ({ source: s.source, column: s.column }));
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
            const validConds = State.conditions.filter(c =>
                c.source && c.column && c.operator &&
                c.value !== null && c.value !== '' &&
                !(c.operator === 'BETWEEN' && (!c.value?.from || !c.value?.to)) &&
                !(c.operator === 'IN' && (!Array.isArray(c.value) || !c.value.length))
            );
            if (validConds.length) {
                dsl.conditions = validConds.map((c, idx) => ({
                    ...(idx > 0 ? { logic: c.logic } : {}),
                    source:   c.source,
                    column:   c.column,
                    operator: c.operator,
                    value:    c.value,
                }));
            }
        }

        if (State.orderBy) {
            dsl.order_by = {
                source:    State.orderBy.source,
                column:    State.orderBy.column,
                direction: State.orderBy.direction,
            };
        }

        return dsl;
    }

    function updateDslPreview() {
        const dsl = buildDsl();
        DOM.dslPreview.textContent = dsl ? JSON.stringify({ query: dsl }, null, 2) : '';
    }

    function applyDslToState(dsl) {
        State.from = dsl.from
            ? { source: dsl.from, label: getSourceLabel(dsl.from) }
            : null;

        State.select = (dsl.select || []).map(item => ({
            source: item.source,
            column: item.column,
            label: getColumnLabel(item.source, item.column),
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

        State.conditions = (dsl.conditions || []).map((cond, index) => ({
            id: index + 1,
            source: cond.source || null,
            column: cond.column || null,
            colType: getColumnType(cond.source, cond.column),
            label: getColumnLabel(cond.source, cond.column),
            operator: cond.operator || null,
            value: cond.value ?? null,
            logic: cond.logic || 'AND',
        }));

        State.orderBy = dsl.order_by
            ? {
                source: dsl.order_by.source,
                column: dsl.order_by.column,
                label: getColumnLabel(dsl.order_by.source, dsl.order_by.column),
                direction: dsl.order_by.direction || 'ASC',
            }
            : null;

        State.joinIdSeq = State.joins.length;
        State.condIdSeq = State.conditions.length;

        renderFromTag();
        renderSelectTags();
        renderJoins();
        renderConditions();
        renderOrderbyTag();
        updateButtons();
        updateDslPreview();
    }

    async function loadSavedQuery(queryId) {
        const savedQuery = State.savedQueries.find(query => String(query.id) === String(queryId));
        if (!savedQuery || !savedQuery.query) {
            showToast('کوئری ذخیره‌شده پیدا نشد', 'error');
            return;
        }

        State.activeSavedQueryId = savedQuery.id;
        applyDslToState(savedQuery.query);
        renderSavedQueries();
        DOM.resultsSection.style.display = 'none';
        showToast('کوئری بارگذاری شد', 'success');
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

            setLoading(true, 'export');
            try {
                const res = await apiFetch('POST', '/api/query-builder/export?t='+Date.now(), { query: dsl });

                showToast(res.message || 'درخواست ثبت شد', 'success');
            } catch (e) {
                showToast(e.message || 'خطا در خروجی Excel', 'error');
            } finally {
                setLoading(false, 'export');
            }
        });

        DOM.btnSave.addEventListener('click', async () => {
            const dsl = buildDsl();
            if (!dsl) return;

            setLoading(true, 'save');
            try {
                const res = await apiFetch('POST', '/api/query-builder/save', { query: dsl });
                const savedQuery = res.data;

                if (savedQuery) {
                    State.savedQueries = [
                        savedQuery,
                        ...State.savedQueries.filter(query => String(query.id) !== String(savedQuery.id)),
                    ];
                    State.activeSavedQueryId = savedQuery.id;
                    renderSavedQueries();
                }

                showToast(res.message || 'کوئری ذخیره شد', 'success');
            } catch (e) {
                showToast(e.message || 'خطا در ذخیره کوئری', 'error');
            } finally {
                setLoading(false, 'save');
            }
        });

        DOM.btnReset.addEventListener('click', () => {
            Object.assign(State, {
                from: null, select: [], joins: [], conditions: [], orderBy: null,
                savedQueries: State.savedQueries,
                activeSavedQueryId: null,
                joinIdSeq: 0, condIdSeq: 0,
            });
            renderFromTag();
            renderSelectTags();
            renderJoins();
            renderConditions();
            renderOrderbyTag();
            updateButtons();
            updateDslPreview();
            DOM.resultsSection.style.display = 'none';
        });

        DOM.btnCloseResults.addEventListener('click', () => {
            DOM.resultsSection.style.display = 'none';
        });
    }

    function setLoading(on, target = 'run') {
        const labels = {
            run: 'اجرای کوئری',
            export: 'خروجی Excel',
            save: 'ذخیره کوئری',
        };
        const btn = target === 'export' ? DOM.btnExport : target === 'save' ? DOM.btnSave : DOM.btnRun;
        btn.disabled = on;
        btn.textContent = on ? '...' : labels[target];
    }

    async function fetchResults(dsl) {
        setLoading(true);
        try {
            const res = await apiFetch('POST', '/api/query-builder/execute?time='+Date.now(), {
                query: dsl,
                page: State.results.page,
                per_page: State.results.perPage,
            });

            State.results.rows = res.data || [];
            State.results.total = res.total || 0;
            State.results.page = res.page || State.results.page;
            State.results.perPage = res.per_page || State.results.perPage;
            State.results.lastPage = res.last_page || 1;

            renderResults(State.results.rows, State.results.total);
            renderResultsPagination();
        } catch (e) {
            showToast(e.message || 'خطا در اجرای کوئری', 'error');
        } finally {
            setLoading(false);
        }
    }

    // =========================================================
    // Results Table
    // =========================================================
    function renderResults(rows, count) {
        DOM.resultsSection.style.display = 'flex';
        DOM.resultsCount.textContent     = `${count} ردیف`;
        DOM.resultsThead.innerHTML       = '';
        DOM.resultsTbody.innerHTML       = '';

        if (!rows.length) {
            DOM.resultsTbody.innerHTML = '<tr><td style="color:var(--text-muted);padding:16px">نتیجه‌ای یافت نشد</td></tr>';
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

        nav.appendChild(createButton('« قبلی', Math.max(1, State.results.page - 1), State.results.page <= 1));

        const pageInfo = document.createElement('span');
        pageInfo.className = 'results-page-info';
        pageInfo.textContent = `${State.results.page} / ${State.results.lastPage}`;
        nav.appendChild(pageInfo);

        nav.appendChild(createButton('بعدی »', Math.min(State.results.lastPage, State.results.page + 1), State.results.page >= State.results.lastPage));

        DOM.resultsPagination.appendChild(nav);
    }

    // =========================================================
    // Update Buttons
    // =========================================================
    function updateButtons() {
        const hasFrom = !!State.from;
        DOM.btnRun.disabled         = !hasFrom;
        DOM.btnSave.disabled         = !hasFrom;
        DOM.btnExport.disabled      = !hasFrom;
        DOM.btnAddJoin.disabled     = !hasFrom;
        DOM.btnAddCondition.disabled = !hasFrom;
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
        if (!value) return 'بدون تاریخ';

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return value;

        return new Intl.DateTimeFormat('fa-IR', {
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

    async function apiFetch(method, url, body = null) {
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

        const res = await fetch(url, opts);

        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            throw new Error(err.message || `HTTP ${res.status}`);
        }

        return res.json();
    }

    async function downloadFile(url, body) {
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
    }

    // =========================================================
    // Global Events
    // =========================================================
    function bindGlobalEvents() {
        bindFromZone();
        bindSelectZone();
        bindJoinControls();
        bindConditionControls();
        bindOrderbyZone();
        bindRunExport();

        // پیش‌گیری از drop روی document
        document.addEventListener('dragover', e => e.preventDefault());
        document.addEventListener('drop',     e => e.preventDefault());
    }

    // =========================================================
    // Bootstrap
    // =========================================================
    document.addEventListener('DOMContentLoaded', init);

})();
