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

// Controls the tabs of the lending overview and the forms in it.
// The URLs and settings come from data-* attributes of the element ".js-lending".
(() => {
    const root = document.querySelector('.js-lending')
    if (!root) {
        return
    }
    const getMaxQuantityUrl = root.dataset.maxQuantityUri
    const untilOffset = root.dataset.untilOffset ?? '0:0'

    const dateFormat = /^\d{4}-(((0[13578]|1[02])-(([012]\d)|3[01]))|((0[469]|11)-(([012]\d)|30))|02-[012]\d)T(([01]\d)|(2[0-4])):[0-5]\d$/m

    function hasDateTimeFormat(dateTime) {
        return /^\d{4}-[01]\d-[0-3]\dT[0-2]\d:[0-5]\d$/.test(dateTime)
    }

    function parseMoment(dateTime) {
        let [date, _time] = dateTime.split('T')
        let [year, month, day] = date.split('-')
        let [hour, minute] = _time.split(':')
        return new Date(parseInt(year), parseInt(month) - 1, parseInt(day), parseInt(hour), parseInt(minute), 0)
    }

    function formatDate(date) {
        return date.getFullYear().toString().padStart(4, '0') + '-' + (date.getMonth() + 1).toString().padStart(2, '0') + '-' + date.getDate().toString().padStart(2, '0')
    }

    function formatTime(time) {
        return time.getHours().toString().padStart(2, '0') + ':' + time.getMinutes().toString().padStart(2, '0')
    }

    // POST request, the answer is JSON. A failed request throws an error with the answer text in "responseText".
    async function post(url, params = {}) {
        let body = params
        if (!(params instanceof URLSearchParams)) {
            body = new URLSearchParams()
            for (const [key, value] of Object.entries(params)) {
                for (const item of Array.isArray(value) ? value : [value]) {
                    body.append(key, item)
                }
            }
        }
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: body,
        })
        if (!response.ok) {
            const error = new Error('HTTP ' + response.status)
            error.responseText = await response.text()
            throw error
        }
        return response.json()
    }

    const selectedOption = (select) => Array.from(select?.selectedOptions ?? []).at(-1)

    // marks the labels and fields of the displayed errors and warnings
    function markValidation(scope) {
        for (const results of scope.querySelectorAll('[id^="validationResults-"]')) {
            for (const element of results.closest('form')?.querySelectorAll('.error, .warning') ?? []) {
                element.classList.remove('error', 'warning')
            }
            const mark = (id, cssClass) => {
                const label = document.getElementById(id + 'Label')
                if (label) {
                    label.classList.add(cssClass)
                    document.getElementById(label.getAttribute('for'))?.classList.add(cssClass)
                }
            }
            for (const element of results.querySelectorAll('[data-warningkey][data-field]')) {
                mark(element.dataset.field, 'warning')
            }
            for (const element of results.querySelectorAll('[data-errorkey][data-field]')) {
                mark(element.dataset.field, 'error')
            }
        }
    }

    // quantity handling
    function updateMaxQtyValue(maxQty) {
        const qty = document.querySelector('#quantity')
        if (qty) {
            qty.max = maxQty
            // at least 1 again, if the field showed 0 for an occupied period before
            qty.value = Math.min(Math.max(parseInt(qty.value) || 1, 1), maxQty)
        }
    }

    function updateMaxQty(select) {
        let objectQty = 1
        let objectUid = -1
        for (const option of select?.selectedOptions ?? []) {
            objectQty = Math.max(parseInt(option.dataset.quantity), objectQty)
            objectUid = parseInt(option.value)
        }

        const inputFrom = document.querySelector('#from')
        const inputUntil = document.querySelector('#until')
        if (!inputFrom || !inputUntil) {
            return
        }
        let error = objectUid == -1

        const from = inputFrom.value
        if (!dateFormat.test(from)) {
            error = true
        }

        const until = inputUntil.value
        if (!dateFormat.test(until)) {
            error = true
        }

        updateMaxQtyValue(objectQty)

        if (!error) {
            const highPriority = document.querySelector('#highPriority')?.checked ? 1 : 0
            post(getMaxQuantityUrl, { object: objectUid, from: from, until: until, highPriority: highPriority })
                .then((result) => updateMaxQtyValue(result.result))
                .catch((error) => console.log(error.responseText ?? error))
        }
    }

    function updateHighPriority(select) {
        const highPriorityAllowed = selectedOption(select)?.dataset.highprioritypossible === '1'
        const hp = document.querySelector('#highPriority')
        if (hp) {
            hp.disabled = !highPriorityAllowed
            if (!highPriorityAllowed) {
                hp.checked = false
            }
        }
    }

    function updateSubmitButton(select) {
        const automaticReservation = selectedOption(select)?.dataset.automaticreservation === '1'
        const submit = select?.closest('form')?.querySelector('input[type=submit]')
        if (submit) {
            submit.value = submit.getAttribute(automaticReservation ? 'data-textautomaticreservation' : 'data-textrequest')
        }
    }

    function getByBracketPath(data, path) {
        const keys = path.substring(1, path.length - 1)
            .replace('][', ',')
            .split(',')
        let val = undefined
        for (const key of keys) {
            val = data[key]
            if (val == null) return undefined
            if (Array.isArray(val) && val.length === 0) {
                break
            }
        }
        if (val !== null && typeof val === 'object' && 'uid' in val) {
            return val.uid
        }
        return val
    }

    // writes the values of the server (after the validation) back into the form
    function populateForm(form, data) {
        const prefix = 'tx_cylending_lending[toReserve]'
        for (const element of form.querySelectorAll('[name^="' + prefix + '"]')) {
            const value = getByBracketPath(data, element.getAttribute('name').substring(prefix.length))
            const type = element.getAttribute('type')

            if (element.tagName === 'SELECT') {
                if (element.multiple && Array.isArray(value)) {
                    for (const option of element.options) {
                        option.selected = value.includes(option.value)
                    }
                } else {
                    element.value = value ?? ''
                }
            } else if (type === 'checkbox') {
                element.checked = Array.isArray(value) ? value.includes(element.value) : !!value
            } else if (type === 'radio') {
                element.checked = element.value == value
            } else if (type !== 'hidden') {
                // input[type=text|email|number|...], textarea
                element.value = value ?? ''
            }
        }
    }

    function updateButtons(container) {
        for (const button of container.querySelectorAll('button.formAction')) {
            button.addEventListener('click', async () => {
                button.disabled = true
                const messages = button.parentElement.querySelector('div.messages')
                const confirmedWarnings = Array.from(messages.querySelectorAll('input.warning-checkbox:checked'), (checkbox) => checkbox.value)
                try {
                    const response = await post(button.dataset.uri, { 'tx_cylending_lending[confirmedWarnings][]': confirmedWarnings })
                    if (response.result) {
                        button.closest('div.form').innerHTML = '<div class="row mt-4 border-bottom"><div class="col">' + response.rendering + '</div></div>'
                    } else {
                        messages.innerHTML = response.rendering
                        markValidation(messages)
                        if (!messages.querySelector('[data-errorkey]')) {
                            const checkboxes = Array.from(messages.querySelectorAll('[data-warningkey] input.warning-checkbox'))
                            for (const checkbox of checkboxes) {
                                checkbox.addEventListener('change', () => {
                                    button.disabled = !(checkboxes.length > 0 && checkboxes.every((c) => c.checked))
                                })
                            }
                        }
                    }
                } catch (error) {
                    messages.innerHTML = error.responseText ?? ''
                    button.disabled = false
                }
            })
        }

        if (container.getAttribute('role') === 'lending') {
            for (const form of container.querySelectorAll('form')) {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault()
                    const messages = form.querySelector('div.messages')
                    // like the buttons of the other tabs: locked with an hourglass while the request is running
                    const submit = form.querySelector('input[type=submit]')
                    if (submit) {
                        if (submit.disabled) {
                            return
                        }
                        submit.disabled = true
                        submit.value = '⌛ ' + submit.value
                    }
                    try {
                        const response = await post(form.getAttribute('action'), new URLSearchParams(new FormData(form)))
                        messages.innerHTML = response.rendering
                        markValidation(messages)
                        populateForm(form, response.toReserve)
                        const object = document.querySelector('#object')
                        updateMaxQty(object)
                        updateHighPriority(object)
                        updateSubmitButton(object)
                    } catch (error) {
                        messages.innerHTML = error.responseText ?? ''
                    } finally {
                        if (submit) {
                            submit.disabled = false
                            // the text depends on the selected object (request or reserve)
                            updateSubmitButton(document.querySelector('#object'))
                        }
                    }
                })
            }

            const object = document.querySelector('#object')
            object?.addEventListener('change', () => {
                // first: it unchecks the box if the object does not allow high priority
                updateHighPriority(object)
                updateMaxQty(object)
                updateSubmitButton(object)
            })
            document.querySelector('#highPriority')?.addEventListener('change', () => updateMaxQty(object))
            document.querySelector('#from')?.addEventListener('change', (event) => {
                const from = event.target.value
                if (hasDateTimeFormat(from)) {
                    const f = parseMoment(from)
                    const [hours, minutes] = untilOffset.split(':')
                    f.setHours(f.getHours() + parseInt(hours))
                    f.setMinutes(f.getMinutes() + parseInt(minutes))
                    document.querySelector('#until').value = formatDate(f) + 'T' + formatTime(f)
                    updateMaxQty(object)
                }
            })
            document.querySelector('#until')?.addEventListener('change', () => updateMaxQty(object))
            updateSubmitButton(object)
        }
    }

    async function setTabContent(button) {
        const refreshMode = button.getAttribute('data-refresh')
        if (refreshMode === 'off') {
            return
        }
        if (refreshMode === 'single') {
            button.setAttribute('data-refresh', 'off')
        }
        try {
            const result = await post(button.dataset.uri)
            const target = document.querySelector(button.dataset.bsTarget)
            target.innerHTML = result.rendering
            markValidation(target)
            updateButtons(target)
        } catch (error) {
            console.log(error.responseText ?? error)
        }
    }

    // the calendar is created by lendingCalendar.js: show the current month again, if the tab is opened
    for (const button of document.querySelectorAll('button.nav-link[data-update-calendar]')) {
        button.addEventListener('click', () => {
            document.querySelector(button.dataset.bsTarget)?.querySelector('#calendar')?.calendar?.updateMonth()
        })
    }

    for (const button of document.querySelectorAll('button.nav-link[data-uri]')) {
        button.addEventListener('click', () => setTabContent(button))
        setTabContent(button)
    }

    for (const button of document.querySelectorAll('button.nav-link[data-visible-uri]')) {
        post(button.dataset.visibleUri)
            .then((response) => {
                if (response.isVisible) {
                    button.classList.remove('d-none')
                }
            })
            .catch((error) => console.log(error.responseText ?? error))
    }

    // the partial with the validation results can also be part of the first rendering
    markValidation(document)
})()
