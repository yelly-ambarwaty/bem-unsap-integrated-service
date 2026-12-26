<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SelfProfileController extends Controller
{
    /**
     * Render the authenticated user's read-only identity & editable display name form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user()->loadMissing('role');

        $viewName = $user->hasRole(RoleName::ADMIN)
            ? 'admin.profil-akun'
            : 'ormawa.profil-akun';

        return view($viewName, [
            'account' => $user,
        ]);
    }

    /**
     * Update only the authenticated user's display name (never role, status, email, or org).
     */
    public function update(Request $request): RedirectResponse
    {
        $request->merge([
            'nama_lengkap' => trim((string) $request->input('nama_lengkap', '')),
        ]);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:150'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap penanggung jawab wajib diisi.',
            'nama_lengkap.min' => 'Nama lengkap minimal 3 karakter.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 150 karakter.',
        ]);

        $user = $request->user();
        $user->update([
            'nama_lengkap' => $validated['nama_lengkap'],
        ]);

        return back()->with('status', 'Nama penanggung jawab akun berhasil diperbarui.');
    }

    /**
     * Update the authenticated user's own password after verifying the current password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.max' => 'Kata sandi baru maksimal 100 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $profileRoute = $user->loadMissing('role')->hasRole(RoleName::ADMIN)
            ? 'admin.profil.edit'
            : 'ormawa.profil.edit';

        return redirect()
            ->route($profileRoute)
            ->with('status', 'Kata sandi akun berhasil diperbarui.');
    }
}
