/*! CylancerCalendar |  GNU GENERAL PUBLIC LICENSE Version 2 */
class Calendar {

    properties = {

        maxEventBoxes: 20,
        // background color from today
        todayBgColor: '#ded9a1',

        // special color for weekend day out of focus
        primaryLightColor: '#d39c8c',

        // is the color for not important data. By example the other day from the next or the prevoious month.
        outOfFocusColor: '#858585;',

        // day box height
        dayBoxHeight: '8.2em',

        // font color of the weekend days
        weekendColor: 'var(--bs-primary)',

        // is the appointment symbol
        withAppointmentSymbol: '🕗',

        // is the appointment symbol
        withAppointmentColor: '#f0ad99',

        // displays the appointment counter after the appointment symbol if this flag is true
        displayAppointmentCounter: true,

        // how many month you can switch in the past. (it exists no limit if the value less as one)
        maxPastMonth: 1,

        // how many month you can switch in the future. (it exists no limit if the value less as one)
        maxFutureMonth: 12,

        // is the appointment symbol if the event is canceled.
        canceledAppointmentSymbol: '⛔',

        monthSelectorsReference: function (calendar) { return calendar.today },

        // default date formatter
        formatter: {
            dateOptions: { "year": "numeric", "month": "numeric", "day": "numeric" },
            timeOptions: { hour: "numeric", minute: "2-digit" },
        },
        // start default for the current day
        currentDay: new Date(),

        // Sets which relative reference the month-selection buttons use (e.g., 'today' or the given start date).
        updateMonthButtonHook: function (calendar, offset) { },

        // translations
        texts: {
            de: {
                daysOfWeek: ['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'],
                daysOfWeekShort: ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'],
                btnNextButton: 'Nächster Monat',
                btnPreviousMonth: 'Vorheriger Monat',
                btnToday: 'Heute',
                appointmentsOfTheDay: 'Termine des Tages',
                monthNames: ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
                canceledAdditionalNote: 'Abgesagt',
            },
            en: {
                daysOfWeek: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                daysOfWeekShort: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                btnNextButton: 'Next month',
                btnPreviousMonth: 'Previous month',
                btnToday: 'Today',
                appointmentsOfTheDay: 'Appointments of the day',
                monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                canceledAdditionalNote: 'Canceled',
            }
        },
    }
    cssStyle() {
        return '\
    :root {\
        --primary-light: '+ this.properties.primaryLightColor + ';\
        --outOfFocus: '+ this.properties.outOfFocusColor + ';\
    }\
    .overflowHidden {\
         overflow: hidden !important;\
         text-overflow: ellipsis !important;\
         white-space: nowrap !important;\
    }\
    div > [data-empty="false"] {\
        cursor: pointer;\
      }\
    .notCurrentMonth{\
    	color: var(--outOfFocus); \
    }\
    .dateBox{\
    	height: '+ this.properties.dayBoxHeight + '; \
    	text-overflow: ellipsis;\
    	overflow: hidden;\
    }\
    [data-eventbox] {\
    	text-overflow: ellipsis;\
        overflow: hidden;\
    	margin: 0;\
    	margin-bottom: 1px;\
    }\
    [data-eventbox] div.canceled, div.container.details div.canceled {\
        text-decoration:line-through; \
    }\
    .today{\
    	background-color: '+ this.properties.todayBgColor + ';\
    }\
    .weekday-5 .dateNumber, .weekday-6 .dateNumber{\
    	color: '+ this.properties.weekendColor + ';\
    }\
    .weekday-5.notCurrentMonth .dateNumber, .weekday-6.notCurrentMonth .dateNumber{\
    	color: var(--primary-light);\
    }\
    .dateNumberBoxContent {\
        background-color:#f5f5f5;\
    }\
    .dateNumber {\
        font-weight: bold;\
        background-color: #f5f5f5;\
    }\
    .dateNumberBox {\
        background-color: black;\
    }\
    .dateNumberBox:has(.withAppointment) {\
        background-color:  '+ this.properties.withAppointmentColor + ';\
    }\
    .dateNumberBox:not(:has(.withAppointment)) {\
        background-color:  #f5f5f5;\
    }\
    .withAppointment::before{\
        content:"'+ this.properties.withAppointmentSymbol + '"; \
    }\
    .content {\
        color: var(--bs-black);\
    }\
    .container.details[data-date]  p {\
        margin-bottom: 0;\
    }\
    .container.details[data-date]  hr {\
        margin-top: 0.2em;\
        margin-bottom: 0.2em;\
    }\
    '
    }

