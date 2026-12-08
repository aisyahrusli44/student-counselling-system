{{--
    Client-side status tabs + optional search + optional purpose filter for a [data-filter-table] card.
    Rows need data-status="pending|approved|rejected"; searchable rows add data-search="...";
    a <select data-purpose-filter> filters rows by data-purpose="...".
    After each change the card fires a "filter-change" event with { status, purpose, search }.
--}}
<script>
    document.querySelectorAll('[data-filter-table]').forEach(function (card) {
        var tabs = card.querySelectorAll('[data-filter]');
        var rows = card.querySelectorAll('tbody tr[data-status]');
        var emptyRow = card.querySelector('[data-empty-filter]');
        var search = card.querySelector('[data-search-input]');
        var purposeSelect = card.querySelector('[data-purpose-filter]');
        var shown = card.querySelector('[data-shown-count]');
        var current = 'all';

        function apply() {
            var term = search ? search.value.trim().toLowerCase() : '';
            var purpose = purposeSelect ? purposeSelect.value : 'all';
            var visible = 0;

            rows.forEach(function (row) {
                var statusOk = current === 'all' || row.dataset.status === current;
                var searchOk = !term || (row.dataset.search || '').indexOf(term) !== -1;
                var purposeOk = purpose === 'all' || row.dataset.purpose === purpose;
                row.hidden = !(statusOk && searchOk && purposeOk);
                if (!row.hidden) visible++;
            });

            if (emptyRow) emptyRow.hidden = rows.length === 0 || visible > 0;
            if (shown) shown.textContent = 'Showing ' + visible + ' of ' + rows.length;

            card.dispatchEvent(new CustomEvent('filter-change', {
                detail: { status: current, purpose: purpose, search: term }
            }));
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                current = tab.dataset.filter;
                tabs.forEach(function (t) { t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
                apply();
            });
        });

        if (search) search.addEventListener('input', apply);
        if (purposeSelect) purposeSelect.addEventListener('change', apply);
    });
</script>
