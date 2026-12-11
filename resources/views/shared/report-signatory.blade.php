@if (\App\Services\ReportSignatory::canManage(auth()->user()))
    @php
        $signatory = app(\App\Services\ReportSignatory::class)->ownProfile();

        $isDentistSignatory = \App\Services\AssignedDentistService::isDentist(auth()->user());

        $isPreparerSignatory = \App\Services\ReportSignatory::isPreparer(auth()->user());

        $preparerLabel = \App\Services\ReportSignatory::preparerLabel(auth()->user());
    @endphp

    <x-modal id="reportSignatoryModal" :title="$isPreparerSignatory ? $preparerLabel . ' Signatory' : 'Report Signatory'" title-id="reportSignatoryTitle" :subtitle="$isPreparerSignatory
        ? 'Manage your name and signature for official clinic reports.'
        : 'Manage your name, license number, and signature for official clinic reports.'"
        subtitle-id="reportSignatorySubtitle" description-id="reportSignatorySubtitle" size="lg" theme="primary"
        body-class="modal-scroll-body" form-id="reportSignatoryForm" form-class="modal-card-form" :close-attributes="[
            'data-discard-close' => 'reportSignatoryModal',
        ]"
        :form-attributes="[
            'action' => route('reports.signatory.update'),
            'method' => 'POST',
            'enctype' => 'multipart/form-data',
            'data-global-validation' => '',
            'data-discard-form' => '',
            'data-signatory-validation-url' => route('reports.signatory.validate-signature'),
            'data-signatory-has-errors' => $errors->reportSignatory->any() ? 'true' : 'false',
            'data-signatory-saved' => session('report_signatory_saved'),
            'data-discard-handler' => 'discardReportSignatoryChanges',
            'data-discard-title' => 'Discard changes?',
            'data-discard-subtitle' => 'You have unsaved signatory details.',
            'data-discard-message' => 'Your unsaved changes will be lost. Do you want to continue?',
        ]">
        @csrf
        @method('PUT')

        <div class="modal-form-grid">

            @if ($errors->reportSignatory->any())
                <div role="alert" class="modal-error-banner">


                    <ul>
                        @foreach ($errors->reportSignatory->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="{{ $isDentistSignatory ? 'modal-form-grid-2' : 'modal-form-grid' }}">

                <x-form-field :label="$isDentistSignatory ? 'Dentist name' : $preparerLabel . ' name'" for="signatoryName" required :show-error="false" class="modal-field">
                    <input id="signatoryName" name="signatory_name" type="text" maxlength="120"
                        pattern="[\p{L}\p{M}]+(?: +[\p{L}\p{M}]+)*"
                        data-pattern-message="Name must contain letters and spaces only." required
                        class="form-input-custom" data-modal-initial-focus
                        value="{{ old('signatory_name', $signatory?->name ?? auth()->user()->name) }}">
                </x-form-field>

                @if ($isDentistSignatory)
                    <x-form-field label="License number" for="signatoryLicense" required :show-error="false"
                        class="modal-field">
                        <input id="signatoryLicense" name="license_number" type="text" minlength="6" maxlength="7"
                            inputmode="numeric" pattern="[0-9]{6,7}"
                            data-minlength-message="License number is incomplete. Please enter at least 6 digits."
                            data-maxlength-message="License number must not exceed 7 digits."
                            data-pattern-message="License number must contain digits (0-9) only, with no special characters."
                            required class="form-input-custom"
                            value="{{ old('license_number', $signatory?->license_number) }}">
                    </x-form-field>
                @endif

            </div>

            <x-booking.signature mode="report" label="Signature image" draw-title="Draw your signature here"
                input-name="signature" input-id="signatorySignature" drawn-file-prefix="drawn-signature"
                :required="!$signatory?->signaturePath()" :show-result="false">
                <div id="signaturePreview" class="report-signature-preview"
                    @if (!$signatory?->signaturePath()) hidden @endif>

                    <div class="report-signature-preview-heading">
                        <span id="signaturePreviewLabel">
                            Saved signature
                        </span>

                        <button type="button" id="clearSignatureSelection" hidden>
                            Clear selection
                        </button>
                    </div>

                    <div class="report-signature-preview-image">
                        <img id="signaturePreviewImage"
                            @if ($signatory?->signaturePath()) src="{{ $signatory->signatureDataUri() }}" @endif
                            alt="Report signature preview">
                    </div>
                </div>

                <p id="signatureFileStatus" class="report-signature-file-status" role="status" hidden>
                </p>

                <p id="signatureUploadError" class="global-field-error" data-error-for="signatorySignature"
                    role="alert" aria-hidden="true">
                </p>
            </x-booking.signature>

        </div>

        <x-slot:footer>
            <x-button type="button" variant="secondary" data-discard-close="reportSignatoryModal">
                Cancel
            </x-button>

            <x-button type="submit" variant="primary">
                <span data-signatory-save-label>Save</span>
            </x-button>
        </x-slot:footer>

    </x-modal>
@endif
