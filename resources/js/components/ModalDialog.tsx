import { ReactNode, useEffect, useId, useRef } from 'react';
import { X } from 'lucide-react';

interface ModalDialogProps {
    open: boolean;
    onClose: () => void;
    title: string;
    subtitle?: string;
    lightDismiss?: boolean;
    children: ReactNode;
}

/**
 * Accessible modal backed by native <dialog>.showModal().
 * Follows Modern Web Guidance: no role="dialog"/aria-modal, reset returnValue on close,
 * overscroll containment in CSS, and pointerdown/pointerup backdrop fallback where closedBy is absent.
 */
export default function ModalDialog({
    open,
    onClose,
    title,
    subtitle,
    lightDismiss = true,
    children,
}: ModalDialogProps) {
    const dialogRef = useRef<HTMLDialogElement>(null);
    const titleId = useId();

    useEffect(() => {
        const dialog = dialogRef.current;
        if (!dialog) return;

        if (open && !dialog.open) {
            dialog.showModal();
        } else if (!open && dialog.open) {
            dialog.close();
        }
    }, [open]);

    useEffect(() => {
        const dialog = dialogRef.current;
        if (!dialog) return;

        const handleClose = () => {
            dialog.returnValue = '';
            onClose();
        };

        dialog.addEventListener('close', handleClose);

        // Progressive enhancement light-dismiss fallback for browsers without closedBy
        let pressedOutside = false;
        const outside = (e: PointerEvent) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };

        const handlePointerDown = (e: PointerEvent) => {
            if (!lightDismiss || 'closedBy' in HTMLDialogElement.prototype) return;
            pressedOutside = outside(e);
        };

        const handlePointerUp = (e: PointerEvent) => {
            if (!lightDismiss || 'closedBy' in HTMLDialogElement.prototype) return;
            if (pressedOutside && outside(e)) {
                dialog.close('backdrop');
            }
            pressedOutside = false;
        };

        dialog.addEventListener('pointerdown', handlePointerDown);
        dialog.addEventListener('pointerup', handlePointerUp);

        return () => {
            dialog.removeEventListener('close', handleClose);
            dialog.removeEventListener('pointerdown', handlePointerDown);
            dialog.removeEventListener('pointerup', handlePointerUp);
        };
    }, [lightDismiss, onClose]);

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby={titleId}
            {...(lightDismiss ? ({ closedby: 'any' } as Record<string, string>) : {})}
        >
            <div className="p-6">
                <div className="flex items-start justify-between gap-4 border-b border-[var(--indigo-rule)] pb-4">
                    <div>
                        <h1 id={titleId} className="font-display text-xl font-semibold text-[var(--indigo-ink)]">
                            {title}
                        </h1>
                        {subtitle && (
                            <p className="mt-1 text-sm text-[var(--indigo-muted)]">{subtitle}</p>
                        )}
                    </div>
                    <button
                        type="button"
                        onClick={() => dialogRef.current?.close('close-button')}
                        aria-label="Close dialog"
                        className="rounded border border-[var(--indigo-rule)] p-1.5 text-[var(--indigo-muted)] transition-colors hover:border-[var(--indigo-ink)] hover:text-[var(--indigo-ink)]"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>
                <div className="mt-5">{children}</div>
            </div>
        </dialog>
    );
}
