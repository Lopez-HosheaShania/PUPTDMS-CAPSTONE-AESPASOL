import '../forms/validation.js';
import '../forms/booking-signature.js';
import { validateSignatureUpload } from '../forms/signature-validation.js';

function initReportSignatory() {
    const modal = document.getElementById('reportSignatoryModal');
    const form = modal?.querySelector('form');
    if (!form) return;

    const name = form.querySelector('#signatoryName');
    const license = form.querySelector('#signatoryLicense');
    const input = form.querySelector('#signatorySignature');
    const sourceInput = form.querySelector('#reportSignatureSource');
    const group = input.closest('[data-global-field]');
    const preview = form.querySelector('#signaturePreview');
    const image = form.querySelector('#signaturePreviewImage');
    const label = form.querySelector('#signaturePreviewLabel');
    const status = form.querySelector('#signatureFileStatus');
    const clear = form.querySelector('#clearSignatureSelection');
    const save = form.querySelector('[type="submit"]');
    const saveLabel = save.querySelector('[data-signatory-save-label]');
    const savedSource = image.getAttribute('src');
    let objectUrl;
    let controller;
    let revision = 0;
    let verifiedFile = null;
    let checking = false;
    let submitting = false;
    let validationError = '';
    let signatureOrigin = 'upload';
    let drawingPending = false;

    function syncSaveState() {
        const busy = checking || submitting;
        save.disabled = busy;
        save.setAttribute('aria-busy', String(busy));
        saveLabel.textContent = checking
            ? (signatureOrigin === 'drawn' ? 'Preparing signature...' : 'Checking signature...')
            : submitting ? 'Saving...' : 'Save';
    }

    window.bindFormInputValidation(form.parentElement);
    window.BookingSignature.init(modal);

    const drawingRoot = form.querySelector(
        '[data-booking-signature][data-signature-mode="report"]'
    );

    const drawingController = window.BookingSignature.get(drawingRoot);

    const signatureRequired =
        drawingRoot.dataset.signatureRequired === 'true';

    document.addEventListener('ui-modal:opened', event => {
        if (event.detail?.modal === modal) {
            requestAnimationFrame(() => {
                drawingController.resize();
            });
        }
    });

    drawingRoot.addEventListener('booking-signature:changed', () => {
        drawingPending = !drawingController.isBlank();

        drawingRoot.dataset.discardValue =
            drawingPending ? '1' : '0';

        validateSelection();
    });

    function showError(message) {
        validationError = message;
        input.setCustomValidity(message);
        input.setAttribute('aria-invalid', 'true');
        input.classList.add('is-invalid');
        window.showGlobalGroupError(group, input.id, message);
        group.querySelector(`[data-error-for="${input.id}"]`)?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function restorePreview() {
        if (savedSource) image.src = savedSource;
        else image.removeAttribute('src');
        preview.hidden = !savedSource;
        label.textContent = 'Saved signature';
    }

    async function validateSelection() {
        const currentRevision = ++revision;
        controller?.abort();
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        verifiedFile = null;
        validationError = '';
        checking = false;
        syncSaveState();
        input.setCustomValidity('');
        input.removeAttribute('aria-invalid');
        input.classList.remove('is-invalid');
        window.clearGlobalGroupError(group, input.id);
        status.hidden = true;
        status.classList.remove('is-success');
        status.setAttribute('aria-live', 'polite');
        restorePreview();

        const file = input.files[0];
        const isDrawn = signatureOrigin === 'drawn';

        const uploadTitle = drawingRoot.querySelector(
            '[data-signature-upload-title]'
        );

        if (uploadTitle) {
            uploadTitle.textContent =
                file && !isDrawn
                    ? file.name
                    : uploadTitle.dataset.defaultTitle;
        }

        sourceInput.value = file && isDrawn ? 'drawn' : 'upload';
        clear.hidden = !file;
        if (!file) return;

        if (!['image/png', 'image/jpeg'].includes(file.type)) {
            showError('Signature must be a JPG or PNG file.');
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            showError('The signature image must be 2 MB or smaller.');
            return;
        }

        checking = true;
        syncSaveState();
        status.textContent = isDrawn ? 'Preparing drawn signature...' : 'Checking signature image...';
        status.hidden = false;
        controller = new AbortController();
        const signal = controller.signal;
        const validationController = controller;
        const timeout = window.setTimeout(() => {
            validationController.abort(new DOMException('Signature verification timed out. Please try again.', 'TimeoutError'));
        }, 75000);
        objectUrl = URL.createObjectURL(file);
        const selectedSource = objectUrl;

        try {
            const decodedImage = new Image();
            decodedImage.src = selectedSource;
            await decodedImage.decode();
            if (currentRevision !== revision) return;

            if (!isDrawn && (decodedImage.width < 120 || decodedImage.height < 60)) {
                throw new Error('Signature image is too small. Please upload a clearer signature.');
            }
            if (decodedImage.width > 4000 || decodedImage.height > 4000) {
                throw new Error('Signature image is too large. Please upload a smaller image (maximum 4000 × 4000).');
            }

            image.src = selectedSource;
            preview.hidden = false;
            label.textContent = isDrawn ? 'Drawn signature' : 'Checking selected signature';
            status.scrollIntoView({ block: 'nearest', behavior: 'smooth' });

            const result = isDrawn
                ? { accepted: true, message: 'Drawn signature accepted.' }
                : await validateSignatureUpload(file, form.dataset.signatoryValidationUrl, {
                    fieldName: 'signature',
                    signal,
                });
            if (currentRevision !== revision) return;

            if (result.accepted !== true) throw new Error('Unable to check the signature. Please try again.');
            verifiedFile = file;
            validationError = '';
            input.setCustomValidity('');
            input.removeAttribute('aria-invalid');
            input.classList.remove('is-invalid');
            window.clearGlobalGroupError(group, input.id);
            image.src = selectedSource;
            preview.hidden = false;
            label.textContent = 'Selected signature';
            status.textContent = `${file.name} — ${result.message || 'Signature verified and accepted'}`;
            status.classList.add('is-success');
        } catch (error) {
            if (currentRevision !== revision || error.name === 'AbortError') return;
            status.hidden = true;
            if (image.getAttribute('src') === selectedSource) label.textContent = 'Signature not verified';
            showError(error.data?.errors?.signature?.[0] || error.data?.reason ||
                (error.name === 'EncodingError'
                    ? 'This image could not be opened. Please choose another PNG or JPG.'
                    : error instanceof TypeError
                        ? 'Unable to check the signature. Please select the file again to retry.'
                        : error.message));
        } finally {
            window.clearTimeout(timeout);
            if (currentRevision === revision) {
                checking = false;
                syncSaveState();
            }
        }
    }

    [[name, /[^\p{L}\p{M} ]/u], [license, /[^0-9]/]].forEach(([field, invalid]) => {
        field?.addEventListener('beforeinput', event => {
            if (!event.isComposing &&
                event.inputType === 'insertText' &&
                event.data &&
                invalid.test(event.data)) {

                event.preventDefault();
            }
        });
    });

    input.addEventListener('change', event => {
        signatureOrigin =
            event.detail?.source === 'drawn'
                ? 'drawn'
                : 'upload';

        drawingPending = false;
        drawingRoot.dataset.discardValue = '0';

        validateSelection();
    });

    clear.addEventListener('click', () => {
        signatureOrigin = 'upload';

        drawingController.clear();
    });

    form.addEventListener('reset', () => {
        signatureOrigin = 'upload';
        drawingPending = false;

        drawingController.closeExpandedSignature();
        drawingController.clear();

        drawingRoot.dataset.discardValue = '0';

        submitting = false;

        syncSaveState();
    });

    window.discardReportSignatoryChanges = function (targetForm) {
        if (targetForm !== form) return false;

        form.reset();

        [name, license].forEach(field => {
            if (!field) return;

            field.setCustomValidity('');
            window.clearFormInputValidation?.(field);
        });

        window.DiscardChanges?.captureForm(form);

        return true;
    };

    form.addEventListener('submit', () => {
        name.value = name.value.trim();
        if (license) license.value = license.value.trim();
    }, true);

    form.addEventListener('submit', event => {
        const fieldsValid = window.validateGlobalForm(form).valid;
        const file = input.files[0];

        const signatureValid =
            !checking &&
            !drawingPending &&
            (file ? verifiedFile === file : !signatureRequired);

        if (event.defaultPrevented || submitting || !fieldsValid || !signatureValid) {
            event.preventDefault();

            if (!submitting) {
                window.DiscardChanges?.markNotSubmitting(form);
            }

            if (!signatureValid) {
                showError(
                    drawingPending
                        ? 'Click Use Signature to apply your drawing, or clear the pad.'
                        : checking
                            ? 'Please wait while the signature is being checked.'
                            : validationError || 'Please provide a valid signature.'
                );
            }

            return;
        }

        submitting = true;
        syncSaveState();
    });

    if (form.dataset.signatoryHasErrors === 'true') window.openModal?.('reportSignatoryModal');
    if (form.dataset.signatorySaved) window.showToast?.('success', form.dataset.signatorySaved);
    window.addEventListener('pagehide', () => {
        controller?.abort();
        if (objectUrl) URL.revokeObjectURL(objectUrl);
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        syncSaveState();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initReportSignatory, { once: true });
} else {
    initReportSignatory();
}
