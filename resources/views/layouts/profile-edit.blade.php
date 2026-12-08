@extends('layouts.blade-layout')

@section('content')
<div class="max-w-2xl mx-auto py-4 px-2 sm:px-0 space-y-6">

    <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Personal Information</h1>
        <p class="text-xs text-slate-500 mt-1">Update your profile photo, name, email, or password.</p>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold px-4 py-3 rounded-xl">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold px-4 py-3 rounded-xl space-y-1">
            @foreach($errors->all() as $error)
                <p>• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data"
        class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
        @csrf

        <!-- Profile Photo & Role Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-5">
            <div class="flex items-center gap-4">
                @if($user->profile_photo_path)
                    <img id="profilePhotoPreview" src="{{ asset('storage/' . $user->profile_photo_path) }}" alt="{{ $user->name }}"
                        class="w-14 h-14 rounded-full object-cover border border-slate-200">
                @else
                    <div id="profilePhotoInitial"
                        class="w-14 h-14 rounded-full bg-[#165334] text-white font-extrabold text-base flex items-center justify-center uppercase">
                        {{ substr($user->name ?? 'A', 0, 1) }}
                    </div>
                    <img id="profilePhotoPreview" src="" alt="{{ $user->name }}"
                        class="hidden w-14 h-14 rounded-full object-cover border border-slate-200">
                @endif

                <div>
                    <label class="inline-block px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold rounded-xl cursor-pointer transition">
                        Change Photo
                        <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="hidden"
                            onchange="previewProfilePhoto(this)">
                    </label>
                    <p class="text-[10px] text-slate-400 mt-1">JPG, PNG, or WEBP (Max 2MB)</p>
                </div>
            </div>

            <span class="self-start sm:self-center px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-emerald-100 text-emerald-800">
                {{ ($user->role ?? 'Admin') === 'Admin' ? 'Owner / Admin' : $user->role }}
            </span>
        </div>

        <!-- Name & Email -->
        <div class="space-y-4">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Full Name</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:outline-none focus:border-[#165334]">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:outline-none focus:border-[#165334]">
            </div>
        </div>

        <!-- Optional Password Change -->
        <div class="border-t border-slate-100 pt-4 space-y-4">
            <p class="text-xs font-extrabold text-slate-800">Change Password <span class="text-[11px] font-normal text-slate-400">(Leave blank to keep current password)</span></p>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Current Password</label>
                <input type="password" name="current_password" autocomplete="current-password"
                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:outline-none focus:border-[#165334]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">New Password</label>
                    <input type="password" name="new_password" autocomplete="new-password"
                        class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:outline-none focus:border-[#165334]">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Confirm New Password</label>
                    <input type="password" name="new_password_confirmation" autocomplete="new-password"
                        class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:outline-none focus:border-[#165334]">
                </div>
            </div>
        </div>

        <div class="pt-2 flex justify-end">
            <button type="submit"
                style="background-color: #165334; color: #ffffff;"
                class="px-6 py-3 rounded-xl text-xs font-bold uppercase tracking-wider shadow-sm hover:opacity-95 cursor-pointer">
                Save Changes
            </button>
        </div>
    </form>
</div>

<script>
    function previewProfilePhoto(input) {
        if (!input.files || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.getElementById('profilePhotoPreview');
            const initial = document.getElementById('profilePhotoInitial');
            if (img) {
                img.src = e.target.result;
                img.classList.remove('hidden');
            }
            if (initial) initial.classList.add('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
</script>
@endsection
