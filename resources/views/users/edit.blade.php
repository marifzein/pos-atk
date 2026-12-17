@extends('layouts.app')

@section('title','Edit User')

@section('content')

<x-page-header
    title="Edit User"
    subtitle="Perbarui informasi akun pengguna"
>
    <x-slot:action>
        <a href="{{ route('users.index') }}">
            <x-button color="gray">
                <i class="ri-arrow-left-line"></i>
                Kembali
            </x-button>
        </a>
    </x-slot:action>
</x-page-header>

@if($errors->any())
<x-alert type="error">
    <div class="font-semibold mb-2">Terdapat kesalahan:</div>
    <ul class="list-disc ml-5">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</x-alert>
@endif

<x-card>
<form
    id="formEditUser"
    method="POST"
    action="{{ route('users.update',$user) }}"
>
@csrf
@method('PUT')

<div class="grid grid-cols-2 gap-6">

    <x-select
        label="Cabang / Unit"
        name="branch_id"
        icon="ri-store-2-line"
        required
    >
        <option value="">-- Pilih Cabang --</option>
        @foreach($branches as $branch)
            <option 
                value="{{ $branch->id }}" 
                {{ old('branch_id', $user->branch_id) == $branch->id ? 'selected' : '' }}
            >
                {{ $branch->name }} ({{ $branch->code }})
            </option>
        @endforeach
    </x-select>

    <x-input
        label="Nama Lengkap"
        name="name"
        icon="ri-user-line"
        :value="$user->name"
        required
    />

    <x-input
        label="Email"
        name="email"
        type="email"
        icon="ri-mail-line"
        :value="$user->email"
    />

    <x-select
        label="Role"
        name="role"
        icon="ri-shield-user-line"
        required
    >
        <option value="">-- Pilih Role --</option>
        @can('akses-developer')
            <option value="Admin" {{ old('role', $user->role) == 'Admin' ? 'selected' : '' }}>Admin</option>
        @endcan
        @can('akses-owner-admin')
            <option value="Owner" {{ old('role', $user->role) == 'Owner' ? 'selected' : '' }}>Owner</option>
        @endcan
        <option value="Supervisor" {{ old('role', $user->role) == 'Supervisor' ? 'selected' : '' }}>Supervisor</option>
        <option value="Kasir" {{ old('role', $user->role) == 'Kasir' ? 'selected' : '' }}>Kasir</option>
        <option value="Staff Barang" {{ old('role', $user->role) == 'Staff Barang' ? 'selected' : '' }}>Staff Barang</option>
        <option value="Staff Jasa" {{ old('role', $user->role) == 'Staff Jasa' ? 'selected' : '' }}>Staff Jasa</option>
    </x-select>

    <div class="col-span-2">
        <x-checkbox
            label="User Aktif"
            name="is_active"
            value="1"
            :checked="$user->is_active ?? true"
        />
    </div>

    {{-- Field Password Baru dengan Eye Icon --}}
    <div class="relative">
        <x-input
            id="password"
            label="Password Baru (Opsional)"
            name="password"
            type="password"
            icon="ri-lock-password-line"
            placeholder="Kosongkan jika tidak ingin mengubah password"
        />
        <button 
            type="button" 
            onclick="togglePasswordVisibility('password', 'eyeIconEditPassword')" 
            class="absolute right-3.5 top-9 text-slate-400 hover:text-slate-600 focus:outline-hidden cursor-pointer"
        >
            <i id="eyeIconEditPassword" class="ri-eye-off-line text-lg"></i>
        </button>
    </div>

    {{-- Field Konfirmasi Password Baru dengan Eye Icon --}}
    <div class="relative">
        <x-input
            id="password_confirmation"
            label="Konfirmasi Password Baru"
            name="password_confirmation"
            type="password"
            icon="ri-lock-check-line"
            placeholder="Kosongkan jika tidak ingin diubah"
        />
        <button 
            type="button" 
            onclick="togglePasswordVisibility('password_confirmation', 'eyeIconEditConfirm')" 
            class="absolute right-3.5 top-9 text-slate-400 hover:text-slate-600 focus:outline-hidden cursor-pointer"
        >
            <i id="eyeIconEditConfirm" class="ri-eye-off-line text-lg"></i>
        </button>
        <div id="passwordMismatchMsg" class="hidden text-xs text-rose-500 font-semibold mt-1">
            Konfirmasi password tidak cocok!
        </div>
    </div>

