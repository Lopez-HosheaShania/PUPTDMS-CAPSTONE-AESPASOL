@php
    $documentRequestModals = [
        [
            'id' => 'dentalClearanceModal',
            'formId' => 'clearanceRequestForm',
            'warningId' => 'clearanceWarning',
            'title' => 'Clearance',
            'icon' => 'fa-solid fa-file-circle-check',
            'description' => 'Select the clearance type and purpose. Processing may take up to three (3) working days.',
            'typeLabel' => 'Type of Clearance',
            'typePlaceholder' => 'Select type of clearance',
            'types' => ['Dental Clearance', 'Annual Dental Clearance'],
            'purposes' => ['On-the-Job Training (OJT)', 'Employment Requirement', 'Academic Requirement'],
        ],
        [
            'id' => 'dentalHealthRecordModal',
            'formId' => 'healthRecordRequestForm',
            'warningId' => 'healthRecordWarning',
            'title' => 'Health Record',
            'icon' => 'fa-solid fa-file-medical',
            'description' =>
                'Choose the health record you need and the reason for the request. Processing may take up to three (3) working days.',
            'typeLabel' => 'Type of Record',
            'typePlaceholder' => 'Select type of record',
            'types' => ['All Dental Records'],
            'purposes' => ['Personal Record', 'Academic Requirement', 'Employment Requirement'],
        ],
    ];
@endphp

@foreach ($documentRequestModals as $requestModal)
    <x-modal :id="$requestModal['id']" :title="$requestModal['title']" subtitle="Document Request" :icon="$requestModal['icon']" size="md"
        :form-id="$requestModal['formId']" :form-attributes="[
            'method' => 'POST',
            'action' => route('patient.document.requests.store'),
            'novalidate' => true,
        ]">
        @csrf

        <div class="modal-form-grid">

            <div id="{{ $requestModal['warningId'] }}" class="modal-error-banner hidden" role="alert">
                <span>Please complete all required fields.</span>
            </div>

            <div class="global-confirm-alert">
                <p>{{ $requestModal['description'] }}</p>
            </div>

            <div class="global-form-group mb-0">
                <label for="{{ $requestModal['formId'] }}Type" class="global-form-label">
                    {{ $requestModal['typeLabel'] }}
                </label>

                <select id="{{ $requestModal['formId'] }}Type" name="document_type"
                    class="form-select-custom js-custom-select" data-custom-select-floating required>
                    <option value="" selected disabled>
                        {{ $requestModal['typePlaceholder'] }}
                    </option>

                    @foreach ($requestModal['types'] as $type)
                        <option value="{{ $type }}">
                            {{ $type }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="global-form-group mb-0">
                <label for="{{ $requestModal['formId'] }}Purpose" class="global-form-label">
                    Purpose
                </label>

                <select id="{{ $requestModal['formId'] }}Purpose" name="purpose"
                    class="form-select-custom js-custom-select" data-custom-select-floating required>
                    <option value="" selected disabled>
                        Select purpose
                    </option>

                    @foreach ($requestModal['purposes'] as $purpose)
                        <option value="{{ $purpose }}">
                            {{ $purpose }}
                        </option>
                    @endforeach
                </select>
            </div>

        </div>

        <x-slot:footer>
            <x-button type="button" variant="secondary" data-modal-close="{{ $requestModal['id'] }}">
                Cancel
            </x-button>

            <x-button type="submit" variant="primary">
                Submit Request
            </x-button>
        </x-slot:footer>

    </x-modal>
@endforeach


<x-modal id="docSuccessModal" title="Request Sent!" icon="fa-solid fa-check" size="md" title-id="docSuccessTitle"
    description-id="docSuccessMessage" :show-close="false" :card-attributes="[
        'id' => 'docSuccessModalContent',
    ]">
    <div class="modal-form-grid">

        <div class="global-confirm-alert">
            <p id="docSuccessMessage">
                Your document request has been successfully submitted
                and is now pending review by the dental clinic.
            </p>
        </div>

        <div class="confirmed-modal-details">

            <div class="confirmed-modal-details-header">

                <div>
                    <span class="confirmed-modal-details-eyebrow">
                        Document Request
                    </span>

                    <strong class="confirmed-modal-details-title">
                        Request Details
                    </strong>
                </div>
            </div>

            <div class="modal-form-grid">

                <div class="confirmed-modal-schedule-item">

                    <div>
                        <span class="confirmed-modal-schedule-label">
                            Document
                        </span>

                        <strong id="docSuccessType" class="confirmed-modal-schedule-value">
                            Document Request
                        </strong>
                    </div>
                </div>

                <div class="confirmed-modal-schedule-item">
                    <div>
                        <span class="confirmed-modal-schedule-label">
                            Purpose
                        </span>

                        <strong id="docSuccessPurpose" class="confirmed-modal-schedule-value">
                            Not specified
                        </strong>
                    </div>
                </div>

                <div class="confirmed-modal-schedule-item">

                    <div>
                        <span class="confirmed-modal-schedule-label">
                            Processing
                        </span>

                        <strong class="confirmed-modal-schedule-value">
                            Up to 3 working days
                        </strong>
                    </div>
                </div>

            </div>
        </div>

    </div>

    <x-slot:footer>
        <x-button type="button" variant="primary" data-modal-close="docSuccessModal">
            Okay, got it!
        </x-button>
    </x-slot:footer>

