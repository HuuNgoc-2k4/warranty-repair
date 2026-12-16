<script>
    // Popup/drawer: mở bằng [data-open], đóng bằng [data-close], bấm nền hoặc ESC. Hiệu ứng dùng class đóng khai báo ở data-closed của panel.
    (() => {
        const CLOSE_MS = 200;
        const panelOf = (el) => el.querySelector('[data-panel]');
        const closedClasses = (el) => panelOf(el).dataset.closed.split(' ');

        // Khóa cuộn trang khi mở popup. Thanh cuộn biến mất làm trang giãn rộng và nhích sang phải,
        // nên bù đúng bề rộng thanh cuộn vào padding của body để nội dung đứng yên.
        const lockScroll = () => {
            if (document.body.classList.contains('overflow-hidden')) { return; }
            const gap = window.innerWidth - document.documentElement.clientWidth;
            document.body.style.paddingRight = gap > 0 ? gap + 'px' : '';
            document.body.classList.add('overflow-hidden');
        };
        const unlockScroll = () => {
            document.body.classList.remove('overflow-hidden');
            document.body.style.paddingRight = '';
        };

        window.openOverlay = (id) => {
            const el = document.getElementById(id);
            if (!el) { return; }
            el.classList.remove('hidden');
            lockScroll();
            // Hai frame để trình duyệt kịp vẽ trạng thái đóng trước khi chạy transition
            requestAnimationFrame(() => requestAnimationFrame(() => {
                el.classList.remove('opacity-0');
                panelOf(el).classList.remove(...closedClasses(el));
            }));
            el.querySelector('input:not([type=hidden]), select, textarea')?.focus({ preventScroll: true });
        };

        window.closeOverlay = (el) => {
            el.classList.add('opacity-0');
            panelOf(el).classList.add(...closedClasses(el));
            setTimeout(() => {
                el.classList.add('hidden');
                if (!document.querySelector('[data-overlay]:not(.hidden)')) { unlockScroll(); }
            }, CLOSE_MS);
        };

        document.addEventListener('click', (e) => {
            const opener = e.target.closest('[data-open]');
            if (opener) { openOverlay(opener.dataset.open); return; }
            const overlay = e.target.closest('[data-overlay]');
            if (overlay && (e.target === overlay || e.target.closest('[data-close]'))) { closeOverlay(overlay); }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') { return; }
            const open = [...document.querySelectorAll('[data-overlay]:not(.hidden)')].pop();
            if (open) { closeOverlay(open); }
        });

        // Xác nhận trước khi gửi form: đặt data-confirm trên form hoặc trên nút bấm (nút có formaction riêng)
        const ask = (src) => {
            if (typeof Swal === 'undefined') { return Promise.resolve(confirm(src.dataset.confirm)); }
            const tone = src.hasAttribute('data-danger') ? 'bg-red-600 hover:bg-red-700' : 'bg-indigo-600 hover:bg-indigo-700';
            return Swal.fire({
                title: src.dataset.confirm,
                text: src.dataset.confirmText || '',
                icon: src.hasAttribute('data-danger') ? 'warning' : 'question',
                showCancelButton: true,
                confirmButtonText: src.dataset.confirmLabel || 'Xác nhận',
                cancelButtonText: 'Đóng',
                reverseButtons: true,
                buttonsStyling: false,
                customClass: {
                    popup: 'rounded-2xl',
                    title: 'text-lg font-semibold',
                    cancelButton: 'min-h-11 px-5 rounded-lg bg-slate-100 text-slate-700 font-medium hover:bg-slate-200',
                    confirmButton: 'min-h-11 px-5 rounded-lg text-white font-medium ml-3 ' + tone
                }
            }).then((r) => r.isConfirmed);
        };

        document.addEventListener('submit', (e) => {
            const form = e.target;
            const src = e.submitter?.dataset.confirm ? e.submitter : form;
            if (src.dataset.confirm && !form.dataset.confirmed) {
                e.preventDefault();
                ask(src).then((ok) => {
                    if (!ok) { return; }
                    form.dataset.confirmed = '1';
                    form.requestSubmit(e.submitter);
                });
                return;
            }
            delete form.dataset.confirmed;
            // Khóa nút sau khi gửi để bấm đúp không tạo thao tác trùng
            setTimeout(() => form.querySelectorAll('button:not([type=button])').forEach((b) => { b.disabled = true; }));
        });
        window.addEventListener('pageshow', (e) => { if (e.persisted) { location.reload(); } });

        // Lọc nhanh danh sách đã tải: <input data-filter="#list"> lọc các phần tử [data-search] trong #list.
        // Danh sách có thể kèm bộ lọc trạng thái: đặt list.dataset.status, mỗi dòng khai báo data-status (gọi window.applyListFilter sau khi đổi).
        window.applyListFilter = (list) => {
            const box = document.querySelector('[data-filter="#' + list.id + '"]');
            const query = (box?.value ?? '').trim().toLowerCase();
            const status = list.dataset.status || '';
            let shown = 0;
            list.querySelectorAll('[data-search]').forEach((row) => {
                const hit = row.dataset.search.includes(query) && (!status || row.dataset.status === status);
                row.classList.toggle('hidden', !hit);
                shown += hit ? 1 : 0;
            });
            list.querySelector('[data-empty]')?.classList.toggle('hidden', shown > 0);
        };
        document.addEventListener('input', (e) => {
            const box = e.target.closest('[data-filter]');
            if (box) { applyListFilter(document.querySelector(box.dataset.filter)); }
        });

        // Select tùy biến: thay hộp chọn của trình duyệt bằng nút và danh sách riêng, vẫn giữ <select> thật (ẩn) để gửi form và bắt sự kiện change
        const CHECK = '<svg class="size-4 shrink-0 text-indigo-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>';
        const CHEVRON = '<svg class="size-4 shrink-0 text-slate-500 transition-transform" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 8 5 5 5-5"/></svg>';
        const SEARCH_MIN_OPTIONS = 8;
        const POPOVER_GAP = 6;
        let openSelect = null;

        const enhanceSelect = (select) => {
            const wrap = document.createElement('div');
            wrap.className = 'relative ' + select.className.replace(/\binput\b/, '').trim();
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'input flex items-center justify-between gap-2 text-left';
            button.setAttribute('aria-haspopup', 'listbox');
            if (select.getAttribute('aria-label')) { button.setAttribute('aria-label', select.getAttribute('aria-label')); }
            const label = document.createElement('span');
            label.className = 'min-w-0 break-words';
            button.append(label);
            button.insertAdjacentHTML('beforeend', CHEVRON);

            const pop = document.createElement('div');
            pop.className = 'hidden fixed z-[80] flex-col rounded-xl border border-slate-200 bg-white shadow-xl p-1 max-h-72';
            const options = [...select.options];
            let search = null;
            if (options.length > SEARCH_MIN_OPTIONS) {
                search = document.createElement('input');
                search.type = 'search';
                search.placeholder = 'Tìm...';
                search.className = 'input mb-1 shrink-0';
                pop.append(search);
            }
            const list = document.createElement('ul');
            list.setAttribute('role', 'listbox');
            list.className = 'overflow-y-auto';
            pop.append(list);

            select.classList.add('absolute', 'inset-0', 'opacity-0', 'pointer-events-none');
            select.tabIndex = -1;
            select.parentNode.insertBefore(wrap, select);
            wrap.append(select, button);
            document.body.append(pop);

            let active = -1;
            const items = () => [...list.children].filter((li) => !li.classList.contains('hidden'));
            const setActive = (index) => {
                const visible = items();
                visible.forEach((li) => li.classList.remove('bg-slate-100'));
                active = Math.max(0, Math.min(index, visible.length - 1));
                visible[active]?.classList.add('bg-slate-100');
                visible[active]?.scrollIntoView({ block: 'nearest' });
            };
            const refresh = () => {
                const current = select.options[select.selectedIndex];
                label.textContent = current ? current.textContent.trim() : '';
                label.classList.toggle('text-slate-400', !current || current.value === '');
                list.querySelectorAll('li').forEach((li, i) => {
                    const on = select.options[i].selected;
                    li.className = 'flex items-center gap-2 min-h-10 px-3 rounded-lg cursor-pointer text-sm ' + (on ? 'bg-indigo-50 text-indigo-700 font-medium' : (select.options[i].value === '' ? 'text-slate-400' : ''));
                    li.innerHTML = '<span class="flex-1 min-w-0 break-words"></span>' + (on ? CHECK : '');
                    li.firstChild.textContent = select.options[i].textContent.trim();
                });
            };
            const place = () => {
                const rect = button.getBoundingClientRect();
                pop.style.left = rect.left + 'px';
                pop.style.width = rect.width + 'px';
                const height = pop.offsetHeight;
                const below = window.innerHeight - rect.bottom;
                const up = below < height + POPOVER_GAP * 2 && rect.top > below;
                pop.style.top = (up ? rect.top - height - POPOVER_GAP : rect.bottom + POPOVER_GAP) + 'px';
            };
            const close = () => {
                pop.classList.add('hidden');
                pop.classList.remove('flex');
                button.querySelector('svg:last-child').classList.remove('rotate-180');
                if (openSelect === close) { openSelect = null; }
            };
            const open = () => {
                if (openSelect) { openSelect(); }
                if (openDate) { openDate(); }
                list.querySelectorAll('li').forEach((li) => li.classList.remove('hidden'));
                if (search) { search.value = ''; }
                pop.classList.remove('hidden');
                pop.classList.add('flex');
                button.querySelector('svg:last-child').classList.add('rotate-180');
                place();
                openSelect = close;
                setActive(select.selectedIndex);
                search?.focus({ preventScroll: true });
            };
            const choose = (index) => {
                select.selectedIndex = index;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                refresh();
                close();
                button.focus({ preventScroll: true });
            };

            options.forEach((option, i) => {
                const li = document.createElement('li');
                li.setAttribute('role', 'option');
                li.addEventListener('click', () => choose(i));
                li.addEventListener('mousemove', () => setActive(items().indexOf(li)));
                list.append(li);
            });
            search?.addEventListener('input', () => {
                const query = search.value.trim().toLowerCase();
                list.querySelectorAll('li').forEach((li) => li.classList.toggle('hidden', !li.textContent.toLowerCase().includes(query)));
                setActive(0);
            });
            button.addEventListener('click', () => (pop.classList.contains('hidden') ? open() : close()));
            const onKey = (e) => {
                const isOpen = !pop.classList.contains('hidden');
                if (!isOpen && ['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key) && e.target === button) { e.preventDefault(); open(); return; }
                if (!isOpen) { return; }
                if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
                else if (e.key === 'Enter') { e.preventDefault(); const li = items()[active]; if (li) { choose([...list.children].indexOf(li)); } }
                else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(); button.focus({ preventScroll: true }); }
            };
            button.addEventListener('keydown', onKey);
            search?.addEventListener('keydown', onKey);
            // Nhãn <label for> và lỗi validate trỏ vào select thật thì chuyển focus sang nút
            select.addEventListener('focus', () => button.focus());
            select.addEventListener('change', refresh);
            select.form?.addEventListener('reset', () => setTimeout(refresh));
            document.addEventListener('mousedown', (e) => { if (!pop.classList.contains('hidden') && !pop.contains(e.target) && !button.contains(e.target)) { close(); } });
            window.addEventListener('resize', close);
            document.addEventListener('scroll', (e) => { if (!pop.classList.contains('hidden') && !pop.contains(e.target)) { close(); } }, true);
            select._refresh = refresh;
            refresh();
        };
        // Ô ngày tùy biến: lịch tiếng Việt, tuần bắt đầu từ thứ 2, hiển thị dd/mm/yyyy. Giữ <input type="date"> thật (ẩn) để gửi form theo Y-m-d và kiểm tra required/min/max
        const CALENDAR = '<svg class="size-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';
        const NAV_ICONS = { yearPrev: 'm11 17-5-5 5-5M18 17l-5-5 5-5', monthPrev: 'm15 18-6-6 6-6', monthNext: 'm9 18 6-6-6-6', yearNext: 'm13 17 5-5-5-5M6 17l5-5-5-5' };
        const NAV_LABELS = { yearPrev: 'Năm trước', monthPrev: 'Tháng trước', monthNext: 'Tháng sau', yearNext: 'Năm sau' };
        const WEEKDAYS = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
        const CALENDAR_WIDTH = 320;
        const VIEWPORT_MARGIN = 8;
        const pad2 = (n) => String(n).padStart(2, '0');
        const toIso = (y, m, d) => y + '-' + pad2(m + 1) + '-' + pad2(d);
        const toDisplay = (iso) => (iso ? iso.split('-').reverse().join('/') : '');
        let openDate = null;

        const enhanceDate = (input) => {
            const wrap = document.createElement('div');
            wrap.className = 'relative ' + input.className.replace(/\binput\b/, '').trim();
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'input flex items-center justify-between gap-2 text-left';
            button.setAttribute('aria-haspopup', 'dialog');
            const label = document.createElement('span');
            label.className = 'min-w-0';
            button.append(label);
            button.insertAdjacentHTML('beforeend', CALENDAR);

            const pop = document.createElement('div');
            pop.className = 'hidden fixed z-[80] rounded-xl border border-slate-200 bg-white shadow-xl p-3';
            pop.style.width = 'min(' + CALENDAR_WIDTH + 'px, calc(100vw - ' + VIEWPORT_MARGIN * 2 + 'px))';
            pop.setAttribute('role', 'dialog');

            input.classList.add('absolute', 'inset-0', 'opacity-0', 'pointer-events-none');
            input.tabIndex = -1;
            input.parentNode.insertBefore(wrap, input);
            wrap.append(input, button);
            document.body.append(pop);
            // Tailwind CDN tạo CSS chậm hơn lúc chèn HTML nên kích thước lịch có thể đổi sau khi mở: đo lại để không lệch vị trí
            new ResizeObserver(() => { if (!pop.classList.contains('hidden')) { place(); } }).observe(pop);

            const today = new Date();
            const todayIso = toIso(today.getFullYear(), today.getMonth(), today.getDate());
            const navButton = (action, icon) => '<button type="button" data-nav="' + action + '" class="icon-btn" aria-label="' + NAV_LABELS[action] + '"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' + icon + '"/></svg></button>';
            const inRange = (iso) => (!input.min || iso >= input.min) && (!input.max || iso <= input.max);
            let viewYear = today.getFullYear();
            let viewMonth = today.getMonth();

            const refresh = () => {
                label.textContent = toDisplay(input.value) || 'dd/mm/yyyy';
                label.classList.toggle('text-slate-400', !input.value);
            };
            const render = () => {
                const first = new Date(viewYear, viewMonth, 1);
                const lead = (first.getDay() + 6) % 7;
                const days = new Date(viewYear, viewMonth + 1, 0).getDate();
                let cells = '';
                for (let i = 0; i < lead; i++) { cells += '<span></span>'; }
                for (let d = 1; d <= days; d++) {
                    const iso = toIso(viewYear, viewMonth, d);
                    const cls = iso === input.value ? 'bg-indigo-600 text-white font-medium'
                        : (inRange(iso) ? 'hover:bg-slate-100' + (iso === todayIso ? ' ring-1 ring-inset ring-indigo-400 text-indigo-700 font-medium' : '') : 'text-slate-300 cursor-not-allowed');
                    cells += '<button type="button" data-day="' + iso + '" ' + (inRange(iso) ? '' : 'disabled') + ' class="h-10 rounded-lg text-sm transition ' + cls + '">' + d + '</button>';
                }
                pop.innerHTML = '<div class="flex items-center justify-between mb-2">'
                    + navButton('yearPrev', NAV_ICONS.yearPrev) + navButton('monthPrev', NAV_ICONS.monthPrev)
                    + '<div class="flex-1 text-center text-sm font-semibold whitespace-nowrap">Tháng ' + (viewMonth + 1) + ', ' + viewYear + '</div>'
                    + navButton('monthNext', NAV_ICONS.monthNext) + navButton('yearNext', NAV_ICONS.yearNext) + '</div>'
                    + '<div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr))" class="text-center text-xs text-slate-500 mb-1">' + WEEKDAYS.map((w) => '<span class="py-1">' + w + '</span>').join('') + '</div>'
                    + '<div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr))" class="text-center">' + cells + '</div>'
                    + '<div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-100 text-sm">'
                    + '<button type="button" data-today class="min-h-11 px-2 rounded-lg font-medium text-indigo-600 hover:bg-indigo-50 disabled:text-slate-300 disabled:hover:bg-transparent" ' + (inRange(todayIso) ? '' : 'disabled') + '>Hôm nay</button>'
                    + (input.required ? '' : '<button type="button" data-clear class="min-h-11 px-2 rounded-lg text-slate-500 hover:bg-slate-100">Xóa</button>') + '</div>';
            };
            const place = () => {
                const rect = button.getBoundingClientRect();
                const width = pop.offsetWidth;
                pop.style.left = Math.max(VIEWPORT_MARGIN, Math.min(rect.left, window.innerWidth - width - VIEWPORT_MARGIN)) + 'px';
                const height = pop.offsetHeight;
                const below = window.innerHeight - rect.bottom;
                const up = below < height + POPOVER_GAP * 2 && rect.top > below;
                pop.style.top = Math.max(VIEWPORT_MARGIN, up ? rect.top - height - POPOVER_GAP : rect.bottom + POPOVER_GAP) + 'px';
            };
            const close = () => {
                pop.classList.add('hidden');
                if (openDate === close) { openDate = null; }
            };
            const open = () => {
                if (openSelect) { openSelect(); }
                if (openDate) { openDate(); }
                const base = input.value ? input.value.split('-').map(Number) : [today.getFullYear(), today.getMonth() + 1];
                viewYear = base[0];
                viewMonth = base[1] - 1;
                render();
                pop.classList.remove('hidden');
                place();
                openDate = close;
                pop.querySelector('[data-day="' + input.value + '"]')?.focus({ preventScroll: true });
            };
            const pick = (iso) => {
                input.value = iso;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                refresh();
                close();
                button.focus({ preventScroll: true });
            };
            const shift = { yearPrev: [-1, 0], yearNext: [1, 0], monthPrev: [0, -1], monthNext: [0, 1] };

            button.addEventListener('click', () => (pop.classList.contains('hidden') ? open() : close()));
            pop.addEventListener('click', (e) => {
                const nav = e.target.closest('[data-nav]');
                const day = e.target.closest('[data-day]');
                if (nav) {
                    const [dy, dm] = shift[nav.dataset.nav];
                    const moved = new Date(viewYear + dy, viewMonth + dm, 1);
                    viewYear = moved.getFullYear();
                    viewMonth = moved.getMonth();
                    render();
                } else if (day) { pick(day.dataset.day); }
                else if (e.target.closest('[data-today]')) { pick(todayIso); }
                else if (e.target.closest('[data-clear]')) { pick(''); }
            });
            const onKey = (e) => {
                if (e.key === 'Escape' && !pop.classList.contains('hidden')) { e.preventDefault(); e.stopPropagation(); close(); button.focus({ preventScroll: true }); }
            };
            button.addEventListener('keydown', onKey);
            pop.addEventListener('keydown', onKey);
            // Nhãn <label for> và lỗi validate trỏ vào input thật thì chuyển focus sang nút
            input.addEventListener('focus', () => button.focus());
            input.addEventListener('change', refresh);
            input.form?.addEventListener('reset', () => setTimeout(refresh));
            document.addEventListener('mousedown', (e) => { if (!pop.classList.contains('hidden') && !pop.contains(e.target) && !button.contains(e.target)) { close(); } });
            window.addEventListener('resize', close);
            document.addEventListener('scroll', (e) => { if (!pop.classList.contains('hidden') && !pop.contains(e.target)) { close(); } }, true);
            input._refresh = refresh;
            refresh();
        };

        window.syncSelects = (root) => root.querySelectorAll('select, input[type=date]').forEach((el) => el._refresh?.());
        document.querySelectorAll('select.input').forEach(enhanceSelect);
        document.querySelectorAll('input[type=date].input').forEach(enhanceDate);

        // Toast thành công tự tắt, lỗi và cảnh báo giữ lại tới khi người dùng đóng
        document.querySelectorAll('[data-toast][data-autohide]').forEach((t) => setTimeout(() => t.remove(), 4000));
        document.addEventListener('click', (e) => e.target.closest('[data-toast-close]')?.closest('[data-toast]').remove());
    })();
</script>
