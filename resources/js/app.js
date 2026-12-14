const interactive = [
    'a', 'button', 'input', 'select', 'textarea', 'label', 'summary',
    '[contenteditable]:not([contenteditable="false"])',
    '[role="button"]', '[role="link"]', '[role="checkbox"]', '[role="switch"]',
    '[role="menuitem"]', '[role="combobox"]', '[role="radio"]', '[role="textbox"]',
].join(',');

function handleDetailRowClick(event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey ||
        event.shiftKey || event.altKey || !(event.target instanceof Element)) {
        return;
    }

    const row = event.target.closest('[data-detail-row]');
    if (!row || event.target.closest(interactive)) {
        return;
    }

    const selection = window.getSelection();
    if (selection && !selection.isCollapsed && selection.containsNode(row, true)) {
        return;
    }

    row.querySelector('a[data-detail-link]')?.click();
}

document.addEventListener('click', handleDetailRowClick);

// =========================================================================
// Validasi Form Inline Merah (Constraint Validation API tanpa popup hitam)
// =========================================================================

let validationIdCounter = 0;

function getIndonesianValidationMessage(control) {
    const v = control.validity;
    if (v.customError && control.validationMessage) {
        return control.validationMessage;
    }
    if (v.valueMissing) {
        if (control.type === 'file') {
            return 'Silakan pilih berkas terlebih dahulu.';
        }
        if (control.type === 'checkbox' || control.type === 'radio') {
            return 'Pilihan ini wajib dicentang.';
        }
        if (control.tagName === 'SELECT') {
            return 'Silakan pilih salah satu opsi.';
        }
        return 'Kolom ini wajib diisi.';
    }
    if (v.typeMismatch) {
        if (control.type === 'email') {
            return 'Masukkan alamat email yang valid.';
        }
        if (control.type === 'url') {
            return 'Masukkan tautan URL yang valid.';
        }
        return 'Format isian tidak sesuai.';
    }
    if (v.patternMismatch) {
        return control.dataset.patternMessage || 'Format isian tidak sesuai ketentuan.';
    }
    if (v.rangeUnderflow) {
        return `Nilai minimal adalah ${control.min}.`;
    }
    if (v.rangeOverflow) {
        return `Nilai maksimal adalah ${control.max}.`;
    }
    if (v.stepMismatch) {
        return 'Nilai tidak sesuai kelipatan yang diperbolehkan.';
    }
    if (v.tooShort) {
        return `Minimal ${control.minLength} karakter.`;
    }
    if (v.tooLong) {
        return `Maksimal ${control.maxLength} karakter.`;
    }
    if (v.badInput) {
        return 'Masukkan nilai angka yang valid.';
    }
    return control.validationMessage || 'Isian belum valid.';
}

function getInlineErrorTarget(control) {
    const form = control.form;
    const key = control.id || control.name;
    if (form && key) {
        const slot = form.querySelector(`[data-validation-error-for="${CSS.escape(key)}"]`);
        if (slot) {
            return { slot, container: null };
        }
    }

    const relativeParent = control.parentElement?.classList.contains('relative')
        ? control.parentElement
        : control;

    return { slot: null, container: relativeParent };
}

function clearControlError(control) {
    if (!control.dataset.cuciinInvalid) {
        return;
    }

    delete control.dataset.cuciinInvalid;
    control.removeAttribute('aria-invalid');
    control.classList.remove('border-rose-400', 'focus:border-rose-500', 'focus:ring-rose-500/20');

    const errorId = control.dataset.cuciinErrorId;
    if (errorId) {
        const describedBy = (control.getAttribute('aria-describedby') || '')
            .split(/\s+/)
            .filter((token) => token && token !== errorId);
        if (describedBy.length > 0) {
            control.setAttribute('aria-describedby', describedBy.join(' '));
        } else {
            control.removeAttribute('aria-describedby');
        }

        const errEl = document.getElementById(errorId);
        if (errEl) {
            if (errEl.hasAttribute('data-validation-error-for')) {
                errEl.textContent = '';
                errEl.hidden = true;
            } else {
                errEl.remove();
            }
        }
        delete control.dataset.cuciinErrorId;
    }
}

function showControlError(control, message) {
    clearControlError(control);

    const { slot, container } = getInlineErrorTarget(control);
    let errEl;

    if (slot) {
        errEl = slot;
        if (!errEl.id) {
            errEl.id = `cuciin-err-${++validationIdCounter}`;
        }
        errEl.textContent = message;
        errEl.hidden = false;
    } else {
        errEl = document.createElement('p');
        errEl.id = `cuciin-err-${++validationIdCounter}`;
        errEl.dataset.cuciinValidationError = 'true';
        errEl.setAttribute('role', 'alert');
        errEl.className = 'mt-1.5 text-xs font-medium text-rose-700';
        errEl.textContent = message;
        container?.insertAdjacentElement('afterend', errEl);
    }

    control.dataset.cuciinInvalid = 'true';
    control.dataset.cuciinErrorId = errEl.id;
    control.setAttribute('aria-invalid', 'true');
    control.classList.add('border-rose-400', 'focus:border-rose-500', 'focus:ring-rose-500/20');

    const existing = (control.getAttribute('aria-describedby') || '')
        .split(/\s+/)
        .filter(Boolean);
    if (!existing.includes(errEl.id)) {
        existing.push(errEl.id);
        control.setAttribute('aria-describedby', existing.join(' '));
    }
}