</div>

<div class="mt-8 flex justify-end">    
    <div class="flex gap-3">
        <a href="{{ route('users.index') }}">
            <x-button color="gray">
                <i class="ri-close-line"></i>
                Batal
            </x-button>
        </a>

        <x-button
            color="primary"
            type="submit"
        >
            <i class="ri-save-line"></i>
            Simpan Perubahan
        </x-button>
    </div>
</div>

</form>
</x-card>

{{-- Reset Password Card --}}
<x-card class="mt-6">
    <div class="flex items-start gap-4">
        <div class="w-12 h-12 rounded-xl bg-amber-100 flex items-center justify-center">
            <i class="ri-lock-password-line text-2xl text-amber-600"></i>
        </div>

        <div class="flex-1">
            <h3 class="text-lg font-semibold text-slate-800">Keamanan Akun</h3>
            <p class="mt-2 text-sm text-slate-500">
                Password pengguna tidak dapat dilihat. Jika diperlukan, Admin dapat mereset password menjadi password default sistem ( 87654321 ).
            </p>
        </div>
    </div>

    <div class="mt-6 flex justify-end">    
        <form
            id="formResetPassword"
            method="POST"
            action="{{ route('users.reset-password',$user) }}"
        >
            @csrf
        </form>

        <x-button 
            color="red"
            id="btnResetPassword"
            type="button"
        >
            <i class="ri-key-2-line"></i>
            Reset Password
        </x-button>
    </div>
</x-card>

@push('scripts')
<script>
function togglePasswordVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (!input || !icon) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('ri-eye-off-line');
        icon.classList.add('ri-eye-line');
    } else {
        input.type = 'password';
        icon.classList.remove('ri-eye-line');
        icon.classList.add('ri-eye-off-line');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const pwd = document.getElementById('password');
    const pwdConfirm = document.getElementById('password_confirmation');
    const msg = document.getElementById('passwordMismatchMsg');
    const form = document.getElementById('formEditUser');

    function checkPasswordMatch() {
        if (!pwd || !pwdConfirm) return true;
        // Pada edit, jika keduanya kosong berarti tidak ganti password
        if (pwd.value.length === 0 && pwdConfirm.value.length === 0) {
            msg.classList.add('hidden');
            return true;
        }

        if (pwd.value !== pwdConfirm.value) {
            msg.classList.remove('hidden');
            return false;
        } else {
            msg.classList.add('hidden');
            return true;
        }
    }

    if (pwd && pwdConfirm) {
        pwd.addEventListener('input', checkPasswordMatch);
        pwdConfirm.addEventListener('input', checkPasswordMatch);
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            const passVal = pwd.value;
            const confirmVal = pwdConfirm.value;

            // Hanya cegat submit jika user berniat mengganti password tapi tidak cocok
            if ((passVal.length > 0 || confirmVal.length > 0) && passVal !== confirmVal) {
                e.preventDefault();
                checkPasswordMatch();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Password Tidak Cocok',
                        text: 'Konfirmasi password harus sama dengan password baru yang diinputkan!',
                        confirmButtonColor: '#4F46E5'
                    });
                } else {
                    alert('Konfirmasi password tidak cocok dengan password baru!');
                }
                pwdConfirm.focus();
            }
        });
    }

    // Handler reset password default
    const btnReset = document.getElementById('btnResetPassword');
    if (btnReset) {
        btnReset.addEventListener('click', function () {
            Swal.fire({
                title: 'Reset Password?',
                html: 'Password akan direset menjadi:<br><br><b>87654321</b>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Reset',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#4F46E5',
                cancelButtonColor: '#94A3B8'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('formResetPassword').submit();
                }
            });
        });
    }
});
</script>
@endpush

@endsection