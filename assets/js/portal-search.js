(function () {
    'use strict';
    document.querySelectorAll('.tib-portal-search').forEach(function (search) {
        var input = search.querySelector('input');
        var list = search.querySelector('[role=listbox]');
        var field = search.querySelector('.tib-portal-search__field');
        var toggle = search.querySelector('.tib-portal-search__toggle');
        var status = search.querySelector('[role=status]');
        var timer, controller;
        var revision = 0;
        var active = -1;
        function options() { return Array.from(list.querySelectorAll('[role=option]')); }
        function close() {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
            options().forEach(function (option) { option.setAttribute('aria-selected', 'false'); });
        }
        function cancel() {
            revision++;
            clearTimeout(timer);
            if (controller) { controller.abort(); }
            list.removeAttribute('aria-busy');
        }
        function setOpen(open) {
            field.hidden = !open;
            search.dataset.open = open ? 'true' : 'false';
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close document search' : 'Open document search');
            if (open) { input.focus(); }
            else {
                cancel();
                close();
                input.value = '';
                list.replaceChildren();
                status.textContent = '';
                toggle.focus();
            }
        }
        toggle.addEventListener('click', function () { setOpen(field.hidden); });
        async function request(query, version) {
            controller = new AbortController();
            status.textContent = 'Searching…';
            list.setAttribute('aria-busy', 'true');
            try {
                var url = new URL(search.dataset.endpoint);
                url.searchParams.set('q', query);
                var response = await fetch(url, {credentials:'same-origin', cache:'no-store', signal:controller.signal, headers:{'X-WP-Nonce':search.dataset.nonce}});
                if (version !== revision) { return; }
                if (!response.ok) { throw new Error('Search failed'); }
                var data = await response.json();
                if (version !== revision) { return; }
                if (!Array.isArray(data.results) || data.results.length > 4) { throw new Error('Invalid response'); }
                var fragment = document.createDocumentFragment();
                data.results.forEach(function (result, index) {
                    if (typeof result.title !== 'string' || typeof result.url !== 'string' || !/^https?:$/i.test(new URL(result.url).protocol)) { throw new Error('Invalid result'); }
                    var item = document.createElement('li');
                    item.setAttribute('role', 'presentation');
                    var option = document.createElement('a');
                    option.id = 'tib-portal-search-option-' + index;
                    option.className = 'tib-portal-search__option';
                    option.href = result.url;
                    option.textContent = result.title;
                    option.tabIndex = -1;
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    item.appendChild(option);
                    fragment.appendChild(item);
                });
                list.replaceChildren(fragment);
                list.hidden = data.results.length === 0;
                input.setAttribute('aria-expanded', data.results.length ? 'true' : 'false');
                status.textContent = data.results.length ? data.results.length + (data.results.length === 1 ? ' document found.' : ' documents found.') + ' Use the up and down arrow keys to choose a result.' : 'No matching documents found.';
            } catch (error) {
                if (version === revision && error.name !== 'AbortError') {
                    close();
                    status.textContent = 'Unable to search. Please edit your search to try again.';
                }
            } finally {
                if (version === revision) { list.removeAttribute('aria-busy'); }
            }
        }
        input.addEventListener('input', function () {
            cancel();
            close();
            list.replaceChildren();
            status.textContent = '';
            var query = input.value.trim();
            var version = revision;
            if (query) { timer = setTimeout(function () { request(query, version); }, 250); }
        });
        input.addEventListener('keydown', function (event) {
            var items = options();
            if (event.key === 'Escape') {
                event.preventDefault();
                if (list.hidden) { setOpen(false); }
                else { cancel(); close(); status.textContent = ''; }
            }
            else if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && items.length) {
                event.preventDefault();
                active = event.key === 'ArrowDown' ? (active + 1) % items.length : (active < 0 ? items.length - 1 : (active - 1 + items.length) % items.length);
                list.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                items.forEach(function (item, index) { item.setAttribute('aria-selected', index === active ? 'true' : 'false'); });
                input.setAttribute('aria-activedescendant', items[active].id);
                items[active].scrollIntoView({block:'nearest'});
            } else if (event.key === 'Enter' && !list.hidden && active >= 0 && items[active]) {
                event.preventDefault();
                items[active].click();
            } else if (event.key === 'Tab') { cancel(); close(); status.textContent = ''; }
        });
        list.addEventListener('mousedown', function (event) { event.preventDefault(); });
        document.addEventListener('pointerdown', function (event) { if (!search.contains(event.target)) { cancel(); close(); status.textContent = ''; } });
        input.addEventListener('blur', function () { cancel(); close(); status.textContent = ''; });
    });
}());
