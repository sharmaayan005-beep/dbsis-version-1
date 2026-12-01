(function () {
    'use strict';

    const body = document.body;
    const sidebar = document.getElementById('erpSidebar');
    const overlay = document.getElementById('mobileOverlay');
    const menuToggle = document.getElementById('menuToggle');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const MOBILE_BREAKPOINT = 992;

    function openMobileMenu() {
        if (!sidebar || !overlay) return;
        sidebar.classList.add('open');
        overlay.classList.add('show');
        if (menuToggle) menuToggle.setAttribute('aria-expanded', 'true');
        if (sidebarCloseBtn && window.innerWidth <= MOBILE_BREAKPOINT) sidebarCloseBtn.focus();
    }

    function closeMobileMenu(restoreFocus) {
        if (!sidebar || !overlay) return;
        const wasOpen = sidebar.classList.contains('open');
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', 'false');
            if (restoreFocus && wasOpen) menuToggle.focus();
        }
    }

    if (menuToggle && sidebar && overlay) {
        menuToggle.addEventListener('click', () => {
            if (sidebar.classList.contains('open')) {
                closeMobileMenu(false);
            } else {
                openMobileMenu();
            }
        });
        overlay.addEventListener('click', () => closeMobileMenu(true));
    }

    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', () => closeMobileMenu(true));
    }

    if (sidebar) {
        sidebar.querySelectorAll('.erp-nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= MOBILE_BREAKPOINT) closeMobileMenu(false);
            });
            const updateTooltipPos = () => {
                const rect = link.getBoundingClientRect();
                link.style.setProperty('--tt-top', Math.round(rect.top + rect.height / 2) + 'px');
            };
            link.addEventListener('mouseenter', updateTooltipPos);
            link.addEventListener('focus', updateTooltipPos);
        });
        const activeNav = sidebar.querySelector('.erp-nav-link.active');
        if (activeNav && typeof activeNav.scrollIntoView === 'function') {
            activeNav.scrollIntoView({ block: 'nearest' });
        }
    }

    if (collapseBtn) {
        collapseBtn.setAttribute('aria-expanded', body.classList.contains('sidebar-collapsed') ? 'false' : 'true');
        collapseBtn.addEventListener('click', () => {
            const collapsed = body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('dbsis_sidebar_collapsed', collapsed ? '1' : '0');
            collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        });
    }

    window.addEventListener('resize', () => {
        if (window.innerWidth > MOBILE_BREAKPOINT) closeMobileMenu(false);
    });

    // Topbar menus & quick search
    const notifToggle = document.getElementById('notifMenuToggle');
    const notifPanel = document.getElementById('notifMenuPanel');
    const userToggle = document.getElementById('userMenuToggle');
    const userPanel = document.getElementById('userMenuPanel');
    const searchWrap = document.getElementById('erpNavSearchWrap');
    const mobileSearchToggle = document.getElementById('mobileSearchToggle');
    const searchInput = document.getElementById('erpNavSearchInput');
    const searchResults = document.getElementById('erpNavSearchResults');

    function closeAllNavbarMenus(except) {
        if (except !== 'notif' && notifToggle && notifPanel) {
            notifPanel.hidden = true;
            notifToggle.setAttribute('aria-expanded', 'false');
        }
        if (except !== 'user' && userToggle && userPanel) {
            userPanel.hidden = true;
            userToggle.setAttribute('aria-expanded', 'false');
        }
        if (except !== 'search') {
            if (searchWrap) searchWrap.classList.remove('search-open');
            if (mobileSearchToggle) mobileSearchToggle.setAttribute('aria-expanded', 'false');
            if (searchResults) searchResults.hidden = true;
            if (searchInput) searchInput.setAttribute('aria-expanded', 'false');
        }
    }

    if (notifToggle && notifPanel) {
        notifToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = notifPanel.hidden;
            closeAllNavbarMenus('notif');
            notifPanel.hidden = !willOpen;
            notifToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    }

    if (userToggle && userPanel) {
        userToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = userPanel.hidden;
            closeAllNavbarMenus('user');
            userPanel.hidden = !willOpen;
            userToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    }

    const navRoutes = Array.isArray(window.__DBSIS_NAV_ROUTES) ? window.__DBSIS_NAV_ROUTES : [];
    let searchActiveIndex = -1;

    function renderSearchMatches(query) {
        if (!searchResults || !searchInput) return;
        const term = (query || '').trim().toLowerCase();
        const matches = navRoutes
            .filter((item) => !term || (item.label + ' ' + item.group + ' ' + (item.keywords || '')).toLowerCase().indexOf(term) !== -1)
            .slice(0, 8);
        searchResults.textContent = '';
        searchActiveIndex = matches.length > 0 ? 0 : -1;
        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'erp-search-empty';
            empty.textContent = 'No matching module found';
            searchResults.appendChild(empty);
        } else {
            matches.forEach((item, idx) => {
                const a = document.createElement('a');
                a.href = item.url;
                a.className = 'erp-search-result-item' + (idx === 0 ? ' is-active' : '');
                a.setAttribute('role', 'option');
                const lbl = document.createElement('span');
                lbl.textContent = item.label;
                const grp = document.createElement('span');
                grp.className = 'erp-search-result-group';
                grp.textContent = item.group;
                a.appendChild(lbl);
                a.appendChild(grp);
                searchResults.appendChild(a);
            });
        }
        searchResults.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
    }

    if (searchInput && searchResults) {
        searchInput.addEventListener('focus', () => {
            closeAllNavbarMenus('search');
            renderSearchMatches(searchInput.value);
        });
        searchInput.addEventListener('input', () => renderSearchMatches(searchInput.value));
        searchInput.addEventListener('keydown', (e) => {
            const items = Array.from(searchResults.querySelectorAll('.erp-search-result-item'));
            if (e.key === 'ArrowDown' && items.length) {
                e.preventDefault();
                searchActiveIndex = (searchActiveIndex + 1) % items.length;
                items.forEach((el, idx) => el.classList.toggle('is-active', idx === searchActiveIndex));
            } else if (e.key === 'ArrowUp' && items.length) {
                e.preventDefault();
                searchActiveIndex = (searchActiveIndex - 1 + items.length) % items.length;
                items.forEach((el, idx) => el.classList.toggle('is-active', idx === searchActiveIndex));
            } else if (e.key === 'Enter' && searchActiveIndex >= 0 && items[searchActiveIndex]) {
                e.preventDefault();
                window.location.href = items[searchActiveIndex].href;
            } else if (e.key === 'Escape') {
                closeAllNavbarMenus();
                searchInput.blur();
            }
        });
    }

    if (mobileSearchToggle && searchWrap && searchInput) {
        mobileSearchToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = !searchWrap.classList.contains('search-open');
            closeAllNavbarMenus('search');
            searchWrap.classList.toggle('search-open', willOpen);
            mobileSearchToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                renderSearchMatches(searchInput.value);
                setTimeout(() => searchInput.focus(), 20);
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (e.target instanceof Element && !e.target.closest('#notifMenuWrap') && !e.target.closest('#userMenuWrap') && !e.target.closest('#erpNavSearchWrap')) {
            closeAllNavbarMenus();
        }
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            if (!searchInput) return;
            e.preventDefault();
            closeAllNavbarMenus('search');
            if (searchWrap && window.innerWidth <= 680) {
                searchWrap.classList.add('search-open');
                if (mobileSearchToggle) mobileSearchToggle.setAttribute('aria-expanded', 'true');
            }
            renderSearchMatches(searchInput.value);
            searchInput.focus();
            searchInput.select();
        } else if (e.key === 'Escape') {
            closeAllNavbarMenus();
            if (sidebar && sidebar.classList.contains('open')) closeMobileMenu(true);
        }
    });

    // Accessible confirmation modal
    const modal = document.getElementById('erpConfirmModal');
    const modalTitle = document.getElementById('erpConfirmTitle');
    const modalMsg = document.getElementById('erpConfirmMessage');
    const btnCancel = document.getElementById('erpConfirmCancel');
    const btnConfirm = document.getElementById('erpConfirmSubmit');
    let pendingAction = null;
    let lastFocused = null;

    function openConfirmModal(t, m, btn, cb) {
        lastFocused = document.activeElement;
        modalTitle.textContent = t || 'Confirm Action';
        modalMsg.textContent = m || 'Proceed?';
        btnConfirm.textContent = btn || 'Confirm';
        pendingAction = cb;
        modal.classList.add('open');
        btnConfirm.focus();
    }

    function closeConfirmModal() {
        modal.classList.remove('open');
        pendingAction = null;
        if (lastFocused && lastFocused.focus) lastFocused.focus();
    }

    if (modal && btnCancel && btnConfirm) {
        btnCancel.addEventListener('click', closeConfirmModal);
        btnConfirm.addEventListener('click', () => {
            const action = pendingAction;
            closeConfirmModal();
            if (typeof action === 'function') action();
        });
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeConfirmModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('open')) closeConfirmModal();
        });
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            const msg = form.getAttribute('data-confirm');
            if (!msg || form.dataset.confirmed === '1') return;
            e.preventDefault();
            openConfirmModal(form.getAttribute('data-confirm-title'), msg, form.getAttribute('data-confirm-btn'), () => {
                form.dataset.confirmed = '1';
                form.submit();
            });
        });
        document.addEventListener('click', (e) => {
            if (!(e.target instanceof Element)) return;
            const link = e.target.closest('a[data-confirm]');
            if (!link) return;
            e.preventDefault();
            openConfirmModal(link.getAttribute('data-confirm-title'), link.getAttribute('data-confirm'), link.getAttribute('data-confirm-btn'), () => {
                window.location.href = link.href;
            });
        });
    }

    // Unsaved changes guard for both data-unsaved-guard and data-dirty-guard
    document.querySelectorAll('form[data-unsaved-guard], form[data-dirty-guard]').forEach((form) => {
        let dirty = false;
        let submitting = false;
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('change', () => { dirty = true; });
        form.addEventListener('submit', () => { submitting = true; });
        window.addEventListener('beforeunload', (e) => {
            if (dirty && !submitting) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    });

    // Theme toggle
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const themeToggleLabel = document.getElementById('themeToggleLabel');

    function syncThemeButton(theme) {
        if (!themeToggleBtn) return;
        const isDark = theme === 'dark';
        themeToggleBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        themeToggleBtn.setAttribute('title', isDark ? 'Switch to Light theme' : 'Switch to Dark theme');
        themeToggleBtn.setAttribute('aria-label', isDark ? 'Switch to Light theme' : 'Switch to Dark theme');
        if (themeToggleLabel) themeToggleLabel.textContent = isDark ? 'Light' : 'Dark';
    }

    syncThemeButton(document.documentElement.getAttribute('data-theme') || 'light');
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('dbsis_theme', next);
            syncThemeButton(next);
        });
    }

    // Bulk attendance helpers
    const attendanceForm = document.getElementById('attendanceMarkForm');
    if (attendanceForm) {
        const statusSelects = Array.from(attendanceForm.querySelectorAll('select[data-att-status]'));
        const updateCounters = () => {
            const counts = { Present: 0, Absent: 0, Late: 0, Excused: 0 };
            statusSelects.forEach((sel) => {
                if (Object.prototype.hasOwnProperty.call(counts, sel.value)) {
                    counts[sel.value]++;
                }
            });
            Object.keys(counts).forEach((key) => {
                const badge = document.getElementById('attCount' + key);
                if (badge) badge.textContent = String(counts[key]);
            });
        };

        attendanceForm.querySelectorAll('[data-att-mark-all]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-att-mark-all') || 'Present';
                statusSelects.forEach((sel) => {
                    sel.value = target;
                });
                attendanceForm.dispatchEvent(new Event('change'));
                updateCounters();
            });
        });

        statusSelects.forEach((sel) => sel.addEventListener('change', updateCounters));
        updateCounters();
    }

    // Online test live countdown & progress indicator
    const testForm = document.getElementById('onlineTestForm');
    const timerDisplay = document.getElementById('testTimerDisplay');
    const progressDisplay = document.getElementById('testProgressDisplay');
    const progressBar = document.getElementById('testProgressBar');
    if (testForm) {
        const totalQuestions = Number(testForm.getAttribute('data-total-questions') || 0);
        const updateTestProgress = () => {
            const answered = new Set();
            testForm.querySelectorAll('input[type="radio"]:checked').forEach((r) => answered.add(r.name));
            if (progressDisplay) {
                progressDisplay.textContent = answered.size + ' / ' + totalQuestions + ' answered';
            }
            if (progressBar && totalQuestions > 0) {
                progressBar.style.width = Math.round((answered.size / totalQuestions) * 100) + '%';
            }
        };
        testForm.addEventListener('change', updateTestProgress);
        updateTestProgress();

        if (timerDisplay) {
            let remaining = Number(testForm.getAttribute('data-remaining-seconds') || 0);
            const renderClock = () => {
                const mins = Math.floor(Math.max(0, remaining) / 60);
                const secs = Math.max(0, remaining) % 60;
                timerDisplay.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                if (remaining <= 60) {
                    timerDisplay.classList.add('is-urgent');
                }
            };
            renderClock();
            if (remaining > 0) {
                const intervalId = window.setInterval(() => {
                    remaining -= 1;
                    renderClock();
                    if (remaining <= 0) {
                        window.clearInterval(intervalId);
                        testForm.dataset.confirmed = '1';
                        testForm.submit();
                    }
                }, 1000);
            }
        }
    }
})();
