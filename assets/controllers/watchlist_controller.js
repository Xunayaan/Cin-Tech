import { Controller } from '@hotwired/stimulus';

/*
 * Boutons « À voir » / « Déjà vu » : bascule l'état d'un film en AJAX (fetch)
 * sans recharger la page.
 *
 * Valeurs (data-watchlist-*-value) :
 *  - url    : route POST de basculement (app_watchlist_toggle)
 *  - token  : jeton CSRF, renvoyé dans l'en-tête X-CSRF-Token
 *  - status : état actuel du film ('to_watch', 'watched' ou '')
 *  - keep   : (page « Ma Liste ») état de l'onglet affiché ; si le film change
 *             d'état il quitte la liste affichée, la ligne est donc retirée.
 */
export default class extends Controller {
    static targets = ['button', 'message'];
    static values = { url: String, token: String, status: String, keep: String };

    busy = false;

    async toggle(event) {
        event.preventDefault();
        if (this.busy) {
            return;
        }
        this.busy = true;
        this.buttonTargets.forEach((button) => { button.disabled = true; });

        try {
            const response = await fetch(this.urlValue, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': this.tokenValue,
                },
                body: JSON.stringify({ status: event.params.status }),
            });

            // Session expirée : le pare-feu a redirigé vers la page de connexion.
            if (response.redirected) {
                window.location.href = response.url;
                return;
            }
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();
            this.statusValue = data.status ?? '';
            this.render();
            this.updateSummary(data.summary);
            this.removeRowIfNeeded();
            this.announce(this.statusValue === '' ? 'Film retiré de votre liste.' : 'Votre liste a été mise à jour.');
        } catch (error) {
            this.announce('Une erreur est survenue, merci de réessayer.');
        } finally {
            this.busy = false;
            this.buttonTargets.forEach((button) => { button.disabled = false; });
        }
    }

    // Met à jour l'apparence des boutons (actif / inactif).
    render() {
        this.buttonTargets.forEach((button) => {
            const active = button.dataset.status === this.statusValue;
            button.classList.toggle(button.dataset.activeClass, active);
            button.classList.toggle(button.dataset.inactiveClass, !active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    // Met à jour les compteurs et durées totales affichés dans la page.
    updateSummary(summary) {
        Object.entries(summary ?? {}).forEach(([status, values]) => {
            document.querySelectorAll(`[data-watchlist-total="${status}"]`)
                .forEach((element) => { element.textContent = values.label; });
            document.querySelectorAll(`[data-watchlist-count="${status}"]`)
                .forEach((element) => { element.textContent = values.count; });
        });
    }

    removeRowIfNeeded() {
        if (this.keepValue === '' || this.statusValue === this.keepValue) {
            return;
        }
        const row = this.element.closest('[data-watchlist-row]');
        if (row) {
            row.remove();
        }
        if (document.querySelectorAll('[data-watchlist-row]').length === 0) {
            const empty = document.querySelector('[data-watchlist-empty]');
            if (empty) {
                empty.hidden = false;
            }
        }
    }

    announce(text) {
        if (this.hasMessageTarget) {
            this.messageTarget.textContent = text;
        }
    }
}
