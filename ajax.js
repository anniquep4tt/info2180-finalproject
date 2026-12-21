(() => {
    if (window.ajaxReady) return;          // never set up twice
    window.ajaxReady = true;

    let busy = false;
    const loadedScripts = new Set([...document.scripts].map(s => s.src).filter(Boolean));

    document.querySelectorAll('link[rel="stylesheet"]').forEach(l => { l.href = l.href; });

    async function load(url, options = {}, push = true) {
        if (busy) return;
        busy = true;
        document.body.style.cursor = 'wait';

        try {
            const res = await fetch(url, options);
            const type = res.headers.get('Content-Type') || '';
            if (!type.includes('text/html')) throw new Error('Unexpected response');

            const html = await res.text();
            const page = new DOMParser().parseFromString(html, 'text/html');

            const finalUrl = new URL(res.url);
            if (!res.redirected) finalUrl.hash = new URL(url, location.href).hash;
            if (push && finalUrl.href !== location.href) history.pushState({}, '', finalUrl);

            render(page);
        } catch (err) {
            alert('Something went wrong. Please try again.');
        } finally {
            busy = false;
            document.body.style.cursor = '';
        }
    }

    function render(page) {
        document.title = page.title;
        const headScripts = [...page.head.querySelectorAll('script')];
        document.body.className = page.body.className;
        document.body.innerHTML = page.body.innerHTML;
        window.scrollTo(0, 0);

        [...headScripts, ...document.body.querySelectorAll('script')].forEach(runScript);
    }

    function runScript(old) {
        if (old.type && old.type !== 'text/javascript') return;
        const script = document.createElement('script');

        if (old.getAttribute('src')) {
            const src = new URL(old.getAttribute('src'), location.href).href;
            if (loadedScripts.has(src) || src.endsWith('/ajax.js')) return;
            loadedScripts.add(src);
            script.src = src;
        } else {
            script.textContent = '{\n' + old.textContent + '\n}';
        }
        document.body.appendChild(script);
        script.remove();
    }

    document.addEventListener('click', e => {
        const link = e.target.closest('a[href]');
        if (!link || e.defaultPrevented || e.button !== 0) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        if (link.target || link.hasAttribute('download')) return;
        if (link.getAttribute('href').startsWith('#')) return;

        const url = new URL(link.href);
        if (url.origin !== location.origin) return;

        e.preventDefault();
        load(url.href);
    });

    document.addEventListener('submit', e => {
        if (e.defaultPrevented) return;    // show.php already handles  note form
        e.preventDefault();

        const form = e.target;
        const url = new URL(form.getAttribute('action') || location.href, location.href);
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        const data = new FormData(form, e.submitter);

        if (method === 'GET') {
            url.search = new URLSearchParams(data).toString();
            load(url.href);
        } else {
            load(url.href, { method: 'POST', body: data });
        }
    });

    window.addEventListener('popstate', () => load(location.href, {}, false));
})();