    today = new Date()
    currentDay = null;
    monthStartDate = null;
    monthEndDate = null;
    events = new Map()

    constructor(selector, language, properties) {
        this.properties = this.merge(this.properties, properties);
        this.selector = selector
        this.root = Calendar.resolve(selector)
        this.texts = this.merge(this.properties.texts['en'], this.properties.texts[language]);
        this.language = language
        this.currentDay = new Date(this.properties.currentDay)
        this.root.calendar = this
        this.root.classList.add('calendar')
    }

    static resolve(selector) {
        return typeof selector === 'string' ? document.querySelector(selector) : selector
    }

    find(selector) {
        return this.root.querySelector(selector)
    }

    findAll(selector) {
        return Array.from(this.root.querySelectorAll(selector))
    }

    escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;')
    }

    importEvents(events) {
        events = this.cleanEvents(events);

        for (let i = 0, l = events.length; i < l; i++) {
            let event = events[i]
            // get a negative index if the idx is not set.
            if (!('idx' in event) || event.idx < 0) {
                event.idx = -1 * (this.events.size + 1)
            }
            this.events.set(event.idx, event)
        }
        this.events = new Map(
            [...this.events.entries()]
                .sort(([keyA, valA], [keyB, valB]) => {
                    const aStriped = Boolean(valA.striped);
                    const bStriped = Boolean(valB.striped);
                    if (aStriped !== bStriped) return aStriped ? 1 : -1; // nicht-striped zuerst

                    // sekundär: numerisch nach DB-Idx, falls Keys numerisch sind
                    const nA = Number(keyA);
                    const nB = Number(keyB);
                    if (!Number.isNaN(nA) && !Number.isNaN(nB)) return nA - nB;

                    // sonst lexikografisch als Fallback
                    return String(keyA).localeCompare(String(keyB));
                })
        );
        return this
    }

    removeTags(html) {
        // an inert document: no images are loaded and no event handlers run
        return new DOMParser().parseFromString(String(html ?? ''), 'text/html').body.textContent || '';
    }

    merge(target, ...sources) {
        for (let source of sources) {
            for (let k in source) {
                let vs = source[k]
                let vt = target[k]
                if (vs instanceof Date) {
                    target[k] = new Date(vs.getTime())
                    continue
                }
                if (Object(vs) == vs && Object(vt) === vt && !(vs instanceof Function) && !(vt instanceof Function)) {
                    target[k] = this.merge(vt, vs)
                    continue
                }
                target[k] = source[k]
            }
        }
        return target
    }

    t() {
        return this.texts
    }

    static calculateOtherMonth(selector, offset) {
        let currentMonthTag = Calendar.resolve(selector).querySelector('.currentMonth')
        let currentMonth = currentMonthTag.getAttribute('data-month')
        let currentYear = currentMonthTag.getAttribute('data-year')

        let result = new Date(currentYear, currentMonth, 1);
        return new Date(result.setMonth(result.getMonth() + offset))
    }

    hasDateFormat(date) {
        return date != null && (/^\d{4}-[01]\d-[0-3]\d$/gm).test(date);
    }

    hasTimeFormat(time) {
        return time != null && (/^[0-2]\d:[0-5]\d:[0-5]\d$/gm).test(time)
    }

    hasDateTimeFormat(dateTime) {
        return dateTime != null && (/^\d{4}-[01]\d-[0-3]\d [0-2]\d:[0-5]\d:[0-5]\d$/gm).test(dateTime)
    }

    parseDate(date) {
        if (!this.hasDateFormat(date)) {
            return null;
        }
        let [year, month, day] = date.split("-")
        return new Date(year, month - 1, day, 0, 0, 0)
    }

    parseTime(time) {
        if (!this.hasTimeFormat(time)) {
            return null;
        }
        let [hour, minute] = time.split(":")
        return new Date(1970, 0, 1, hour, minute, 0)
    }

    parseMoment(dateTime) {
        if (this.hasDateFormat(dateTime)) {
            return this.parseDate(dateTime)
        }
        if (!(this.hasDateTimeFormat(dateTime))) {
            return null;
        }
        let [date, _time] = dateTime.split(" ")
        let [year, month, day] = date.split("-")
        let [hour, minute, second] = _time.split(":")
        return new Date(year, month - 1, day, hour, minute, 0)
    }

    equalsDate(date1, date2) {
        return (
            date1.getFullYear() === date2.getFullYear() &&
            date1.getMonth() === date2.getMonth() &&
            date1.getDate() === date2.getDate()
        );
    }

    cleanVisibleEvents() {
        for (const element of this.findAll('div.calendar-date[data-date]')) {
            let rawDate = element.getAttribute('data-date')
            if (this.hasDateFormat(rawDate)) {
                let day = this.parseDate(rawDate)
                for (const [idx, event] of this.events.entries()) {
                    if (this.contains(event, day)) {
                        this.events.delete(idx)
                    }
                }
            }
        }
    }

    cleanEvents(events) {

        let eventsCount = events.length
        for (let i = 0; i < eventsCount; i++) {
            let event = events[i]

            let start = this.parseMoment(event.start)
            event.openEnd = this.hasDateFormat(event.end)
            let end = this.parseMoment(event.end)

            if (start === null || end === null) {
                event.valid = false
            } else {
                event.valid = true
                event.start = start
                event.end = end
            }
        }
        return events
    }

    renderCalendar() {

        let content = ''
        content += '<style>' + this.cssStyle() + '</style>' + "\n";
        content += '<div class="container mb-3">' + "\n";
        content += '    <div class="row mb-3 ">' + "\n";
        content += '        <div class="col-md-3 mb-3">' + "\n";
        content += '            <span class="currentMonth fs-1">month</span>' + "\n";
        content += '        </div>' + "\n"
        content += '        <div class="col-md-3 mb-3">' + "\n";
        content += '            <button class="btn btn-primary toToday overflowHidden" style="width:100%">' + this.escapeHtml(this.t().btnToday) + '</button>' + "\n";
        content += '        </div>' + "\n"
        content += '        <div class="col-md-3 col-sm-6  mb-3">' + "\n";
        content += '            <button class="btn btn-primary previousMonth overflowHidden" style="width:100%">' + this.escapeHtml(this.t().btnPreviousMonth) + '</button>' + "\n";
        content += '        </div>' + "\n"
        content += '        <div class="col-md-3 col-sm-6 mb-3">' + "\n";
        content += '            <button class="btn btn-primary nextMonth overflowHidden"  style="width:100%">' + this.escapeHtml(this.t().btnNextButton) + '</button> ' + "\n";
        content += '        </div>' + "\n"
        content += '    </div>' + "\n"
        content += '</div>' + "\n"
        content += '<div class="container">'
        content += '    <div class="row mb-3 ">' + "\n";
        content += '        <div class="col-md-9">' + "\n";
        content += '          <div class="container gx-0 month mb-4">' + "\n";
        content += '          </div>' + "\n"
        content += '        </div>' + "\n"
        content += '        <div class="col-md-3 ">' + "\n";
        content += '          <div class="container  gx-0 ">' + "\n";
        content += '            <div class="row mb-1 ">' + "\n";
        content += '                <div class="col "><h2 class="border-top border-bottom p-2">' + this.escapeHtml(this.t().appointmentsOfTheDay) + '</h2></div>'
        content += '            </div>' + "\n"
        content += '            <div class="row mb-3 ">' + "\n";
        content += '                <div class="container details ">' + "\n";
        content += '                </div>' + "\n"
        content += '            </div>' + "\n"
        content += '        </div>' + "\n"
        content += '    </div>' + "\n"
        content += '</div>' + "\n"
        this.root.innerHTML = content

        this.find('.btn.nextMonth').addEventListener('click', () => {
            this.properties.updateMonthButtonHook(this, 1)
            this.currentDay.setMonth(this.currentDay.getMonth() + 1)
            this.renderMonth()
        })

        this.find('.btn.previousMonth').addEventListener('click', () => {
            this.properties.updateMonthButtonHook(this, -1)
            this.currentDay.setMonth(this.currentDay.getMonth() - 1)
            this.renderMonth()
        })

        this.find('.btn.toToday').addEventListener('click', () => {
            this.currentDay = new Date()
            this.currentDay.setDate(1)
            this.renderMonth()
            let today = this.find('.today')
            today.scrollIntoView({ behavior: 'smooth' })
            this.updateDetails(today.parentElement.getAttribute('data-date'))
        })

        this.renderMonth()
    }

    updateMonth(offset = 0) {
        this.cleanVisibleEvents()
        this.properties.updateMonthButtonHook(this, offset)
        this.renderMonth()
        this.refreshDetails()
    }

    updateButton(button, active) {
        button.disabled = !active
        button.classList.toggle('btn-primary', active)
        button.classList.toggle('btn-light', !active)
    }

    renderMonth() {
        // calculate the first day in the month calendar view table: 
        // 1. copy the current day...
        let day = new Date(this.currentDay)
        // 2. set to the first day of the month
        day.setDate(1)
        // 3. subtract from the first month day the week day counter... 
        day.setDate(day.getDate() - ((day.getDay() + 6) % 7))


        let currentMonth = this.currentDay.getMonth();
        let currentMonthTag = this.find('.currentMonth')
        currentMonthTag.textContent = this.t().monthNames[this.currentDay.getMonth()] + " " + this.currentDay.getFullYear()
        currentMonthTag.setAttribute('data-month', this.currentDay.getMonth())
        currentMonthTag.setAttribute('data-year', this.currentDay.getFullYear())

        let grid = '' // '<div class="container-fluid" style="border: 1px solid red">' + "\n"
        let hide = false;
        this.monthStartDate = new Date(day);
        for (let i = 0; i < 7; i++) {
            if (i > 1 && ((day.getMonth() > this.currentDay.getMonth() || day.getFullYear() > this.currentDay.getFullYear()) && day.getDay() == 1)) {
                hide = true;
            }
            if (!hide) {

                if (i === 0) { // header
                    grid += '<div class=" row gx-0 " data-week="' + i + '" >' + "\n"
                    for (let j = 0; j < 7; j++) {
                        grid += '<div class="col border-top d-none d-lg-block '
                        if (j > 0) {
                            grid += 'border-start '
                        }
                        grid += '" data-weekday="' + j + '" data-date="' + this.formatDate(day) + '">';
                        grid += '<div  class=" '
                        grid += 'dayBox px-2 weekday weekday-' + j + '" >'
                        grid += this.escapeHtml(this.t().daysOfWeek[j])

                        grid += '</div></div>' + "\n"
                    }
                    grid += '</div>' + "\n"
                    grid += '<div class=" row gx-0" data-week="' + i + '" >' + "\n"
                    for (let j = 0; j < 7; j++) {
                        grid += '<div class="col border-top d-block d-lg-none '
                        if (j > 0) {
                            grid += 'border-start '
                        }
                        grid += '" data-weekday="' + j + '" data-date="' + this.formatDate(day) + '">';
                        grid += '<div  class=" '
                        grid += ' dayBox px-2 weekday weekday-' + j + '" >'
                        grid += this.escapeHtml(this.t().daysOfWeekShort[j])

                        grid += '</div></div>' + "\n"
                    }
                    grid += '</div>' + "\n"
                } else { // day of the month...
                    grid += '<div class="row gx-0" data-week="' + i + '" >' + "\n"
                    for (let j = 0; j < 7; j++) {
                        grid += '<div class="calendar-date overflowHidden col border-top  '
                        if (j > 0) {
                            grid += 'border-start '
                        }
                        grid += '" data-weekday="' + j + '" data-date="' + this.formatDate(day) + '">';
                        grid += '<div  class=" '
                        if (this.equalsDate(day, this.today)) {
                            grid += 'today '
                        }
                        if (currentMonth !== day.getMonth()) {
                            grid += 'notCurrentMonth '
                        }
                        grid += 'dateBox weekday-' + j + ' ">'
                        grid += '<div class="dateNumberBox py-1"><div class="dateNumberBoxContent">'
                        grid += '  <span class="dateNumber  px-2">' + day.getDate() + '</span>'
                        grid += '  <span class="dateAppointmentInfo float-end pe-2 d-none d-lg-inline"></span>'
                        grid += '</div></div>'
                        day.setDate(day.getDate() + 1)
                        for (let k = 0; k < this.properties.maxEventBoxes; k++) {
                            grid += '<div  data-eventbox="' + k + '"><div class="content fs-6 overflowHidden p-0 px-1 mx-1" >&nbsp;</div></div>'
                        }
                        grid += '</div></div>' + "\n"
                    }

                    grid += '</div>' + "\n"
                }

            }
        }
        this.monthEndDate = new Date(day);
        grid += '</div>' + "\n"
        this.find('.month').innerHTML = grid

        let currentMonthDate = new Date(this.currentDay)
        currentMonthDate.setDate(15)

        if (this.properties.maxPastMonth > -1) {
            let maxPastMonth = new Date(this.properties.monthSelectorsReference(this))
            maxPastMonth.setDate(20)
            maxPastMonth.setMonth(maxPastMonth.getMonth() - this.properties.maxPastMonth)
            this.updateButton(this.find('.btn.previousMonth'), maxPastMonth < currentMonthDate)
        } else {
            this.updateButton(this.find('.btn.previousMonth'), true)
        }

        if (this.properties.maxFutureMonth > -1) {
            let maxFutureMonth = new Date(this.properties.monthSelectorsReference(this))
            maxFutureMonth.setDate(10)
            maxFutureMonth.setMonth(maxFutureMonth.getMonth() + this.properties.maxFutureMonth)
            this.updateButton(this.find('.btn.nextMonth'), currentMonthDate < maxFutureMonth)
        } else {
            this.updateButton(this.find('.btn.nextMonth'), true)
        }


        for (const element of this.findAll('.month [data-date]')) {
            element.addEventListener('click', () => this.updateDetails(element.getAttribute('data-date')))
        }

        this.renderEvents()
    }

    idealTextColor(bgColor, striped) {
        if (striped === true) {
            return "#000000"
        }
        var nThreshold = 105;
        var components = this.getRGBComponents(bgColor);
        var bgDelta = (components.R * 0.299) + (components.G * 0.587) + (components.B * 0.114);

        return ((255 - bgDelta) < nThreshold) ? "#000000" : "#ffffff";
    }

    getRGBComponents(color) {

        var r = color.substring(1, 3);
        var g = color.substring(3, 5);
        var b = color.substring(5, 7);

        return {
            R: parseInt(r, 16),
            G: parseInt(g, 16),
            B: parseInt(b, 16)
        };
    }

    contains(event, date) {
        if (event.valid === false || date == null) {
            return false
        }
        let startDate = this.toDate(event.start)
        let endDate = this.toDate(event.end)
        let dateTime = date.getTime();
        return dateTime >= startDate.getTime() && dateTime <= endDate.getTime();
    }

    createTooltip(event) {
        return this.removeTags(event.title)
            + (event.description ? (' | ' + this.removeTags(event.description)) : '')
            + (event.responsible ? (' | ' + this.removeTags(event.responsible)) : '')
            + ' | '
            + event.start.toLocaleDateString(this.language, this.properties.formatter.dateOptions)
            + ' '
            + event.start.toLocaleTimeString(this.language, this.properties.formatter.timeOptions)
            + ' - '
            + event.end.toLocaleDateString(this.language, this.properties.formatter.dateOptions)
            + ' '
            + event.end.toLocaleTimeString(this.language, this.properties.formatter.timeOptions)
    }

    refreshDetails() {
        this.updateDetails(this.find('.details').getAttribute('data-date'))
    }

    hasText(s) {
        return !!s && typeof s === 'string' && s.trim().length > 0;
    }

    updateDetails(d) {
        if (this.hasDateFormat(d)) {
            let day = this.parseDate(d)
            let currentDay = this.formatDate(day);;
            let details = this.find('.details')
            details.setAttribute('data-date', d)
            let add = '<h3 class="p-2" >' + day.toLocaleDateString(this.language) + '</h3>' + "\n"
            let iter = this.events.entries()
            for (const [idx, event] of iter) {
                if (this.contains(event, day)) {
                    let backgroundColor = event.backgroundColor
                    add += '<div class="mb-2 p-1 text-dark" '
                    add += 'title="' + this.escapeHtml(this.createTooltip(event)) + '" '
                    add += 'style="'
                    if (event.striped === true) {
                        add += 'background-image: ' + this.escapeHtml(this.getStripedBackground(backgroundColor)) + ';'
                    } else {
                        add += 'background-color:' + this.escapeHtml(backgroundColor) + ';'
                    }
                    //  add += 'color:' + this.idealTextColor(backgroundColor, event.striped) + ';'
                    add += '">' + "\n"
                    add += '<div style="hyphens: auto;" class="fw-bold px-0" '
                    add += 'style="'
                    if (event.striped === true) {
                        add += 'background-image: ' + this.escapeHtml(this.getStripedBackground(backgroundColor)) + ';'
                    } else {
                        add += 'background-color:' + this.escapeHtml(backgroundColor) + ';'
                    }
                    add += '" ><div class="bg-white m-0 p-2'
                    add += '">'
                    if (event.canceled) {
                        add += '<div class="canceled">' + this.escapeHtml(event.title) + '</div>'
                        add += '<div>' + this.escapeHtml(this.properties.canceledAppointmentSymbol + ' ' + this.t().canceledAdditionalNote) + '</div>'
                    } else {
                        add += this.escapeHtml(event.title)
                    }
                    add += '</div></div>'

                    let time = ''
                    let startDate = this.formatDate(event.start);
                    let endDate = this.formatDate(event.end);
                    if (startDate !== currentDay || endDate !== currentDay
                        || event.start.getHours() !== 0 || event.start.getMinutes() !== 0
                        || event.end.getHours() !== 0 || event.end.getMinutes() !== 0) {

                        if (startDate !== currentDay || (event.start.getHours() === 0 && event.start.getMinutes() === 0)) {
                            time += event.start.toLocaleDateString(this.language, this.properties.formatter.dateOptions) + ' '
                        }
                        if (event.start.getHours() !== 0 || event.start.getMinutes() !== 0) {
                            time += event.start.toLocaleTimeString(this.language, this.properties.formatter.timeOptions)
                        }
                        if (!event.openEnd) {
                            time += "&nbsp;-&nbsp;"
                            if (endDate !== currentDay) {
                                time += event.end.toLocaleDateString(this.language, this.properties.formatter.dateOptions) + ' '
                            }
                            if (event.end.getHours() !== 0 || event.end.getMinutes() !== 0) {
                                time += event.end.toLocaleTimeString(this.language, this.properties.formatter.timeOptions)
                            }
                        }
                    }

                    let description = ''
                    if (this.hasText(event.responsible)) {
                        description += this.escapeHtml(event.responsible)
                        if (!event.responsible.endsWith('</p>')) {
                            description += '<br>'
                        }
                    }
                    if (this.hasText(event.description)) {
                        description += event.description
                        if (!event.description.endsWith('</p>')) {
                            description += '<br>'
                        }
                    }

                    if (this.hasText(time) || this.hasText(description)) {
                        add += '<div style="hyphens: auto;" class="small overflowHidden mt-1 p-2 bg-white ">'
                        if (this.hasText(time)) {
                            add += time
                        }
                        if (this.hasText(time) && this.hasText(description)) {
                            add += '<hr>'
                        }
                        if (this.hasText(description)) {
                            add += description
                        }
                        add += '</div>' + "\n"
                    }

                    add += '</div>' + "\n"
                }
            }
            details.innerHTML = add
        }
        this.find('.details').scrollIntoView({ block: 'center', behavior: 'smooth' });
    }


    renderEvents() {
        let iter = this.events.entries()
        for (const [idx, event] of iter) {
            this.renderEvent(event)
        }
    }

    toDate(dateTime) {
        return new Date(dateTime.getFullYear(), dateTime.getMonth(), dateTime.getDate());
    }

    renderEvent(event) {

        for (const eventBox of this.findAll('[data-eventbox][data-idx="' + event.idx + '"]')) {
            eventBox.setAttribute('data-empty', 'true')
            eventBox.setAttribute('data-idx', '')
            eventBox.setAttribute('title', '')
            eventBox.innerHTML = '<div class="content fs-6 overflowHidden p-0 px-1 mx-1" >&nbsp;</div>'
        }

        let start = event.start
        let end = event.end

        if (event.valid === false) {
            return;
        }

        if (event.openEnd) {
            // opened-end event: same day - time doesn't matter
            if (start.getFullYear() !== end.getFullYear() || start.getMonth() !== end.getMonth() || start.getDate() !== end.getDate()) {
                return;
            }
        } else {
            if (start.getTime() > end.getTime()) {
                return;
            }
        }
        // the event does not overlap the current month
        if (this.toDate(end).getTime() < this.toDate(this.monthStartDate).getTime() || this.toDate(start).getTime() > this.toDate(this.monthEndDate).getTime()) {
            return;
        }

        let dc = 1;
        let startDate = this.toDate(start)
        let endDate = this.toDate(end)

        if (start.getTime() < this.monthStartDate.getTime()) {
            startDate = new Date(this.monthStartDate);
        }
        if (end.getTime() > this.monthEndDate.getTime()) {
            endDate = new Date(this.monthEndDate);
        }
        let tmp = new Date(startDate)
        while (tmp.getTime() < endDate.getTime()) {
            tmp.setDate(tmp.getDate() + 1)
            dc++
        }



        let row;
        for (let j = 0; j < this.properties.maxEventBoxes; j++) {
            row = j;
            tmp = new Date(startDate)
            let found = true
            for (let i = 0; i < dc || !found; i++) {
                let box = this.find(".calendar-date[data-date='" + this.formatDate(tmp) + "'] [data-eventbox='" + j + "']")
                if (box?.getAttribute('data-empty') === 'false') {
                    found = false
                    break;
                }
                tmp.setDate(tmp.getDate() + 1)
            }
            if (found) {
                break
            }
        }
        tmp = new Date(startDate)
        for (let i = 0; i < dc; i++) {
            let dateBox = this.find(".calendar-date[data-date='" + this.formatDate(tmp) + "']")
            // days outside of the displayed grid have no box
            let eventBox = dateBox?.querySelector("[data-eventbox='" + row + "']")
            if (!eventBox) {
                tmp.setDate(tmp.getDate() + 1)
                continue
            }
            let dateAppointmentInfo = dateBox.querySelector('span.dateAppointmentInfo')
            let dateNumberBox = dateBox.querySelector('div.dateNumberBox')

            dateAppointmentInfo.classList.add('withAppointment')
            if (i == 0) {
                let titleBox = eventBox.querySelector('div.content')
                titleBox.classList.add('bg-white')
                if (event.canceled) {
                    titleBox.innerHTML = this.escapeHtml(this.properties.canceledAppointmentSymbol) + '&nbsp;'
                        + '<span class="canceled">' + this.escapeHtml(event.title) + '</span>'
                } else {
                    titleBox.textContent = event.title
                }
            }
            eventBox.setAttribute('data-empty', 'false')
            eventBox.setAttribute('data-idx', event.idx)
            if (event.canceled) {
                eventBox.setAttribute('title', this.properties.canceledAppointmentSymbol + ' ' + this.t().canceledAdditionalNote + ': ' + this.createTooltip(event))
            } else {
                eventBox.setAttribute('title', this.createTooltip(event))
            }

            if (event.cssClass) {
                eventBox.classList.add(event.cssClass)
            } else if (event.striped === true) {
                eventBox.style.backgroundImage = this.getStripedBackground(event.backgroundColor)
            } else {
                eventBox.style.backgroundColor = event.backgroundColor
            }
            if (this.properties.displayAppointmentCounter) {
                let count = dateBox.querySelectorAll("div[data-eventbox][data-empty='false']").length
                if (count == 0) {
                    dateNumberBox.setAttribute('title', '')
                    dateAppointmentInfo.textContent = ''
                } else {
                    dateNumberBox.setAttribute('title', this.properties.withAppointmentSymbol + ' [' + count + ']')
                    dateAppointmentInfo.textContent = ' [' + count + ']'
                }
            } else {
                dateAppointmentInfo.textContent = ''
                dateNumberBox.setAttribute('title', '')
            }
            // eventBox.css("color", this.idealTextColor(event.backgroundColor, event.striped))
            tmp.setDate(tmp.getDate() + 1)
        }
    }

    getStripedBackground(color) {
        return 'repeating-linear-gradient(45deg,transparent 0,transparent .2em, ' + color + ' .2em, ' + color + ' .4em, transparent .4em)'
    }

    formatDate(date) {
        return date.getFullYear().toString().padStart(4, '0') + '-' + (date.getMonth() + 1).toString().padStart(2, '0') + '-' + date.getDate().toString().padStart(2, '0')
    }

    formatTime(time) {
        return time.getHours().toString().padStart(2, '0') + ':' + (time.getMinutes()).toString().padStart(2, '0')
    }

}