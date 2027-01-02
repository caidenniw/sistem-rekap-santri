document.querySelector('[data-error-summary]')?.focus();

// Ask before archiving/deactivating with the styled <dialog>; inline handlers are blocked by the CSP.
const confirmDialog = document.querySelector('[data-confirm-dialog]');
document.addEventListener('submit', event => {
    const form = event.target;
    const { confirm: title, confirmText = '', confirmAction = 'Lanjutkan' } = form.dataset ?? {};
    if (!title || form.dataset.confirmed) return;
    event.preventDefault();
    if (!confirmDialog?.showModal) {
        // Very old browsers without <dialog>.
        if (window.confirm(`${title}\n${confirmText}`)) { form.dataset.confirmed = '1'; form.requestSubmit(); delete form.dataset.confirmed; }
        return;
    }
    confirmDialog.querySelector('#confirm-title').textContent = title;
    confirmDialog.querySelector('#confirm-text').textContent = confirmText;
    confirmDialog.querySelector('[data-confirm-ok]').textContent = confirmAction;
    confirmDialog.returnValue = '';
    confirmDialog.addEventListener('close', () => {
        if (confirmDialog.returnValue === 'ok') { form.dataset.confirmed = '1'; form.requestSubmit(); delete form.dataset.confirmed; }
    }, { once: true });
    confirmDialog.showModal();
});
// Clicking the dimmed backdrop cancels.
confirmDialog?.addEventListener('click', event => { if (event.target === confirmDialog) confirmDialog.close('cancel'); });

const mobileMenu = document.querySelector('.mobile-menu');
if (mobileMenu) {
    const summary = mobileMenu.querySelector('summary');
    document.addEventListener('click', event => {
        if (mobileMenu.open && !mobileMenu.contains(event.target)) mobileMenu.open = false;
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !mobileMenu.open) return;
        mobileMenu.open = false;
        summary?.focus();
    });
}

// Shared by both attendance forms: unsaved-change counter, leave warning, and double-submit guard.
const trackUnsaved = (form, countChanges) => {
    const changes = form.querySelector('[data-attendance-changes]');
    const submit = form.querySelector('button[type="submit"]');
    const submitLabel = submit.textContent;
    let pending = false;
    const warn = event => {
        event.preventDefault();
        event.returnValue = true;
    };
    const update = () => {
        const count = countChanges();
        changes.textContent = count ? `${count} isian belum tersimpan` : '';
        if (count && !pending) window.addEventListener('beforeunload', warn);
        else window.removeEventListener('beforeunload', warn);
    };
    changes.hidden = false;
    form.addEventListener('change', update);
    form.addEventListener('submit', event => {
        if (pending) {
            event.preventDefault();
            return;
        }
        pending = true;
        submit.disabled = true;
        submit.textContent = 'Menyimpan…';
        window.removeEventListener('beforeunload', warn);
    });
    window.addEventListener('pageshow', () => {
        pending = false;
        submit.disabled = false;
        submit.textContent = submitLabel;
        update();
    });
    update();
    return update;
};

const roster = document.querySelector('[data-attendance-form]');
if (roster) {
    const rows = [...roster.querySelectorAll('[data-attendance-row]')].map(row => {
        const status = row.querySelector('[data-attendance-status]');
        const reason = row.querySelector('[data-attendance-reason]');
        return { status, reason, input: reason?.querySelector('input') };
    });
    const valueOf = group => group.querySelector('input[type="radio"]:checked')?.value ?? '';
    const update = trackUnsaved(roster, () => {
        let count = 0;
        for (const { status, reason, input } of rows) {
            const value = valueOf(status);
            const changed = value !== status.dataset.savedStatus;
            if (changed) count += 1;
            if (reason) {
                reason.hidden = !changed && !reason.hasAttribute('data-reason-error');
                input.required = changed && value !== '';
            }
        }
        return count;
    });

    const bulk = roster.querySelector('[data-fill-attendance]');
    if (bulk) {
        bulk.hidden = false;
        bulk.addEventListener('click', () => {
            for (const group of roster.querySelectorAll('[data-attendance-row]:not([data-no-bulk]) [data-attendance-status]')) {
                if (valueOf(group)) continue;
                const hadir = group.querySelector(`input[type="radio"][value="${bulk.dataset.fillAttendance}"]`);
                if (hadir) hadir.checked = true;
            }
            update();
        });
    }
}

// Lesson sheet: one row per student, one select per lesson period.
const sheet = document.querySelector('[data-sheet-form]');
if (sheet) {
    const rows = [...sheet.querySelectorAll('[data-sheet-row]')].map(row => {
        const reason = row.querySelector('[data-sheet-reason]');
        return { row, cells: [...row.querySelectorAll('select')], reason, input: reason?.querySelector('input') };
    });
    const update = trackUnsaved(sheet, () => {
        let count = 0;
        for (const { cells, reason, input } of rows) {
            const changed = cells.filter(cell => cell.value !== cell.dataset.saved);
            const corrected = changed.some(cell => cell.dataset.saved !== '');
            count += changed.length;
            if (reason) {
                reason.hidden = !corrected && !reason.hasAttribute('data-reason-error');
                input.required = corrected;
            }
        }
        return count;
    });
    // Statuses archived since the previous lesson are not offered here, so skip values without an option.
    const set = (cell, value) => {
        if ([...cell.options].some(option => option.value === value)) cell.value = value;
    };
    const fillEmpty = sheet.querySelector('[data-fill-empty]');
    if (fillEmpty) {
        fillEmpty.hidden = false;
        fillEmpty.addEventListener('click', () => {
            for (const { cells } of rows) for (const cell of cells) if (!cell.value) set(cell, fillEmpty.dataset.fillEmpty);
            update();
        });
    }
    const copyPrevious = sheet.querySelector('[data-copy-previous]');
    if (copyPrevious) {
        copyPrevious.hidden = false;
        copyPrevious.addEventListener('click', () => {
            for (const { row, cells } of rows) for (const cell of cells) if (!cell.value && row.dataset.previous) set(cell, row.dataset.previous);
            update();
        });
    }
    for (const { row, cells } of rows) {
        const quick = row.querySelector('[data-quick]');
        if (!quick) continue;
        quick.hidden = false;
        quick.addEventListener('click', event => {
            const value = event.target.closest('[data-fill-row]')?.dataset.fillRow;
            if (!value) return;
            for (const cell of cells) set(cell, value);
            update();
        });
    }
}

const reportFilters = document.querySelector('[data-report-filters]');
if (reportFilters) {
    const group = reportFilters.elements.category;
    const activity = reportFilters.elements.activity_id;
    const alignActivities = clearSelection => {
        for (const option of activity.querySelectorAll('[data-report-category]')) {
            const outside = group.value !== '' && option.dataset.reportCategory !== group.value;
            if (outside && option.selected && clearSelection) activity.value = '';
            option.disabled = outside && !option.selected;
            option.hidden = option.disabled;
        }
    };
    alignActivities(false);
    group.addEventListener('change', () => alignActivities(true));
    activity.addEventListener('change', () => alignActivities(false));
}

const printReport = document.querySelector('[data-print-report]');
if (printReport) {
    printReport.hidden = false;
    printReport.addEventListener('click', () => window.print());
}
