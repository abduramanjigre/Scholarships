(function ($) {
    'use strict';

    $(function () {
        const form = document.getElementById('scholarship-search');
        if (!form) return;

        const controls = Array.from(form.elements).filter(control => control.name);
        const content = $('#results-content');
        const status = $('#search-status');
        const pagination = $('#search-pagination');
        let request = null;
        let sequence = 0;
        let timer = null;
        let currentPage = 1;
        const currency = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 });

        function restore() {
            const params = new URLSearchParams(window.location.search);
            controls.forEach(control => {
                control.value = params.get(control.name) || (control.name === 'sort' ? 'deadline' : '');
                if (control.tagName === 'SELECT' && control.selectedIndex < 0) control.selectedIndex = 0;
            });
            const page = Number(params.get('page'));
            currentPage = Number.isInteger(page) && page > 0 && page <= 100000 ? page : 1;
            document.getElementById('additional-filters').open = controls.some(control =>
                control.closest('details') && control.value !== '');
        }

        function paramsFor(page) {
            const params = new URLSearchParams();
            controls.forEach(control => {
                if (control.value.trim() !== '') params.set(control.name, control.value.trim());
            });
            params.set('page', String(page));
            return params;
        }

        function award(item) {
            const minimum = item.award_min;
            const maximum = item.award_max;
            if (minimum == null && maximum == null) return 'Varies';
            if (minimum != null && maximum != null && Number(minimum) !== Number(maximum)) {
                return currency.format(Number(minimum)) + ' – ' + currency.format(Number(maximum));
            }
            return currency.format(Number(maximum == null ? minimum : maximum));
        }

        function deadline(item) {
            if (Number(item.rolling_deadline) === 1) return 'Rolling';
            if (!item.application_deadline) return 'Not listed';
            const date = new Date(item.application_deadline + 'T00:00:00');
            if (Number.isNaN(date.getTime())) return item.application_deadline;
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const label = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            return date < today ? label + ' (passed)' : label;
        }

        function detailLink(item) {
            return $('<a>').attr('href', 'scholarship_detail.php?id=' + encodeURIComponent(item.scholarship_id)).text(item.scholarship_name);
        }

        // Save buttons are handled by profile_bookmarks.js, which only loads
        // for a signed-in student or parent who has at least one profile.
        function canSave() {
            return document.getElementById('bookmark-profile') !== null;
        }

        function saveButton(item) {
            return $('<button type="button" class="btn btn-sm btn-outline-primary">')
                .attr('data-bookmark-id', String(item.scholarship_id))
                .text('Save scholarship');
        }

        function render(data) {
            content.empty();
            pagination.empty();
            if (!data.results.length) {
                content.append($('<div class="content-card">').text('No scholarships match these filters. Try fewer filters or clear them to browse all available opportunities.'));
                status.text('No matching scholarships.');
                return;
            }
            const first = (data.page - 1) * data.per_page + 1;
            status.text('Showing ' + first + '–' + (first + data.results.length - 1) + ' of ' + data.total + ' scholarships. Page ' + data.page + ' of ' + data.total_pages + '.');
            const table = $('<table class="table search-table">');
            table.append($('<caption class="visually-hidden">').text('Matching scholarships'));
            const heading = $('<tr>');
            const saving = canSave();
            const headings = ['Scholarship / Provider', 'State', 'Award', 'Deadline'];
            if (saving) headings.push('Save');
            headings.forEach(label => heading.append($('<th scope="col">').text(label)));
            table.append($('<thead>').append(heading));
            const body = $('<tbody>');
            const cards = $('<div class="search-cards">');
            data.results.forEach(item => {
                const row = $('<tr>');
                row.append($('<td>').append(detailLink(item), $('<div class="small text-muted">').text(item.provider_name)));
                [item.state_name, award(item), deadline(item)].forEach(value => row.append($('<td>').text(value)));
                if (saving) row.append($('<td>').append(saveButton(item)));
                body.append(row);
                const card = $('<article class="content-card search-card">');
                card.append($('<h3 class="h5">').append(detailLink(item)), $('<p class="text-muted">').text(item.provider_name));
                const list = $('<dl>');
                [['State', item.state_name], ['Award', award(item)], ['Deadline', deadline(item)]].forEach(([label, value]) => {
                    list.append($('<dt>').text(label), $('<dd>').text(value));
                });
                card.append(list);
                if (saving) card.append(saveButton(item));
                cards.append(card);
            });
            content.append($('<div class="table-responsive search-table-wrap">').append(table.append(body)), cards);
            const pages = $('<ul class="pagination">');
            function pageButton(label, target, disabled, active) {
                const button = $('<button type="button" class="page-link">').text(label).prop('disabled', disabled);
                if (active) button.attr('aria-current', 'page');
                button.on('click', () => search(target, true, true));
                pages.append($('<li class="page-item">').toggleClass('active', active).toggleClass('disabled', disabled).append(button));
            }
            if (data.total_pages > 1) {
                pageButton('Previous', data.page - 1, data.page === 1, false);
                const start = Math.max(1, Math.min(data.page - 2, data.total_pages - 4));
                for (let pageNumber = start; pageNumber <= Math.min(start + 4, data.total_pages); pageNumber++) {
                    pageButton(String(pageNumber), pageNumber, pageNumber === data.page, pageNumber === data.page);
                }
                pageButton('Next', data.page + 1, data.page >= data.total_pages, false);
                pagination.append(pages);
            }
            // Lets profile_bookmarks.js label each button "Save" or "Remove bookmark".
            document.dispatchEvent(new Event('scholarship-results-rendered'));
        }

        function search(page, updateHistory, focusResults) {
            clearTimeout(timer);
            if (!form.reportValidity()) return;
            const token = ++sequence;
            if (request) request.abort();
            currentPage = page;
            const params = paramsFor(page);
            if (updateHistory) {
                const url = window.location.pathname + '?' + params.toString();
                if (url !== window.location.pathname + window.location.search) window.history.pushState(null, '', url);
            }
            $('#search-error').prop('hidden', true);
            $('#search-results').attr('aria-busy', 'true');
            pagination.empty();
            status.text('Searching scholarships…');
            request = $.ajax({ url: form.dataset.api, data: params.toString(), dataType: 'json', timeout: 15000 })
                .done(function (data) {
                    if (token !== sequence) return;
                    if (!data || !Array.isArray(data.results) || !Number.isInteger(data.total) || !Number.isInteger(data.page) || !Number.isInteger(data.per_page) || data.per_page < 1 || !Number.isInteger(data.total_pages)) {
                        showError('The search response could not be read. Please try again.');
                        return;
                    }
                    if (data.total > 0 && data.page > data.total_pages) {
                        search(data.total_pages, true, focusResults);
                        return;
                    }
                    render(data);
                    if (focusResults) document.getElementById('results-heading').focus();
                })
                .fail(function (xhr, reason) {
                    if (token !== sequence || reason === 'abort') return;
                    showError(xhr.responseJSON && typeof xhr.responseJSON.error === 'string' ? xhr.responseJSON.error : 'Unable to load scholarships. Check your connection and try again.');
                })
                .always(function () {
                    if (token === sequence) {
                        $('#search-results').attr('aria-busy', 'false');
                        request = null;
                    }
                });
        }

        function showError(message) {
            content.empty();
            pagination.empty();
            status.text('Search could not be completed.');
            $('#search-error-message').text(message);
            $('#search-error').prop('hidden', false);
        }

        $(form).on('submit', function (event) {
            event.preventDefault();
            search(1, true, true);
        });
        $(form).on('change', 'select, input[type="date"], input[type="number"]', () => search(1, true, false));
        $('#q').on('input', function () {
            clearTimeout(timer);
            ++sequence;
            if (request) request.abort();
            timer = setTimeout(() => search(1, true, false), 300);
        });
        $(form).on('reset', function (event) {
            event.preventDefault();
            controls.forEach(control => { control.value = control.name === 'sort' ? 'deadline' : ''; });
            document.getElementById('additional-filters').open = false;
            search(1, true, false);
        });
        $('#search-retry').on('click', () => search(currentPage, false, false));
        window.addEventListener('popstate', function () {
            restore();
            search(currentPage, false, false);
        });
        restore();
        search(currentPage, false, false);
    });
})(jQuery);