function isControlVisible(control) {
    if (control.type === 'hidden') {
        return false;
    }
    return control.offsetParent !== null || control.getClientRects().length > 0;
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('novalidate')) {
        return;
    }

    let firstInvalid = null;
    for (const control of Array.from(form.elements)) {
        if (!control.willValidate || control.disabled) {
            continue;
        }
        if (control.validity.valid) {
            clearControlError(control);
            continue;
        }

        const message = getIndonesianValidationMessage(control);
        showControlError(control, message);
        if (!firstInvalid && isControlVisible(control)) {
            firstInvalid = control;
        }
    }

    if (firstInvalid || form.querySelector('[data-cuciin-invalid="true"]')) {
        event.preventDefault();
        event.stopImmediatePropagation();
        if (firstInvalid) {
            firstInvalid.focus({ preventScroll: false });
        }
    }
}, true);

function handleControlRecovery(event) {
    const control = event.target;
    if (!(control instanceof HTMLElement) || !control.dataset.cuciinInvalid) {
        return;
    }
    if (control.validity?.valid) {
        clearControlError(control);
    } else if (control.validity) {
        showControlError(control, getIndonesianValidationMessage(control));
    }
}

document.addEventListener('input', handleControlRecovery, true);
document.addEventListener('change', handleControlRecovery, true);

// =========================================================================
// Tooltip Custom Global Singleton (Fixed, Bebas Clipping Tabel/Modal/Sheet)
// =========================================================================

let activeTooltipTrigger = null;
let prevDescribedBy = null;

function getTooltipElement() {
    return document.getElementById('cuciin-tooltip');
}

function hideGlobalTooltip() {
    const tooltip = getTooltipElement();
    if (tooltip) {
        tooltip.hidden = true;
    }
    if (activeTooltipTrigger) {
        if (prevDescribedBy) {
            activeTooltipTrigger.setAttribute('aria-describedby', prevDescribedBy);
        } else {
            activeTooltipTrigger.removeAttribute('aria-describedby');
        }
        activeTooltipTrigger = null;
        prevDescribedBy = null;
    }
}

function positionGlobalTooltip(trigger, tooltip) {
    const rect = trigger.getBoundingClientRect();
    const tipRect = tooltip.getBoundingClientRect();
    const gap = 8;
    const margin = 8;

    let top = rect.top - tipRect.height - gap;
    if (top < margin) {
        top = rect.bottom + gap;
    }

    let left = rect.left + (rect.width - tipRect.width) / 2;
    const maxLeft = window.innerWidth - tipRect.width - margin;
    left = Math.max(margin, Math.min(left, maxLeft));

    tooltip.style.top = `${Math.round(top)}px`;
    tooltip.style.left = `${Math.round(left)}px`;
}

function showGlobalTooltip(trigger) {
    const text = trigger.getAttribute('data-tooltip')?.trim();
    const tooltip = getTooltipElement();
    if (!text || !tooltip) {
        return;
    }

    if (activeTooltipTrigger && activeTooltipTrigger !== trigger) {
        hideGlobalTooltip();
    }

    activeTooltipTrigger = trigger;
    prevDescribedBy = trigger.getAttribute('aria-describedby');
    const tokens = (prevDescribedBy || '').split(/\s+/).filter(Boolean);
    if (!tokens.includes(tooltip.id)) {
        tokens.push(tooltip.id);
        trigger.setAttribute('aria-describedby', tokens.join(' '));
    }

    tooltip.textContent = text;
    tooltip.hidden = false;
    positionGlobalTooltip(trigger, tooltip);
}

document.addEventListener('pointerover', (event) => {
    if (event.pointerType === 'touch' || !(event.target instanceof Element)) {
        return;
    }
    const trigger = event.target.closest('[data-tooltip]');
    if (!trigger) {
        return;
    }
    if (activeTooltipTrigger === trigger) {
        return;
    }
    showGlobalTooltip(trigger);
});

document.addEventListener('pointerout', (event) => {
    if (!activeTooltipTrigger || !(event.target instanceof Element)) {
        return;
    }
    const related = event.relatedTarget instanceof Element ? event.relatedTarget : null;
    if (related && activeTooltipTrigger.contains(related)) {
        return;
    }
    hideGlobalTooltip();
});

document.addEventListener('focusin', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }
    const trigger = event.target.closest('[data-tooltip]');
    if (trigger) {
        showGlobalTooltip(trigger);
    }
});

document.addEventListener('focusout', () => {
    if (activeTooltipTrigger) {
        hideGlobalTooltip();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && activeTooltipTrigger) {
        event.stopPropagation();
        hideGlobalTooltip();
    }
}, true);

window.addEventListener('scroll', hideGlobalTooltip, true);
window.addEventListener('resize', hideGlobalTooltip);
document.addEventListener('livewire:navigated', hideGlobalTooltip);
