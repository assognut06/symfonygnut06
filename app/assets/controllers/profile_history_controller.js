import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['heading', 'results', 'spinner', 'status'];
    static values = { url: String };

    connect() {
        this.renderedUrl = new URL(window.location.href);
    }

    disconnect() {
        this.request?.abort();
        this.request = null;
    }

    navigate(event) {
        const link = event.currentTarget;
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey ||
            event.shiftKey || event.altKey || (link.target && link.target !== '_self')) {
            return;
        }

        const url = new URL(link.href);
        if (!this.isSectionUrl(url)) {
            return;
        }

        event.preventDefault();
        this.load(url, true);
    }

    restore() {
        const url = new URL(window.location.href);
        if (url.pathname === this.renderedUrl.pathname && url.search === this.renderedUrl.search) {
            this.request?.abort();
        } else if (this.isSectionUrl(url)) {
            this.load(url, false);
        }
    }

    isSectionUrl(url) {
        const base = new URL(this.urlValue, window.location.href);
        const pagePrefix = base.pathname + '/';
        return url.origin === base.origin && (url.pathname === base.pathname ||
            (url.pathname.startsWith(pagePrefix) && /^\d+$/.test(url.pathname.slice(pagePrefix.length))));
    }

    async load(url, addHistory) {
        this.request?.abort();
        const request = new AbortController();
        this.request = request;
        this.setLoading(true);
        this.statusTarget.textContent = 'Chargement de l’historique…';

        try {
            const response = await fetch(url, { signal: request.signal, cache: 'no-store' });
            if (!response.ok || response.redirected) {
                throw new Error('History page unavailable');
            }

            const html = await response.text();
            if (request.signal.aborted) {
                return;
            }

            const page = new DOMParser().parseFromString(html, 'text/html');
            const results = page.getElementById(this.resultsTarget.id);
            if (!results) {
                throw new Error('History results missing from response');
            }

            const activeElement = document.activeElement;
            const recoverFocus = this.resultsTarget.contains(activeElement);
            const activeControl = activeElement?.dataset.historyControl;
            if (addHistory && (url.pathname !== window.location.pathname || url.search !== window.location.search)) {
                window.history.pushState(null, '', url);
            }

            this.resultsTarget.replaceChildren(...results.childNodes);
            this.renderedUrl = url;
            this.statusTarget.textContent = results.dataset.status;

            if (recoverFocus) {
                const controls = [...this.resultsTarget.querySelectorAll('[data-history-control]')];
                const replacement = controls.find(control => control.dataset.historyControl === activeControl);
                const currentPage = controls.find(control => control.hasAttribute('aria-current'));
                (replacement ?? currentPage ?? this.headingTarget).focus({ preventScroll: true });
            }
        } catch {
            if (!request.signal.aborted) {
                if (addHistory) {
                    window.location.assign(url.href);
                } else {
                    window.location.reload();
                }
            }
        } finally {
            if (this.request === request) {
                this.setLoading(false);
                this.request = null;
            }
        }
    }

    setLoading(loading) {
        this.resultsTarget.setAttribute('aria-busy', String(loading));
        this.spinnerTarget.hidden = !loading;
    }
}
