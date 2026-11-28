(() => {
    const config = window.namViewRecommender;
    if (!config) return;

    function trackCards(target, token) {
        const cards = target.querySelectorAll('.nvr-card');
        if (!token || !cards.length) return;

        const record = (card, eventType) => {
            const body = new URLSearchParams({
                action: 'nvr_interaction',
                token,
                event_type: eventType,
                product_id: card.dataset.nvrProduct,
                position: card.dataset.nvrPosition,
            });
            fetch(config.url, { method: 'POST', body, credentials: 'same-origin', keepalive: true })
                .catch(() => {});
        };

        const recordClick = (event) => {
            if (event.type === 'auxclick' && event.button !== 1) return;
            const link = event.target.closest('.nvr-card-link');
            if (link) record(link.closest('.nvr-card'), 'click');
        };
        target.addEventListener('click', recordClick);
        target.addEventListener('auxclick', recordClick);

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                for (const entry of entries) {
                    if (!entry.isIntersecting || entry.intersectionRatio < 0.5) continue;
                    observer.unobserve(entry.target);
                    record(entry.target, 'impression');
                }
            }, { threshold: 0.5 });
            cards.forEach((card) => observer.observe(card));
        }
    }

    const body = new URLSearchParams({
        action: 'nvr_view',
        product_id: config.id,
        token: config.token,
    });

    fetch(config.url, { method: 'POST', body, credentials: 'same-origin', cache: 'no-store' })
        .then(response => response.ok ? response.json() : null)
        .then(result => {
            if (!result?.success || !result.data.html) {
                return;
            }
            let target = document.getElementById('nam-view-recommendations');
            if (!target) {
                const main = document.querySelector('main, [role="main"], #main');
                if (!main) {
                    return;
                }
                target = document.createElement('div');
                target.id = 'nam-view-recommendations';
                main.append(target);
            }
            const product = target.closest('.product.type-product');
            const defaultRelated = product?.querySelector(':scope > section.related.products');
            target.innerHTML = result.data.html;
            target.hidden = false;
            if (defaultRelated && target.querySelector('.nvr-card')) {
                defaultRelated.classList.add('nvr-replaced-related');
                defaultRelated.hidden = true;
            }
            trackCards(target, result.data.interaction_token);
        })
        .catch(() => {
            // A network failure leaves the store page usable.
        });
})();
