@extends('layouts.admin', ['title' => 'Staff'])

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.staff.store') }}" class="card h-fit space-y-4 p-5">
        @csrf
        <h3 class="font-bold">Add staff member</h3>
        <div><label class="label">Name</label><input name="name" value="{{ old('name') }}" required class="input"></div>
        <div><label class="label">Email (login)</label><input name="email" type="email" value="{{ old('email') }}" required class="input"></div>
        <div><label class="label">Phone</label><input name="phone" value="{{ old('phone') }}" class="input"></div>
        <div>
            <label class="label">Role</label>
            <select name="role" class="input">
                @foreach (\App\Models\User::ROLES as $k => $v)
                    <option value="{{ $k }}" @selected(old('role', 'waiter') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="label">Password</label><input name="password" type="password" required minlength="6" class="input"></div>
        <button class="btn-primary w-full">Add</button>
        <p class="text-xs text-stone-500"><b>Owner</b>: everything · <b>Kitchen</b>: Kitchen Display · <b>Waiter</b>: table requests, serving & payments.</p>
    </form>

    <div class="space-y-3 lg:col-span-2">
        @foreach ($staff as $u)
            <div class="card p-4" x-data="{ edit: false }">
                <div class="flex items-center gap-4">
                    <div class="grid size-11 place-items-center rounded-full bg-brand-100 font-bold text-brand-700">{{ strtoupper(substr($u->name, 0, 1)) }}</div>
                    <div class="flex-1">
                        <div class="font-semibold">{{ $u->name }} @if($u->is(auth()->user()))<span class="text-xs text-stone-400">(you)</span>@endif</div>
                        <div class="text-sm text-stone-500">{{ $u->email }} {{ $u->phone ? '· '.$u->phone : '' }}</div>
                    </div>
                    <span class="badge {{ ['owner' => 'bg-brand-50 text-brand-700', 'kitchen' => 'bg-saffron-50 text-saffron-600', 'waiter' => 'bg-sky-50 text-sky-700'][$u->role] ?? '' }}">{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</span>
                    @unless ($u->is_active)<span class="badge bg-red-50 text-red-600">Disabled</span>@endunless
                    <button @click="edit = !edit" class="btn-light btn-sm">Edit</button>
                </div>
                <form x-show="edit" x-cloak method="POST" action="{{ route('admin.staff.update', $u) }}" class="mt-4 grid gap-3 border-t border-stone-100 pt-4 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $u->name }}" required class="input">
                    <input name="email" type="email" value="{{ $u->email }}" required class="input">
                    <input name="phone" value="{{ $u->phone }}" placeholder="Phone" class="input">
                    <select name="role" class="input" @disabled($u->is(auth()->user()))>
                        @foreach (\App\Models\User::ROLES as $k => $v)
                            <option value="{{ $k }}" @selected($u->role === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    @if ($u->is(auth()->user()))<input type="hidden" name="role" value="owner">@endif
                    <input name="password" type="password" minlength="6" placeholder="New password (leave empty to keep)" class="input">
                    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($u->is_active)> Active (can log in)</label>
                    <div class="flex gap-2 sm:col-span-2">
                        <button class="btn-primary btn-sm">Save</button>
                        @unless ($u->is(auth()->user()))
                            <button type="submit" form="del-u-{{ $u->id }}" class="btn-sm btn text-red-600 hover:bg-red-50" onclick="return confirm('Remove {{ addslashes($u->name) }}?')">Remove</button>
                        @endunless
                    </div>
                </form>
                <form id="del-u-{{ $u->id }}" method="POST" action="{{ route('admin.staff.destroy', $u) }}">@csrf @method('DELETE')</form>
            </div>
        @endforeach
    </div>
</div>
@endsection
