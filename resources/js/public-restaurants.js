/**
 * HuHu Public Website — Restaurant Directory, Detail & Available Menu Integration
 * Connects to GET /restaurants, GET /restaurants/{slug}, and GET /branches/{slug}/menu.
 */

function resolveImageUrl(path) {
    if (!path || typeof path !== 'string') {
        return null;
    }
    const trimmed = path.trim();
    if (!trimmed) {
        return null;
    }
    if (/^(https?:\/\/|data:|\/)/i.test(trimmed)) {
        return trimmed;
    }
    return `/storage/${trimmed.replace(/^\/+/, '')}`;
}

function initials(name) {
    if (!name || typeof name !== 'string') {
        return 'HH';
    }
    const words = name.trim().split(/\s+/).filter(Boolean);
    if (words.length === 0) {
        return 'HH';
    }
    if (words.length === 1) {
        return words[0].slice(0, 2).toUpperCase();
    }
    return (words[0][0] + words[1][0]).toUpperCase();
}

function buildDetailUrl(baseUrl, slug) {
    const cleanBase = String(baseUrl || '/restaurants').replace(/\/+$/, '');
    return `${cleanBase}/${encodeURIComponent(slug || '')}`;
}

function formatPrice(amount) {
    const num = Number(amount || 0);
    return `${num.toLocaleString('en-US', { maximumFractionDigits: 0 })} MMK`;
}

async function fetchRestaurantsPage(endpoint, { page = 1, q = '', cuisine = '' } = {}) {
    const params = { page };
    if (q && q.trim()) {
        params.q = q.trim();
    }
    if (cuisine && cuisine.trim()) {
        params.cuisine = cuisine.trim();
    }

    const response = await window.axios.get(endpoint, {
        params,
        headers: {
            Accept: 'application/json',
        },
    });

    const payload = response?.data;
    if (!payload || !Array.isArray(payload.data) || !payload.meta) {
        throw new Error('Unexpected response format from the restaurant directory.');
    }

    return payload;
}

export function huhuFeaturedRestaurants(config = {}) {
    return {
        endpoint: config.endpoint || '/restaurants',
        detailBaseUrl: config.detailBaseUrl || '/restaurants',
        limit: Number(config.limit || 6),

        restaurants: [],
        total: 0,
        loading: true,
        error: '',

        init() {
            this.fetchRestaurants();
        },

        async fetchRestaurants(filters = {}) {
            this.loading = true;
            this.error = '';

            try {
                const payload = await fetchRestaurantsPage(this.endpoint, {
                    page: 1,
                    q: filters.q || '',
                    cuisine: filters.cuisine || '',
                });
                this.restaurants = payload.data.slice(0, this.limit);
                this.total = Number(payload.meta?.total ?? payload.data.length);
            } catch (err) {
                this.restaurants = [];
                this.error =
                    err?.response?.data?.message ||
                    'We could not load approved restaurants right now. Please try again.';
            } finally {
                this.loading = false;
            }
        },

        resolveImageUrl,
        initials,
        detailUrl(slug) {
            return buildDetailUrl(this.detailBaseUrl, slug);
        },
    };
}

