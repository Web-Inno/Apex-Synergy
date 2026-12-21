/**
 * HuHu Public Website — Restaurant Directory & Detail Frontend Integration
 * Connects strictly to the existing GET /restaurants JSON API endpoint
 * (RestaurantController::index) without modifying any backend implementation.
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

async function fetchRestaurantsPage(endpoint, page = 1) {
    const response = await window.axios.get(endpoint, {
        params: { page },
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

async function fetchAllRestaurantsPages(endpoint, initialPayload = null) {
    const first = initialPayload || (await fetchRestaurantsPage(endpoint, 1));
    const allItems = [...first.data];
    const lastPage = Math.max(1, Number(first.meta?.last_page || 1));

    if (lastPage > 1) {
        const requests = [];
        for (let p = 2; p <= lastPage; p += 1) {
            requests.push(fetchRestaurantsPage(endpoint, p));
        }
        const results = await Promise.all(requests);
        for (const pagePayload of results) {
            allItems.push(...pagePayload.data);
        }
    }

    return {
        items: allItems,
        total: Number(first.meta?.total ?? allItems.length),
    };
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

        async fetchRestaurants() {
            this.loading = true;
            this.error = '';

            try {
                const payload = await fetchRestaurantsPage(this.endpoint, 1);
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
        allCache: null,
        searchQuery: '',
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
            const parsedPage = parseInt(params.get('page') || '1', 10);
            const initialPage = Number.isFinite(parsedPage) && parsedPage > 0 ? parsedPage : 1;

            this.searchQuery = initialQuery;
            this.currentPage = initialPage;

            if (this.searchQuery) {
                this.applySearch();
            } else {
                this.loadPage(this.currentPage, false);
            }
        },

        get isSearching() {
            return this.searchQuery.trim().length > 0;
        },

        get filteredRestaurants() {
            if (!this.isSearching) {
                return this.restaurants;
            }
            const term = this.searchQuery.trim().toLowerCase();
            const source = Array.isArray(this.allCache) ? this.allCache : this.restaurants;
            return source.filter((item) => {
                const haystack = [item.name, item.description, item.slug, item.email, item.phone]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                return haystack.includes(term);
            });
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
                if (q) {
                    url.searchParams.set('q', q);
                    url.searchParams.delete('page');
                } else {
                    url.searchParams.delete('q');
                    if (this.currentPage > 1) {
                        url.searchParams.set('page', String(this.currentPage));
                    } else {
                        url.searchParams.delete('page');
                    }
                }
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
        },

        async loadPage(page = 1, scrollToTop = true) {
            this.loading = true;
            this.error = '';

            try {
                const payload = await fetchRestaurantsPage(this.endpoint, page);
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

                if (this.meta.last_page === 1) {
                    this.allCache = [...payload.data];
                }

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
                this.applySearch();
            }, 200);
        },

        async applySearch() {
            this.syncUrl();

            if (!this.isSearching) {
                this.loadPage(1, false);
                return;
            }

            if (Array.isArray(this.allCache)) {
                this.error = '';
                this.loading = false;
                return;
            }

            this.loading = true;
            this.error = '';

            try {
                const { items, total } = await fetchAllRestaurantsPages(this.endpoint);
                this.allCache = items;
                this.meta.total = total;
            } catch (err) {
                this.error =
                    err?.response?.data?.message ||
                    'Unable to search restaurants right now. Please try again.';
            } finally {
                this.loading = false;
            }
        },

        clearSearch() {
            this.searchQuery = '';
            this.currentPage = 1;
            this.syncUrl();
            this.loadPage(1, false);
        },

        setQuickFilter(keyword) {
            this.searchQuery = keyword;
            this.applySearch();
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
            this.allCache = null;
            if (this.isSearching) {
                this.applySearch();
            } else {
                this.loadPage(this.currentPage, false);
            }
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
        endpoint: config.endpoint || '/restaurants',
        detailBaseUrl: config.detailBaseUrl || '/restaurants',
        slug: String(config.slug || ''),

        restaurant: null,
        relatedRestaurants: [],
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
            this.relatedRestaurants = [];
            this.coverFailed = false;
            this.logoFailed = false;

            try {
                const firstPayload = await fetchRestaurantsPage(this.endpoint, 1);
                let found = firstPayload.data.find((item) => item.slug === this.slug) || null;
                const pool = [...firstPayload.data];
                const lastPage = Math.max(1, Number(firstPayload.meta?.last_page || 1));

                if (!found && lastPage > 1) {
                    for (let page = 2; page <= lastPage; page += 1) {
                        const nextPayload = await fetchRestaurantsPage(this.endpoint, page);
                        pool.push(...nextPayload.data);
                        found = nextPayload.data.find((item) => item.slug === this.slug) || null;
                        if (found) {
                            break;
                        }
                    }
                }

                if (!found) {
                    this.notFound = true;
                    return;
                }

                this.restaurant = found;
                this.relatedRestaurants = pool
                    .filter((item) => item.slug !== found.slug)
                    .slice(0, 3);
            } catch (err) {
                this.error =
                    err?.response?.data?.message ||
                    'Could not load restaurant details right now. Please try again.';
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
                const payload = await fetchRestaurantsPage(this.endpoint, 1);
                this.approvedCount = Number(payload.meta?.total ?? 0);
            } catch (err) {
                this.approvedCount = null;
            } finally {
                this.loading = false;
            }
        },
    };
}
