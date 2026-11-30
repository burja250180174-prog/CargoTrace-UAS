import Chart from 'chart.js/auto';
import L from 'leaflet';

window.Chart = Chart;
window.L = L;

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('ct-sidebar');
    const sidebarBackdrop = document.getElementById('ct-sidebar-backdrop');
    const openSidebarBtn = document.getElementById('ct-open-sidebar');
    const closeSidebarBtn = document.getElementById('ct-close-sidebar');

    const toggleSidebar = (open) => {
        if (!sidebar || !sidebarBackdrop) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        sidebarBackdrop.classList.toggle('hidden', !open);
        document.body.classList.toggle('overflow-hidden', open);
    };

    openSidebarBtn?.addEventListener('click', () => toggleSidebar(true));
    closeSidebarBtn?.addEventListener('click', () => toggleSidebar(false));
    sidebarBackdrop?.addEventListener('click', () => toggleSidebar(false));

    // Dropdown toggles
    const dropdownTriggers = document.querySelectorAll('[data-dropdown-trigger]');
    const dropdownPanels = document.querySelectorAll('[data-dropdown-panel]');

    const closeAllDropdowns = (exceptId = null) => {
        dropdownPanels.forEach((panel) => {
            if (panel.id !== exceptId) {
                panel.classList.add('hidden');
            }
        });
        dropdownTriggers.forEach((trigger) => {
            const targetId = trigger.getAttribute('data-dropdown-trigger');
            if (targetId !== exceptId) {
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    };

    dropdownTriggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const targetId = trigger.getAttribute('data-dropdown-trigger');
            const targetPanel = targetId ? document.getElementById(targetId) : null;
            if (!targetPanel) return;

            const isCurrentlyHidden = targetPanel.classList.contains('hidden');
            closeAllDropdowns(targetId);

            if (isCurrentlyHidden) {
                targetPanel.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
            } else {
                targetPanel.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    });

    // Modal dialogs
    const openModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    const closeModal = (modal) => {
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modalId = btn.getAttribute('data-open-modal');
            if (modalId) openModal(modalId);
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modalId = btn.getAttribute('data-close-modal');
            const modal = modalId ? document.getElementById(modalId) : btn.closest('[data-modal-backdrop]');
            closeModal(modal);
        });
    });

    document.querySelectorAll('[data-modal-backdrop]').forEach((backdrop) => {
        backdrop.addEventListener('click', (event) => {
            if (event.target === backdrop) {
                closeModal(backdrop);
            }
        });
    });

    document.addEventListener('click', (event) => {
        const clickedInsidePanel = Array.from(dropdownPanels).some((panel) => panel.contains(event.target));
        const clickedTrigger = Array.from(dropdownTriggers).some((trigger) => trigger.contains(event.target));
        if (!clickedInsidePanel && !clickedTrigger) {
            closeAllDropdowns();
        }
    });

    dropdownPanels.forEach((panel) => {
        panel.addEventListener('click', (event) => {
            event.stopPropagation();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllDropdowns();
            toggleSidebar(false);
            document.querySelectorAll('[data-modal-backdrop]:not(.hidden)').forEach((modal) => closeModal(modal));
        }
    });

    // Shipment cargo items repeater
    const itemsContainer = document.getElementById('ct-shipment-items');
    const addItemButton = document.getElementById('ct-add-shipment-item');
    const itemTemplate = document.getElementById('ct-shipment-item-template');

    if (itemsContainer && addItemButton && itemTemplate) {
        let nextIndex = Number(itemsContainer.dataset.nextIndex || itemsContainer.children.length);

        const refreshRemoveButtons = () => {
            const rows = itemsContainer.querySelectorAll('[data-item-row]');
            rows.forEach((row) => {
                const removeBtn = row.querySelector('[data-remove-item]');
                if (removeBtn) {
                    removeBtn.disabled = rows.length <= 1;
                    removeBtn.classList.toggle('opacity-40', rows.length <= 1);
                }
            });
        };

        addItemButton.addEventListener('click', () => {
            const html = itemTemplate.innerHTML.replace(/__INDEX__/g, String(nextIndex));
            nextIndex += 1;
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            if (wrapper.firstElementChild) {
                itemsContainer.appendChild(wrapper.firstElementChild);
                refreshRemoveButtons();
            }
        });

        itemsContainer.addEventListener('click', (event) => {
            const removeBtn = event.target.closest('[data-remove-item]');
            if (!removeBtn) return;
            const rows = itemsContainer.querySelectorAll('[data-item-row]');
            if (rows.length <= 1) return;
            removeBtn.closest('[data-item-row]')?.remove();
            refreshRemoveButtons();
        });

        refreshRemoveButtons();
    }

    // Submit button loading state helper
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.dataset.originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-75', 'cursor-wait');
                const loadingText = submitBtn.getAttribute('data-loading-text') || 'Memproses...';
                submitBtn.textContent = loadingText;
            }
        });
    });

    // Delegated password visibility toggle controls
    document.addEventListener('click', (event) => {
        const toggleBtn = event.target.closest('[data-toggle-password]');
        if (!toggleBtn) return;

        const inputId = toggleBtn.getAttribute('data-toggle-password');
        const input = inputId ? document.getElementById(inputId) : null;
        if (!input) return;

        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        toggleBtn.setAttribute('aria-pressed', reveal ? 'true' : 'false');
        toggleBtn.setAttribute('aria-label', reveal ? 'Sembunyikan password' : 'Tampilkan password');
        toggleBtn.querySelector('[data-eye-show]')?.classList.toggle('hidden', reveal);
        toggleBtn.querySelector('[data-eye-hide]')?.classList.toggle('hidden', !reveal);
    });

    // Global delegated Copy Coordinates helper
    const copyText = async (text) => {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch {
                // Fallback below
            }
        }
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        let copied = false;
        try {
            copied = document.execCommand('copy');
        } catch {
            copied = false;
        }
        document.body.removeChild(textarea);
        return copied;
    };

    document.addEventListener('click', async (event) => {
        const copyBtn = event.target.closest('[data-copy-coords]');
        if (!copyBtn) return;

        const coords = copyBtn.getAttribute('data-copy-coords');
        if (!coords) return;

        const ok = await copyText(coords);
        if (!ok) return;

        const labelEl = copyBtn.querySelector('[data-copy-label]') || copyBtn;
        const previous = labelEl.textContent;
        labelEl.textContent = 'TERSALIN!';
        copyBtn.classList.add('border-green-400/60', 'text-green-300');

        const feedbackTargetId = copyBtn.getAttribute('data-copy-feedback-id');
        if (feedbackTargetId) {
            const toast = document.getElementById(feedbackTargetId);
            if (toast) {
                toast.textContent = `Koordinat (${coords}) disalin ke papan klip.`;
                toast.classList.remove('hidden');
                clearTimeout(Number(toast.dataset.hideTimer || 0));
                toast.dataset.hideTimer = String(setTimeout(() => toast.classList.add('hidden'), 3000));
            }
        }

        setTimeout(() => {
            labelEl.textContent = previous;
            copyBtn.classList.remove('border-green-400/60', 'text-green-300');
        }, 1800);
    });

    // Real-Time In-App Notification Polling (15s), Bell Badge Updater, Dropdown Renderer & Toast Alerts
    const bellBtn = document.getElementById('ct-notification-bell-btn');
    const toastStack = document.getElementById('ct-toast-stack');

    if (bellBtn) {
        const feedUrl = bellBtn.dataset.feedUrl;
        const pollMs = Math.max(5000, Number(bellBtn.dataset.pollIntervalMs || 15000));
        const badgeEl = bellBtn.querySelector('[data-unread-badge]');
        const unreadPillEl = document.querySelector('[data-dropdown-unread-pill]');
        const listEl = document.getElementById('ct-notifications-list');
        const markAllBtn = document.getElementById('ct-notif-mark-all-btn');
        const soundBtn = document.getElementById('ct-notif-sound-toggle');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const iconSvgMarkup = (iconName) => {
            const paths = {
                clock: '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
                exceptions: '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
                check: '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
                tracking: '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
            };
            const inner = paths[iconName] || paths.tracking;
            return `<svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${inner}</svg>`;
        };

        // Initialize tracking sets from SSR page load so historical items NEVER fire false new toasts
        let initialIds = [];
        try {
            initialIds = JSON.parse(bellBtn.dataset.initialIds || '[]');
        } catch {
            initialIds = [];
        }
        const knownIds = new Set(Array.isArray(initialIds) ? initialIds.map(Number) : []);
        const shownToastIds = new Set();
        let highestId = Number(bellBtn.dataset.initialMaxId || 0);
        let inFlight = false;
        let lastPollAt = Date.now();
        let pollTimer = null;

        // Sound toggle (STRICTLY muted by default; never auto-plays on load)
        let soundEnabled = false;
        try {
            soundEnabled = window.localStorage.getItem('ct_notif_sound') === 'unmuted';
        } catch {
            soundEnabled = false;
        }

        const syncSoundButton = () => {
            if (!soundBtn) return;
            soundBtn.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
            soundBtn.setAttribute(
                'aria-label',
                soundEnabled ? 'Bisukan suara notifikasi' : 'Aktifkan suara notifikasi (saat ini dibisukan)'
            );
            soundBtn.querySelector('[data-sound-icon-muted]')?.classList.toggle('hidden', soundEnabled);
            soundBtn.querySelector('[data-sound-icon-unmuted]')?.classList.toggle('hidden', !soundEnabled);
        };
        syncSoundButton();

        soundBtn?.addEventListener('click', () => {
            soundEnabled = !soundEnabled;
            try {
                window.localStorage.setItem('ct_notif_sound', soundEnabled ? 'unmuted' : 'muted');
            } catch {
                // Ignore storage quota errors
            }
            syncSoundButton();
        });

        const playChime = () => {
            if (!soundEnabled) return;
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            try {
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(784, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(1046.5, ctx.currentTime + 0.12);
                gain.gain.setValueAtTime(0.06, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.24);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.25);
            } catch {
                // Browser autoplay policy blocked before interaction; fail safely
            }
        };

        const dismissToast = (toastEl) => {
            if (!toastEl || toastEl.dataset.closing === '1') return;
            toastEl.dataset.closing = '1';
            toastEl.classList.add('ct-toast-item--leaving');
            setTimeout(() => toastEl.remove(), 220);
        };

        const showToast = (item) => {
            if (!toastStack || shownToastIds.has(item.id)) return;
            shownToastIds.add(item.id);

            // Cap stacked visible toasts cleanly
            while (toastStack.children.length >= 4) {
                toastStack.firstElementChild?.remove();
            }

            const card = document.createElement('div');
            card.className = 'ct-toast-item pointer-events-auto rounded-xl border border-sky-400/40 bg-[#17243A]/95 p-3.5 shadow-2xl backdrop-blur-xs';
            card.setAttribute('role', 'status');

            const row = document.createElement('div');
            row.className = 'flex items-start gap-3';

            const iconBox = document.createElement('span');
            iconBox.className = 'mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-sky-400/35 bg-[#0B1220] text-sky-400';
            iconBox.innerHTML = iconSvgMarkup(item.icon);

            const contentLink = document.createElement('a');
            contentLink.href = item.url || '/notifications';
            contentLink.className = 'min-w-0 flex-1 space-y-0.5 text-xs hover:opacity-95';

            const head = document.createElement('div');
            head.className = 'flex items-center justify-between gap-2';
            const titleEl = document.createElement('p');
            titleEl.className = 'font-semibold text-slate-100 truncate';
            titleEl.textContent = item.title || 'Notifikasi Baru';
            const timeEl = document.createElement('span');
            timeEl.className = 'shrink-0 text-[10px] text-sky-300';
            timeEl.textContent = item.created_at_relative || 'Baru saja';
            head.append(titleEl, timeEl);

            const msgEl = document.createElement('p');
            msgEl.className = 'text-slate-300 line-clamp-2 leading-snug';
            msgEl.textContent = item.message || '';

            contentLink.append(head, msgEl);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.setAttribute('aria-label', 'Tutup peringatan');
            closeBtn.className = 'shrink-0 rounded p-1 text-slate-400 hover:bg-slate-800 hover:text-slate-100';
            closeBtn.innerHTML = '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
            closeBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                dismissToast(card);
            });

            row.append(iconBox, contentLink, closeBtn);
            card.appendChild(row);
            toastStack.appendChild(card);

            let hideTimer = setTimeout(() => dismissToast(card), 6000);
            card.addEventListener('mouseenter', () => clearTimeout(hideTimer));
            card.addEventListener('mouseleave', () => {
                hideTimer = setTimeout(() => dismissToast(card), 3000);
            });
        };

        const renderUnreadIndicators = (unreadCount) => {
            const count = Number(unreadCount || 0);
            const displayCount = count > 99 ? '99+' : String(count);

            bellBtn.setAttribute('aria-label', `Buka notifikasi (${count} belum dibaca)`);

            if (badgeEl) {
                badgeEl.textContent = displayCount;
                badgeEl.classList.toggle('hidden', count <= 0);
                badgeEl.classList.toggle('flex', count > 0);
            }

            if (unreadPillEl) {
                unreadPillEl.textContent = `${displayCount} belum dibaca`;
                unreadPillEl.classList.toggle('hidden', count <= 0);
                unreadPillEl.classList.toggle('inline-flex', count > 0);
            }

            if (markAllBtn) {
                markAllBtn.classList.toggle('hidden', count <= 0);
            }
        };

        const renderDropdownItems = (notifications) => {
            if (!listEl) return;
            listEl.innerHTML = '';

            if (!Array.isArray(notifications) || notifications.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'rounded-lg bg-[#0B1220] p-4 text-center border border-slate-800 text-slate-400';
                empty.textContent = 'Belum ada notifikasi.';
                listEl.appendChild(empty);
                return;
            }

            notifications.forEach((item) => {
                const link = document.createElement('a');
                link.href = item.url || '/notifications';
                link.className = `block rounded-lg bg-[#0B1220] p-3 border ${
                    item.is_read ? 'border-slate-800/80 opacity-80' : 'border-sky-400/35'
                } hover:border-sky-400 transition`;

                const topRow = document.createElement('div');
                topRow.className = 'flex items-start justify-between gap-2';

                const leftWrap = document.createElement('div');
                leftWrap.className = 'flex items-start gap-2 min-w-0';

                const iconWrap = document.createElement('span');
                iconWrap.className = 'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded border border-slate-700 bg-[#111C2E] text-sky-400';
                iconWrap.innerHTML = iconSvgMarkup(item.icon);

                const titleP = document.createElement('p');
                titleP.className = 'font-medium text-slate-100 leading-snug';
                titleP.textContent = item.title || '';

                leftWrap.append(iconWrap, titleP);
                topRow.appendChild(leftWrap);

                if (!item.is_read) {
                    const dot = document.createElement('span');
                    dot.className = 'mt-1 h-2 w-2 shrink-0 rounded-full bg-[#38BDF8]';
                    dot.title = 'Belum dibaca';
                    topRow.appendChild(dot);
                }

                const msgP = document.createElement('p');
                msgP.className = 'mt-1 text-slate-400 line-clamp-2';
                msgP.textContent = item.message || '';

                const metaP = document.createElement('p');
                metaP.className = 'mt-1.5 text-[10px] text-slate-500';
                metaP.textContent = `${item.created_at_relative || ''} · ${item.type_label || item.type || ''}`;

                link.append(topRow, msgP, metaP);
                listEl.appendChild(link);
            });
        };

        const applyFeedData = (feedData, detectNewToasts = true) => {
            if (!feedData) return;
            renderUnreadIndicators(feedData.unread_count);
            renderDropdownItems(feedData.notifications);

            if (!Array.isArray(feedData.notifications)) return;

            const newUnread = [];
            feedData.notifications.forEach((item) => {
                const id = Number(item.id);
                if (detectNewToasts && !item.is_read && id > highestId && !knownIds.has(id) && !shownToastIds.has(id)) {
                    newUnread.push(item);
                }
                knownIds.add(id);
                if (id > highestId) {
                    highestId = id;
                }
            });

            if (newUnread.length > 0) {
                bellBtn.classList.remove('ct-bell-ring');
                void bellBtn.offsetWidth;
                bellBtn.classList.add('ct-bell-ring');
                setTimeout(() => bellBtn.classList.remove('ct-bell-ring'), 900);

                // Display chronological arrival (oldest new first so newest sits cleanly in stack)
                newUnread.reverse().forEach((item) => showToast(item));
                playChime();
            }
        };

        const pollFeed = async () => {
            if (!feedUrl || inFlight || document.visibilityState !== 'visible') return;
            inFlight = true;
            lastPollAt = Date.now();

            try {
                const res = await fetch(feedUrl, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (res.status === 401 || res.status === 403) {
                    if (pollTimer) clearInterval(pollTimer);
                    return;
                }
                if (!res.ok) return;
                const payload = await res.json();
                if (payload && payload.success && payload.data) {
                    applyFeedData(payload.data, true);
                }
            } catch {
                // Network error: maintain last known state silently without disturbing UX
            } finally {
                inFlight = false;
            }
        };

        const startPolling = () => {
            if (pollTimer) clearInterval(pollTimer);
            if (document.visibilityState === 'visible') {
                pollTimer = setInterval(pollFeed, pollMs);
            }
        };

        startPolling();

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                if (Date.now() - lastPollAt >= pollMs) {
                    pollFeed();
                }
                startPolling();
            } else if (pollTimer) {
                clearInterval(pollTimer);
                pollTimer = null;
            }
        });

        markAllBtn?.addEventListener('click', async () => {
            const url = markAllBtn.dataset.readAllUrl;
            if (!url) return;
            markAllBtn.disabled = true;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                });
                if (res.ok) {
                    const payload = await res.json();
                    if (payload && payload.data) {
                        applyFeedData(payload.data, false);
                    }
                }
            } catch {
                // Ignore transient error
            } finally {
                markAllBtn.disabled = false;
            }
        });

        window.ctNotificationPoller = { pollNow: pollFeed };
    }
});
