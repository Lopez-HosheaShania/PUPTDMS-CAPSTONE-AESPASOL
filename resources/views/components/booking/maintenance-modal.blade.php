<x-modal id="bookingMaintenanceModal" title="Clinic Temporarily Unavailable" title-id="bookingMaintenanceTitle"
    description-id="bookingMaintenanceMessage" subtitle="Appointment booking is temporarily paused"
    icon="fa-solid fa-calendar-xmark" size="md" :show-close="false" :initial-focus-title="true" body-class="modal-form-grid">
    <div class="global-confirm-alert">
        <p id="bookingMaintenanceMessage">The clinic system is temporarily unavailable right now. Appointment booking is
            temporarily disabled while we perform system maintenance. Please try again later.</p>
    </div>

    <section class="modal-form-section" aria-labelledby="bookingMaintenanceActions">
        <div class="modal-section-heading">
            <h3 id="bookingMaintenanceActions" class="text-xs font-bold">What you can do</h3>
        </div>

        <ul class="m-0 list-none space-y-3 p-0">
            <li class="flex items-start gap-3">
                <p class="m-0 text-xs font-medium leading-relaxed">
                    Continue using your dashboard and viewing your existing appointments.
                </p>
            </li>
            <li class="flex items-start gap-3">
                <p class="m-0 text-xs font-medium leading-relaxed">
                    Try booking again later, once system maintenance is complete.
                </p>
            </li>
        </ul>
    </section>

    <p class="modal-helper-text">Closing this message will keep you on your current page.</p>

    <x-slot:footer>
        <button type="button" class="ui-btn ui-btn-primary" data-modal-close="bookingMaintenanceModal">
            <span>Got It</span>
        </button>
    </x-slot:footer>
</x-modal>