export function huhuRestaurantDirectory(config = {}) {
    return {
        endpoint: config.endpoint || '/restaurants',
        detailBaseUrl: config.detailBaseUrl || '/restaurants',

        restaurants: [],
        searchQuery: '',
        activeCuisine: '',
        currentPage: 1,
        meta: {
            current_page: 1,
            per_page: 10,
            total: 0,
            last_page: 1,
            from: null,
            to: null,
        },
        links: {
            first: null,
            last: null,
            prev: null,
            next: null,
        },
        loading: true,
        error: '',
        searchDebounceId: null,

        init() {
            const params = new URLSearchParams(window.location.search);
            const initialQuery = (params.get('q') || '').trim();
            const initialCuisine = (params.get('cuisine') || '').trim();
            const parsedPage = parseInt(params.get('page') || '1', 10);
            const initialPage = Number.isFinite(parsedPage) && parsedPage > 0 ? parsedPage : 1;

            this.searchQuery = initialQuery;
            this.activeCuisine = initialCuisine;
            this.currentPage = initialPage;

            this.loadPage(this.currentPage, false);
        },

        get isSearching() {
            return this.searchQuery.trim().length > 0 || this.activeCuisine.trim().length > 0;
        },

        get filteredRestaurants() {
            return this.restaurants;
        },

        get pageNumbers() {
            const last = Math.max(1, Number(this.meta.last_page || 1));
            const current = Math.max(1, Number(this.meta.current_page || 1));
            const pages = [];
            const start = Math.max(1, current - 2);
            const end = Math.min(last, current + 2);
            for (let i = start; i <= end; i += 1) {
                pages.push(i);
            }
            return pages;
        },

        syncUrl() {
            try {
                const url = new URL(window.location.href);
                const q = this.searchQuery.trim();
                const cuisine = this.activeCuisine.trim();

                if (q) {
                    url.searchParams.set('q', q);
                } else {
                    url.searchParams.delete('q');
                }

                if (cuisine) {
                    url.searchParams.set('cuisine', cuisine);
                } else {
                    url.searchParams.delete('cuisine');
                }

                if (this.currentPage > 1) {
                    url.searchParams.set('page', String(this.currentPage));
                } else {
                    url.searchParams.delete('page');
                }

                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
        },

        async loadPage(page = 1, scrollToTop = true) {
            this.loading = true;
            this.error = '';

            try {
                const payload = await fetchRestaurantsPage(this.endpoint, {
                    page,
                    q: this.searchQuery,
                    cuisine: this.activeCuisine,
                });
                this.restaurants = payload.data;
                this.meta = {
                    current_page: Number(payload.meta.current_page || page),
                    per_page: Number(payload.meta.per_page || 10),
                    total: Number(payload.meta.total || 0),
                    last_page: Math.max(1, Number(payload.meta.last_page || 1)),
                    from: payload.meta.from,
                    to: payload.meta.to,
                };
                this.links = payload.links || {};
                this.currentPage = this.meta.current_page;

                this.syncUrl();
                if (scrollToTop) {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            } catch (err) {
                this.restaurants = [];
                this.error =
                    err?.response?.data?.message ||
                    'Unable to load restaurants right now. Please check your connection and try again.';
            } finally {
                this.loading = false;
            }
        },

        onSearchInput() {
            if (this.searchDebounceId) {
                clearTimeout(this.searchDebounceId);
            }
            this.searchDebounceId = setTimeout(() => {
                this.currentPage = 1;
                this.loadPage(1, false);
            }, 250);
        },

        clearSearch() {
            this.searchQuery = '';
            this.activeCuisine = '';
            this.currentPage = 1;
            this.loadPage(1, false);
        },

        setCuisine(slug) {
            this.activeCuisine = slug || '';
            this.currentPage = 1;
            this.loadPage(1, false);
        },

        setQuickFilter(keyword) {
            this.searchQuery = keyword;
            this.currentPage = 1;
            this.loadPage(1, false);
        },

        goToPage(page) {
            if (page < 1 || page > this.meta.last_page || page === this.currentPage || this.loading) {
                return;
            }
            this.loadPage(page, true);
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.goToPage(this.currentPage - 1);
            }
        },

        nextPage() {
            if (this.currentPage < this.meta.last_page) {
                this.goToPage(this.currentPage + 1);
            }
        },

        retry() {
            this.loadPage(this.currentPage, false);
        },

        resolveImageUrl,
        initials,
        detailUrl(slug) {
            return buildDetailUrl(this.detailBaseUrl, slug);
        },
    };
}

export function huhuRestaurantDetail(config = {}) {
    return {
        endpoint: config.endpoint || '',
        menuBaseUrl: config.menuBaseUrl || '/branches',
        slug: String(config.slug || ''),

        restaurant: null,
        selectedBranch: null,
        menuCategories: [],
        menuLoading: false,
        menuError: '',
        loading: true,
        notFound: false,
        error: '',
        coverFailed: false,
        logoFailed: false,

        init() {
            this.fetchRestaurant();
        },

        async fetchRestaurant() {
            this.loading = true;
            this.notFound = false;
            this.error = '';
            this.restaurant = null;
            this.selectedBranch = null;
            this.menuCategories = [];
            this.menuError = '';
            this.coverFailed = false;
            this.logoFailed = false;

            const detailEndpoint = this.endpoint || `/restaurants/${encodeURIComponent(this.slug)}`;

            try {
                const response = await window.axios.get(detailEndpoint, {
                    headers: {
                        Accept: 'application/json',
                    },
                });

                const restaurant = response?.data?.data;
                if (!restaurant) {
                    this.notFound = true;
                    return;
                }

                this.restaurant = restaurant;

                const branches = Array.isArray(restaurant.branches) ? restaurant.branches : [];
                if (branches.length > 0) {
                    await this.selectBranch(branches[0]);
                }
            } catch (err) {
                if (err?.response?.status === 404) {
                    this.notFound = true;
                } else {
                    this.error =
                        err?.response?.data?.message ||
                        'Could not load restaurant details right now. Please try again.';
                }
            } finally {
                this.loading = false;
            }
        },

        async selectBranch(branch) {
            if (!branch || !branch.slug) {
                return;
            }

            this.selectedBranch = branch;
            this.menuLoading = true;
            this.menuError = '';
            this.menuCategories = [];

            const base = String(this.menuBaseUrl || '/branches').replace(/\/+$/, '');
            const url = `${base}/${encodeURIComponent(branch.slug)}/menu`;

            try {
                const response = await window.axios.get(url, {
                    headers: {
                        Accept: 'application/json',
                    },
                });

                this.menuCategories = Array.isArray(response?.data?.categories)
                    ? response.data.categories
                    : [];
            } catch (err) {
                this.menuCategories = [];
                this.menuError =
                    err?.response?.data?.message ||
                    'Could not load the menu for this branch right now.';
            } finally {
                this.menuLoading = false;
            }
        },

        resolveImageUrl,
        initials,
        formatPrice,
    };
}

export function huhuPublicStats(config = {}) {
    return {
        endpoint: config.endpoint || '/restaurants',
        approvedCount: null,
        loading: true,

        init() {
            this.loadStats();
        },

        async loadStats() {
            this.loading = true;
            try {
                const payload = await fetchRestaurantsPage(this.endpoint, { page: 1 });
                this.approvedCount = Number(payload.meta?.total ?? 0);
            } catch (err) {
                this.approvedCount = null;
            } finally {
                this.loading = false;
            }
        },
    };
}
