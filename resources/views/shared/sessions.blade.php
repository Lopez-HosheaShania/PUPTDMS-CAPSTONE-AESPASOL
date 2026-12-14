@extends('layouts.app')

@section('title', 'Account Sessions')

@section('layout-role', $role)

@section('body-class', 'bg-[#F4F4F4]')

@section('styles')
    @vite('resources/css/pages/shared/active-sessions.css')
@endsection

@section('content')

    <main id="mainContent" class="page-enter app-page-shell">
        <div class="session-shell">

            @if ($role === 'admin')
                <x-page-banner title="Account Sessions"
                    subtitle="Review active devices and recent sign-in activity for your account." />
            @elseif ($role === 'dentist')
                <section class="dentist-hero">
                    <div class="dentist-hero-content">

                        <div class="dentist-hero-left">
                            <div class="min-w-0">
                                <h1 class="dentist-hero-title">
                                    Account Sessions
                                </h1>
                            </div>

                        </div>

                    </div>
                </section>
            @elseif ($role === 'patient')
                <section class="patient-hero">

                    <h1 class="patient-hero-title">
                        Account Sessions
                    </h1>

                </section>
            @endif

            <div class="grid gap-5">

                <section class="card">

                    <div class="card-header gap-3">

                        <div class="card-header-left">
                            <h2 class="card-title">
                                Signed-in Devices
                            </h2>
                        </div>

                        @if ($otherSessionsCount > 0 || $sessions->count() >= 2)
                            <div class="card-header-right">

                                @if ($otherSessionsCount > 0)
                                    <form id="logoutOtherDevicesForm" method="POST"
                                        action="{{ route('security.sessions.destroy-others') }}">

                                        @csrf
                                        @method('DELETE')

                                        <x-button type="button" variant="secondary" size="sm" data-session-confirm
                                            data-form-id="logoutOtherDevicesForm" data-title="Log Out Other Devices"
                                            data-subtitle="Confirm other device logout"
                                            data-message="Are you sure you want to log out all other devices?"
                                            data-helper="Your current browser session will remain active."
                                            data-confirm-label="Log Out Other Devices">

                                            Log Out Other Devices

                                        </x-button>

                                    </form>
                                @endif

                                @if ($sessions->count() >= 2)
                                    <form id="logoutAllDevicesForm" method="POST"
                                        action="{{ route('security.sessions.destroy-all') }}">

                                        @csrf
                                        @method('DELETE')

                                        <x-button type="button" variant="danger" size="sm" data-session-confirm
                                            data-form-id="logoutAllDevicesForm" data-title="Log Out All Devices"
                                            data-subtitle="Confirm account-wide session logout"
                                            data-message="Are you sure you want to log out all signed-in devices?"
                                            data-helper="This will end all active sessions, including your current session."
                                            data-confirm-label="Log Out All Devices">

                                            Log Out All Devices

                                        </x-button>

                                    </form>
                                @endif

                            </div>
                        @endif

                    </div>

                    <div class="table-list-view">

                        @if ($sessions->isNotEmpty())
                            <div class="hidden lg:block">
                                <div
                                    class="table-list-header grid
                                    grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)_auto]
                                    items-center gap-4">

                                    <span>Device &amp; IP Address</span>
                                    <span>OS &amp; Browser</span>
                                    <span>Last Accessed</span>
                                    <span class="w-24 text-right">Manage</span>

                                </div>
                            </div>
                        @endif

                        @forelse ($sessions as $session)
                            @php
                                $deviceLabel = \Illuminate\Support\Str::before($session['device_label'], ' - ');

                                $deviceText = strtolower($deviceLabel . ' ' . $session['os_label']);

                                $deviceIcon = match (true) {
                                    str_contains($deviceText, 'tablet'),
                                    str_contains($deviceText, 'ipad')
                                        => 'fa-tablet-screen-button',

                                    str_contains($deviceText, 'mobile'),
                                    str_contains($deviceText, 'phone'),
                                    str_contains($deviceText, 'android'),
                                    str_contains($deviceText, 'ios')
                                        => 'fa-mobile-screen-button',

                                    str_contains($deviceText, 'laptop'),
                                    str_contains($deviceText, 'macbook')
                                        => 'fa-laptop',

                                    default => 'fa-desktop',
                                };
                            @endphp

                            <article class="table-list-row px-5 py-4">

                                <div
                                    class="grid grid-cols-2
                lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)_auto]
                items-center gap-4">

                                    <div
                                        class="flex items-center gap-3 min-w-0
                    col-span-2 lg:col-span-1">

                                        <i class="fa-solid {{ $deviceIcon }}
    text-lg text-[var(--text-3)] w-6 text-center shrink-0"
                                            aria-hidden="true"></i>

                                        <div class="min-w-0">

                                            <h3 class="table-record-title">
                                                {{ $deviceLabel }}
                                            </h3>

                                            <p class="ui-muted-text mt-1 break-all">
                                                {{ $session['ip_address'] }}
                                            </p>

                                        </div>

                                    </div>

                                    <div class="min-w-0">
                                        <div class="lg:hidden">
                                            <span class="global-info-label">
                                                OS &amp; Browser
                                            </span>
                                        </div>

                                        <p class="global-info-value break-words">
                                            {{ $session['os_label'] }}
                                        </p>

                                        <p class="ui-muted-text mt-1 break-words">
                                            {{ $session['browser_label'] }}
                                        </p>

                                    </div>

                                    <div class="min-w-0">

                                        <div class="lg:hidden">
                                            <span class="global-info-label">
                                                Last Accessed
                                            </span>
                                        </div>

                                        <p class="global-info-value break-words">
                                            {{ $session['last_activity_label'] }}
                                        </p>

                                    </div>


                                    <div class="col-span-2 lg:col-span-1
    flex items-center justify-end lg:w-24">

                                        @if ($session['is_current'])
                                            <span class="text-sm font-semibold text-[var(--status-active-text)]">
                                                Current
                                            </span>
                                        @else
                                            <form id="logoutDeviceForm{{ $loop->index }}" method="POST"
                                                class="w-full lg:w-auto"
                                                action="{{ route('security.sessions.destroy', $session['reference']) }}">

                                                @csrf
                                                @method('DELETE')

                                                <x-button type="button" variant="danger" size="sm"
                                                    class="w-full lg:w-auto" data-session-confirm
                                                    data-form-id="logoutDeviceForm{{ $loop->index }}"
                                                    data-title="Log Out This Device" data-subtitle="Confirm device logout"
                                                    data-message="Are you sure you want to log out this device?"
                                                    data-helper="The selected browser session will be ended. Your current session will remain signed in."
                                                    data-confirm-label="Log Out This Device">

                                                    Log Out

                                                </x-button>

                                            </form>
                                        @endif

                                    </div>


                                </div>

                            </article>

                        @empty

                            <div class="card-body text-center">

                                <p class="card-title">
                                    No Active Sessions Found
                                </p>

                                <p class="ui-muted-text mt-2">
                                    Your account has no active sessions to display.
                                </p>

                            </div>
                        @endforelse

                    </div>

                </section>

                <section class="card">

                    <div class="card-header">

                        <div class="card-header-left">
                            <h2 class="card-title">
                                Recent Activity
                            </h2>
                        </div>

                    </div>

                    <div id="sessionHistoryList" class="table-list-view">


                        @forelse ($history as $entry)
                            @php
                                $deviceLabel = trim(\Illuminate\Support\Str::before($entry['device_label'], ' - '));

                                $deviceText = strtolower($deviceLabel);

                                [$deviceName, $deviceIcon] = match (true) {
                                    str_contains($deviceText, 'ipad') => ['iPad', 'fa-tablet-screen-button'],

                                    str_contains($deviceText, 'tablet') => [$deviceLabel, 'fa-tablet-screen-button'],

                                    str_contains($deviceText, 'iphone') => ['iPhone', 'fa-mobile-screen-button'],

                                    str_contains($deviceText, 'android') => [$deviceLabel, 'fa-mobile-screen-button'],

                                    str_contains($deviceText, 'phone'), str_contains($deviceText, 'mobile') => [
                                        $deviceLabel,
                                        'fa-mobile-screen-button',
                                    ],

                                    str_contains($deviceText, 'laptop'), str_contains($deviceText, 'macbook') => [
                                        $deviceLabel,
                                        'fa-laptop',
                                    ],

                                    $deviceText === 'windows' => ['Windows PC', 'fa-desktop'],

                                    default => [$deviceLabel, 'fa-desktop'],
                                };
                            @endphp

                            <article class="table-list-row px-5 py-3" data-history-entry
                                @if ($loop->index >= 5) hidden @endif>

                                <div class="flex flex-wrap items-center
            justify-between gap-x-4 gap-y-2">

                                    <div class="flex items-center gap-3
                min-w-0 flex-1">

                                        <i class="fa-solid {{ $deviceIcon }}
    text-lg text-[var(--text-3)] w-6 text-center shrink-0"
                                            aria-hidden="true"></i>

                                        <div class="min-w-0">

                                            <p class="global-info-value break-words">
                                                {{ $entry['action_label'] }}
                                                on {{ $entry['browser_label'] }}
                                            </p>

                                            <p class="ui-muted-text mt-1 break-words">
                                                {{ $deviceName }}
                                            </p>

                                        </div>

                                    </div>

                                    <span class="ui-muted-text text-right">
                                        {{ $entry['occurred_at_label'] }}
                                    </span>

                                </div>

                            </article>

                        @empty

                            <div class="card-body text-center">

                                <p class="card-title">
                                    No Recent Activity
                                </p>

                                <p class="ui-muted-text mt-2">
                                    Your recent sign-ins and session activity
                                    will appear here.
                                </p>

                            </div>
                        @endforelse

                    </div>

                    @if ($history->count() > 5)
                        <div id="sessionHistoryFooter" class="table-list-row px-5 py-3 text-center">

                            <x-button id="showMoreSessionHistory" type="button" variant="secondary" size="sm"
                                aria-controls="sessionHistoryList">

                                Show More

                            </x-button>

                        </div>
                    @endif

                </section>

            </div>

        </div>
    </main>

    <x-modal id="sessionLogoutConfirmModal" title="Confirm Logout" subtitle="Confirm session logout"
        subtitle-id="sessionLogoutConfirmSubtitle" description-id="sessionLogoutConfirmMessage"
        icon="fa-solid fa-right-from-bracket" size="sm" theme="danger" :show-close="false">

        <div class="global-confirm-alert">

            <div>
                <p id="sessionLogoutConfirmMessage">
                    Are you sure you want to continue?
                </p>

                <span id="sessionLogoutConfirmHelper">
                    Your active session will be ended.
                </span>
            </div>

        </div>

        <x-slot:footer>

            <x-button id="cancelSessionLogout" type="button" variant="secondary"
                data-modal-close="sessionLogoutConfirmModal" data-modal-initial-focus>
                Cancel
            </x-button>

            <x-button id="confirmSessionLogout" type="button" variant="primary">
                <span>Log Out</span>
            </x-button>

        </x-slot:footer>

    </x-modal>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', () => {
            @if (session('success'))
                if (typeof window.showToast === 'function') {
                    window.showToast(
                        'Success',
                        @json(session('success')),
                        'success'
                    );
                }
            @endif

            @if (session('error'))
                if (typeof window.showToast === 'function') {
                    window.showToast(
                        'Error',
                        @json(session('error')),
                        'error'
                    );
                }
            @endif


            const historyList = document.getElementById('sessionHistoryList');
            const historyFooter = document.getElementById('sessionHistoryFooter');
            const showMoreButton = document.getElementById('showMoreSessionHistory');

            showMoreButton?.addEventListener('click', () => {

                const hiddenEntries = historyList.querySelectorAll(
                    '[data-history-entry][hidden]'
                );

                Array.from(hiddenEntries)
                    .slice(0, 5)
                    .forEach(entry => {
                        entry.hidden = false;
                    });

                const remainingEntries = historyList.querySelectorAll(
                    '[data-history-entry][hidden]'
                );

                if (!remainingEntries.length) {
                    historyFooter.hidden = true;
                }

            });

            const modalId = 'sessionLogoutConfirmModal';
            const modal = document.getElementById(modalId);

            if (!modal) return;

            const title = document.getElementById('sessionLogoutConfirmTitle');
            const subtitle = document.getElementById('sessionLogoutConfirmSubtitle');
            const message = document.getElementById('sessionLogoutConfirmMessage');
            const helper = document.getElementById('sessionLogoutConfirmHelper');

            const confirmButton = document.getElementById('confirmSessionLogout');
            const confirmLabel = confirmButton?.querySelector('span');

            let pendingForm = null;

            document.querySelectorAll('[data-session-confirm]').forEach(trigger => {
                trigger.addEventListener('click', () => {
                    const form = document.getElementById(trigger.dataset.formId);

                    if (!form) return;

                    pendingForm = form;

                    title.textContent =
                        trigger.dataset.title || 'Confirm Logout';

                    subtitle.textContent =
                        trigger.dataset.subtitle || 'Confirm session logout';

                    message.textContent =
                        trigger.dataset.message || 'Are you sure you want to continue?';

                    helper.textContent =
                        trigger.dataset.helper || 'Your active session will be ended.';

                    if (confirmLabel) {
                        confirmLabel.textContent =
                            trigger.dataset.confirmLabel || 'Log Out';
                    }

                    if (confirmButton) {
                        confirmButton.disabled = false;
                    }

                    window.openModal(modalId);
                });
            });

            confirmButton?.addEventListener('click', () => {
                if (!pendingForm || confirmButton.disabled) return;

                confirmButton.disabled = true;

                pendingForm.requestSubmit();
            });

            document.addEventListener('ui-modal:closed', event => {
                if (event.detail?.modal !== modal) return;

                pendingForm = null;

                if (confirmButton) {
                    confirmButton.disabled = false;
                }
            });

        });
    </script>
@endsection
