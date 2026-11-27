import { useEffect, RefObject } from 'react';

/**
 * Synchronizes :user-invalid with aria-invalid, aria-describedby, and a single polite live region,
 * plus provides a JS fallback where :user-invalid is unsupported.
 */
export function useFormValidation(formRef: RefObject<HTMLFormElement | null>): void {
    useEffect(() => {
        const form = formRef.current;
        if (!form) return;

        const supportsUserInvalid = typeof CSS !== 'undefined' && CSS.supports('selector(:user-invalid)');
        const dirtyState = new WeakMap<Element, { hasInteracted: boolean; hasBlurred: boolean }>();
        const flagged = new WeakSet<Element>();
        const announced = new WeakSet<Element>();

        let announcer = document.getElementById('mw-form-announcer') as HTMLDivElement | null;
        if (!announcer) {
            announcer = document.createElement('div');
            announcer.id = 'mw-form-announcer';
            announcer.setAttribute('aria-live', 'polite');
            announcer.className = 'visually-hidden';
            document.body.appendChild(announcer);
        }

        let announceTimer: ReturnType<typeof setTimeout> | undefined;
        let announcedField: Element | null = null;

        const linkError = (el: HTMLElement, shown: boolean) => {
            const errorId = el.dataset.error;
            if (!errorId) return;
            const ids = (el.getAttribute('aria-describedby') || '')
                .split(/\s+/)
                .filter((id) => id && id !== errorId);
            if (shown) ids.push(errorId);
            if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
            else el.removeAttribute('aria-describedby');
        };

        const announceError = (el: HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement) => {
            const errorId = el.dataset.error;
            if (!errorId || !announcer) return;
            const errorNode = document.getElementById(errorId);
            if (!errorNode) return;
            const label = el.labels?.[0]?.textContent?.trim();
            clearTimeout(announceTimer);
            announcer.textContent = '';
            announcedField = el;
            announceTimer = setTimeout(() => {
                if (announcer) {
                    announcer.textContent = (label ? `${label}: ` : '') + errorNode.textContent?.trim();
                }
            }, 400);
        };

        const syncAria = (el: EventTarget | null, announce = false) => {
            if (!(el instanceof HTMLInputElement || el instanceof HTMLSelectElement || el instanceof HTMLTextAreaElement)) {
                return;
            }
            const invalid = supportsUserInvalid
                ? el.matches(':user-invalid')
                : el.classList.contains('user-invalid-fallback');

            if (invalid) {
                if (announce && !announced.has(el)) {
                    announceError(el);
                    announced.add(el);
                }
                el.setAttribute('aria-invalid', 'true');
                linkError(el, true);
                flagged.add(el);
            } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
                el.setAttribute('aria-invalid', 'false');
                linkError(el, false);
                flagged.delete(el);
                announced.delete(el);
                if (announcedField === el && announcer) {
                    clearTimeout(announceTimer);
                    announcer.textContent = '';
                }
            }
        };

        form.querySelectorAll('input, select, textarea').forEach((el) => {
            if (!el.hasAttribute('aria-invalid')) {
                el.setAttribute('aria-invalid', 'false');
            }
        });

        const onBlur = (e: Event) => {
            const target = e.target;
            if (!supportsUserInvalid && (target instanceof HTMLInputElement || target instanceof HTMLSelectElement || target instanceof HTMLTextAreaElement)) {
                const state = dirtyState.get(target) || { hasInteracted: false, hasBlurred: false };
                state.hasBlurred = true;
                dirtyState.set(target, state);
                if (state.hasInteracted) {
                    const valid = target.validity.valid;
                    target.classList.toggle('user-invalid-fallback', !valid);
                    target.classList.toggle('user-valid-fallback', valid);
                }
            }
            syncAria(target, true);
        };

        const onInput = (e: Event) => {
            const target = e.target;
            if (!supportsUserInvalid && (target instanceof HTMLInputElement || target instanceof HTMLSelectElement || target instanceof HTMLTextAreaElement)) {
                const state = dirtyState.get(target) || { hasInteracted: false, hasBlurred: false };
                state.hasInteracted = true;
                dirtyState.set(target, state);
                if (state.hasBlurred) {
                    const valid = target.validity.valid;
                    target.classList.toggle('user-invalid-fallback', !valid);
                    target.classList.toggle('user-valid-fallback', valid);
                }
            }
            if (target instanceof HTMLElement && target.hasAttribute('aria-invalid')) {
                syncAria(target, false);
            }
        };

        const onInvalid = (e: Event) => {
            const target = e.target;
            if (!supportsUserInvalid && (target instanceof HTMLInputElement || target instanceof HTMLSelectElement || target instanceof HTMLTextAreaElement)) {
                dirtyState.set(target, { hasInteracted: true, hasBlurred: true });
                target.classList.add('user-invalid-fallback');
                target.classList.remove('user-valid-fallback');
            }
            if (target instanceof Element) {
                announced.add(target);
            }
            syncAria(target, false);
        };

        form.addEventListener('blur', onBlur, true);
        form.addEventListener('input', onInput);
        form.addEventListener('change', onBlur, true);
        form.addEventListener('invalid', onInvalid, true);

        return () => {
            clearTimeout(announceTimer);
            form.removeEventListener('blur', onBlur, true);
            form.removeEventListener('input', onInput);
            form.removeEventListener('change', onBlur, true);
            form.removeEventListener('invalid', onInvalid, true);
        };
    }, [formRef]);
}
