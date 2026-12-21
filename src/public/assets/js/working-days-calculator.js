(function () {
    'use strict';

    var root = document.getElementById('working-days-calculator');
    if (!root) return;

    var form = document.getElementById('working-days-form');
    var operation = document.getElementById('working-days-operation');
    var startInput = document.getElementById('working-days-start');
    var endInput = document.getElementById('working-days-end');
    var endField = document.getElementById('working-days-end-field');
    var countField = document.getElementById('working-days-count-field');
    var includeEnd = document.getElementById('working-days-include-end');
    var includeStart = document.getElementById('working-days-include-start');
    var country = document.getElementById('working-days-country');
    var region = document.getElementById('working-days-region');
    var error = document.getElementById('working-days-error');
    var submit = document.getElementById('working-days-submit');
    var spinner = submit.querySelector('.tt-working-days__spinner');
    var submitLabel = document.getElementById('working-days-submit-label');
    var resultPanel = document.getElementById('working-days-result');
    var countryWarning = document.getElementById('working-days-country-warning');
    var weekendsCustomized = false;
    var previousOperation = operation.value;
    var latestResult = null;
    var fallbackCountries = Array.from(country.options).map(function (option) {
        return {countryCode: option.value, name: option.textContent};
    });

    if (window.jQuery && window.jQuery.fn.niceSelect
        && country.nextElementSibling && country.nextElementSibling.classList.contains('nice-select')) {
        window.jQuery(country).niceSelect('destroy');
    }

    function refreshNiceSelect(select) {
        if (window.jQuery && window.jQuery.fn.niceSelect
            && select.nextElementSibling && select.nextElementSibling.classList.contains('nice-select')) {
            window.jQuery(select).niceSelect('update');
        }
    }

    function showError(message) {
        error.textContent = message;
        error.hidden = false;
        error.focus();
    }

    function updateOperation() {
        var between = operation.value === 'between';
        if (operation.value !== previousOperation) {
            includeStart.querySelector('input').checked = between;
            previousOperation = operation.value;
        }
        endField.hidden = !between;
        endInput.required = between;
        endInput.disabled = !between;
        countField.hidden = between;
        document.getElementById('working-days-count').disabled = between;
        includeEnd.hidden = !between;
        includeStart.lastChild.textContent = between ? ' Include start date in the range' : ' Count the start date as day 1';
        submitLabel.textContent = between ? 'Calculate working days' : (operation.value === 'add' ? 'Add working days' : 'Subtract working days');
    }

    function loadCountries() {
        fetch(root.dataset.countriesUrl, {headers: {'Accept': 'application/json'}})
            .then(function (response) {
                if (!response.ok) throw new Error('Country list could not be refreshed.');
                return response.json();
            })
            .then(function (payload) {
                if (!payload.success || !Array.isArray(payload.data)) throw new Error('Country list was invalid.');
                var previous = country.value;
                var countries = payload.data.filter(function (item) {
                    return item && /^[A-Z]{2}$/.test(item.countryCode) && typeof item.name === 'string';
                });
                if (!countries.length) throw new Error('Country list was empty.');
                country.replaceChildren();
                countries.sort(function (a, b) { return a.name.localeCompare(b.name); }).forEach(function (item) {
                    var option = document.createElement('option');
                    option.value = item.countryCode;
                    option.textContent = item.name;
                    country.appendChild(option);
                });
                country.value = countries.some(function (item) { return item.countryCode === previous; }) ? previous : 'US';
                refreshNiceSelect(country);
                if (payload.warning) {
                    countryWarning.textContent = payload.warning;
                    countryWarning.hidden = false;
                }
                loadRegions();
            })
            .catch(function () {
                countryWarning.textContent = 'Could not refresh the country list. A limited list is available.';
                countryWarning.hidden = false;
                country.replaceChildren();
                fallbackCountries.forEach(function (item) {
                    var option = document.createElement('option');
                    option.value = item.countryCode;
                    option.textContent = item.name;
                    country.appendChild(option);
                });
                refreshNiceSelect(country);
            });
    }

    function loadRegions() {
        var year = Number((startInput.value || '').slice(0, 4)) || new Date().getFullYear();
        var url = root.dataset.regionsUrlTemplate.replace('__COUNTRY__', encodeURIComponent(country.value)) + '?year=' + year;
        region.disabled = true;
        region.replaceChildren();
        var empty = document.createElement('option');
        empty.value = '';
        empty.textContent = 'All regions / national holidays';
        region.appendChild(empty);
        refreshNiceSelect(region);

        fetch(url, {headers: {'Accept': 'application/json'}})
            .then(function (response) {
                if (!response.ok) throw new Error('Regional holiday data unavailable.');
                return response.json();
            })
            .then(function (payload) {
                (payload.data || []).forEach(function (code) {
                    var option = document.createElement('option');
                    option.value = code;
                    option.textContent = code;
                    region.appendChild(option);
                });
                region.disabled = !payload.data || payload.data.length === 0;
                refreshNiceSelect(region);
            })
            .catch(function () {
                region.disabled = true;
                refreshNiceSelect(region);
            });
    }

    function selectDefaultWeekend() {
        if (weekendsCustomized) return;
        var weekendValues = country.value === 'SA' ? ['5', '6'] : ['6', '7'];
        form.querySelectorAll('input[name="weekends[]"]').forEach(function (input) {
            input.checked = weekendValues.indexOf(input.value) !== -1;
        });
    }

    function formatDate(dateString) {
        return new Date(dateString + 'T12:00:00').toLocaleDateString(undefined, {
            year: 'numeric', month: 'long', day: 'numeric'
        });
    }

    function showResult(data) {
        latestResult = data;
        var periodStart = data.operation_start_date || data.start_date;
        var periodEnd = data.target_date || data.end_date;
        document.getElementById('working-days-result-period').textContent =
            formatDate(periodStart) + ' – ' + formatDate(periodEnd) + ' · ' + country.options[country.selectedIndex].text;
        document.getElementById('working-days-total').textContent = data.working_days;
        document.getElementById('working-calendar-total').textContent = data.calendar_days;
        document.getElementById('working-weekend-total').textContent = data.weekend_days == null ? '—' : data.weekend_days;
        document.getElementById('working-holiday-total').textContent = data.public_holidays == null ? '—' : data.public_holidays;
        var warning = document.getElementById('working-days-warning');
        warning.textContent = (data.warnings || []).join(' ');
        warning.hidden = !data.warnings || !data.warnings.length;
        renderCalendar(data);
        renderHolidays(data.holidays || []);
        resultPanel.hidden = false;
        resultPanel.scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    function renderHolidays(holidays) {
        var list = document.getElementById('working-days-holidays');
        var section = document.getElementById('working-days-holiday-list');
        list.replaceChildren();
        holidays.forEach(function (holiday) {
            var item = document.createElement('li');
            item.textContent = formatDate(holiday.date) + ' — ' + holiday.name;
            list.appendChild(item);
        });
        section.hidden = holidays.length === 0;
    }

    function renderCalendar(data) {
        var target = document.getElementById('working-days-calendar-grid');
        target.replaceChildren();
        var firstDate = new Date(data.start_date + 'T12:00:00');
        var lastDate = new Date(data.end_date + 'T12:00:00');
        var firstMonth = new Date(firstDate.getFullYear(), firstDate.getMonth(), 1);
        var lastMonth = new Date(lastDate.getFullYear(), lastDate.getMonth(), 1);
        var months = (lastMonth.getFullYear() - firstMonth.getFullYear()) * 12 + lastMonth.getMonth() - firstMonth.getMonth();
        var monthLimit = Math.min(months, 11);
        var calendarHolidays = data.calendar_holidays || data.holidays || [];
        var holidayDates = new Set(calendarHolidays.map(function (item) { return item.date; }));
        var headers = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

        for (var index = 0; index <= monthLimit; index++) {
            var month = new Date(firstMonth.getFullYear(), firstMonth.getMonth() + index, 1);
            var card = document.createElement('section');
            card.className = 'tt-working-days__month';
            var title = document.createElement('h4');
            title.textContent = month.toLocaleDateString(undefined, {month: 'long', year: 'numeric'});
            card.appendChild(title);
            var grid = document.createElement('div');
            grid.className = 'tt-working-days__days';
            headers.forEach(function (header) {
                var cell = document.createElement('span');
                cell.className = 'wd-head';
                cell.textContent = header;
                grid.appendChild(cell);
            });

            var firstWeekday = (month.getDay() + 6) % 7;
            for (var blank = 0; blank < firstWeekday; blank++) {
                var empty = document.createElement('span');
                empty.setAttribute('aria-hidden', 'true');
                grid.appendChild(empty);
            }
            var daysInMonth = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
            for (var day = 1; day <= daysInMonth; day++) {
                var date = new Date(month.getFullYear(), month.getMonth(), day, 12);
                var dateKey = date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
                var dayCell = document.createElement('span');
                dayCell.textContent = String(day);
                var isoDay = date.getDay() === 0 ? 7 : date.getDay();
                var insideRange = dateKey >= data.start_date && dateKey <= data.end_date;
                var startIncluded = data.include_calendar_start_date !== false;
                var endIncluded = data.include_calendar_end_date !== false;
                var counted = insideRange
                    && !(dateKey === data.start_date && !startIncluded)
                    && !(dateKey === data.end_date && !endIncluded);
                var isWeekend = data.weekends.indexOf(isoDay) !== -1;
                if (isWeekend) dayCell.classList.add('wd-weekend');
                if (holidayDates.has(dateKey)) dayCell.classList.add('wd-holiday');
                if (counted && !isWeekend && !holidayDates.has(dateKey)) dayCell.classList.add('wd-working');
                if (dateKey === data.start_date || dateKey === data.end_date) dayCell.classList.add('wd-selected');
                if (!insideRange) dayCell.classList.add('wd-outside');
                if (holidayDates.has(dateKey)) dayCell.title = calendarHolidays.find(function (item) { return item.date === dateKey; }).name;
                grid.appendChild(dayCell);
            }
            card.appendChild(grid);
            target.appendChild(card);
        }

        if (months > 11) {
            var note = document.createElement('p');
            note.className = 'tt-working-days__disclaimer';
            note.textContent = 'Calendar preview shows the first 12 months of this date range.';
            target.appendChild(note);
        }
    }

    function resultSummary(data) {
        return [
            'Working days: ' + data.working_days,
            'Calendar days: ' + data.calendar_days,
            'Weekend days: ' + (data.weekend_days == null ? 'not calculated' : data.weekend_days),
            'Public holidays excluded: ' + (data.public_holidays == null ? 'not calculated' : data.public_holidays),
            'Period: ' + (data.operation_start_date || data.start_date) + ' to ' + (data.target_date || data.end_date),
            (data.warnings || []).join(' ')
        ].filter(Boolean).join('\n');
    }

    form.addEventListener('change', function (event) {
        if (event.target.name === 'weekends[]') weekendsCustomized = true;
    });
    operation.addEventListener('change', updateOperation);
    country.addEventListener('change', function () {
        selectDefaultWeekend();
        loadRegions();
    });
    startInput.addEventListener('change', loadRegions);

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        error.hidden = true;
        var weekends = Array.from(form.querySelectorAll('input[name="weekends[]"]:checked'));
        if (!weekends.length) {
            showError('Select at least one non-working day.');
            return;
        }
        if (!form.reportValidity()) return;

        var payload = new FormData(form);
        payload.delete('operation');
        payload.set('include_start_date', includeStart.querySelector('input').checked ? '1' : '0');
        payload.set('include_end_date', includeEnd.querySelector('input').checked ? '1' : '0');
        payload.set('exclude_public_holidays', form.querySelector('input[name="exclude_public_holidays"]').checked ? '1' : '0');
        var endpoint = operation.value === 'between' ? root.dataset.calculateUrl
            : operation.value === 'add' ? root.dataset.addUrl : root.dataset.subtractUrl;
        submit.disabled = true;
        spinner.hidden = false;
        submitLabel.textContent = 'Calculating…';
        form.setAttribute('aria-busy', 'true');

        try {
            var response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value
                },
                body: payload
            });
            var result = await response.json().catch(function () { return {}; });
            if (!response.ok || !result.success) throw new Error(result.message || 'The calculation could not be completed.');
            showResult(result.data);
        } catch (exception) {
            showError(exception.message || 'The calculation could not be completed. Please try again.');
        } finally {
            submit.disabled = false;
            spinner.hidden = true;
            form.removeAttribute('aria-busy');
            updateOperation();
        }
    });

    document.getElementById('working-days-copy').addEventListener('click', async function () {
        if (!latestResult) return;
        try {
            await navigator.clipboard.writeText(resultSummary(latestResult));
            this.textContent = 'Copied';
            window.setTimeout(function (button) { button.textContent = 'Copy'; }.bind(null, this), 1800);
        } catch (exception) {
            showError('Copy is unavailable in this browser. You can select and copy the result text.');
        }
    });

    document.getElementById('working-days-share').addEventListener('click', async function () {
        if (!latestResult) return;
        var shareData = {title: 'Working Days Calculator', text: resultSummary(latestResult), url: window.location.href};
        if (navigator.share) {
            try { await navigator.share(shareData); } catch (exception) { if (exception.name !== 'AbortError') showError('Sharing is unavailable.'); }
        } else {
            try {
                await navigator.clipboard.writeText(shareData.text + '\n' + shareData.url);
                this.textContent = 'Copied';
                window.setTimeout(function (button) { button.textContent = 'Share'; }.bind(null, this), 1800);
            } catch (exception) {
                showError('Sharing is unavailable in this browser.');
            }
        }
    });

    document.getElementById('working-days-print').addEventListener('click', function () {
        window.print();
    });

    form.querySelectorAll('input[name="weekends[]"]').forEach(function (input) {
        input.addEventListener('change', function () { weekendsCustomized = true; });
    });
    updateOperation();
    selectDefaultWeekend();
    loadCountries();
})();
