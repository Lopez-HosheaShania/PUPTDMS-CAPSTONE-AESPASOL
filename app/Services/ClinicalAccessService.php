<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\DocumentRequest;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ClinicalAccessService
{
    public function scope(Builder $query): void
    {
        $user = auth()->user();
        if (! AssignedDentistService::isDentist($user)) {
            return;
        }

        $assignment = app(ClinicDentistService::class)->assignment();
        $initialDentistId = (int) ($assignment->initial_dentist_id ?? 0);
        $isInitialDentist = $initialDentistId === (int) $user->id;

        $hasActiveTransition = DB::table('dentist_transitions')
            ->where('dentist_id', $user->id)
            ->whereNotNull('effective_date')
            ->where(function ($q) {
                $q->where('status', 'active')->orWhere(function ($q) {
                    $q->where('status', 'scheduled')->whereDate('effective_date', '<=', today());
                });
            })
            ->exists();

        if (
            $user->status !== 'active'
            || $hasActiveTransition
        ) {
            $query->whereRaw('1 = 0');
            return;
        }

        // The first clinic dentist retains clinic-wide clinical visibility while
        // their account remains active and they are not in an effective transition.
        if ($isInitialDentist) {
            return;
        }

        $model = $query->getModel();
        $userId = (int) $user->id;
        $isIntake = $model instanceof Patient
            && request()->routeIs(
                'dentist.walk-in.*',
                'dentist.odontogram.existing-appointment.*',
                'dentist.odontogram.discard',
                'dentist.dentist.patient.profile',
                'shared.existing-record.*'
            )
            && (
                $user->hasPermission('manage_walk_in_patients')
                || $user->hasPermission('manage_appointments')
                || $user->hasPermission('create_procedure_records')
                || $user->hasPermission('create_medical_records')
            );

        if ($model instanceof Appointment) {
            $query->where(function (Builder $q) use ($userId) {
                $q->where('appointments.dentist_id', $userId)
                    ->orWhereHas('procedure', fn (Builder $procedure) => $procedure->where('recorded_by', $userId))
                    ->orWhereIn('appointments.patient_id', DB::table('patient_care_assignments')
                        ->select('patient_id')->where('dentist_id', $userId));
            });
            return;
        }

        if ($model instanceof DocumentRequest) {
            $query->where(function (Builder $q) use ($userId) {
                $q->where('document_requests.assigned_dentist_id', $userId)
                    ->orWhereIn('document_requests.patient_id', DB::table('patient_care_assignments')
                        ->select('patient_id')->where('dentist_id', $userId))
                    ->orWhereIn('document_requests.id', DB::table('document_request_reviews')
                        ->select('document_request_id')->where('approved_by', $userId));
            });
            return;
        }

        if ($model instanceof Patient) {
            $query->where(function (Builder $q) use ($userId, $isIntake) {
                $q->whereIn('patients.id', DB::table('patient_care_assignments')
                    ->select('patient_id')->where('dentist_id', $userId))
                    ->orWhereIn('patients.id', DB::table('appointments')
                        ->leftJoin('appointment_procedures', 'appointment_procedures.appointment_id', '=', 'appointments.id')
                        ->select('appointments.patient_id')
                        ->where(function ($appointments) use ($userId) {
                            $appointments->where('appointments.dentist_id', $userId)
                                ->orWhere('appointment_procedures.recorded_by', $userId);
                        }))
                    ->orWhereIn('patients.id', DB::table('document_requests')
                        ->select('patient_id')->where('assigned_dentist_id', $userId))
                    ->orWhereIn('patients.id', DB::table('document_request_reviews')
                        ->join('document_requests', 'document_requests.id', '=', 'document_request_reviews.document_request_id')
                        ->select('document_requests.patient_id')
                        ->where('document_request_reviews.approved_by', $userId));

                if ($isIntake) {
                    // Authorized intake flows must be able to open an unassigned
                    // patient before the first care relationship is established.
                    $q->orWhere(function (Builder $unassigned) {
                        $unassigned->whereNotIn('patients.id', DB::table('patient_care_assignments')->select('patient_id'))
                            ->whereNotIn('patients.id', DB::table('appointments')->select('patient_id')->whereNotNull('dentist_id'))
                            ->whereNotIn('patients.id', DB::table('document_requests')->select('patient_id')->whereNotNull('assigned_dentist_id'));
                    });
                }
            });
        }
    }
}
