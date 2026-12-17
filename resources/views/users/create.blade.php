@extends('layouts.app')

@section('title','Tambah User')

@section('content')

<x-page-header
    title="Tambah User"
    subtitle="Tambahkan akun pengguna baru"
>
    <x-slot:action>
        <a href="{{ url('/users') }}">
            <x-button color="gray">
                <i class="ri-arrow-left-line"></i>
                Kembali
            </x-button>
        </a>
    </x-slot:action>
</x-page-header>

@if ($errors->any())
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
    id="formUser"
    method="POST"
    action="{{ route('users.store') }}"
>
@csrf

<div class="grid grid-cols-2 gap-6">

    <x-select
        label="Cabang / Unit"
        name="branch_id"
        icon="ri-store-2-line"
        required
    >
        <option value="">-- Pilih Cabang --</option>
        @foreach($branches as $branch)
            <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                {{ $branch->name }} ({{ $branch->code }})
            </option>
        @endforeach
    </x-select>

    <x-input
        label="Nama Lengkap"
        name="name"
        :value="old('name')"
        icon="ri-user-line"
        required
    />

    <x-input
        label="Email"
        name="email"
        type="email"
        :value="old('email')"
        icon="ri-mail-line"
    />

    <x-select
        label="Role"
        name="role"
        icon="ri-shield-user-line"
        required
    >
        <option value="">-- Pilih Role --</option>
        @can('akses-developer')
        <option value="Admin" {{ old('role')=='Admin' ? 'selected' : '' }}>Admin</option>
        @endcan
        
        @can('akses-owner-admin')
        <option value="Owner" {{ old('role')=='Owner' ? 'selected' : '' }}>Owner</option>
        @endcan

        <option value="Supervisor" {{ old('role')=='Supervisor' ? 'selected' : '' }}>Supervisor</option>
        <option value="Kasir" {{ old('role')=='Kasir' ? 'selected' : '' }}>Kasir</option>
        <option value="Staff Barang" {{ old('role')=='Staff Barang' ? 'selected' : '' }}>Staff Barang</option>
        <option value="Staff Jasa" {{ old('role')=='Staff Jasa' ? 'selected' : '' }}>Staff Jasa</option>
    </x-select>

    {{-- Field Password dengan Eye Icon --}}
    <div class="relative">
        <x-input
            id="password"
            label="Password"
            name="password"
            type="password"
            icon="ri-lock-password-line"
            required
        />
        <button 
            type="button" 
            onclick="togglePasswordVisibility('password', 'eyeIconPassword')" 
            class="absolute right-3.5 top-9 text-slate-400 hover:text-slate-600 focus:outline-hidden cursor-pointer"
        >
            <i id="eyeIconPassword" class="ri-eye-off-line text-lg"></i>
        </button>
    </div>
    
    {{-- Field Konfirmasi Password dengan Eye Icon --}}
    <div class="relative">
        <x-input
            id="password_confirmation"
            label="Konfirmasi Password"
            name="password_confirmation"
            type="password"
            icon="ri-lock-check-line"
            required
        />
        <button 
            type="button" 
            onclick="togglePasswordVisibility('password_confirmation', 'eyeIconConfirm')" 
            class="absolute right-3.5 top-9 text-slate-400 hover:text-slate-600 focus:outline-hidden cursor-pointer"
        >
            <i id="eyeIconConfirm" class="ri-eye-off-line text-lg"></i>
        </button>
        <div id="passwordMismatchMsg" class="hidden text-xs text-rose-500 font-semibold mt-1">
            Konfirmasi password tidak cocok!
        </div>
    </div>

</div>

<div class="col-span-2 mt-4">
    <x-checkbox
        label="User Aktif"
        name="is_active"
        value="1"
        :checked="true"
    />
</div>

<div class="flex justify-end gap-3 mt-8">
    <a href="/users">
        <x-button color="gray">
            <i class="ri-close-line"></i>
            Batal
        </x-button>
    </a>
    <x-button
        type="submit"
        color="primary"
    >
        <i class="ri-save-line"></i>
        Simpan User
    </x-button>
</div>

</form>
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
    const form = document.getElementById('formUser');

    function checkPasswordMatch() {
        if (!pwd || !pwdConfirm) return true;
        if (pwdConfirm.value.length > 0 && pwd.value !== pwdConfirm.value) {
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

            if (passVal !== confirmVal) {
                e.preventDefault();
                checkPasswordMatch();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Password Tidak Sama',
                        text: 'Konfirmasi password harus sama persis dengan password yang dimasukkan!',
                        confirmButtonColor: '#4F46E5'
                    });
                } else {
                    alert('Konfirmasi password tidak cocok dengan password!');
                }
                pwdConfirm.focus();
            }
        });
    }
});
</script>
@endpush

@endsection