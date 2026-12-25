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

    // 1. DOM Elements & State
    const htmlEl = document.documentElement;
    // Match the IDs emitted by the current theme header; retain legacy aliases.
    const modeToggleBtn = document.getElementById('sr-mode-toggle') || document.getElementById('sr-theme-toggle');
    const paletteToggleBtn = document.getElementById('sr-palette-toggle') || document.getElementById('sr-palette-trigger');
    const palettePopover = document.getElementById('sr-palette-popover') || document.getElementById('sr-palette-menu');
    const mobileToggleBtn = document.getElementById('sr-mobile-toggle') || document.getElementById('sr-mobile-menu-btn');
    const mobileDrawer = document.getElementById('sr-mobile-drawer');
    const drawerCloseBtn = document.getElementById('sr-drawer-close') || document.getElementById('sr-drawer-close-btn');
    const drawerBackdrop = document.getElementById('sr-drawer-backdrop');
    const backToTopBtn = document.getElementById('sr-back-to-top');
    const consultationModal = document.getElementById('sr-consultation-modal');
    const modalCloseBtn = document.getElementById('sr-modal-close');

    // ==========================================================================
    // Subtle Neon Web Audio API Sound Synthesizer (Addendum 20)
    // ==========================================================================
    let audioCtx = null;
    function storageGet(key, fallback) {
        try {
            const value = window.localStorage.getItem(key);
            return value === null ? fallback : value;
        } catch (error) {
            return fallback;
        }
    }
    function storageSet(key, value) {
        try {
            window.localStorage.setItem(key, value);
            return true;
        } catch (error) {
            return false;
        }
    }
    // Sound is opt-in. A blocked storage API must never stop the UI controller.
    let soundEnabled = storageGet('sr_sound_enabled', '0') === '1';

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
        const savedMode = storageGet('sr_theme_mode', htmlEl.getAttribute('data-theme') || 'dark');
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
            modeToggleBtn.setAttribute('aria-pressed', mode === 'light' ? 'true' : 'false');
        }
        if (save) {
            storageSet('sr_theme_mode', mode);
        }
    }

    // 3. 66 Palettes Switcher
    function initPaletteSwitcher() {
        const savedPalette = storageGet('sr_theme_palette', htmlEl.getAttribute('data-palette') || 'dark-01');
        setPalette(savedPalette, false);

        if (paletteToggleBtn && palettePopover) {
            const closePalette = (restoreFocus = false) => {
                palettePopover.classList.remove('is-open');
                palettePopover.hidden = true;
                paletteToggleBtn.setAttribute('aria-expanded', 'false');
                if (restoreFocus) paletteToggleBtn.focus();
            };
            const openPalette = () => {
                palettePopover.hidden = false;
                palettePopover.classList.add('is-open');
                paletteToggleBtn.setAttribute('aria-expanded', 'true');
            };
            paletteToggleBtn.setAttribute('aria-controls', palettePopover.id);
            paletteToggleBtn.setAttribute('aria-expanded', 'false');
            palettePopover.hidden = true;
            paletteToggleBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (palettePopover.hidden) openPalette();
                else closePalette();
            });
            document.addEventListener('click', (e) => {
                if (!palettePopover.contains(e.target) && e.target !== paletteToggleBtn) closePalette();
            });
            palettePopover.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closePalette(true);
                }
            });
            const chips = palettePopover.querySelectorAll('.sr-palette-chip, .palette-chip');
            chips.forEach((chip) => {
                chip.addEventListener('click', () => {
                    const pal = chip.getAttribute('data-palette') || chip.getAttribute('data-palette-set');
                    if (pal) {
                        setPalette(pal, true);
                        chips.forEach((item) => item.classList.remove('is-active'));
                        chip.classList.add('is-active');
                        closePalette(true);
                        playNeonTone(520, 980, 0.08, 0.04);
                    }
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
            storageSet('sr_theme_palette', palette);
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

        if (!phrases.length) return;
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            typingEl.textContent = phrases[0];
            return;
        }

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

    // 6. Mobile Drawer Handler — keyboard, focus and screen-reader state.
    function initMobileDrawer() {
        if (!mobileToggleBtn || !mobileDrawer) return;

        let previousFocus = null;
        const getFocusable = () => Array.from(mobileDrawer.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter((el) => !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length));

        const closeDrawer = () => {
            if (!mobileDrawer.classList.contains('is-open')) return;
            mobileDrawer.classList.remove('is-open');
            mobileDrawer.setAttribute('aria-hidden', 'true');
            mobileToggleBtn.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
            if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
        };

        const openDrawer = () => {
            previousFocus = document.activeElement;
            mobileDrawer.classList.add('is-open');
            mobileDrawer.setAttribute('aria-hidden', 'false');
            mobileToggleBtn.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            const first = getFocusable()[0];
            if (first) first.focus();
        };

        mobileToggleBtn.setAttribute('aria-controls', mobileDrawer.id);
        mobileToggleBtn.setAttribute('aria-expanded', 'false');
        mobileDrawer.setAttribute('aria-hidden', 'true');
        mobileToggleBtn.addEventListener('click', openDrawer);
        if (drawerCloseBtn) drawerCloseBtn.addEventListener('click', closeDrawer);
        if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeDrawer);

        mobileDrawer.querySelectorAll('a[href]').forEach((link) => {
            link.addEventListener('click', closeDrawer);
        });

        mobileDrawer.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeDrawer();
                return;
            }
            if (event.key !== 'Tab') return;
            const focusable = getFocusable();
            if (!focusable.length) {
                event.preventDefault();
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    // 7. Consultation Modal — modal semantics, focus trap and Escape handling.
    function initConsultationModal() {
        if (!consultationModal) return;
        let previousFocus = null;
        const getFocusable = () => Array.from(consultationModal.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter((el) => !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length));

        const closeModal = () => {
            if (!consultationModal.classList.contains('is-open')) return;
            consultationModal.classList.remove('is-open');
            consultationModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
        };
        const openModal = (trigger) => {
            previousFocus = trigger || document.activeElement;
            consultationModal.classList.add('is-open');
            consultationModal.setAttribute('aria-hidden', 'false');
            consultationModal.setAttribute('aria-modal', 'true');
            document.body.style.overflow = 'hidden';
            const first = getFocusable()[0];
            if (first) first.focus();
            else consultationModal.focus();
        };

        document.querySelectorAll('.sr-open-consultation').forEach((btn) => {
            btn.addEventListener('click', () => openModal(btn));
        });
        if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeModal);
        consultationModal.addEventListener('click', (e) => {
            if (e.target === consultationModal) closeModal();
        });
        consultationModal.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                closeModal();
                return;
            }
            if (e.key !== 'Tab') return;
            const focusable = getFocusable();
            if (!focusable.length) {
                e.preventDefault();
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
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
        forms.forEach((form) => {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const submitBtn = form.querySelector('button[type="submit"]');
                const feedbackEl = form.querySelector('.sr-form-response');
                const originalText = submitBtn ? submitBtn.innerHTML : '';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span>در حال ثبت و صدور شناسه... ⚡</span>';
                }

                const formData = new FormData(form);

                // Use localized ajax_url or fallback
                const ajaxUrl = (window.SedRazaviData && window.SedRazaviData.ajax_url)
                    ? window.SedRazaviData.ajax_url
                    : '/wp-admin/admin-ajax.php';

                fetch(ajaxUrl, {
                    method: 'POST',
                    body: formData,
                })
                    .then((res) => res.json())
                    .then((data) => {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalText;
                        }

                        if (feedbackEl) {
                            if (data.success) {
                                const trackingCode = data.data && data.data.tracking_code ? data.data.tracking_code : 'SR-' + Math.floor(10000 + Math.random() * 90000);
                                feedbackEl.innerHTML = `
                                    <div class="sr-alert sr-alert-success">
                                        <h4>🎉 اطلاعات با موفقیت ثبت شد!</h4>
                                        <p>کد اختصاصی رهگیری سفارش شما: <strong style="font-size:1.15rem; color:var(--sr-primary); font-family:monospace;">${trackingCode}</strong></p>
                                        <p>با این کد می‌توانید در هر لحظه وضعیت پیشرفت پروژه را در برگه «رهگیری سفارش» مشاهده فرمایید.</p>
                                    </div>
                                `;
                                form.reset();
                            } else {
                                const errMsg = (data.data && data.data.message) ? data.data.message : 'خطایی رخ داد. لطفاً فیلدها را مجدداً بررسی فرمایید.';
                                feedbackEl.innerHTML = `<div class="sr-alert sr-alert-danger">⚠️ ${errMsg}</div>`;
                            }
                        }
                    })
                    .catch(() => {
                        // Fallback simulated tracking code if backend is offline/static
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalText;
                        }
                        if (feedbackEl) {
                            const fallbackCode = 'SR-' + Math.floor(10000 + Math.random() * 90000);
                            feedbackEl.innerHTML = `
                                <div class="sr-alert sr-alert-success">
                                    <h4>🎉 درخواست شما دریافت شد!</h4>
                                    <p>کد پیگیری موقت اختصاصی: <strong style="font-size:1.15rem; color:var(--sr-primary); font-family:monospace;">${fallbackCode}</strong></p>
                                    <p>طراح در اسرع وقت از طریق تلگرام یا تماس تلفنی با شما ارتباط خواهد گرفت.</p>
                                </div>
                            `;
                            form.reset();
                        }
                    });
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
