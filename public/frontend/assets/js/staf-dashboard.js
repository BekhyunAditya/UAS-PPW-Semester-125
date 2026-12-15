(function () {
    if (!window.WebBempAuth) {
        return;
    }

    const calendar = document.getElementById('staf-calendar');

    if (!calendar) {
        return;
    }

    const calendarTitle = document.getElementById('staf-calendar-title');
    const prevButton = document.getElementById('staf-calendar-prev');
    const nextButton = document.getElementById('staf-calendar-next');
    const todayEvents = document.getElementById('staf-today-events');
    const meetingsCard = document.getElementById('staf-card-meetings');
    const membersCard = document.getElementById('staf-card-members');
    const saldoCard = document.getElementById('staf-card-saldo');

    function jakartaParts(value) {
        const date = value instanceof Date ? value : new Date(value);

        if (Number.isNaN(date.getTime())) {
            return null;
        }

        const parts = {};

        new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Jakarta',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(date).forEach((part) => {
            parts[part.type] = part.value;
        });

        return parts;
    }

    function monthKey(year, month) {
        return `${year}-${String(month).padStart(2, '0')}`;
    }

    function formatMonthTitle(year, month) {
        const label = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            month: 'long',
            year: 'numeric',
        }).format(new Date(Date.UTC(year, month - 1, 1)));

        return label;
    }

    function formatTime(value) {
        const parts = jakartaParts(value);

        return parts ? `${parts.hour}.${parts.minute}` : '-';
    }

    function formatDateLabel(value) {
        const date = value instanceof Date ? value : new Date(value);

        if (Number.isNaN(date.getTime())) {
            return '-';
        }

        return new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        }).format(date);
    }

    const todayParts = jakartaParts(new Date());
    let displayedYear = Number(todayParts.year);
    let displayedMonth = Number(todayParts.month);
    const meetingsByMonth = new Map();

    async function loadMeetings(year, month) {
        const key = monthKey(year, month);

        if (!meetingsByMonth.has(key)) {
            const result = await window.WebBempAuth.apiRequest(`/api/rapat?bulan=${key}`, { method: 'GET' });
            meetingsByMonth.set(key, result.data || []);
        }

        return meetingsByMonth.get(key);
    }

    function meetingDateKey(meeting) {
        const parts = jakartaParts(meeting.mulai);

        return parts ? `${parts.year}-${parts.month}-${parts.day}` : '';
    }

    function renderCalendar(meetings) {
        calendarTitle.textContent = formatMonthTitle(displayedYear, displayedMonth);

        calendar.querySelectorAll('span:not(.day-name)').forEach((cell) => cell.remove());

        const firstOfMonth = new Date(Date.UTC(displayedYear, displayedMonth - 1, 1));
        const leadingBlanks = (firstOfMonth.getUTCDay() + 6) % 7;
        const daysInMonth = new Date(Date.UTC(displayedYear, displayedMonth, 0)).getUTCDate();
        const meetingsByDay = new Map();

        meetings.forEach((meeting) => {
            if (meeting.status === 'DIBATALKAN') {
                return;
            }

            const key = meetingDateKey(meeting);
            const bucket = meetingsByDay.get(key) || [];
            bucket.push(meeting);
            meetingsByDay.set(key, bucket);
        });

        for (let index = 0; index < leadingBlanks; index += 1) {
            calendar.append(document.createElement('span'));
        }

        for (let day = 1; day <= daysInMonth; day += 1) {
            const cell = document.createElement('span');
            cell.textContent = String(day);

            const isToday = displayedYear === Number(todayParts.year)
                && displayedMonth === Number(todayParts.month)
                && day === Number(todayParts.day);
            const dayMeetings = meetingsByDay.get(monthKey(displayedYear, displayedMonth) + `-${String(day).padStart(2, '0')}`) || [];

            if (isToday) {
                cell.classList.add('today');
            }

            if (dayMeetings.length > 0) {
                cell.classList.add('has-event');
                cell.title = dayMeetings.map((meeting) => meeting.agenda).join(', ');
            }

            calendar.append(cell);
        }
    }

    function renderTodayEvents(meetings) {
        const todayKey = `${todayParts.year}-${todayParts.month}-${todayParts.day}`;
        const todays = meetings.filter((meeting) => meetingDateKey(meeting) === todayKey && meeting.status !== 'DIBATALKAN');

        todayEvents.replaceChildren();

        if (todays.length === 0) {
            const item = document.createElement('div');
            item.className = 'staf-event';

            const icon = document.createElement('div');
            icon.className = 'staf-event-icon';

            const text = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = 'Tidak ada kegiatan hari ini';
            const small = document.createElement('small');
            small.textContent = formatDateLabel(new Date());

            text.append(title, small);
            item.append(icon, text);
            todayEvents.append(item);
            return;
        }

        todays.forEach((meeting) => {
            const item = document.createElement('div');
            item.className = 'staf-event';

            const icon = document.createElement('div');
            icon.className = 'staf-event-icon';

            const text = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = meeting.agenda;

            const small = document.createElement('small');
            small.textContent = `${formatDateLabel(meeting.mulai)} · ${formatTime(meeting.mulai)}${meeting.lokasi ? ` · ${meeting.lokasi}` : ''}`;

            text.append(title, small);
            item.append(icon, text);
            todayEvents.append(item);
        });
    }

    function renderMeetingsCard(meetings) {
        const now = Date.now();
        const upcoming = meetings.filter((meeting) => (
            (meeting.status === 'TERJADWAL' || meeting.status === 'BERLANGSUNG')
            && new Date(meeting.mulai).getTime() >= now
        ));

        meetingsCard.textContent = String(upcoming.length);
    }

    async function showMonth(year, month) {
        displayedYear = year;
        displayedMonth = month;

        try {
            const meetings = await loadMeetings(year, month);
            renderCalendar(meetings);

            const isCurrentMonth = year === Number(todayParts.year) && month === Number(todayParts.month);

            if (isCurrentMonth) {
                renderTodayEvents(meetings);
                renderMeetingsCard(meetings);
            }
        } catch (error) {
            calendarTitle.textContent = formatMonthTitle(year, month);
        }
    }

    function shiftMonth(delta) {
        const next = new Date(Date.UTC(displayedYear, displayedMonth - 1 + delta, 1));
        showMonth(next.getUTCFullYear(), next.getUTCMonth() + 1);
    }

    prevButton?.addEventListener('click', () => shiftMonth(-1));
    nextButton?.addEventListener('click', () => shiftMonth(1));

    showMonth(displayedYear, displayedMonth);

    window.WebBempAuth.apiRequest('/api/anggota', { method: 'GET' })
        .then((result) => {
            const active = (result.data || []).filter((member) => member.status === 'AKTIF');
            membersCard.textContent = String(active.length);
        })
        .catch(() => {});

    if (saldoCard) {
        window.WebBempAuth.apiRequest('/api/kas', { method: 'GET' })
            .then((result) => {
                const saldo = result.data?.ringkasan?.saldo ?? 0;
                saldoCard.textContent = 'Rp ' + Number(saldo).toLocaleString('id-ID');
            })
            .catch(() => {});
    }
})();
