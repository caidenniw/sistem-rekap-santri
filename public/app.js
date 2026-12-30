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

const roster = document.querySelector('[data-attendance-form]');
if (roster) {
    const rows = [...roster.querySelectorAll('[data-attendance-row]')].map(row => {
        const status = row.querySelector('[data-attendance-status]');
        const reason = row.querySelector('[data-attendance-reason]');
        return { status, reason, input: reason?.querySelector('input') };
    });
    const valueOf = group => group.querySelector('input[type="radio"]:checked')?.value ?? '';
    const changes = roster.querySelector('[data-attendance-changes]');
    const submit = roster.querySelector('button[type="submit"]');
    const submitLabel = submit.textContent;
    let pending = false;

    const warn = event => {
        event.preventDefault();
        event.returnValue = true;
    };
    const update = () => {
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
        changes.textContent = count ? `${count} isian belum tersimpan` : '';
        if (count && !pending) window.addEventListener('beforeunload', warn);
        else window.removeEventListener('beforeunload', warn);
    };
    changes.hidden = false;
    roster.addEventListener('change', update);
    roster.addEventListener('submit', event => {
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

    const copyPrevious = roster.querySelector('[data-copy-previous]');
    if (copyPrevious) {
        copyPrevious.hidden = false;
        copyPrevious.addEventListener('click', () => {
            let map = {};
            try { map = JSON.parse(copyPrevious.dataset.copyPrevious); } catch { map = {}; }
            for (const row of roster.querySelectorAll('[data-attendance-row][data-student-id]')) {
                const statusId = map[row.dataset.studentId];
                if (!statusId) continue;
                const radio = row.querySelector(`input[type="radio"][value="${statusId}"]`);
                if (radio) radio.checked = true;
            }
            update();
        });
    }

    const bulk = roster.querySelector('[data-fill-attendance]');
    if (bulk) {
        bulk.hidden = false;
        bulk.addEventListener('click', () => {
            for (const group of roster.querySelectorAll('[data-attendance-row]:not([data-no-bulk]) [data-attendance-status]')) {
                if (valueOf(group) && !bulk.dataset.fillAll) continue;
                const hadir = group.querySelector(`input[type="radio"][value="${bulk.dataset.fillAttendance}"]`);
                if (hadir) hadir.checked = true;
            }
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
