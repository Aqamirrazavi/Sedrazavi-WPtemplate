/**
 * SedRazavi Designer Theme - Modern Interaction Controller
 *
 * 100% Pure ES6+ Vanilla JS, Zero External UI Library, Ultra-Fast (<15KB).
 * Handles Palette Switcher, Day/Night toggle, Typing Effect, Live Clocks,
 * Consultation Modal, and AJAX Lead Submission.
 *
 * @package SedRazavi_Designer_Theme
 * @version 1.0.0
 */

(function () {
    'use strict';

    // Storage can be blocked by privacy settings; the UI must still work without it.
    const safeStorage = {
        get(key) {
            try { return window.localStorage.getItem(key); } catch (error) { return null; }
        },
        set(key, value) {
            try { window.localStorage.setItem(key, value); } catch (error) {}
        },
    };

    // 1. DOM Elements & State
    const htmlEl = document.documentElement;
    const modeToggleBtn = document.getElementById('sr-theme-toggle') || document.getElementById('sr-mode-toggle');
    const paletteToggleBtn = document.getElementById('sr-palette-trigger') || document.getElementById('sr-palette-toggle');
    const palettePopover = document.getElementById('sr-palette-menu') || document.getElementById('sr-palette-popover');
    const mobileToggleBtn = document.getElementById('sr-mobile-menu-btn') || document.getElementById('sr-mobile-toggle');
    const mobileDrawer = document.getElementById('sr-mobile-drawer');
    const drawerCloseBtn = document.getElementById('sr-drawer-close-btn') || document.getElementById('sr-drawer-close');
    const backToTopBtn = document.getElementById('sr-back-to-top');
    const consultationModal = document.getElementById('sr-consultation-modal');
    const modalCloseBtn = document.getElementById('sr-modal-close');

    // ==========================================================================
    // Subtle Neon Web Audio API Sound Synthesizer (Addendum 20)
    // ==========================================================================
    let audioCtx = null;
    let soundEnabled = false; // Audio is opt-in; never play unsolicited sound.

    function initAudioContext() {
        if (!audioCtx) {
            try {
                audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            } catch (e) {}
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
    }

    function playNeonTone(freqStart, freqEnd, duration, gainVal = 0.035) {
        if (!soundEnabled) return;
        try {
            initAudioContext();
            if (!audioCtx) return;
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.frequency.setValueAtTime(freqStart, audioCtx.currentTime);
            if (freqEnd && freqEnd !== freqStart) {
                osc.frequency.exponentialRampToValueAtTime(freqEnd, audioCtx.currentTime + duration);
            }
            gain.gain.setValueAtTime(gainVal, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + duration);
            osc.start();
            osc.stop(audioCtx.currentTime + duration);
        } catch (e) {}
    }

    // 2. Day / Night Mode Handler
    function initThemeMode() {
        const savedMode = safeStorage.get('sedrazavi_mode') || htmlEl.getAttribute('data-theme') || 'dark';
        setThemeMode(savedMode, false);

        if (modeToggleBtn) {
            modeToggleBtn.addEventListener('click', () => {
                const currentMode = htmlEl.getAttribute('data-theme') || 'dark';
                const newMode = currentMode === 'dark' ? 'light' : 'dark';
                setThemeMode(newMode, true);
                playNeonTone(360, 720, 0.12, 0.04);
            });
        }
    }

    function setThemeMode(mode, save = true) {
        htmlEl.setAttribute('data-theme', mode);
        if (modeToggleBtn) {
            const icon = modeToggleBtn.querySelector('.sr-mode-icon');
            if (icon) icon.textContent = mode === 'dark' ? '🌙' : '☀️';
        }
        if (save) {
            safeStorage.set('sedrazavi_mode', mode);
        }
    }

    // 3. 66 Palettes Switcher
    function initPaletteSwitcher() {
        const savedPalette = safeStorage.get('sedrazavi_palette') || htmlEl.getAttribute('data-palette') || 'dark-01';
        setPalette(savedPalette, false);

        if (paletteToggleBtn && palettePopover) {
            const chips = palettePopover.querySelectorAll('.palette-chip, .sr-palette-chip');
            const closePalette = () => {
                palettePopover.classList.remove('is-open');
                palettePopover.hidden = true;
                paletteToggleBtn.setAttribute('aria-expanded', 'false');
            };
            paletteToggleBtn.setAttribute('aria-controls', palettePopover.id);
            paletteToggleBtn.setAttribute('aria-expanded', 'false');
            paletteToggleBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const opening = palettePopover.hidden || !palettePopover.classList.contains('is-open');
                if (opening) {
                    palettePopover.hidden = false;
                    palettePopover.classList.add('is-open');
                    paletteToggleBtn.setAttribute('aria-expanded', 'true');
                    const firstChip = chips[0];
                    if (firstChip) firstChip.focus();
                } else {
                    closePalette();
                }
            });
            document.addEventListener('click', (e) => {
                if (!palettePopover.contains(e.target) && e.target !== paletteToggleBtn) closePalette();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && palettePopover.classList.contains('is-open')) {
                    closePalette();
                    paletteToggleBtn.focus();
                }
            });
            chips.forEach((chip) => {
                chip.addEventListener('click', () => {
                    const pal = chip.getAttribute('data-palette-set') || chip.getAttribute('data-palette');
                    if (!pal) return;
                    setPalette(pal, true);
                    chips.forEach((c) => {
                        c.classList.toggle('is-active', c === chip);
                        c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
                    });
                    closePalette();
                    paletteToggleBtn.focus();
                });
            });
        }
    }

    function setPalette(palette, save = true) {
        htmlEl.setAttribute('data-palette', palette);
        if (palette.startsWith('light-')) {
            setThemeMode('light', save);
        } else if (palette.startsWith('dark-')) {
            setThemeMode('dark', save);
        }
        if (save) {
            safeStorage.set('sedrazavi_palette', palette);
        }
    }

    // 4. Typing Effect for Hero Title
    function initTypingEffect() {
        const typingEl = document.querySelector('.sr-typed-text');
        if (!typingEl) return;

        let phrases = [];
        try {
            phrases = JSON.parse(typingEl.getAttribute('data-phrases')) || [];
        } catch (e) {
            phrases = [
                'معماری بدون کدنویسی',
                'سرعت لود زیر ۱ ثانیه',
                '۶۶ پالت رنگی داینامیک',
                'سیستم رهگیری اختصاصی',
                'پورتال تعاملی کارفرما',
            ];
        }

        if (!phrases.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        let phraseIdx = 0;
        let charIdx = 0;
        let isDeleting = false;
        const typeSpeed = 90;
        const deleteSpeed = 45;
        const pauseTime = 1800;

        function typeLoop() {
            const currentPhrase = phrases[phraseIdx];
            if (isDeleting) {
                typingEl.textContent = currentPhrase.substring(0, charIdx - 1);
                charIdx--;
            } else {
                typingEl.textContent = currentPhrase.substring(0, charIdx + 1);
                charIdx++;
            }

            let delta = isDeleting ? deleteSpeed : typeSpeed;

            if (!isDeleting && charIdx === currentPhrase.length) {
                delta = pauseTime;
                isDeleting = true;
            } else if (isDeleting && charIdx === 0) {
                isDeleting = false;
                phraseIdx = (phraseIdx + 1) % phrases.length;
                delta = 400;
            }

            setTimeout(typeLoop, delta);
        }

        typeLoop();
    }

    // 5. Live Chrono Clock (Triple Date: Jalali, Gregorian, Hijri)
    function initLiveClocks() {
        const timeEl = document.getElementById('sr-clock-time');
        const jalaliEl = document.getElementById('sr-date-jalali');
        const gregorianEl = document.getElementById('sr-date-gregorian');
        const hijriEl = document.getElementById('sr-date-hijri');

        const tehranEl = document.getElementById('sr-city-tehran');
        const dubaiEl = document.getElementById('sr-city-dubai');
        const londonEl = document.getElementById('sr-city-london');
        const nyEl = document.getElementById('sr-city-ny');

        function updateClocks() {
            const now = new Date();

            // Tehran time string
            if (timeEl) {
                const h = String(now.getHours()).padStart(2, '0');
                const m = String(now.getMinutes()).padStart(2, '0');
                const s = String(now.getSeconds()).padStart(2, '0');
                timeEl.textContent = `${h}:${m}:${s}`;
            }

            // Dates
            if (jalaliEl) {
                try {
                    const jFormatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        weekday: 'long',
                    });
                    jalaliEl.textContent = `🇮🇷 ${jFormatter.format(now)}`;
                } catch (e) {
                    jalaliEl.textContent = 'تقویم هجری شمسی';
                }
            }

            if (gregorianEl) {
                const gFormatter = new Intl.DateTimeFormat('en-US', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                });
                gregorianEl.textContent = `🌐 ${gFormatter.format(now)}`;
            }

            if (hijriEl) {
                try {
                    const hFormatter = new Intl.DateTimeFormat('ar-SA-u-ca-islamic-umalqura', {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                    });
                    hijriEl.textContent = `🌙 ${hFormatter.format(now)}`;
                } catch (e) {
                    hijriEl.textContent = 'التقویم الهجری';
                }
            }

            // World Cities
            function formatCityTime(tz) {
                try {
                    return new Intl.DateTimeFormat('fa-IR', {
                        timeZone: tz,
                        hour: '2-digit',
                        minute: '2-digit',
                    }).format(now);
                } catch (e) {
                    return '--:--';
                }
            }

            if (tehranEl) tehranEl.textContent = formatCityTime('Asia/Tehran');
            if (dubaiEl) dubaiEl.textContent = formatCityTime('Asia/Dubai');
            if (londonEl) londonEl.textContent = formatCityTime('Europe/London');
            if (nyEl) nyEl.textContent = formatCityTime('America/New_York');
        }

        updateClocks();
        setInterval(updateClocks, 1000);
    }

    // 6. Mobile Drawer Handler
    function initMobileDrawer() {
        if (!mobileToggleBtn || !mobileDrawer) return;
        const backdrop = document.getElementById('sr-drawer-backdrop');
        const panel = mobileDrawer.querySelector('.drawer-panel') || mobileDrawer;
        const getFocusable = (root) => Array.from(root.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter((el) => !el.hidden && el.getAttribute('aria-hidden') !== 'true');
        const openDrawer = () => {
            mobileDrawer.classList.add('is-open');
            mobileDrawer.setAttribute('aria-hidden', 'false');
            mobileDrawer.removeAttribute('inert');
            mobileToggleBtn.setAttribute('aria-expanded', 'true');
            const focusable = getFocusable(panel);
            if (focusable[0]) focusable[0].focus();
        };
        const closeDrawer = (restoreFocus = true) => {
            mobileDrawer.classList.remove('is-open');
            mobileDrawer.setAttribute('aria-hidden', 'true');
            mobileDrawer.setAttribute('inert', '');
            mobileToggleBtn.setAttribute('aria-expanded', 'false');
            if (restoreFocus) mobileToggleBtn.focus();
        };
        mobileToggleBtn.setAttribute('aria-controls', mobileDrawer.id);
        mobileToggleBtn.setAttribute('aria-expanded', 'false');
        mobileDrawer.setAttribute('aria-hidden', 'true');
        mobileDrawer.setAttribute('inert', '');
        mobileToggleBtn.addEventListener('click', openDrawer);
        if (drawerCloseBtn) drawerCloseBtn.addEventListener('click', () => closeDrawer());
        if (backdrop) backdrop.addEventListener('click', () => closeDrawer());
        mobileDrawer.querySelectorAll('a[href]').forEach((link) => {
            link.addEventListener('click', () => closeDrawer(false));
        });
        document.addEventListener('keydown', (e) => {
            if (!mobileDrawer.classList.contains('is-open')) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                closeDrawer();
            } else if (e.key === 'Tab') {
                const focusable = getFocusable(panel);
                if (!focusable.length) {
                    e.preventDefault();
                    panel.focus();
                } else if (e.shiftKey && document.activeElement === focusable[0]) {
                    e.preventDefault();
                    focusable[focusable.length - 1].focus();
                } else if (!e.shiftKey && document.activeElement === focusable[focusable.length - 1]) {
                    e.preventDefault();
                    focusable[0].focus();
                }
            }
        });
    }

    // 7. Consultation Modal
    function initConsultationModal() {
        if (!consultationModal) return;
        const triggers = document.querySelectorAll('.sr-open-consultation');
        const dialog = consultationModal.querySelector('.sr-modal-card') || consultationModal;
        const getFocusable = () => Array.from(dialog.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter((el) => !el.hidden && el.getAttribute('aria-hidden') !== 'true');
        let previousFocus = null;
        const closeModal = () => {
            consultationModal.classList.remove('is-open');
            consultationModal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('sr-modal-open');
            if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
        };
        const openModal = (trigger) => {
            previousFocus = trigger || document.activeElement;
            consultationModal.classList.add('is-open');
            consultationModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('sr-modal-open');
            const focusable = getFocusable();
            if (focusable[0]) focusable[0].focus();
        };
        consultationModal.setAttribute('aria-modal', 'true');
        consultationModal.setAttribute('aria-labelledby', 'sr-consultation-title');
        consultationModal.setAttribute('aria-hidden', 'true');
        triggers.forEach((btn) => btn.addEventListener('click', () => openModal(btn)));
        if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeModal);
        consultationModal.addEventListener('click', (e) => {
            if (e.target === consultationModal) closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (!consultationModal.classList.contains('is-open')) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                closeModal();
            } else if (e.key === 'Tab') {
                const focusable = getFocusable();
                if (!focusable.length) {
                    e.preventDefault();
                    dialog.setAttribute('tabindex', '-1');
                    dialog.focus();
                } else if (e.shiftKey && document.activeElement === focusable[0]) {
                    e.preventDefault();
                    focusable[focusable.length - 1].focus();
                } else if (!e.shiftKey && document.activeElement === focusable[focusable.length - 1]) {
                    e.preventDefault();
                    focusable[0].focus();
                }
            }
        });
    }

    // 8. Back to Top Button
    function initBackToTop() {
        if (!backToTopBtn) return;

        window.addEventListener('scroll', () => {
            if (window.scrollY > 400) {
                backToTopBtn.classList.add('is-visible');
            } else {
                backToTopBtn.classList.remove('is-visible');
            }
        });

        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // 9. Portfolio Filter
    function initPortfolioFilters() {
        const filterBtns = document.querySelectorAll('.sr-filter-btn');
        const items = document.querySelectorAll('.sr-portfolio-card');

        if (!filterBtns.length || !items.length) return;

        filterBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                filterBtns.forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');

                const filter = btn.getAttribute('data-filter');
                items.forEach((item) => {
                    const category = item.getAttribute('data-category');
                    if (filter === 'all' || category === filter) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    }

    // 10. AJAX Lead Submission
    function initLeadForms() {
        const forms = document.querySelectorAll('#sr-quick-lead-form, #sr-page-lead-form');
        const renderFeedback = (target, type, title, message, trackingCode) => {
            if (!target) return;
            target.replaceChildren();
            const alert = document.createElement('div');
            alert.className = 'sr-alert ' + (type === 'success' ? 'sr-alert-success' : 'sr-alert-danger');
            const heading = document.createElement('h4');
            heading.textContent = title;
            const paragraph = document.createElement('p');
            paragraph.textContent = message;
            alert.append(heading, paragraph);
            if (trackingCode) {
                const code = document.createElement('strong');
                code.className = 'sr-tracking-code';
                code.textContent = trackingCode;
                alert.append(code);
            }
            target.append(alert);
        };

        forms.forEach((form) => {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const submitBtn = form.querySelector('button[type="submit"]');
                const feedbackEl = form.querySelector('.sr-form-response');
                const originalText = submitBtn ? submitBtn.innerHTML : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.setAttribute('aria-disabled', 'true');
                    submitBtn.innerHTML = '<span>در حال ثبت درخواست…</span>';
                }
                form.setAttribute('aria-busy', 'true');
                try {
                    const ajaxUrl = (window.SedRazaviData && window.SedRazaviData.ajax_url)
                        ? window.SedRazaviData.ajax_url
                        : '/wp-admin/admin-ajax.php';
                    const response = await fetch(ajaxUrl, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                    });
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    const data = await response.json();
                    if (!data || !data.success) {
                        const message = data && data.data && typeof data.data.message === 'string'
                            ? data.data.message
                            : 'ثبت درخواست انجام نشد. لطفاً اطلاعات را بررسی و دوباره تلاش کنید.';
                        renderFeedback(feedbackEl, 'error', 'در ثبت درخواست مشکلی پیش آمد', message);
                        return;
                    }
                    const rawCode = data.data && typeof data.data.tracking_code === 'string'
                        ? data.data.tracking_code.trim()
                        : '';
                    renderFeedback(
                        feedbackEl,
                        'success',
                        'درخواست شما ثبت شد',
                        rawCode ? 'کد رهگیری اختصاصی شما:' : 'درخواست شما با موفقیت دریافت شد.',
                        rawCode
                    );
                    form.reset();
                } catch (error) {
                    renderFeedback(
                        feedbackEl,
                        'error',
                        'ارتباط با سرور برقرار نشد',
                        'درخواست شما هنوز تأیید نشده است. اطلاعات فرم حفظ شده؛ اتصال را بررسی و دوباره تلاش کنید.'
                    );
                } finally {
                    form.removeAttribute('aria-busy');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.removeAttribute('aria-disabled');
                        submitBtn.innerHTML = originalText;
                    }
                }
            });
        });
    }

    // 11. Sovereign Preloader (Section 17.9)
    function initPreloader() {
        const preloader = document.getElementById('sr-page-preloader');
        if (!preloader) return;

        function dismiss() {
            preloader.classList.add('is-hidden');
            setTimeout(() => {
                if (preloader.parentNode) preloader.parentNode.removeChild(preloader);
            }, 450);
        }

        if (document.readyState === 'complete') {
            dismiss();
        } else {
            window.addEventListener('load', dismiss);
            // Safety timeout: never block page if resources are slow/blocked (max 1.8s)
            setTimeout(dismiss, 1800);
        }
    }

    // 12. Reading Progress Indicator (Layout 4: Clean Reader)
    function initReadingProgress() {
        const progress = document.getElementById('sr-reading-progress');
        if (!progress) return;

        window.addEventListener('scroll', () => {
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            if (docHeight > 0) {
                const scrolled = (window.scrollY / docHeight) * 100;
                progress.style.width = `${Math.min(100, Math.max(0, scrolled))}%`;
            }
        });
    }

    // Initialize All
    initPreloader();
    document.addEventListener('DOMContentLoaded', () => {
        initThemeMode();
        initPaletteSwitcher();
        initTypingEffect();
        initLiveClocks();
        initMobileDrawer();
        initConsultationModal();
        initBackToTop();
        initPortfolioFilters();
        initLeadForms();
        initReadingProgress();
    });
})();
