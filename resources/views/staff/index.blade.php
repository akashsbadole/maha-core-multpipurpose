@extends('layouts.app')
@section('title', __('settings.staff_title'))
@section('content')
<h1>{{ __('settings.staff_title') }}</h1>
<p class="muted">{{ __('settings.staff_help') }}</p>

<div class="card" style="margin-bottom:1rem">
    <h2 style="margin-top:0">Role access</h2>
    <ul style="margin:.25rem 0 0 1.1rem">
        <li><strong>Owner</strong> — full access, including settings, staff, reports, and sharing.</li>
        <li><strong>Staff</strong> — day-to-day billing operations.</li>
        <li><strong>Accountant</strong> — customers/invoices/payments/reports/reminders/share, no settings/staff management.</li>
        <li><strong>Viewer</strong> — read-only access to customers/invoices/payments/reports/support.</li>
    </ul>
    <p class="muted" style="margin:.5rem 0 0">You can set a role preset and optionally override with custom permissions.</p>
</div>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('settings.staff_title') }}</caption>
        <thead><tr><th scope="col">{{ __('messages.name') }}</th><th scope="col">{{ __('messages.phone') }}</th><th scope="col">{{ __('messages.email') }}</th><th scope="col">{{ __('settings.role') }}</th><th scope="col">Access</th><th scope="col"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr>
                <td>{{ $u->name }}</td>
                <td>+{{ $u->phone }}</td>
                <td>{{ $u->email ?? '—' }}</td>
                <td>{{ ucfirst(str_replace('_',' ', $u->role)) }}</td>
                <td>
                    @if (is_array($u->permissions))
                        <span class="muted">Custom ({{ count($u->permissions) }})</span>
                    @else
                        <span class="muted">Role preset</span>
                    @endif
                </td>
                <td class="right" style="white-space:nowrap">
                    @if (in_array($u->role, ['staff','accountant','viewer']))
                        <details style="display:inline-block;text-align:left">
                            <summary class="btn secondary" style="display:inline-block;cursor:pointer">Edit</summary>
                            <div class="card" style="margin-top:.5rem;min-width:min(720px,90vw)">
                                <form method="post" action="{{ route('staff.update', $u->id) }}">
                                    @csrf @method('PUT')
                                    <div class="row">
                                        <div><label>Name</label><input name="name" required maxlength="80" value="{{ $u->name }}"></div>
                                        <div><label>Phone</label><input name="phone" type="tel" inputmode="numeric" required value="{{ substr($u->phone, 2) }}"></div>
                                        <div><label>Email</label><input name="email" type="email" maxlength="120" value="{{ $u->email }}"></div>
                                        <div>
                                            <label>Role</label>
                                            <select name="role">
                                                @foreach (['staff' => 'Staff', 'accountant' => 'Accountant', 'viewer' => 'Viewer'] as $val => $label)
                                                    <option value="{{ $val }}" @selected($u->role===$val)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <details style="margin-top:.5rem">
                                        <summary style="cursor:pointer;font-weight:700">Custom permissions (optional)</summary>
                                        <p class="muted" style="margin:.25rem 0">Leave all unchecked to use role preset. Check "Use role preset" to clear custom permissions.</p>
                                        <label style="display:flex;gap:.5rem;align-items:center;margin:.25rem 0"><input type="checkbox" name="clear_permissions" value="1"> Use role preset (clear custom permissions)</label>
                                        @foreach (($permissionCatalogue ?? []) as $group => $perms)
                                            <div style="margin-top:.5rem"><strong>{{ $group }}</strong></div>
                                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.25rem .75rem">
                                                @foreach ($perms as $key => $label)
                                                    <label style="display:flex;gap:.4rem;align-items:flex-start;font-size:.9rem">
                                                        <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(is_array($u->permissions) && in_array($key, $u->permissions, true))>
                                                        <span>{{ $label }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </details>
                                    <div class="actions"><button class="btn secondary" type="submit" aria-label="{{ __('messages.edit_staff_named', ['name' => $u->name]) }}">{{ __('messages.save') }}</button></div>
                                </form>
                                <form method="post" action="{{ route('staff.password', $u->id) }}" style="margin-top:.5rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:end">
                                    @csrf
                                    <div><label>New password</label><input name="password" type="password" autocomplete="new-password" minlength="8" required style="min-width:160px"></div>
                                    <button class="btn secondary" type="submit">{{ __('settings.reset_password') }}</button>
                                </form>
                                <form method="post" action="{{ route('staff.destroy', $u->id) }}" style="margin-top:.5rem" onsubmit="return confirm(@js(__('settings.remove_confirm')))">
                                    @csrf @method('DELETE')
                                    <button class="btn link" type="submit" aria-label="{{ __('messages.delete_staff_named', ['name' => $u->name]) }}">{{ __('messages.remove') }}</button>
                                </form>
                            </div>
                        </details>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<form class="card" method="post" action="{{ route('staff.store') }}" style="margin-top:1rem">
    @csrf
    <h2>{{ __('settings.add_staff') }}</h2>
    <div class="row">
        <div><label for="name">{{ __('messages.name') }}</label><input id="name" name="name" autocomplete="name" required maxlength="80" value="{{ old('name') }}"></div>
        <div><label for="phone">{{ __('messages.phone') }}</label><input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="numeric" required value="{{ old('phone') }}"></div>
        <div><label for="email">{{ __('messages.email_optional') }}</label><input id="email" name="email" type="email" autocomplete="email" maxlength="120" value="{{ old('email') }}"></div>
        <div><label for="password">{{ __('messages.password') }}</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8"></div>
        <div>
            <label for="role">Role</label>
            <select id="role" name="role">
                @foreach (['staff' => 'Staff', 'accountant' => 'Accountant', 'viewer' => 'Viewer'] as $val => $label)
                    <option value="{{ $val }}" @selected(old('role','staff')===$val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <details style="margin-top:.5rem">
        <summary style="cursor:pointer;font-weight:700">Custom permissions (optional)</summary>
        <p class="muted" style="margin:.25rem 0">Leave unchecked to use the selected role preset.</p>
        @foreach (($permissionCatalogue ?? []) as $group => $perms)
            <div style="margin-top:.5rem"><strong>{{ $group }}</strong></div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.25rem .75rem">
                @foreach ($perms as $key => $label)
                    <label style="display:flex;gap:.4rem;align-items:flex-start;font-size:.9rem">
                        <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(is_array(old('permissions')) && in_array($key, old('permissions', []), true))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        @endforeach
    </details>
    <div class="actions"><button class="btn">{{ __('settings.add_staff') }}</button></div>
</form>

@if (!empty($recentActivity) && $recentActivity->count())
<div class="card" style="margin-top:1rem">
    <h2 style="margin-top:0">Recent activity</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th></tr></thead>
            <tbody>
            @foreach ($recentActivity as $log)
                <tr>
                    <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $log->user?->name ?? 'System' }}</td>
                    <td>{{ $log->action }}</td>
                    <td>{{ class_basename((string)$log->auditable_type) }} #{{ $log->auditable_id }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
