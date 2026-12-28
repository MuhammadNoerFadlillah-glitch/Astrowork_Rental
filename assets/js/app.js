const API_URL = 'api/backend.php';
let appState = {
    user: null,
    cars: [],
    rentals: [],
    public_stats: null,
    smtp_settings: null,
    settings: { late_fee_percent: 10 }
};
let selectedCar = null;
let pendingRentalCarId = null;
let pendingAuthCarId = null;
let heroSpotlightIndex = 0;
let heroAutoplay = true;
let heroAutoplayTimer = null;
let previewCarId = null;
let holoInitialized = false;
let forgotState = {
    email: '',
    verifiedOtp: '',
    cooldownTimer: null,
    cooldownRemaining: 0
};

const App = {
    async init() {
        this.initHologramEffects();
        await this.refreshState();
    },

    async apiJson(url, options = {}) {
        try {
            const res = await fetch(url, options);
            const text = await res.text();
            try {
                return JSON.parse(text);
            } catch (parseErr) {
                return { status: 'error', message: 'Respon server tidak valid. Periksa koneksi atau konfigurasi PHP.' };
            }
        } catch (netErr) {
            return { status: 'error', message: 'Gagal terhubung ke server.' };
        }
    },

    async refreshState() {
        const data = await this.apiJson(`${API_URL}?action=get_state`);

        const publicDash = document.getElementById('public-dashboard');
        const authView = document.getElementById('auth-view');
        const forgotView = document.getElementById('forgot-view');
        const userView = document.getElementById('user-view');
        const adminView = document.getElementById('admin-view');
        const navbar = document.getElementById('navbar');

        if (data.status === 'unauthenticated' || data.status === 'error') {
            appState.user = null;
            appState.cars = data.cars || [];
            appState.rentals = [];
            appState.public_stats = data.public_stats || null;

            userView.classList.add('hidden');
            adminView.classList.add('hidden');
            navbar.classList.add('hidden');

            if (authView.classList.contains('hidden') && forgotView.classList.contains('hidden')) {
                publicDash.classList.remove('hidden');
            }
            this.renderPublicDashboard();
            return;
        }

        appState = data;
        publicDash.classList.add('hidden');
        authView.classList.add('hidden');
        forgotView.classList.add('hidden');
        navbar.classList.remove('hidden');

        document.getElementById('nav-user-name').textContent = data.user.nama;
        document.getElementById('nav-user-email').textContent = data.user.email;

        if (data.user.role === 'admin') {
            pendingAuthCarId = null;
            document.getElementById('nav-role-badge').textContent = 'Administrator Panel';
            adminView.classList.remove('hidden');
            userView.classList.add('hidden');
            this.renderAdmin();
        } else {
            document.getElementById('nav-role-badge').textContent = `Member ID: ${data.user.member_id}`;
            userView.classList.remove('hidden');
            adminView.classList.add('hidden');
            this.renderUser();

            if (pendingAuthCarId) {
                const targetCarId = pendingAuthCarId;
                pendingAuthCarId = null;
                const targetCar = (data.cars || []).find(c => c.id === targetCarId && c.status === 'ready');
                if (targetCar) {
                    this.openRentalModal(targetCarId);
                }
            }
        }
    },

    // --- PUBLIC DASHBOARD (SEBELUM LOGIN) ---
    showPublicDashboard() {
        pendingAuthCarId = null;
        document.getElementById('auth-pending-notice').classList.add('hidden');
        document.getElementById('forgot-notice').classList.add('hidden');
        document.getElementById('auth-view').classList.add('hidden');
        document.getElementById('forgot-view').classList.add('hidden');
        document.getElementById('public-dashboard').classList.remove('hidden');
        this.renderPublicDashboard();
    },

    showAuthView(tab = 'login', notice = '') {
        if (tab === 'forgot') {
            this.showForgotView(notice);
            return;
        }
        document.getElementById('public-dashboard').classList.add('hidden');
        document.getElementById('forgot-view').classList.add('hidden');
        document.getElementById('auth-view').classList.remove('hidden');

        const noticeEl = document.getElementById('auth-pending-notice');
        if (notice) {
            noticeEl.textContent = notice;
            noticeEl.classList.remove('hidden');
        } else {
            noticeEl.textContent = '';
            noticeEl.classList.add('hidden');
        }

        this.switchTab(tab === 'register' ? 'register' : 'login');
    },

    showForgotView(notice = '') {
        document.getElementById('public-dashboard').classList.add('hidden');
        document.getElementById('auth-view').classList.add('hidden');
        document.getElementById('navbar').classList.add('hidden');
        document.getElementById('user-view').classList.add('hidden');
        document.getElementById('admin-view').classList.add('hidden');
        document.getElementById('forgot-view').classList.remove('hidden');

        const noticeEl = document.getElementById('forgot-notice');
        if (notice) {
            noticeEl.textContent = notice;
            noticeEl.classList.remove('hidden');
        } else {
            noticeEl.textContent = '';
            noticeEl.classList.add('hidden');
        }

        const loginEmail = (document.getElementById('login-email').value || '').trim();
        const forgotEmailEl = document.getElementById('forgot-email');
        if (loginEmail && !forgotEmailEl.value) {
            forgotEmailEl.value = loginEmail;
        }
        this.resetForgotFlow();
    },

    startRentFromPublic(carId) {
        const car = (appState.cars || []).find(c => c.id === carId);
        pendingAuthCarId = carId;
        const msg = car
            ? `Silakan masuk atau daftar akun untuk melanjutkan penyewaan ${car.nama_mobil}.`
            : 'Silakan masuk atau daftar akun untuk melanjutkan penyewaan mobil.';
        this.showAuthView('login', msg);
    },

    selectPublicCategory(cat) {
        const catSelect = document.getElementById('public-category-filter');
        if (catSelect) {
            catSelect.value = cat;
            this.renderPublicDashboard();
        }
    },

    resetPublicFilters() {
        const searchEl = document.getElementById('public-search-input');
        const catEl = document.getElementById('public-category-filter');
        const statusEl = document.getElementById('public-status-filter');
        if (searchEl) searchEl.value = '';
        if (catEl) catEl.value = 'all';
        if (statusEl) statusEl.value = 'all';
        this.renderPublicDashboard();
    },

    moveCardSheen(event, cardEl) {
        if (!cardEl) return;
        const rect = cardEl.getBoundingClientRect();
        const x = ((event.clientX - rect.left) / rect.width) * 100;
        const y = ((event.clientY - rect.top) / rect.height) * 100;
        cardEl.style.setProperty('--cx', `${x.toFixed(1)}%`);
        cardEl.style.setProperty('--cy', `${y.toFixed(1)}%`);
    },

    initHologramEffects() {
        if (holoInitialized) return;
        holoInitialized = true;

        const bindHoloStage = (stageId, cardId, angleReadoutId = null) => {
            const state = {
                hover: false,
                targetRx: 0,
                targetRy: 0,
                targetMx: 50,
                targetMy: 50,
                rx: 0,
                ry: 0,
                mx: 50,
                my: 50
            };

            const attachListeners = () => {
                const stage = document.getElementById(stageId);
                if (!stage || stage.dataset.holoBound === '1') return;
                stage.dataset.holoBound = '1';

                stage.addEventListener('pointermove', (e) => {
                    const rect = stage.getBoundingClientRect();
                    if (!rect.width || !rect.height) return;
                    const px = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
                    const py = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
                    state.hover = true;
                    state.targetRy = (px - 0.5) * 16;
                    state.targetRx = (0.5 - py) * 12;
                    state.targetMx = px * 100;
                    state.targetMy = py * 100;
                });

                stage.addEventListener('pointerleave', () => {
                    state.hover = false;
                });
            };

            const tick = (now) => {
                attachListeners();
                const card = document.getElementById(cardId);
                if (card && !card.closest('.hidden')) {
                    if (!state.hover) {
                        const t = now * 0.0012;
                        state.targetRx = Math.sin(t) * 2.8;
                        state.targetRy = Math.cos(t * 0.85) * 4.2;
                        state.targetMx = 50 + Math.cos(t * 0.9) * 22;
                        state.targetMy = 45 + Math.sin(t * 1.1) * 18;
                    }

                    state.rx += (state.targetRx - state.rx) * 0.1;
                    state.ry += (state.targetRy - state.ry) * 0.1;
                    state.mx += (state.targetMx - state.mx) * 0.12;
                    state.my += (state.targetMy - state.my) * 0.12;

                    const holoAngle = 110 + state.ry * 4.5 - state.rx * 3;
                    card.style.setProperty('--rx', `${state.rx.toFixed(2)}deg`);
                    card.style.setProperty('--ry', `${state.ry.toFixed(2)}deg`);
                    card.style.setProperty('--mx', `${state.mx.toFixed(1)}%`);
                    card.style.setProperty('--my', `${state.my.toFixed(1)}%`);
                    card.style.setProperty('--holo-angle', `${holoAngle.toFixed(1)}deg`);

                    if (angleReadoutId) {
                        const readout = document.getElementById(angleReadoutId);
                        if (readout) {
                            readout.textContent = `3D • ${state.rx.toFixed(1)}° / ${state.ry.toFixed(1)}°`;
                        }
                    }
                }
                requestAnimationFrame(tick);
            };

            requestAnimationFrame(tick);
        };

        bindHoloStage('hero-holo-stage', 'hero-holo-card', 'hero-holo-angle');
        bindHoloStage('preview-holo-stage', 'preview-holo-card', null);

        const heroStageEl = document.getElementById('hero-holo-stage');
        if (heroStageEl) {
            heroStageEl.addEventListener('mouseenter', () => this.stopHeroAutoplay());
            heroStageEl.addEventListener('mouseleave', () => {
                if (heroAutoplay) this.startHeroAutoplay();
            });
        }
    },

    getSpotlightCars() {
        const cars = appState.cars || [];
        return cars.filter(c => c.gambar_url);
    },

    startHeroAutoplay() {
        this.stopHeroAutoplay();
        if (!heroAutoplay) return;
        const list = this.getSpotlightCars();
        if (list.length <= 1) return;
        heroAutoplayTimer = setInterval(() => {
            const pub = document.getElementById('public-dashboard');
            const previewModal = document.getElementById('public-preview-modal');
            if (!pub || pub.classList.contains('hidden')) return;
            if (previewModal && !previewModal.classList.contains('hidden')) return;
            this.stepHeroSpotlight(1);
        }, 5500);
    },

    stopHeroAutoplay() {
        if (heroAutoplayTimer) {
            clearInterval(heroAutoplayTimer);
            heroAutoplayTimer = null;
        }
    },

    toggleHeroAutoplay() {
        heroAutoplay = !heroAutoplay;
        const btn = document.getElementById('hero-autoplay-btn');
        if (btn) {
            btn.innerHTML = heroAutoplay
                ? '<i class="fa-solid fa-pause mr-1"></i> Auto'
                : '<i class="fa-solid fa-play mr-1"></i> Paused';
        }
        if (heroAutoplay) {
            this.startHeroAutoplay();
        } else {
            this.stopHeroAutoplay();
        }
    },

    setHeroSpotlight(index) {
        const list = this.getSpotlightCars();
        if (!list.length) return;
        heroSpotlightIndex = ((index % list.length) + list.length) % list.length;
        this.renderHeroSpotlight();
    },

    stepHeroSpotlight(delta) {
        const list = this.getSpotlightCars();
        if (!list.length) return;
        heroSpotlightIndex = ((heroSpotlightIndex + delta) % list.length + list.length) % list.length;
        this.renderHeroSpotlight();
    },

    renderHeroSpotlight() {
        const list = this.getSpotlightCars();
        const heroImg = document.getElementById('hero-featured-img');
        const holoImg = document.getElementById('hero-holo-img');
        const dotsEl = document.getElementById('hero-spotlight-dots');

        if (!list.length) {
            if (heroImg) heroImg.classList.add('hidden');
            return;
        }

        if (heroSpotlightIndex >= list.length) heroSpotlightIndex = 0;
        const car = list[heroSpotlightIndex];
        const ready = car.status === 'ready';

        if (heroImg && car.gambar_url) {
            heroImg.src = car.gambar_url;
            heroImg.alt = car.nama_mobil || 'AstroRent Fleet';
            heroImg.classList.remove('hidden');
        }

        if (holoImg) {
            holoImg.style.opacity = '0.6';
            holoImg.src = car.gambar_url;
            holoImg.alt = car.nama_mobil || 'AstroRent Unit';
            holoImg.className = `holo-img-motion w-full h-full object-cover ${!ready ? 'grayscale opacity-75' : ''}`;
            requestAnimationFrame(() => {
                holoImg.style.opacity = '1';
            });
        }

        const catEl = document.getElementById('hero-holo-category');
        const statusEl = document.getElementById('hero-holo-status');
        const titleEl = document.getElementById('hero-holo-title');
        const specsEl = document.getElementById('hero-holo-specs');
        const priceEl = document.getElementById('hero-holo-price');
        const rentBtn = document.getElementById('hero-rent-btn');

        if (catEl) catEl.textContent = car.kategori || 'FLEET';
        if (titleEl) titleEl.textContent = car.nama_mobil || '-';
        if (specsEl) specsEl.textContent = `${car.transmisi || '-'} • ${car.kapasitas || '-'}`;
        if (priceEl) priceEl.textContent = this.rupiah(car.harga_per_hari || 0);

        if (statusEl) {
            if (ready) {
                statusEl.textContent = '● READY';
                statusEl.className = 'bg-white text-zinc-950 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm shadow';
            } else {
                statusEl.textContent = 'SEDANG DIRENTAL';
                statusEl.className = 'bg-zinc-800 text-zinc-200 border border-white/20 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm';
            }
        }

        if (rentBtn) {
            rentBtn.disabled = !ready;
            rentBtn.className = ready
                ? 'bg-white hover:bg-zinc-200 text-zinc-950 font-extrabold px-4 py-2 rounded-sm text-[11px] uppercase tracking-wider transition'
                : 'bg-zinc-800 text-zinc-400 font-bold px-4 py-2 rounded-sm text-[11px] uppercase tracking-wider cursor-not-allowed';
            rentBtn.innerHTML = ready
                ? 'Sewa Unit <i class="fa-solid fa-arrow-right ml-1"></i>'
                : 'Sedang Dirental';
        }

        if (dotsEl) {
            dotsEl.innerHTML = list.map((item, idx) => {
                const active = idx === heroSpotlightIndex;
                return `<button type="button" onclick="App.setHeroSpotlight(${idx})" class="px-2.5 py-1 rounded-sm text-[10px] font-bold uppercase tracking-wider border transition ${active
                    ? 'bg-white text-zinc-950 border-white'
                    : 'bg-white/5 text-zinc-300 border-white/20 hover:bg-white/15'
                    }">${String(idx + 1).padStart(2, '0')} • ${this.escapeHtml(item.nama_mobil)}</button>`;
            }).join('');
        }
    },

    openHeroInspect() {
        const list = this.getSpotlightCars();
        const car = list[heroSpotlightIndex] || (appState.cars || [])[0];
        if (car) {
            this.openPublicPreview(car.id);
        }
    },

    rentHeroSpotlight() {
        const list = this.getSpotlightCars();
        const car = list[heroSpotlightIndex];
        if (car && car.status === 'ready') {
            this.startRentFromPublic(car.id);
        }
    },

    openPublicPreview(carId) {
        const car = (appState.cars || []).find(c => c.id === carId);
        if (!car) return;
        previewCarId = car.id;
        const ready = car.status === 'ready';

        document.getElementById('preview-car-name').textContent = car.nama_mobil || '-';
        const imgEl = document.getElementById('preview-car-img');
        imgEl.src = car.gambar_url;
        imgEl.alt = car.nama_mobil;
        imgEl.className = `holo-img-motion w-full h-full object-cover ${!ready ? 'grayscale opacity-75' : ''}`;

        document.getElementById('preview-car-category').textContent = car.kategori || '-';
        const statusEl = document.getElementById('preview-car-status');
        statusEl.textContent = ready ? '● READY' : 'SEDANG DIRENTAL';
        statusEl.className = ready
            ? 'bg-white text-zinc-950 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm'
            : 'bg-zinc-800 text-zinc-200 border border-white/20 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm';

        document.getElementById('preview-car-specs').textContent = `${car.transmisi || '-'} • ${car.kapasitas || '-'}`;
        document.getElementById('preview-car-desc').textContent = (car.deskripsi || '').trim() || 'Unit eksekutif siap jalan & terinspeksi berkala.';
        document.getElementById('preview-car-daily').textContent = `${this.rupiah(car.harga_per_hari || 0)} / hari`;

        const rentBtn = document.getElementById('preview-rent-btn');
        rentBtn.disabled = !ready;
        rentBtn.className = ready
            ? 'px-6 py-2.5 rounded-sm bg-white hover:bg-zinc-200 text-zinc-950 text-xs font-extrabold uppercase tracking-wider transition'
            : 'px-6 py-2.5 rounded-sm bg-zinc-800 text-zinc-400 text-xs font-bold uppercase tracking-wider cursor-not-allowed';
        rentBtn.innerHTML = ready
            ? 'Lanjut Sewa Unit Ini <i class="fa-solid fa-arrow-right ml-1"></i>'
            : 'Unit Sedang Dirental';

        const slider = document.getElementById('preview-days-slider');
        if (slider) slider.value = '1';
        this.updatePublicPreviewCalc();

        document.getElementById('public-preview-modal').classList.remove('hidden');
    },

    closePublicPreview() {
        document.getElementById('public-preview-modal').classList.add('hidden');
    },

    updatePublicPreviewCalc() {
        const car = (appState.cars || []).find(c => c.id === previewCarId);
        if (!car) return;
        const days = Math.max(1, parseInt(document.getElementById('preview-days-slider').value) || 1);
        const daily = parseInt(car.harga_per_hari) || 0;
        const normal = days * daily;
        const member = Math.round(normal * 0.85);
        document.getElementById('preview-days-label').textContent = `${days} Hari`;
        document.getElementById('preview-total-normal').textContent = this.rupiah(normal);
        document.getElementById('preview-total-member').textContent = this.rupiah(member);
    },

    rentFromPreview() {
        if (!previewCarId) return;
        const targetId = previewCarId;
        this.closePublicPreview();
        this.startRentFromPublic(targetId);
    },

    renderPublicDashboard() {
        const cars = appState.cars || [];
        const stats = appState.public_stats || {
            total_cars: cars.length,
            ready_cars: cars.filter(c => c.status === 'ready').length,
            completed_rentals: 0,
            min_price: cars.length ? Math.min(...cars.map(c => parseInt(c.harga_per_hari) || 0)) : 0
        };

        document.getElementById('pub-stat-total').textContent = stats.total_cars;
        document.getElementById('pub-stat-ready').textContent = stats.ready_cars;
        document.getElementById('pub-stat-minprice').textContent = this.rupiah(stats.min_price || 0);
        document.getElementById('pub-stat-completed').textContent = stats.completed_rentals || 0;

        this.renderHeroSpotlight();
        if (heroAutoplay && !heroAutoplayTimer) {
            this.startHeroAutoplay();
        }

        const catSelect = document.getElementById('public-category-filter');
        const currentCat = catSelect.value || 'all';
        const categories = [...new Set(cars.map(c => (c.kategori || '').trim()).filter(Boolean))];
        catSelect.innerHTML = '<option value="all">Semua Kategori</option>' + categories.map(cat =>
            `<option value="${this.escapeHtml(cat)}">${this.escapeHtml(cat)}</option>`
        ).join('');
        catSelect.value = categories.includes(currentCat) ? currentCat : 'all';

        const activeCat = catSelect.value || 'all';
        const tabsContainer = document.getElementById('public-category-tabs');
        if (tabsContainer) {
            const tabItems = [{ value: 'all', label: 'Semua Model' }].concat(
                categories.map(cat => ({ value: cat, label: cat }))
            );
            tabsContainer.innerHTML = tabItems.map(item => {
                const isActive = activeCat === item.value;
                return `<button type="button" onclick="App.selectPublicCategory('${this.escapeHtml(item.value)}')" class="px-3.5 py-2 rounded-sm text-xs font-bold uppercase tracking-wider border transition ${isActive
                    ? 'bg-zinc-950 text-white border-zinc-950'
                    : 'bg-white text-zinc-600 border-zinc-300 hover:border-zinc-950 hover:text-zinc-950'
                    }">${this.escapeHtml(item.label)}</button>`;
            }).join('');
        }

        const query = (document.getElementById('public-search-input').value || '').trim().toLowerCase();
        const statusFilter = document.getElementById('public-status-filter').value || 'all';
        const catFilter = activeCat;

        const hasActiveFilter = Boolean(query) || statusFilter !== 'all' || catFilter !== 'all';
        const resetBtn = document.getElementById('public-reset-filter');
        if (resetBtn) {
            resetBtn.classList.toggle('hidden', !hasActiveFilter);
        }

        const filtered = cars.filter(car => {
            if (statusFilter !== 'all' && car.status !== statusFilter) return false;
            if (catFilter !== 'all' && (car.kategori || '').trim() !== catFilter) return false;
            if (query) {
                const hay = `${car.nama_mobil} ${car.kategori} ${car.transmisi} ${car.kapasitas} ${car.deskripsi || ''}`.toLowerCase();
                if (!hay.includes(query)) return false;
            }
            return true;
        });

        const countEl = document.getElementById('public-result-count');
        if (countEl) {
            countEl.textContent = `Menampilkan ${filtered.length} dari ${cars.length} unit armada`;
        }

        const grid = document.getElementById('public-car-grid');
        if (!filtered.length) {
            grid.innerHTML = `
                <div class="col-span-full bg-white rounded-md border border-zinc-200 p-12 text-center space-y-3">
                    <i class="fa-solid fa-car-burst text-3xl text-zinc-300"></i>
                    <p class="font-bold text-zinc-800">Tidak ada unit armada yang sesuai dengan filter.</p>
                    <p class="text-xs text-zinc-500">Coba ubah kata kunci pencarian atau pilih kategori model lain.</p>
                    <button type="button" onclick="App.resetPublicFilters()" class="mt-1 inline-flex items-center gap-1.5 bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2 rounded-sm transition">Reset Filter</button>
                </div>
            `;
            return;
        }

        grid.innerHTML = filtered.map(car => {
            const ready = car.status === 'ready';
            const desc = (car.deskripsi || '').trim();
            return `
                <div onmousemove="App.moveCardSheen(event, this)" class="porsche-card bg-white rounded-md border ${ready ? 'border-zinc-200' : 'border-zinc-300 opacity-85'} overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="relative h-56 bg-zinc-900 overflow-hidden group cursor-pointer" onclick="App.openPublicPreview('${this.escapeHtml(car.id)}')">
                            <img src="${this.escapeHtml(car.gambar_url)}" alt="${this.escapeHtml(car.nama_mobil)}" class="porsche-card-img w-full h-full object-cover ${!ready ? 'grayscale opacity-70' : ''}">
                            <div class="porsche-card-sheen absolute inset-0"></div>
                            <div class="absolute inset-0 bg-gradient-to-t from-zinc-950/80 via-transparent to-transparent pointer-events-none"></div>
                            <div class="absolute top-3.5 left-3.5">
                                <span class="bg-zinc-950/85 backdrop-blur text-white border border-white/15 text-[10px] font-bold uppercase tracking-[0.16em] px-2.5 py-1 rounded-sm">${this.escapeHtml(car.kategori)}</span>
                            </div>
                            <div class="absolute top-3.5 right-3.5">
                                ${ready
                    ? `<span class="bg-white text-zinc-950 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm shadow">● READY</span>`
                    : `<span class="bg-zinc-800/95 text-zinc-300 border border-white/15 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm">SEDANG DIRENTAL</span>`
                }
                            </div>
                            <div class="absolute bottom-3.5 left-4 right-4 text-white flex items-end justify-between gap-2">
                                <div>
                                    <h3 class="text-xl font-extrabold tracking-tight leading-tight">${this.escapeHtml(car.nama_mobil)}</h3>
                                    <p class="text-[11px] uppercase tracking-[0.14em] text-zinc-300 mt-0.5">${this.escapeHtml(car.transmisi)} • ${this.escapeHtml(car.kapasitas)}</p>
                                </div>
                                <span class="opacity-0 group-hover:opacity-100 transition bg-white/15 backdrop-blur border border-white/25 text-white text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-sm">
                                    <i class="fa-solid fa-cube mr-1"></i> 3D
                                </span>
                            </div>
                        </div>
                        <div class="p-5 pb-3">
                            ${desc
                    ? `<p class="text-xs text-zinc-600 leading-relaxed whitespace-pre-line">${this.escapeHtml(desc)}</p>`
                    : `<p class="text-xs text-zinc-400 italic">Unit eksekutif siap jalan &amp; terinspeksi berkala.</p>`
                }
                        </div>
                    </div>
                    <div class="p-5 pt-2">
                        <div class="border-t border-zinc-200 pt-3.5 mb-3.5 flex justify-between items-baseline">
                            <span class="text-[11px] uppercase tracking-wider font-bold text-zinc-400">Mulai Dari</span>
                            <span class="text-lg font-extrabold text-zinc-950 tabular-nums">${this.rupiah(car.harga_per_hari)}<span class="text-xs font-semibold text-zinc-400"> / hari</span></span>
                        </div>
                        <div class="grid grid-cols-5 gap-2">
                            <button type="button" onclick="App.openPublicPreview('${this.escapeHtml(car.id)}')" class="col-span-2 bg-zinc-100 hover:bg-zinc-200 text-zinc-900 border border-zinc-300 font-bold py-3 rounded-sm text-[11px] uppercase tracking-wider transition flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-cube text-[10px]"></i> 3D View
                            </button>
                            ${ready
                    ? `<button onclick="App.startRentFromPublic('${this.escapeHtml(car.id)}')" class="col-span-3 bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-[11px] uppercase tracking-[0.12em] transition flex items-center justify-center gap-1.5">Sewa Unit <i class="fa-solid fa-arrow-right text-[10px]"></i></button>`
                    : `<button disabled class="col-span-3 bg-zinc-200 text-zinc-500 font-bold py-3 rounded-sm text-[11px] uppercase tracking-[0.12em] cursor-not-allowed">Dirental</button>`
                }
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    },

    // --- AUTENTIKASI, LUPA SANDI OTP GMAIL & PENGATURAN PASSWORD ---
    switchTab(tab) {
        const isLogin = tab !== 'register';
        const isRegister = tab === 'register';

        document.getElementById('form-login').classList.toggle('hidden', !isLogin);
        document.getElementById('form-register').classList.toggle('hidden', !isRegister);

        document.getElementById('tab-login').className = isLogin
            ? 'py-2 text-xs sm:text-sm font-bold rounded-lg bg-white text-zinc-950 shadow-sm'
            : 'py-2 text-xs sm:text-sm font-bold rounded-lg text-zinc-500';
        document.getElementById('tab-register').className = isRegister
            ? 'py-2 text-xs sm:text-sm font-bold rounded-lg bg-white text-zinc-950 shadow-sm'
            : 'py-2 text-xs sm:text-sm font-bold rounded-lg text-zinc-500';

        const subtitle = document.getElementById('auth-subtitle');
        subtitle.textContent = isRegister
            ? 'Daftar akun baru dan dapatkan Kartu Member Digital gratis'
            : 'Masuk ke akun AstroRent untuk melanjutkan penyewaan';
    },

    setForgotFeedback(type, message) {
        const box = document.getElementById('forgot-feedback');
        if (!message) {
            box.textContent = '';
            box.className = 'hidden rounded-xl p-3 text-xs font-semibold';
            return;
        }
        const clsMap = {
            success: 'bg-zinc-900 border border-zinc-900 text-white',
            error: 'bg-zinc-100 border-2 border-zinc-800 text-zinc-900',
            info: 'bg-zinc-100 border border-zinc-300 text-zinc-800'
        };
        box.textContent = message;
        box.className = `rounded-xl p-3 text-xs font-semibold ${clsMap[type] || clsMap.info}`;
    },

    setForgotStep(step) {
        document.getElementById('form-forgot-request').classList.toggle('hidden', step !== 1);
        document.getElementById('form-forgot-verify').classList.toggle('hidden', step !== 2);
        document.getElementById('form-forgot-reset').classList.toggle('hidden', step !== 3);

        [1, 2, 3].forEach(idx => {
            const el = document.getElementById(`forgot-step-badge-${idx}`);
            if (idx === step) {
                el.className = 'text-zinc-950 font-extrabold';
            } else if (idx < step) {
                el.className = 'text-zinc-700 font-bold';
            } else {
                el.className = 'text-zinc-400';
            }
        });
    },

    startOtpCooldown(seconds = 60) {
        if (forgotState.cooldownTimer) {
            clearInterval(forgotState.cooldownTimer);
            forgotState.cooldownTimer = null;
        }
        const btn = document.getElementById('btn-forgot-resend');
        forgotState.cooldownRemaining = Math.max(0, parseInt(seconds) || 0);

        const updateLabel = () => {
            if (forgotState.cooldownRemaining > 0) {
                btn.disabled = true;
                btn.textContent = `Kirim Ulang (${forgotState.cooldownRemaining}d)`;
            } else {
                btn.disabled = false;
                btn.textContent = 'Kirim Ulang OTP';
                if (forgotState.cooldownTimer) {
                    clearInterval(forgotState.cooldownTimer);
                    forgotState.cooldownTimer = null;
                }
            }
        };

        updateLabel();
        if (forgotState.cooldownRemaining > 0) {
            forgotState.cooldownTimer = setInterval(() => {
                forgotState.cooldownRemaining = Math.max(0, forgotState.cooldownRemaining - 1);
                updateLabel();
            }, 1000);
        }
    },

    resetForgotFlow() {
        if (forgotState.cooldownTimer) {
            clearInterval(forgotState.cooldownTimer);
            forgotState.cooldownTimer = null;
        }
        forgotState.verifiedOtp = '';
        document.getElementById('forgot-otp').value = '';
        document.getElementById('forgot-new-password').value = '';
        document.getElementById('forgot-confirm-password').value = '';
        this.setForgotFeedback('', '');
        this.setForgotStep(1);
    },

    async requestPasswordOtp(e) {
        e.preventDefault();
        const email = document.getElementById('forgot-email').value.trim().toLowerCase();
        const btn = document.getElementById('btn-forgot-send');
        btn.disabled = true;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Mengirim OTP ke Gmail...';
        this.setForgotFeedback('', '');

        const data = await this.apiJson(`${API_URL}?action=request_password_otp`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email })
        });

        btn.disabled = false;
        btn.innerHTML = originalHtml;

        if (data.status === 'success') {
            forgotState.email = email;
            document.getElementById('forgot-target-email').textContent = email;
            document.getElementById('forgot-otp').value = '';
            this.setForgotStep(2);
            this.setForgotFeedback('success', data.message);
            this.startOtpCooldown(data.cooldown_seconds || 60);
        } else {
            this.setForgotFeedback('error', data.message || 'Gagal mengirim OTP.');
        }
    },

    async resendPasswordOtp() {
        if (!forgotState.email) {
            this.setForgotStep(1);
            return;
        }
        const btn = document.getElementById('btn-forgot-resend');
        btn.disabled = true;
        btn.textContent = 'Mengirim...';
        this.setForgotFeedback('', '');

        const data = await this.apiJson(`${API_URL}?action=request_password_otp`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: forgotState.email })
        });

        if (data.status === 'success') {
            this.setForgotFeedback('success', data.message);
            this.startOtpCooldown(data.cooldown_seconds || 60);
        } else {
            this.setForgotFeedback('error', data.message || 'Gagal mengirim ulang OTP.');
            btn.disabled = false;
            btn.textContent = 'Kirim Ulang OTP';
        }
    },

    async verifyPasswordOtp(e) {
        e.preventDefault();
        const otp = document.getElementById('forgot-otp').value.replace(/\s+/g, '');
        const btn = document.getElementById('btn-forgot-verify');
        btn.disabled = true;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Memverifikasi...';
        this.setForgotFeedback('', '');

        const data = await this.apiJson(`${API_URL}?action=verify_password_otp`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: forgotState.email, otp })
        });

        btn.disabled = false;
        btn.innerHTML = originalHtml;

        if (data.status === 'success') {
            forgotState.verifiedOtp = otp;
            document.getElementById('forgot-new-password').value = '';
            document.getElementById('forgot-confirm-password').value = '';
            this.setForgotStep(3);
            this.setForgotFeedback('success', data.message);
        } else {
            this.setForgotFeedback('error', data.message || 'Kode OTP tidak valid.');
        }
    },

    async resetPasswordWithOtp(e) {
        e.preventDefault();
        const new_password = document.getElementById('forgot-new-password').value;
        const confirm_password = document.getElementById('forgot-confirm-password').value;

        if (new_password.length < 6) {
            this.setForgotFeedback('error', 'Kata sandi baru minimal 6 karakter!');
            return;
        }
        if (new_password !== confirm_password) {
            this.setForgotFeedback('error', 'Konfirmasi kata sandi baru tidak cocok!');
            return;
        }

        const btn = document.getElementById('btn-forgot-save');
        btn.disabled = true;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Menyimpan...';
        this.setForgotFeedback('', '');

        const data = await this.apiJson(`${API_URL}?action=reset_password_with_otp`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                email: forgotState.email,
                otp: forgotState.verifiedOtp,
                new_password,
                confirm_password
            })
        });

        btn.disabled = false;
        btn.innerHTML = originalHtml;

        if (data.status === 'success') {
            alert(data.message);
            const resetEmail = forgotState.email;
            this.resetForgotFlow();
            document.getElementById('login-email').value = resetEmail;
            document.getElementById('login-password').value = '';
            this.showAuthView('login', 'Kata sandi baru berhasil disimpan ke akun Anda. Silakan masuk.');
        } else {
            this.setForgotFeedback('error', data.message || 'Gagal mereset kata sandi.');
        }
    },

    async goToForgotFromModal() {
        const userEmail = (appState.user && appState.user.email) ? appState.user.email : '';
        if (!confirm('Untuk mereset kata sandi menggunakan OTP Gmail, sesi login saat ini akan keluar. Lanjutkan?')) {
            return;
        }
        this.closePasswordModal();
        await fetch(`${API_URL}?action=logout`);
        appState.user = null;
        this.showForgotView('Masukkan email Gmail terdaftar Anda untuk menerima kode OTP reset kata sandi.');
        if (userEmail) {
            document.getElementById('forgot-email').value = userEmail;
        }
    },

    async login(e) {
        e.preventDefault();
        const payload = {
            email: document.getElementById('login-email').value,
            password: document.getElementById('login-password').value
        };
        const data = await this.apiJson(`${API_URL}?action=login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        if (data.status === 'success') {
            this.refreshState();
        } else {
            alert(data.message);
        }
    },

    async register(e) {
        e.preventDefault();
        const payload = {
            nama: document.getElementById('reg-name').value,
            no_hp: document.getElementById('reg-phone').value,
            email: document.getElementById('reg-email').value,
            password: document.getElementById('reg-password').value
        };
        const data = await this.apiJson(`${API_URL}?action=register`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        alert(data.message);
        if (data.status === 'success') this.refreshState();
    },

    async logout() {
        await fetch(`${API_URL}?action=logout`);
        pendingAuthCarId = null;
        document.getElementById('auth-view').classList.add('hidden');
        document.getElementById('forgot-view').classList.add('hidden');
        await this.refreshState();
    },

    openPasswordModal() {
        document.getElementById('form-change-password').reset();
        document.getElementById('password-modal').classList.remove('hidden');
    },

    closePasswordModal() {
        document.getElementById('password-modal').classList.add('hidden');
    },

    async submitChangePassword(e) {
        e.preventDefault();
        const old_password = document.getElementById('old-password').value;
        const new_password = document.getElementById('new-password').value;
        const confirm_password = document.getElementById('confirm-password').value;

        if (new_password !== confirm_password) {
            alert('Konfirmasi password baru tidak cocok!');
            return;
        }

        const data = await this.apiJson(`${API_URL}?action=change_password`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ old_password, new_password, confirm_password })
        });
        alert(data.message);
        if (data.status === 'success') {
            this.closePasswordModal();
        }
    },

    // --- TAMPILAN USER ---
    isDocsComplete(user) {
        return Boolean(
            user &&
            (user.no_ktp || '').trim().length === 16 &&
            (user.no_sim || '').trim().length >= 6 &&
            (user.alamat || '').trim().length > 0 &&
            (user.foto_ktp || '').trim().length > 0 &&
            (user.foto_sim || '').trim().length > 0
        );
    },

    renderUser() {
        const { user, cars, rentals } = appState;
        document.getElementById('card-member-name').textContent = user.nama;
        document.getElementById('card-member-id').textContent = user.member_id;

        const btnClaim = document.getElementById('btn-claim-promo');
        const promoText = document.getElementById('card-promo-status');
        const promoClaimed = parseInt(user.promo_claimed) === 1;
        const promoUsed = parseInt(user.promo_used) === 1;

        if (promoUsed) {
            promoText.textContent = 'SUDAH TERPAKAI (Berlaku 1x Pakai)';
            btnClaim.textContent = '✓ Voucher Terpakai';
            btnClaim.disabled = true;
            btnClaim.className = 'bg-zinc-700 text-zinc-300 font-extrabold text-xs px-4 py-2 rounded-sm cursor-not-allowed';
        } else if (promoClaimed) {
            promoText.textContent = 'AKTIF (Diskon 15% • 1x Pakai)';
            btnClaim.textContent = '✓ Promo Diklaim';
            btnClaim.disabled = true;
            btnClaim.className = 'bg-zinc-200 text-zinc-950 font-extrabold text-xs px-4 py-2 rounded-sm';
        } else {
            promoText.textContent = 'Tersedia untuk diklaim (1x pakai)';
            btnClaim.innerHTML = '<i class="fa-solid fa-ticket mr-1"></i> Klaim Promo 15%';
            btnClaim.disabled = false;
            btnClaim.className = 'bg-white hover:bg-zinc-200 text-zinc-950 font-extrabold text-xs px-4 py-2 rounded-sm uppercase tracking-wider shadow';
        }

        // Render pemberitahuan status pembayaran & konfirmasi rental user
        const notifBox = document.getElementById('user-notifications');
        const notifItems = [];
        rentals.forEach(r => {
            if (r.status === 'rejected_payment') {
                notifItems.push(`
                    <div class="bg-zinc-100 border-2 border-zinc-900 rounded-md p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1 text-xs sm:text-sm">
                            <p class="font-extrabold text-zinc-950"><i class="fa-solid fa-circle-exclamation mr-1.5"></i> Pembayaran Rental Ditolak Admin (${this.escapeHtml(r.nama_mobil)} • ${this.escapeHtml(r.id)})</p>
                            <p class="text-zinc-700"><strong>Alasan Penolakan:</strong> ${this.escapeHtml(r.alasan_penolakan || 'Bukti pembayaran tidak valid.')}</p>
                            <p class="text-zinc-600 text-xs">Silakan unggah ulang bukti pembayaran yang benar atau batalkan pesanan Anda.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button onclick="App.openPaymentProofModal('${this.escapeHtml(r.id)}')" class="bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold px-3.5 py-2 rounded-sm">
                                <i class="fa-solid fa-upload mr-1"></i> Upload Ulang Bukti
                            </button>
                            <button onclick="App.cancelRental('${this.escapeHtml(r.id)}')" class="bg-white hover:bg-zinc-100 text-zinc-900 border border-zinc-300 text-xs font-bold px-3 py-2 rounded-sm">Batalkan</button>
                        </div>
                    </div>
                `);
            } else if (r.status === 'awaiting_payment') {
                notifItems.push(`
                    <div class="bg-zinc-50 border border-zinc-300 rounded-md p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs sm:text-sm">
                            <p class="font-extrabold text-zinc-950"><i class="fa-solid fa-receipt mr-1.5"></i> Menunggu Upload Bukti Pembayaran ${this.escapeHtml(r.metode_bayar)} (${this.escapeHtml(r.nama_mobil)} • ${this.escapeHtml(r.id)})</p>
                            <p class="text-zinc-600 text-xs mt-0.5">Total tagihan: <strong>${this.rupiah(r.total_harga)}</strong>. Unggah bukti pembayaran agar Admin dapat memverifikasi pesanan.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button onclick="App.openPaymentProofModal('${this.escapeHtml(r.id)}')" class="bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold px-3.5 py-2 rounded-sm">
                                <i class="fa-solid fa-upload mr-1"></i> Upload Bukti Bayar
                            </button>
                            <button onclick="App.cancelRental('${this.escapeHtml(r.id)}')" class="bg-white hover:bg-zinc-100 text-zinc-700 border border-zinc-300 text-xs font-bold px-3 py-2 rounded-sm">Batalkan</button>
                        </div>
                    </div>
                `);
            } else if (r.status === 'waiting_approval') {
                notifItems.push(`
                    <div class="bg-zinc-50 border border-zinc-300 rounded-md p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs sm:text-sm">
                            <p class="font-extrabold text-zinc-950"><i class="fa-solid fa-hourglass-half mr-1.5"></i> Menunggu Verifikasi &amp; Persetujuan Admin (${this.escapeHtml(r.nama_mobil)} • ${this.escapeHtml(r.id)})</p>
                            <p class="text-zinc-600 text-xs mt-0.5">Pembayaran (${this.escapeHtml(r.metode_bayar)}) sedang diperiksa keasliannya oleh Admin.</p>
                        </div>
                        <button onclick="App.cancelRental('${this.escapeHtml(r.id)}')" class="bg-white hover:bg-zinc-100 text-zinc-700 border border-zinc-300 text-xs font-bold px-3 py-2 rounded-sm">Batalkan Pesanan</button>
                    </div>
                `);
            } else if (r.status === 'active') {
                notifItems.push(`
                    <div class="bg-zinc-950 border border-zinc-800 text-white rounded-md p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs sm:text-sm">
                            <p class="font-extrabold text-white"><i class="fa-solid fa-circle-check mr-1.5"></i> Rental Dikonfirmasi Admin! (${this.escapeHtml(r.nama_mobil)} • ${this.escapeHtml(r.id)})</p>
                            <p class="text-zinc-300 text-xs mt-0.5">Mobil yang Anda rental sudah dikonfirmasi. Batas pengembalian: <strong class="font-mono text-white">${this.escapeHtml(r.batas_kembali || '-')}</strong></p>
                        </div>
                        <button onclick="App.userConfirmReturn('${this.escapeHtml(r.id)}')" class="bg-white hover:bg-zinc-200 text-zinc-950 text-xs font-bold px-3.5 py-2 rounded-sm">
                            <i class="fa-solid fa-car-side mr-1"></i> Konfirmasi Mobil Dikembalikan
                        </button>
                    </div>
                `);
            } else if (r.status === 'return_requested') {
                notifItems.push(`
                    <div class="bg-zinc-100 border border-zinc-300 rounded-md p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs sm:text-sm">
                            <p class="font-extrabold text-zinc-950"><i class="fa-solid fa-clipboard-check mr-1.5"></i> Pengembalian Mobil Terkirim (${this.escapeHtml(r.nama_mobil)} • ${this.escapeHtml(r.id)})</p>
                            <p class="text-zinc-600 text-xs mt-0.5">Menunggu pengecekan akhir oleh Admin (tercatat kembali pada ${this.escapeHtml(r.waktu_user_kembali || '-')}).</p>
                        </div>
                    </div>
                `);
            }
        });
        if (notifItems.length > 0) {
            notifBox.innerHTML = notifItems.join('');
            notifBox.classList.remove('hidden');
        } else {
            notifBox.innerHTML = '';
            notifBox.classList.add('hidden');
        }

        // Render status kelengkapan dokumen KTP & SIM user
        const docsComplete = this.isDocsComplete(user);
        const docsCard = document.getElementById('user-docs-card');
        const docsBadge = document.getElementById('user-docs-badge');
        const docsSummary = document.getElementById('user-docs-summary');
        const docsThumbs = document.getElementById('user-docs-thumbs');
        const btnOpenDocs = document.getElementById('btn-open-docs');

        if (docsComplete) {
            docsCard.className = 'bg-zinc-100/80 rounded-lg p-6 border border-zinc-300 flex flex-col lg:flex-row lg:items-center justify-between gap-4';
            docsBadge.className = 'text-xs font-extrabold px-3 py-1 rounded-sm bg-zinc-950 text-white';
            docsBadge.textContent = '✓ Data Lengkap & Terverifikasi';
            docsSummary.innerHTML = `NIK/KTP: <strong class="font-mono text-zinc-800">${this.escapeHtml(user.no_ktp)}</strong> • No. SIM: <strong class="font-mono text-zinc-800">${this.escapeHtml(user.no_sim)}</strong><br>Alamat: <span class="text-zinc-700">${this.escapeHtml(user.alamat)}</span>`;
            docsThumbs.classList.remove('hidden');
            docsThumbs.innerHTML = `
                <a href="${this.escapeHtml(user.foto_ktp)}" target="_blank" class="inline-flex items-center gap-2 bg-white px-2.5 py-1.5 rounded-sm border border-zinc-300 text-[11px] font-bold text-zinc-700 hover:border-zinc-950">
                    <img src="${this.escapeHtml(user.foto_ktp)}" alt="KTP" class="w-8 h-6 object-cover rounded-sm"> Foto KTP
                </a>
                <a href="${this.escapeHtml(user.foto_sim)}" target="_blank" class="inline-flex items-center gap-2 bg-white px-2.5 py-1.5 rounded-sm border border-zinc-300 text-[11px] font-bold text-zinc-700 hover:border-zinc-950">
                    <img src="${this.escapeHtml(user.foto_sim)}" alt="SIM" class="w-8 h-6 object-cover rounded-sm"> Foto SIM
                </a>
            `;
            btnOpenDocs.className = 'bg-white hover:bg-zinc-100 text-zinc-900 border border-zinc-300 font-bold text-xs px-5 py-3 rounded-sm uppercase tracking-wider transition';
            btnOpenDocs.innerHTML = '<i class="fa-solid fa-pen-to-square mr-1.5"></i> Perbarui KTP &amp; SIM';
        } else {
            docsCard.className = 'bg-zinc-50 rounded-lg p-6 border-2 border-zinc-900 flex flex-col lg:flex-row lg:items-center justify-between gap-4';
            docsBadge.className = 'text-xs font-extrabold px-3 py-1 rounded-sm bg-zinc-900 text-white';
            docsBadge.textContent = '! Belum Lengkap (Wajib Sebelum Sewa)';
            docsSummary.textContent = 'Anda wajib melengkapi Nomor KTP (16 digit), Nomor SIM, Alamat lengkap, serta unggah Foto KTP dan Foto SIM sebelum dapat memesan rental mobil.';
            docsThumbs.classList.add('hidden');
            docsThumbs.innerHTML = '';
            btnOpenDocs.className = 'bg-zinc-950 hover:bg-zinc-800 text-white font-bold text-xs px-5 py-3 rounded-sm uppercase tracking-wider transition';
            btnOpenDocs.innerHTML = '<i class="fa-solid fa-file-circle-check mr-1.5"></i> Lengkapi Data KTP &amp; SIM';
        }

        document.getElementById('user-car-grid').innerHTML = cars.map(car => {
            const ready = car.status === 'ready';
            const desc = (car.deskripsi || '').trim();
            return `
                <div class="porsche-card bg-white rounded-md border ${ready ? 'border-zinc-200' : 'border-zinc-300 opacity-80'} overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="relative h-56 bg-zinc-900 overflow-hidden">
                            <img src="${this.escapeHtml(car.gambar_url)}" alt="${this.escapeHtml(car.nama_mobil)}" class="porsche-card-img w-full h-full object-cover ${!ready ? 'grayscale opacity-70' : ''}">
                            <div class="absolute inset-0 bg-gradient-to-t from-zinc-950/75 via-transparent to-transparent pointer-events-none"></div>
                            <div class="absolute top-3.5 left-3.5">
                                <span class="bg-zinc-950/85 backdrop-blur text-white border border-white/15 text-[10px] font-bold uppercase tracking-[0.16em] px-2.5 py-1 rounded-sm">${this.escapeHtml(car.kategori)}</span>
                            </div>
                            <div class="absolute top-3.5 right-3.5">
                                ${ready
                    ? `<span class="bg-white text-zinc-950 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm shadow">● READY</span>`
                    : `<span class="bg-zinc-800/95 text-zinc-300 border border-white/15 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm">SEDANG DIRENTAL</span>`
                }
                            </div>
                            <div class="absolute bottom-3.5 left-4 right-4 text-white">
                                <h3 class="text-xl font-extrabold tracking-tight leading-tight">${this.escapeHtml(car.nama_mobil)}</h3>
                                <p class="text-[11px] uppercase tracking-[0.14em] text-zinc-300 mt-0.5">${this.escapeHtml(car.transmisi)} • ${this.escapeHtml(car.kapasitas)}</p>
                            </div>
                        </div>
                        <div class="p-5 pb-3">
                            ${desc
                    ? `<p class="text-xs text-zinc-600 leading-relaxed whitespace-pre-line">${this.escapeHtml(desc)}</p>`
                    : `<p class="text-xs text-zinc-400 italic">Belum ada deskripsi unit.</p>`
                }
                        </div>
                    </div>
                    <div class="p-5 pt-2">
                        <div class="border-t border-zinc-200 pt-3.5 mb-3.5 flex justify-between items-baseline">
                            <span class="text-[11px] uppercase tracking-wider font-bold text-zinc-400">Tarif / Hari</span>
                            <span class="text-lg font-extrabold text-zinc-950 tabular-nums">${this.rupiah(car.harga_per_hari)}</span>
                        </div>
                        ${ready
                    ? `<button onclick="App.openRentalModal('${this.escapeHtml(car.id)}')" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-[0.14em] transition">${docsComplete ? 'Rental Sekarang' : 'Lengkapi KTP/SIM & Sewa'}</button>`
                    : `<button disabled class="w-full bg-zinc-200 text-zinc-500 font-bold py-3 rounded-sm text-xs uppercase tracking-[0.14em] cursor-not-allowed">Tidak Ready</button>`
                }
                    </div>
                </div>
            `;
        }).join('');

        const activeCount = rentals.filter(r => ['awaiting_payment', 'waiting_approval', 'rejected_payment', 'active', 'return_requested'].includes(r.status)).length;
        document.getElementById('user-active-count').textContent = `${activeCount} Proses / Aktif`;
        document.getElementById('user-rentals-list').innerHTML = rentals.length ? rentals.map(r => {
            const badge = this.getStatusBadge(r.status);
            const lateFee = parseInt(r.denda_nominal || 0);
            const canUpload = r.status === 'awaiting_payment' || r.status === 'rejected_payment';
            const canCancel = ['awaiting_payment', 'waiting_approval', 'rejected_payment'].includes(r.status);
            const canReturn = r.status === 'active';

            return `
            <div class="p-3.5 rounded-md bg-zinc-50 border border-zinc-200 text-xs space-y-2">
                <div class="flex flex-wrap justify-between items-start gap-2">
                    <div>
                        <p class="font-bold text-zinc-950">${this.escapeHtml(r.nama_mobil)} (${r.durasi_hari} Hari • ${this.escapeHtml(r.metode_bayar)}) <span class="font-mono text-zinc-400">#${this.escapeHtml(r.id)}</span></p>
                        <p class="text-zinc-500 mt-0.5">
                            ${r.waktu_keluar ? `Keluar: ${this.escapeHtml(r.waktu_keluar)}` : `Dibuat: ${this.escapeHtml(r.waktu_perjanjian || '-')}`}
                            ${r.batas_kembali ? ` | Batas: <strong class="text-zinc-700">${this.escapeHtml(r.batas_kembali)}</strong>` : ''}
                            ${r.waktu_masuk ? ` | Masuk: ${this.escapeHtml(r.waktu_masuk)}` : ''}
                        </p>
                        ${r.status === 'rejected_payment' && r.alasan_penolakan ? `<p class="text-zinc-800 font-semibold mt-1">Alasan Ditolak: ${this.escapeHtml(r.alasan_penolakan)}</p>` : ''}
                        ${lateFee > 0 ? `<p class="text-zinc-800 font-bold mt-1">Denda Terlambat (${r.terlambat_hari} hari × ${r.denda_persen}%): ${this.rupiah(lateFee)}</p>` : ''}
                    </div>
                    <div class="text-right">
                        <p class="font-extrabold text-zinc-950">${this.rupiah(parseInt(r.total_harga) + lateFee)}</p>
                        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-sm font-bold ${badge.cls}">${badge.label}</span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-zinc-200/70">
                    <button onclick="App.openAgreementModal('${this.escapeHtml(r.id)}')" class="bg-white hover:bg-zinc-100 text-zinc-800 border border-zinc-300 font-bold px-2.5 py-1.5 rounded-sm transition">
                        <i class="fa-solid fa-file-contract mr-1"></i> Surat Perjanjian
                    </button>
                    ${r.bukti_pembayaran ? `<a href="${this.escapeHtml(r.bukti_pembayaran)}" target="_blank" class="bg-white hover:bg-zinc-100 text-zinc-700 border border-zinc-300 font-bold px-2.5 py-1.5 rounded-sm transition"><i class="fa-solid fa-image mr-1"></i> Lihat Bukti</a>` : ''}
                    ${canUpload ? `<button onclick="App.openPaymentProofModal('${this.escapeHtml(r.id)}')" class="bg-zinc-950 hover:bg-zinc-800 text-white font-bold px-3 py-1.5 rounded-sm transition"><i class="fa-solid fa-upload mr-1"></i> ${r.status === 'rejected_payment' ? 'Upload Ulang Bukti' : 'Upload Bukti'}</button>` : ''}
                    ${canReturn ? `<button onclick="App.userConfirmReturn('${this.escapeHtml(r.id)}')" class="bg-zinc-950 hover:bg-zinc-800 text-white font-bold px-3 py-1.5 rounded-sm transition"><i class="fa-solid fa-car-side mr-1"></i> Konfirmasi Dikembalikan</button>` : ''}
                    ${canCancel ? `<button onclick="App.cancelRental('${this.escapeHtml(r.id)}')" class="bg-white hover:bg-zinc-100 text-zinc-700 border border-zinc-300 font-bold px-3 py-1.5 rounded-sm transition"><i class="fa-solid fa-ban mr-1"></i> Batalkan Pesanan</button>` : ''}
                </div>
            </div>
            `;
        }).join('') : '<p class="text-sm text-zinc-400 text-center py-4">Belum ada riwayat penyewaan.</p>';
    },

    getStatusBadge(status) {
        switch (status) {
            case 'awaiting_payment': return { label: 'Menunggu Upload Bukti', cls: 'bg-zinc-200 text-zinc-800 border border-zinc-300' };
            case 'waiting_approval': return { label: 'Menunggu ACC Admin', cls: 'bg-zinc-100 text-zinc-700 border border-zinc-300' };
            case 'rejected_payment': return { label: 'Bukti Ditolak', cls: 'bg-zinc-800 text-white' };
            case 'active': return { label: 'Dikonfirmasi / Aktif', cls: 'bg-zinc-950 text-white' };
            case 'return_requested': return { label: 'Menunggu Cek Pengembalian', cls: 'bg-zinc-300 text-zinc-900' };
            case 'completed': return { label: 'Selesai', cls: 'bg-zinc-200 text-zinc-700' };
            case 'cancelled': return { label: 'Dibatalkan', cls: 'bg-zinc-100 text-zinc-500' };
            default: return { label: status || '-', cls: 'bg-zinc-100 text-zinc-700' };
        }
    },

    openDocsModal(carIdToContinue = null) {
        pendingRentalCarId = carIdToContinue;
        const u = appState.user || {};
        document.getElementById('form-user-docs').reset();
        document.getElementById('doc-no-ktp').value = u.no_ktp || '';
        document.getElementById('doc-no-sim').value = u.no_sim || '';
        document.getElementById('doc-alamat').value = u.alamat || '';

        const ktpInput = document.getElementById('doc-foto-ktp');
        const simInput = document.getElementById('doc-foto-sim');
        const ktpPrev = document.getElementById('doc-preview-ktp');
        const simPrev = document.getElementById('doc-preview-sim');

        if (u.foto_ktp) {
            ktpPrev.src = u.foto_ktp;
            ktpPrev.classList.remove('hidden');
            ktpInput.required = false;
        } else {
            ktpPrev.src = '';
            ktpPrev.classList.add('hidden');
            ktpInput.required = true;
        }

        if (u.foto_sim) {
            simPrev.src = u.foto_sim;
            simPrev.classList.remove('hidden');
            simInput.required = false;
        } else {
            simPrev.src = '';
            simPrev.classList.add('hidden');
            simInput.required = true;
        }

        document.getElementById('kyc-modal').classList.remove('hidden');
    },

    closeDocsModal() {
        pendingRentalCarId = null;
        document.getElementById('kyc-modal').classList.add('hidden');
    },

    previewDocFile(inputId, imgId) {
        const input = document.getElementById(inputId);
        const img = document.getElementById(imgId);
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = ev => {
                img.src = ev.target.result;
                img.classList.remove('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    },

    async submitDocs(e) {
        e.preventDefault();
        let box = document.getElementById('doc-status');
        if (!box) {
            box = document.createElement('p');
            box.id = 'doc-status';
            box.style.cssText = 'white-space:pre-wrap;word-break:break-word;font-size:12px;font-weight:700;color:#b91c1c';
            document.getElementById('form-user-docs').appendChild(box);
        }
        const show = msg => { box.textContent = msg; box.scrollIntoView({ block: 'nearest' }); };
        show('Mengirim data...');
        const formData = new FormData();
        formData.append('no_ktp', document.getElementById('doc-no-ktp').value.trim());
        formData.append('no_sim', document.getElementById('doc-no-sim').value.trim());
        formData.append('alamat', document.getElementById('doc-alamat').value.trim());

        const ktpFile = document.getElementById('doc-foto-ktp').files[0];
        const simFile = document.getElementById('doc-foto-sim').files[0];
        if (ktpFile) formData.append('foto_ktp', ktpFile);
        if (simFile) formData.append('foto_sim', simFile);

        let data;
        try {
            const res = await fetch(`${API_URL}?action=save_documents`, { method: 'POST', body: formData });
            const text = await res.text();
            try {
                data = JSON.parse(text);
            } catch (err) {
                show(`Gagal menyimpan (HTTP ${res.status}):\n${text.slice(0, 500)}`);
                return;
            }
        } catch (err) {
            show(`Tidak bisa menghubungi server: ${err.message}`);
            return;
        }
        show(data.message);
        alert(data.message);
        if (data.status === 'success') {
            const nextCarId = pendingRentalCarId;
            this.closeDocsModal();
            await this.refreshState();
            if (nextCarId) {
                this.openRentalModal(nextCarId);
            }
        }
    },

    async claimPromo() {
        const res = await fetch(`${API_URL}?action=claim_promo`, { method: 'POST' });
        const data = await res.json();
        alert(data.message);
        this.refreshState();
    },

    openRentalModal(carId) {
        selectedCar = appState.cars.find(c => c.id === carId);
        if (!selectedCar) return;

        if (!this.isDocsComplete(appState.user)) {
            alert('Harap lengkapi data KTP, SIM, alamat, dan foto dokumen terlebih dahulu sebelum memesan rental mobil.');
            this.openDocsModal(carId);
            return;
        }

        const u = appState.user;
        document.getElementById('modal-car-id').value = selectedCar.id;
        document.getElementById('modal-car-name').textContent = selectedCar.nama_mobil;
        document.getElementById('modal-car-price').textContent = this.rupiah(selectedCar.harga_per_hari);

        const descEl = document.getElementById('modal-car-description');
        const desc = (selectedCar.deskripsi || '').trim();
        if (desc) {
            descEl.textContent = desc;
            descEl.classList.remove('hidden');
        } else {
            descEl.textContent = '';
            descEl.classList.add('hidden');
        }

        document.getElementById('modal-docs-summary').innerHTML = `
            <div>
                <p class="font-extrabold text-zinc-900"><i class="fa-solid fa-circle-check mr-1"></i> Identitas Penyewa Terpenuhi</p>
                <p class="text-zinc-700 mt-0.5">KTP: <span class="font-mono font-bold">${this.escapeHtml(u.no_ktp)}</span> • SIM: <span class="font-mono font-bold">${this.escapeHtml(u.no_sim)}</span></p>
            </div>
            <button type="button" onclick="App.closeModal(); App.openDocsModal('${this.escapeHtml(carId)}')" class="bg-white hover:bg-zinc-100 text-zinc-800 border border-zinc-300 font-bold px-3 py-1.5 rounded-xl">Ubah Dokumen</button>
        `;

        document.getElementById('modal-days').value = 1;
        document.getElementById('modal-agree-terms').checked = false;

        const promoUsed = parseInt(appState.user.promo_used) === 1;
        const hasPromo = parseInt(appState.user.promo_claimed) === 1 && !promoUsed;
        const promoCb = document.getElementById('modal-use-promo');
        promoCb.disabled = !hasPromo;
        promoCb.checked = hasPromo;
        document.getElementById('modal-promo-badge').textContent = promoUsed
            ? 'Sudah Terpakai (1x Pakai)'
            : (hasPromo ? 'Siap Dipakai (1x Pakai)' : 'Klaim di Kartu Member dulu');

        this.calcTotal();
        this.togglePayment();
        document.getElementById('rental-modal').classList.remove('hidden');
    },

    closeModal() {
        document.getElementById('rental-modal').classList.add('hidden');
    },

    togglePayment() {
        const method = document.querySelector('input[name="payment_method"]:checked').value;
        document.getElementById('qris-box').classList.toggle('hidden', method !== 'QRIS');
        document.getElementById('transfer-box').classList.toggle('hidden', method !== 'Transfer');
        this.updateAgreementPreview();
    },

    calcTotal() {
        if (!selectedCar) return;
        const days = Math.max(1, parseInt(document.getElementById('modal-days').value) || 1);
        const usePromo = document.getElementById('modal-use-promo').checked;
        const sub = selectedCar.harga_per_hari * days;
        const total = usePromo ? Math.round(sub * 0.85) : sub;

        document.getElementById('modal-discount-note').textContent = usePromo ? `Hemat ${this.rupiah(sub - total)} (Diskon Member 15%)` : '';
        document.getElementById('modal-total-price').textContent = this.rupiah(total);
        this.updateAgreementPreview();
    },

    updateAgreementPreview() {
        if (!selectedCar || !appState.user) return;
        const u = appState.user;
        const days = Math.max(1, parseInt(document.getElementById('modal-days').value) || 1);
        const usePromo = document.getElementById('modal-use-promo').checked;
        const sub = selectedCar.harga_per_hari * days;
        const total = usePromo ? Math.round(sub * 0.85) : sub;
        const method = (document.querySelector('input[name="payment_method"]:checked') || {}).value || 'Cash';

        document.getElementById('rental-agreement-preview').innerHTML = `
            <p class="font-bold text-zinc-900">Yang bertanda tangan secara digital di bawah ini:</p>
            <ul class="list-disc pl-4 space-y-0.5">
                <li><strong>Pihak Pertama (Pemilik):</strong> Manajemen AstroRent Car Rental</li>
                <li><strong>Pihak Kedua (Penyewa):</strong> ${this.escapeHtml(u.nama)} (Member ${this.escapeHtml(u.member_id)})</li>
                <li><strong>NIK KTP / No. SIM:</strong> ${this.escapeHtml(u.no_ktp)} / ${this.escapeHtml(u.no_sim)}</li>
                <li><strong>Alamat KTP:</strong> ${this.escapeHtml(u.alamat)}</li>
            </ul>
            <p class="pt-1 font-bold text-zinc-900">Objek &amp; Ketentuan Peminjaman:</p>
            <ol class="list-decimal pl-4 space-y-1">
                <li>Pihak Pertama menyewakan unit <strong>${this.escapeHtml(selectedCar.nama_mobil)}</strong> (${this.escapeHtml(selectedCar.kategori)} • ${this.escapeHtml(selectedCar.transmisi)}) kepada Pihak Kedua selama <strong>${days} hari</strong> dengan total biaya sewa sebesar <strong>${this.rupiah(total)}</strong> (${this.escapeHtml(method)}).</li>
                <li>Pihak Kedua bertanggung jawab penuh atas keamanan, kelengkapan, dan kondisi kendaraan selama masa sewa berlangsung serta dilarang memindahtangankan/menggadaikan kendaraan kepada pihak ketiga.</li>
                <li>Penggunaan kendaraan wajib mematuhi hukum lalu lintas yang berlaku; segala pelanggaran lalu lintas/tilang maupun kerusakan akibat kelalaian menjadi tanggung jawab Pihak Kedua.</li>
                <li>Keterlambatan pengembalian unit di luar durasi yang disepakati akan dikenakan biaya tambahan sesuai tarif harian yang berlaku.</li>
            </ol>
        `;
    },

    async submitRental(e) {
        e.preventDefault();
        if (!document.getElementById('modal-agree-terms').checked) {
            alert('Anda wajib mencentang persetujuan Surat Perjanjian Peminjaman Kendaraan terlebih dahulu!');
            return;
        }
        const payload = {
            car_id: document.getElementById('modal-car-id').value,
            days: document.getElementById('modal-days').value,
            use_promo: document.getElementById('modal-use-promo').checked,
            payment_method: document.querySelector('input[name="payment_method"]:checked').value,
            agreement_accepted: true
        };
        const res = await fetch(`${API_URL}?action=rent_car`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        alert(data.message);
        if (data.status === 'success') {
            this.closeModal();
            await this.refreshState();
            if (data.requires_payment_proof && data.rental_id) {
                this.openPaymentProofModal(data.rental_id);
            } else if (data.rental_id) {
                this.openAgreementModal(data.rental_id);
            }
        }
    },

    openPaymentProofModal(rentalId) {
        const r = appState.rentals.find(item => item.id === rentalId);
        if (!r) return;

        document.getElementById('form-payment-proof').reset();
        document.getElementById('proof-rental-id').value = r.id;
        const prevImg = document.getElementById('proof-preview-img');
        prevImg.src = '';
        prevImg.classList.add('hidden');

        document.getElementById('proof-rental-info').innerHTML = `
            <p class="font-extrabold text-zinc-900">${this.escapeHtml(r.nama_mobil)} • <span class="font-mono">${this.escapeHtml(r.id)}</span></p>
            <p class="text-zinc-600">Durasi: <strong>${r.durasi_hari} Hari</strong> • Metode: <strong>${this.escapeHtml(r.metode_bayar)}</strong></p>
            <p class="text-zinc-950 font-extrabold text-sm pt-1">Total Pembayaran: ${this.rupiah(r.total_harga)}</p>
        `;

        const rejBox = document.getElementById('proof-rejection-box');
        if (r.status === 'rejected_payment' && r.alasan_penolakan) {
            rejBox.innerHTML = `<p class="font-extrabold"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Pembayaran Sebelumnya Ditolak Admin:</p><p>${this.escapeHtml(r.alasan_penolakan)}</p>`;
            rejBox.classList.remove('hidden');
        } else {
            rejBox.innerHTML = '';
            rejBox.classList.add('hidden');
        }

        const guideBox = document.getElementById('proof-payment-guide');
        if (r.metode_bayar === 'QRIS') {
            guideBox.innerHTML = `
                <div class="flex items-center gap-4">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=ASTRORENT-QRIS-${encodeURIComponent(r.id)}" class="w-24 h-24 rounded-lg border bg-white">
                    <div class="space-y-1">
                        <p class="font-extrabold text-zinc-900">Pembayaran via QRIS</p>
                        <p>Scan QRIS di samping sesuai nominal <strong>${this.rupiah(r.total_harga)}</strong>, lalu unggah screenshot/foto bukti transaksi berhasil.</p>
                    </div>
                </div>
            `;
        } else {
            guideBox.innerHTML = `
                <p class="font-extrabold text-zinc-900 mb-1">Transfer Bank AstroRent</p>
                <p>Bank BCA: <strong class="font-mono">8830-1122-4455</strong> a.n. PT AstroRent</p>
                <p>Bank BRI: <strong class="font-mono">0122-0100-5588-309</strong> a.n. PT AstroRent</p>
                <p class="text-zinc-800 font-semibold mt-1">Transfer tepat sebesar <strong>${this.rupiah(r.total_harga)}</strong> lalu unggah bukti transfer.</p>
            `;
        }

        document.getElementById('payment-proof-modal').classList.remove('hidden');
    },

    closePaymentProofModal() {
        document.getElementById('payment-proof-modal').classList.add('hidden');
    },

    async submitPaymentProof(e) {
        e.preventDefault();
        const fileInput = document.getElementById('proof-file-input');
        if (!fileInput.files || !fileInput.files[0]) {
            alert('Harap pilih foto bukti pembayaran terlebih dahulu!');
            return;
        }
        const formData = new FormData();
        formData.append('rental_id', document.getElementById('proof-rental-id').value);
        formData.append('bukti_pembayaran', fileInput.files[0]);

        const res = await fetch(`${API_URL}?action=upload_payment_proof`, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        alert(data.message);
        if (data.status === 'success') {
            this.closePaymentProofModal();
            this.refreshState();
        }
    },

    async cancelRental(rentalId) {
        if (!confirm(`Yakin ingin membatalkan pesanan ${rentalId}?`)) return;
        const res = await fetch(`${API_URL}?action=cancel_rental`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ rental_id: rentalId })
        });
        const data = await res.json();
        alert(data.message);
        if (data.status === 'success') {
            this.refreshState();
        }
    },

    async userConfirmReturn(rentalId) {
        if (!confirm(`Konfirmasi bahwa mobil untuk pesanan ${rentalId} sudah Anda kembalikan?`)) return;
        const res = await fetch(`${API_URL}?action=user_confirm_return`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ rental_id: rentalId })
        });
        const data = await res.json();
        alert(data.message);
        if (data.status === 'success') {
            this.refreshState();
        }
    },

    // --- TAMPILAN & CRUD ADMIN ---
    renderAdmin() {
        const { cars, rentals, settings, smtp_settings } = appState;
        const ready = cars.filter(c => c.status === 'ready').length;
        const rented = cars.filter(c => c.status === 'rented').length;
        const rev = rentals
            .filter(r => ['active', 'return_requested', 'completed'].includes(r.status))
            .reduce((acc, r) => acc + (parseInt(r.total_harga) || 0) + (parseInt(r.denda_nominal) || 0), 0);

        document.getElementById('stat-total').textContent = cars.length;
        document.getElementById('stat-ready').textContent = ready;
        document.getElementById('stat-rented').textContent = rented;
        document.getElementById('stat-revenue').textContent = this.rupiah(rev);

        const lateFeeInput = document.getElementById('admin-late-fee-percent');
        if (lateFeeInput && settings && settings.late_fee_percent !== undefined) {
            lateFeeInput.value = settings.late_fee_percent;
        }

        if (smtp_settings) {
            const smtpStatusEl = document.getElementById('admin-smtp-status');
            if (smtp_settings.configured) {
                smtpStatusEl.textContent = '✓ SMTP Gmail Aktif';
                smtpStatusEl.className = 'text-xs font-extrabold px-3 py-1 rounded-sm bg-zinc-950 text-white';
            } else if (smtp_settings.email) {
                smtpStatusEl.textContent = '! App Password Belum Diisi';
                smtpStatusEl.className = 'text-xs font-extrabold px-3 py-1 rounded-sm bg-zinc-200 text-zinc-800 border border-zinc-300';
            } else {
                smtpStatusEl.textContent = '! Belum Dikonfigurasi';
                smtpStatusEl.className = 'text-xs font-extrabold px-3 py-1 rounded-sm bg-zinc-200 text-zinc-800 border border-zinc-300';
            }
            const defaultSender = smtp_settings.email || 'maulanasulthontijan@gmail.com';
            document.getElementById('admin-smtp-email').value = defaultSender;
            document.getElementById('admin-smtp-from-name').value = smtp_settings.from_name || 'AstroRent';
            document.getElementById('admin-smtp-app-password').value = '';
            const testEmailInput = document.getElementById('admin-smtp-test-email');
            if (testEmailInput && !testEmailInput.value) {
                testEmailInput.value = defaultSender;
            }
        }

        document.getElementById('admin-cars-table').innerHTML = cars.map(c => {
            const desc = (c.deskripsi || '').trim();
            const safeId = this.escapeHtml(c.id);
            return `
            <tr class="hover:bg-zinc-50">
                <td class="py-3.5 px-6">
                    <div class="flex items-center gap-3">
                        <img src="${this.escapeHtml(c.gambar_url)}" alt="${this.escapeHtml(c.nama_mobil)}" class="w-14 h-10 object-cover rounded-sm border border-zinc-200 bg-zinc-100">
                        <div>
                            <p class="font-bold text-zinc-950">${this.escapeHtml(c.nama_mobil)}</p>
                            <span class="block text-xs font-normal text-zinc-400">${this.escapeHtml(c.kategori)} • ${this.escapeHtml(c.transmisi)} (${this.escapeHtml(c.kapasitas)})</span>
                        </div>
                    </div>
                </td>
                <td class="py-3.5 px-6 max-w-xs">
                    ${desc
                ? `<p class="text-xs text-zinc-600 leading-relaxed whitespace-pre-line">${this.escapeHtml(desc)}</p>`
                : `<p class="text-xs text-zinc-400 italic">Belum ada deskripsi</p>`
            }
                </td>
                <td class="py-3.5 px-6">
                    <span class="px-2.5 py-1 rounded-sm text-[11px] uppercase tracking-wider font-bold ${c.status === 'ready' ? 'bg-zinc-950 text-white' : 'bg-zinc-200 text-zinc-700'}">
                        ${c.status === 'ready' ? 'READY' : 'SEDANG DIRENTAL'}
                    </span>
                </td>
                <td class="py-3.5 px-6">
                    <input type="number" id="price-${safeId}" value="${c.harga_per_hari}" step="25000" class="w-32 px-3 py-1.5 border border-zinc-300 rounded-sm font-bold text-sm focus:outline-none focus:border-zinc-950">
                </td>
                <td class="py-3.5 px-6 text-right space-x-1.5 whitespace-nowrap">
                    <button onclick="App.updatePrice('${safeId}')" class="bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold px-3 py-2 rounded-sm transition" title="Simpan Cepat Harga">
                        <i class="fa-solid fa-floppy-disk mr-1"></i> Harga
                    </button>
                    <button onclick="App.openEditCarModal('${safeId}')" class="bg-zinc-100 hover:bg-zinc-950 text-zinc-800 hover:text-white border border-zinc-300 text-xs font-bold px-3 py-2 rounded-sm transition" title="Edit Info, Deskripsi & Foto Mobil">
                        <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                    </button>
                    <button onclick="App.deleteCar('${safeId}')" class="bg-white hover:bg-zinc-900 text-zinc-700 hover:text-white border border-zinc-300 text-xs font-bold px-3 py-2 rounded-sm transition" title="Hapus Mobil">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        }).join('');

        document.getElementById('admin-logs-table').innerHTML = rentals.length ? rentals.map(r => {
            const badge = this.getStatusBadge(r.status);
            const lateFee = parseInt(r.denda_nominal || 0);
            let actionHtml = '';

            if (r.status === 'waiting_approval') {
                actionHtml = `<button onclick="App.openAdminVerifyModal('${this.escapeHtml(r.id)}')" class="bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold px-3 py-1.5 rounded-sm"><i class="fa-solid fa-magnifying-glass-dollar mr-1"></i> Cek Bukti &amp; ACC/Tolak</button>`;
            } else if (r.status === 'active' || r.status === 'return_requested') {
                const btnText = r.status === 'return_requested' ? 'Cek Pengembalian (User Kembali)' : 'Mobil Masuk / Denda';
                const btnCls = r.status === 'return_requested' ? 'bg-zinc-800 hover:bg-zinc-700 animate-pulse' : 'bg-zinc-950 hover:bg-zinc-800';
                actionHtml = `<button onclick="App.openAdminReturnModal('${this.escapeHtml(r.id)}')" class="${btnCls} text-white text-xs font-bold px-3 py-1.5 rounded-sm">${btnText}</button>`;
            } else if (r.status === 'completed') {
                actionHtml = `<span class="text-xs font-bold text-zinc-950">✓ Selesai${lateFee > 0 ? ` (Denda ${this.rupiah(lateFee)})` : ''}</span>`;
            } else {
                actionHtml = `<span class="px-2.5 py-1 rounded-sm text-[11px] font-bold ${badge.cls}">${badge.label}</span>`;
            }

            return `
            <tr class="hover:bg-zinc-50">
                <td class="py-3.5 px-6 font-mono text-xs font-bold">
                    ${this.escapeHtml(r.id)}
                    <span class="block mt-1 px-2 py-0.5 rounded-sm text-[10px] font-sans font-bold w-fit ${badge.cls}">${badge.label}</span>
                </td>
                <td class="py-3.5 px-6 font-bold">
                    ${this.escapeHtml(r.user_name)}
                    <span class="block text-[11px] font-mono text-zinc-600">${this.escapeHtml(r.member_id)}</span>
                    ${r.no_ktp ? `<span class="block text-[10px] font-normal text-zinc-500">KTP: ${this.escapeHtml(r.no_ktp)} | SIM: ${this.escapeHtml(r.no_sim || '-')}</span>` : ''}
                </td>
                <td class="py-3.5 px-6 font-bold">${this.escapeHtml(r.nama_mobil)} (${r.durasi_hari} Hari)</td>
                <td class="py-3.5 px-6 text-xs text-zinc-800 font-semibold">
                    ${this.escapeHtml(r.waktu_keluar || 'Belum Keluar')}
                    ${r.batas_kembali ? `<span class="block text-[10px] text-zinc-500 font-normal">Batas: ${this.escapeHtml(r.batas_kembali)}</span>` : ''}
                </td>
                <td class="py-3.5 px-6 text-xs text-zinc-700 font-semibold">
                    ${this.escapeHtml(r.waktu_masuk || (r.waktu_user_kembali ? `User lapor: ${r.waktu_user_kembali}` : 'Belum Kembali'))}
                </td>
                <td class="py-3.5 px-6 text-xs font-bold">
                    ${this.rupiah(r.total_harga)} (${this.escapeHtml(r.metode_bayar)})
                    ${lateFee > 0 ? `<span class="block text-zinc-800">+ Denda: ${this.rupiah(lateFee)} (${r.terlambat_hari} hr)</span>` : ''}
                </td>
                <td class="py-3.5 px-6 text-right space-x-1.5 whitespace-nowrap">
                    <button onclick="App.openAgreementModal('${this.escapeHtml(r.id)}')" class="bg-zinc-100 hover:bg-zinc-950 text-zinc-800 hover:text-white border border-zinc-300 text-xs font-bold px-3 py-1.5 rounded-sm transition">
                        <i class="fa-solid fa-file-contract mr-1"></i> Surat
                    </button>
                    ${actionHtml}
                </td>
            </tr>
            `;
        }).join('') : '<tr><td colspan="7" class="py-6 text-center text-zinc-400">Belum ada data keluar-masuk unit.</td></tr>';
    },

    async saveLateFeeSetting(e) {
        e.preventDefault();
        const percent = parseFloat(document.getElementById('admin-late-fee-percent').value);
        const data = await this.apiJson(`${API_URL}?action=update_late_fee_setting`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ late_fee_percent: isNaN(percent) ? 10 : percent })
        });
        alert(data.message);
        if (data.status === 'success') {
            this.refreshState();
        }
    },

    async saveSmtpSettings(e) {
        e.preventDefault();
        const payload = {
            smtp_email: document.getElementById('admin-smtp-email').value.trim(),
            smtp_from_name: document.getElementById('admin-smtp-from-name').value.trim(),
            smtp_app_password: document.getElementById('admin-smtp-app-password').value.trim()
        };
        const data = await this.apiJson(`${API_URL}?action=update_smtp_settings`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        alert(data.message);
        if (data.status === 'success') {
            this.refreshState();
        }
    },

    async testSmtpSettings() {
        const testEmail = document.getElementById('admin-smtp-test-email').value.trim();
        const data = await this.apiJson(`${API_URL}?action=test_smtp_settings`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ test_email: testEmail })
        });
        alert(data.message);
    },

    openAdminVerifyModal(rentalId) {
        const r = appState.rentals.find(item => item.id === rentalId);
        if (!r) return;

        document.getElementById('verify-rental-id').value = r.id;
        document.getElementById('verify-reject-reason').value = '';
        document.getElementById('verify-rental-details').innerHTML = `
            <p class="font-extrabold text-zinc-900">${this.escapeHtml(r.nama_mobil)} • <span class="font-mono">${this.escapeHtml(r.id)}</span></p>
            <p>Penyewa: <strong>${this.escapeHtml(r.user_name)}</strong> (${this.escapeHtml(r.member_id)}) • HP: ${this.escapeHtml(r.no_hp || '-')}</p>
            <p>Durasi: <strong>${r.durasi_hari} Hari</strong> • Metode: <strong>${this.escapeHtml(r.metode_bayar)}</strong> • Total: <strong class="text-zinc-950">${this.rupiah(r.total_harga)}</strong></p>
        `;

        const proofBox = document.getElementById('verify-proof-box');
        if (r.bukti_pembayaran) {
            proofBox.innerHTML = `
                <div class="flex justify-between items-center">
                    <p class="text-xs font-bold text-zinc-700">Foto Bukti Pembayaran (${this.escapeHtml(r.metode_bayar)})</p>
                    <a href="${this.escapeHtml(r.bukti_pembayaran)}" target="_blank" class="text-xs font-bold text-zinc-900 underline hover:text-zinc-600"><i class="fa-solid fa-up-right-from-square mr-1"></i>Buka Ukuran Penuh</a>
                </div>
                <img src="${this.escapeHtml(r.bukti_pembayaran)}" alt="Bukti Pembayaran" class="w-full max-h-64 object-contain rounded-xl border bg-white">
            `;
        } else {
            proofBox.innerHTML = `<p class="text-xs text-zinc-600">Metode pembayaran <strong>${this.escapeHtml(r.metode_bayar)}</strong> (pembayaran tunai saat serah terima unit).</p>`;
        }

        document.getElementById('admin-verify-modal').classList.remove('hidden');
    },

    closeAdminVerifyModal() {
        document.getElementById('admin-verify-modal').classList.add('hidden');
    },

    async submitAdminVerify(decision) {
        const rentalId = document.getElementById('verify-rental-id').value;
        const reason = document.getElementById('verify-reject-reason').value.trim();

        if (decision === 'reject' && !reason) {
            alert('Harap isi alasan penolakan terlebih dahulu agar user mengetahui alasannya!');
            document.getElementById('verify-reject-reason').focus();
            return;
        }

        const res = await fetch(`${API_URL}?action=admin_verify_payment`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ rental_id: rentalId, decision, reason })
        });
        const data = await res.json();
        alert(data.message);
        if (data.status === 'success') {
            this.closeAdminVerifyModal();
            this.refreshState();
        }
    },

    openAdminReturnModal(rentalId) {
        const r = appState.rentals.find(item => item.id === rentalId);
        if (!r) return;

        document.getElementById('return-rental-id').value = r.id;
        const defaultPct = (appState.settings && appState.settings.late_fee_percent !== undefined) ? appState.settings.late_fee_percent : 10;
        document.getElementById('return-late-fee-percent').value = defaultPct;

        document.getElementById('return-rental-details').innerHTML = `
            <p class="font-extrabold text-zinc-900">${this.escapeHtml(r.nama_mobil)} • <span class="font-mono">${this.escapeHtml(r.id)}</span></p>
            <p>Penyewa: <strong>${this.escapeHtml(r.user_name)}</strong> (${this.escapeHtml(r.member_id)})</p>
            <p>Waktu Keluar: <strong>${this.escapeHtml(r.waktu_keluar || '-')}</strong></p>
            <p>Batas Pengembalian: <strong class="text-zinc-900">${this.escapeHtml(r.batas_kembali || '-')}</strong></p>
            <p>Konfirmasi Kembali oleh User: <strong class="text-zinc-800">${this.escapeHtml(r.waktu_user_kembali || 'Belum dikonfirmasi user (dihitung waktu sekarang)')}</strong></p>
            <p>Biaya Sewa Awal: <strong class="text-zinc-950">${this.rupiah(r.total_harga)}</strong></p>
        `;

        this.recalcReturnFine();
        document.getElementById('admin-return-modal').classList.remove('hidden');
    },

    closeAdminReturnModal() {
        document.getElementById('admin-return-modal').classList.add('hidden');
    },

    parseMysqlDatetime(str) {
        if (!str) return null;
        return new Date(str.replace(' ', 'T'));
    },

    recalcReturnFine() {
        const rentalId = document.getElementById('return-rental-id').value;
        const r = appState.rentals.find(item => item.id === rentalId);
        if (!r) return;

        const pct = Math.max(0, parseFloat(document.getElementById('return-late-fee-percent').value) || 0);
        const deadline = this.parseMysqlDatetime(r.batas_kembali);
        const actualReturn = r.waktu_user_kembali ? this.parseMysqlDatetime(r.waktu_user_kembali) : new Date();

        let lateDays = 0;
        if (deadline && actualReturn && actualReturn.getTime() > deadline.getTime()) {
            const diffMs = actualReturn.getTime() - deadline.getTime();
            lateDays = Math.max(1, Math.ceil(diffMs / 86400000));
        }

        const fine = lateDays > 0 ? Math.round((parseInt(r.total_harga) || 0) * (pct / 100) * lateDays) : 0;
        const summaryEl = document.getElementById('return-fine-summary');
        if (lateDays > 0) {
            summaryEl.innerHTML = `
                <p class="font-extrabold text-zinc-950"><i class="fa-solid fa-clock mr-1"></i> Terlambat ${lateDays} hari dari batas waktu!</p>
                <p>Perhitungan denda: ${this.rupiah(r.total_harga)} × ${pct}% × ${lateDays} hari = <strong class="text-zinc-950 text-sm">${this.rupiah(fine)}</strong></p>
            `;
        } else {
            summaryEl.innerHTML = `<p class="font-extrabold text-zinc-800"><i class="fa-solid fa-circle-check mr-1"></i> Pengembalian tepat waktu (tidak dikenakan denda keterlambatan).</p>`;
        }
    },

    async confirmAdminReturn() {
        const rentalId = document.getElementById('return-rental-id').value;
        const pct = parseFloat(document.getElementById('return-late-fee-percent').value);
        await this.returnCar(rentalId, isNaN(pct) ? 10 : pct);
        this.closeAdminReturnModal();
    },

    openAddCarModal() {
        document.getElementById('form-add-car').reset();
        document.getElementById('add-car-modal').classList.remove('hidden');
    },

    closeAddCarModal() {
        document.getElementById('add-car-modal').classList.add('hidden');
    },

    async submitAddCar(e) {
        e.preventDefault();
        const formData = new FormData();
        formData.append('nama_mobil', document.getElementById('add-car-name').value);
        formData.append('kategori', document.getElementById('add-car-category').value);
        formData.append('transmisi', document.getElementById('add-car-transmission').value);
        formData.append('kapasitas', document.getElementById('add-car-seats').value);
        formData.append('deskripsi', document.getElementById('add-car-description').value);
        formData.append('harga_per_hari', document.getElementById('add-car-price').value);

        const fileInput = document.getElementById('add-car-file');
        if (fileInput.files.length > 0) {
            formData.append('foto_mobil', fileInput.files[0]);
        }

        const res = await fetch(`${API_URL}?action=add_car`, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        alert(data.message);
        if (data.status === 'success') {
            this.closeAddCarModal();
            this.refreshState();
        }
    },

    openEditCarModal(carId) {
        const car = appState.cars.find(c => c.id === carId);
        if (!car) return;

        document.getElementById('form-edit-car').reset();
        document.getElementById('edit-car-id').value = car.id;
        document.getElementById('edit-car-preview').src = car.gambar_url;
        document.getElementById('edit-car-name').value = car.nama_mobil;
        document.getElementById('edit-car-category').value = car.kategori;
        document.getElementById('edit-car-transmission').value = car.transmisi;
        document.getElementById('edit-car-seats').value = car.kapasitas;
        document.getElementById('edit-car-description').value = car.deskripsi || '';
        document.getElementById('edit-car-price').value = car.harga_per_hari;

        document.getElementById('edit-car-modal').classList.remove('hidden');
    },

    closeEditCarModal() {
        document.getElementById('edit-car-modal').classList.add('hidden');
    },

    async submitEditCar(e) {
        e.preventDefault();
        const formData = new FormData();
        formData.append('car_id', document.getElementById('edit-car-id').value);
        formData.append('nama_mobil', document.getElementById('edit-car-name').value);
        formData.append('kategori', document.getElementById('edit-car-category').value);
        formData.append('transmisi', document.getElementById('edit-car-transmission').value);
        formData.append('kapasitas', document.getElementById('edit-car-seats').value);
        formData.append('deskripsi', document.getElementById('edit-car-description').value);
        formData.append('harga_per_hari', document.getElementById('edit-car-price').value);

        const fileInput = document.getElementById('edit-car-file');
        if (fileInput.files.length > 0) {
            formData.append('foto_mobil', fileInput.files[0]);
        }

        const res = await fetch(`${API_URL}?action=edit_car`, {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        alert(data.message);
        if (data.status === 'success') {
            this.closeEditCarModal();
            this.refreshState();
        }
    },

    async deleteCar(carId) {
        const car = (appState.cars || []).find(c => c.id === carId);
        const carName = car ? car.nama_mobil : carId;
        if (!confirm(`Yakin ingin menghapus unit "${carName}" dari daftar armada?`)) return;

        const data = await this.apiJson(`${API_URL}?action=delete_car`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ car_id: carId })
        });
        alert(data.message);
        if (data.status === 'success') {
            this.refreshState();
        }
    },

    async updatePrice(carId) {
        const price = document.getElementById(`price-${carId}`).value;
        const res = await fetch(`${API_URL}?action=update_price`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ car_id: carId, price })
        });
        const data = await res.json();
        alert(data.message);
        this.refreshState();
    },

    async returnCar(rentalId, lateFeePercent = null) {
        const payload = { rental_id: rentalId };
        if (lateFeePercent !== null) {
            payload.late_fee_percent = lateFeePercent;
        }
        const res = await fetch(`${API_URL}?action=return_car`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        alert(data.message);
        this.refreshState();
    },

    openAgreementModal(rentalId) {
        const r = appState.rentals.find(item => item.id === rentalId);
        if (!r) return;

        const u = appState.user || {};
        const nama = r.user_name || u.nama || '-';
        const memberId = r.member_id || u.member_id || '-';
        const noHp = r.no_hp || u.no_hp || '-';
        const noKtp = r.no_ktp || u.no_ktp || '-';
        const noSim = r.no_sim || u.no_sim || '-';
        const alamat = r.alamat || u.alamat || '-';
        const fotoKtp = r.foto_ktp || u.foto_ktp || '';
        const fotoSim = r.foto_sim || u.foto_sim || '';
        const agreed = parseInt(r.perjanjian_disetujui) === 1;
        const agreedAt = r.waktu_perjanjian || r.waktu_keluar || '-';
        const docTime = r.waktu_keluar || r.waktu_perjanjian || '-';

        document.getElementById('agreement-printable').innerHTML = `
            <div class="border-b-2 border-zinc-900 pb-3 text-center">
                <img src="assets/img/astrorent-logo.jpeg" alt="AstroRent" class="h-12 w-auto mx-auto mb-2 rounded-xl object-contain bg-zinc-950">
                <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-500">AstroRent • Car Rental Services</p>
                <h2 class="text-lg sm:text-xl font-extrabold text-zinc-900 mt-0.5">SURAT PERJANJIAN PEMINJAMAN KENDARAAN</h2>
                <p class="text-xs font-mono text-zinc-500 mt-0.5">Nomor Dokumen: ${this.escapeHtml(r.id)}</p>
            </div>

            <p>Pada tanggal/waktu <strong>${this.escapeHtml(docTime)}</strong>, telah dibuat dan disepakati perjanjian peminjaman/sewa kendaraan bermotor antara:</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-zinc-50 p-4 rounded-2xl border border-zinc-200">
                <div class="space-y-1">
                    <p class="text-[11px] font-extrabold uppercase text-zinc-500">Pihak Pertama (Pemilik)</p>
                    <p class="font-bold text-zinc-900">AstroRent Car Rental</p>
                    <p class="text-xs text-zinc-600">Sistem Manajemen Armada Resmi</p>
                </div>
                <div class="space-y-1">
                    <p class="text-[11px] font-extrabold uppercase text-zinc-500">Pihak Kedua (Penyewa)</p>
                    <p class="font-bold text-zinc-900">${this.escapeHtml(nama)} <span class="font-mono text-zinc-600">(${this.escapeHtml(memberId)})</span></p>
                    <p class="text-xs text-zinc-600">No. HP: ${this.escapeHtml(noHp)}</p>
                    <p class="text-xs text-zinc-600">NIK KTP: <span class="font-mono font-bold">${this.escapeHtml(noKtp)}</span></p>
                    <p class="text-xs text-zinc-600">No. SIM: <span class="font-mono font-bold">${this.escapeHtml(noSim)}</span></p>
                    <p class="text-xs text-zinc-600">Alamat: ${this.escapeHtml(alamat)}</p>
                </div>
            </div>

            ${(fotoKtp || fotoSim) ? `
            <div class="grid grid-cols-2 gap-3 no-print">
                ${fotoKtp ? `<div class="bg-zinc-50 p-2.5 rounded-xl border border-zinc-200"><p class="text-[11px] font-bold text-zinc-500 mb-1.5">Lampiran Foto KTP</p><img src="${this.escapeHtml(fotoKtp)}" alt="Foto KTP" class="w-full h-24 object-cover rounded-lg border bg-white"></div>` : ''}
                ${fotoSim ? `<div class="bg-zinc-50 p-2.5 rounded-xl border border-zinc-200"><p class="text-[11px] font-bold text-zinc-500 mb-1.5">Lampiran Foto SIM</p><img src="${this.escapeHtml(fotoSim)}" alt="Foto SIM" class="w-full h-24 object-cover rounded-lg border bg-white"></div>` : ''}
            </div>` : ''}

            <div class="bg-zinc-100 p-4 rounded-2xl border border-zinc-300 space-y-1.5">
                <p class="text-[11px] font-extrabold uppercase text-zinc-700">Rincian Kendaraan &amp; Transaksi</p>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div>Unit Mobil: <strong>${this.escapeHtml(r.nama_mobil)}</strong></div>
                    <div>Kategori / Transmisi: <strong>${this.escapeHtml(r.kategori || '-')} • ${this.escapeHtml(r.transmisi || '-')}</strong></div>
                    <div>Durasi Sewa: <strong>${r.durasi_hari} Hari</strong></div>
                    <div>Metode Pembayaran: <strong>${this.escapeHtml(r.metode_bayar)}</strong></div>
                    <div>Waktu Keluar: <strong>${this.escapeHtml(r.waktu_keluar || 'Menunggu ACC Admin')}</strong></div>
                    <div>Batas Kembali: <strong>${this.escapeHtml(r.batas_kembali || '-')}</strong></div>
                    <div>Waktu Kembali: <strong>${this.escapeHtml(r.waktu_masuk || 'Belum Kembali')}</strong></div>
                    <div>Denda Keterlambatan: <strong>${parseInt(r.denda_nominal || 0) > 0 ? this.rupiah(r.denda_nominal) : 'Rp 0'}</strong></div>
                </div>
                <div class="pt-2 border-t border-zinc-300 flex justify-between items-center text-sm">
                    <span class="font-bold text-zinc-700">Total Biaya Sewa${parseInt(r.denda_nominal || 0) > 0 ? ' + Denda' : ''}</span>
                    <span class="font-extrabold text-zinc-950 text-base">${this.rupiah((parseInt(r.total_harga) || 0) + (parseInt(r.denda_nominal) || 0))}</span>
                </div>
            </div>

            <div class="space-y-1.5 text-xs text-zinc-700">
                <p class="font-extrabold text-zinc-900">Pasal-Pasal Perjanjian:</p>
                <ol class="list-decimal pl-5 space-y-1">
                    <li><strong>Identitas &amp; Jaminan Data:</strong> Pihak Kedua menyatakan bahwa data KTP, SIM, dan alamat yang dilampirkan adalah benar, sah, dan berlaku.</li>
                    <li><strong>Penggunaan &amp; Larangan:</strong> Kendaraan hanya digunakan sesuai peruntukannya dan dilarang keras dipindahtangankan, disewakan kembali, atau digadaikan kepada pihak lain.</li>
                    <li><strong>Pemeliharaan &amp; Tanggung Jawab:</strong> Pihak Kedua wajib menjaga kondisi fisik serta kelengkapan kendaraan dan bertanggung jawab atas kerusakan/kehilangan/pelanggaran lalu lintas selama masa peminjaman.</li>
                    <li><strong>Pengembalian Unit:</strong> Pihak Kedua wajib mengembalikan unit tepat waktu sesuai durasi sewa. Keterlambatan pengembalian dikenakan biaya tambahan per hari sesuai tarif berlaku.</li>
                </ol>
            </div>

            <div class="grid grid-cols-2 gap-4 pt-4 border-t border-zinc-200 text-center text-xs">
                <div class="p-3 rounded-xl bg-zinc-50 border border-zinc-200">
                    <p class="font-bold text-zinc-500">Pihak Pertama</p>
                    <p class="font-extrabold text-zinc-900 mt-4">AstroRent</p>
                    <p class="text-[11px] text-zinc-800 font-bold mt-1">✓ Terverifikasi Sistem</p>
                </div>
                <div class="p-3 rounded-xl bg-zinc-50 border border-zinc-200">
                    <p class="font-bold text-zinc-500">Pihak Kedua (Penyewa)</p>
                    <p class="font-extrabold text-zinc-900 mt-4">${this.escapeHtml(nama)}</p>
                    <p class="text-[11px] ${agreed ? 'text-zinc-800' : 'text-zinc-500'} font-bold mt-1">
                        ${agreed ? `✓ Disetujui Digital (${this.escapeHtml(agreedAt)})` : 'Menunggu Persetujuan'}
                    </p>
                </div>
            </div>
        `;

        document.getElementById('agreement-modal').classList.remove('hidden');
    },

    closeAgreementModal() {
        document.getElementById('agreement-modal').classList.add('hidden');
    },

    printAgreement() {
        document.body.classList.add('printing-agreement');
        const cleanup = () => {
            document.body.classList.remove('printing-agreement');
            window.removeEventListener('afterprint', cleanup);
        };
        window.addEventListener('afterprint', cleanup);
        window.print();
        setTimeout(cleanup, 1000);
    },

    escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    },

    rupiah(num) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(num);
    }
};

window.addEventListener('DOMContentLoaded', () => App.init());