</x-modal>


<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    const documentRequestModalIds = [
        'dentalClearanceModal',
        'dentalHealthRecordModal'
    ];

    const documentRequestWarningTimers = new WeakMap();


    function openDocModal(id) {
        const modal = document.getElementById(id);

        if (!modal) return;

        window.initCustomSelects?.(modal);
        window.openModal(id);
    }


    function closeDocModal(id) {
        window.closeModal(id);
    }


    function resetDocDropdowns(form) {
        if (!form) return;

        form.reset();

        form.querySelectorAll('select.js-custom-select')
            .forEach(select => {
                const wrapper = select.closest('.custom-select');

                wrapper?.classList.remove('is-invalid');

                select.dispatchEvent(
                    new Event('change', {
                        bubbles: true
                    })
                );

                if (wrapper) {
                    window.syncCustomSelect?.(wrapper);
                }
            });
    }


    function openDocSuccessModal(details = {}) {
        const typeEl =
            document.getElementById('docSuccessType');

        const purposeEl =
            document.getElementById('docSuccessPurpose');

        const messageEl =
            document.getElementById('docSuccessMessage');

        const documentType =
            details.documentType || 'Document Request';

        const purpose =
            details.purpose || 'Not specified';

        if (typeEl) {
            typeEl.textContent = documentType;
        }

        if (purposeEl) {
            purposeEl.textContent = purpose;
        }

        if (messageEl) {
            messageEl.textContent =
                `Your ${documentType} request for ${purpose} has been submitted successfully. The dental clinic will review it and notify you once it is ready for release.`;
        }

        window.openModal('docSuccessModal');
    }


    function closeDocSuccessModal() {
        window.closeModal('docSuccessModal');
    }


    function showInlineWarning(warningEl, message) {
        if (!warningEl) return;

        const textEl =
            warningEl.querySelector('span') || warningEl;

        const previousTimer =
            documentRequestWarningTimers.get(warningEl);

        if (previousTimer) {
            clearTimeout(previousTimer);
        }

        textEl.textContent = message;

        warningEl.classList.remove('hidden');

        const timer = setTimeout(() => {
            warningEl.classList.add('hidden');
            documentRequestWarningTimers.delete(warningEl);
        }, 2500);

        documentRequestWarningTimers.set(
            warningEl,
            timer
        );
    }


    function showDocumentRequestErrorToast(
        message,
        title = 'Request Not Allowed'
    ) {
        if (typeof window.showToast !== 'function') {
            return false;
        }

        window.showToast({
            type: 'error',
            title,
            message: message || 'Failed to submit request.',
            duration: 6000
        });

        return true;
    }


    function getDocRequestDetails(form) {
        return {
            documentType: form.querySelector('[name="document_type"]')
                ?.value || 'Document Request',

            purpose: form.querySelector('[name="purpose"]')
                ?.value || 'Not specified'
        };
    }


    function handleDocumentRequestError(
        modalId,
        warningEl,
        message,
        title = 'Request Not Allowed'
    ) {
        warningEl?.classList.add('hidden');

        if (typeof window.showToast === 'function') {
            closeDocModal(modalId);

            showDocumentRequestErrorToast(
                message,
                title
            );

            return;
        }

        openDocModal(modalId);
        showInlineWarning(warningEl, message);
    }


    function submitDocumentRequestForm(
        formId,
        modalId,
        warningId
    ) {
        const form =
            document.getElementById(formId);

        const warningEl =
            document.getElementById(warningId);

        if (!form ||
            form.dataset.docSubmitReady === 'true') {
            return;
        }

        form.dataset.docSubmitReady = 'true';

        const requiredFields = [
            form.querySelector('[name="document_type"]'),
            form.querySelector('[name="purpose"]')
        ];

        requiredFields.forEach(field => {
            field?.addEventListener('change', () => {
                if (field.value) {
                    field.closest('.custom-select')
                        ?.classList.remove('is-invalid');
                }
            });
        });

        form.addEventListener('submit', async function(event) {
            event.preventDefault();

            const submitBtn =
                form.querySelector('button[type="submit"]');

            if (!submitBtn || submitBtn.disabled) {
                return;
            }

            let isValid = true;

            requiredFields.forEach(field => {
                const invalid = !field?.value;

                field?.closest('.custom-select')
                    ?.classList.toggle('is-invalid', invalid);

                if (invalid) {
                    isValid = false;
                }
            });

            if (!isValid) {
                showInlineWarning(
                    warningEl,
                    'Please complete all required fields.'
                );

                return;
            }

            warningEl?.classList.add('hidden');

            const requestDetails =
                getDocRequestDetails(form);

            const originalBtnText =
                submitBtn.innerHTML;

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner spin"></i> Submitting...';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',

                    headers: {
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,

                        'X-Requested-With': 'XMLHttpRequest',

                        'Accept': 'application/json'
                    },

                    body: new FormData(form)
                });

                const data =
                    await response.json();

                if (!response.ok || !data.success) {
                    handleDocumentRequestError(
                        modalId,
                        warningEl,
                        data.message || 'Unable to submit this request.'
                    );

                    return;
                }

                closeDocModal(modalId);

                resetDocDropdowns(form);

                openDocSuccessModal(requestDetails);

            } catch (error) {
                handleDocumentRequestError(
                    modalId,
                    warningEl,
                    'Please try again.',
                    'Request Failed'
                );

            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        });
    }


    window.openDocModal = openDocModal;
    window.closeDocModal = closeDocModal;

    window.openDocSuccessModal = openDocSuccessModal;
    window.closeDocSuccessModal = closeDocSuccessModal;


    function initDocumentRequestModals() {
        documentRequestModalIds.forEach(id => {
            const modal =
                document.getElementById(id);

            if (modal) {
                window.initCustomSelects?.(modal);
            }
        });

        submitDocumentRequestForm(
            'clearanceRequestForm',
            'dentalClearanceModal',
            'clearanceWarning'
        );

        submitDocumentRequestForm(
            'healthRecordRequestForm',
            'dentalHealthRecordModal',
            'healthRecordWarning'
        );
    }


    document.addEventListener('click', function(event) {
        const opener =
            event.target.closest('[data-doc-open]');

        if (!opener) return;

        event.preventDefault();

        openDocModal(opener.dataset.docOpen);
    });


    document.addEventListener('ui-modal:closed', function(event) {
        const modal = event.detail?.modal;

        if (!documentRequestModalIds.includes(modal?.id)) {
            return;
        }

        modal.querySelectorAll('.modal-error-banner')
            .forEach(warning => {
                warning.classList.add('hidden');
            });

        modal.querySelectorAll('.custom-select.is-invalid')
            .forEach(wrapper => {
                wrapper.classList.remove('is-invalid');
            });
    });


    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initDocumentRequestModals, {
                once: true
            }
        );
    } else {
        initDocumentRequestModals();
    }
</script>
