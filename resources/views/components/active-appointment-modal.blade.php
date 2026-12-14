<x-modal id="activeAppointmentModal" title="Active Appointment" description-id="activeAppointmentModalDescription" size="sm">
    <div class="global-confirm-alert">
        <div>
            <p id="activeAppointmentModalDescription">
                You currently have an active appointment.
            </p>
            <span>
                Please complete it before booking another dental appointment.
            </span>
        </div>
    </div>

    <x-slot:footer>
        <button type="button" class="ui-btn ui-btn-secondary" data-modal-close="activeAppointmentModal">
            Close
        </button>

        <a href="{{ route('patient.appointment.index') }}" class="ui-btn ui-btn-primary">
            View My Appointments
        </a>
    </x-slot:footer>
</x-modal>
