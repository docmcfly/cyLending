/**
 *
 * This file is part of the "lending" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */

// Creates the calendar of the lending overview. All values come from data-* attributes.
(() => {
    // Translations may be written with or without quotation marks, lists are comma separated.
    const text = (value) => (value ?? '').trim().replace(/^"(.*)"$/s, '$1')
    const list = (value) => (value ?? '').split(',').map(text)

    for (const element of document.querySelectorAll('.js-lendingCalendar')) {
        const data = element.dataset
        const language = data.language

        new Calendar(element, language, {
            withAppointmentSymbol: data.appointmentSymbol,
            withAppointmentColor: data.appointmentColor,
            displayAppointmentCounter: data.appointmentCounter === '1',
            maxPastMonth: Number(data.maxPastMonth),
            maxFutureMonth: Number(data.maxFutureMonth),
            dayBoxHeight: '9.2em',
            updateMonthButtonHook: (calendar, offset) => {
                const month = Calendar.calculateOtherMonth(element, offset)
                fetch(data.eventsUri, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new URLSearchParams({ year: month.getFullYear(), month: month.getMonth() + 1 }),
                })
                    .then((response) => {
                        if (!response.ok) {
                            throw new Error('HTTP ' + response.status)
                        }
                        return response.json()
                    })
                    .then((events) => {
                        calendar.importEvents(events)
                        calendar.renderEvents()
                    })
                    .catch((error) => console.log(error))
            },
            texts: {
                [language]: {
                    daysOfWeek: list(data.daysOfWeek),
                    daysOfWeekShort: list(data.daysOfWeekShort),
                    monthNames: list(data.monthNames),
                    btnNextButton: text(data.nextMonth),
                    btnPreviousMonth: text(data.previousMonth),
                    btnToday: text(data.today),
                    appointmentsOfTheDay: text(data.appointmentsOfTheDay),
                },
            },
        })
            .importEvents(JSON.parse(data.events || '[]'))
            .renderCalendar()
    }
})()
