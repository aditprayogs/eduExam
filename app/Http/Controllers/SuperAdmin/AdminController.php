<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    /**
     * Daftar semua admin
     */
    public function index(Request $request)
    {
        $query = User::where('role', 'admin')->withCount('exams');

        // Filter pencarian
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('institution', 'like', "%{$search}%");
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $admins = $query->latest()->paginate(15)->withQueryString();

        return view('superadmin.admins.index', compact('admins'));
    }

    /**
     * Form buat admin baru
     */
    public function create()
    {
        return view('superadmin.admins.create');
    }

    /**
     * Simpan admin baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'email', 'unique:users,email'],
            'institution' => ['nullable', 'string', 'max:255'],
            'password'    => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ], [
            'name.required'        => 'Nama wajib diisi.',
            'email.required'       => 'Email wajib diisi.',
            'email.email'          => 'Format email tidak valid.',
            'email.unique'         => 'Email sudah terdaftar.',
            'password.required'    => 'Password wajib diisi.',
            'password.confirmed'   => 'Konfirmasi password tidak cocok.',
            'password.min'         => 'Password minimal 8 karakter.',
        ]);

        $admin = User::create([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'institution' => $validated['institution'] ?? null,
            'password'    => Hash::make($validated['password']),
            'role'        => 'admin',
            'is_active'   => true,
        ]);

        AuditLog::record('create_admin', $admin, [], [
            'name'  => $admin->name,
            'email' => $admin->email,
        ]);

        return redirect()
            ->route('superadmin.admins.index')
            ->with('success', "Akun admin '{$admin->name}' berhasil dibuat.");
    }

    /**
     * Detail admin + statistik ujian
     */
    public function show(User $admin)
    {
        $this->authorizeAdmin($admin);

        $admin->loadCount('exams');

        $exams = Exam::where('admin_id', $admin->id)
            ->withCount(['participants', 'participants as ongoing_count' => function ($q) {
                $q->where('status', 'ongoing');
            }])
            ->latest()
            ->paginate(10);

        $stats = [
            'total_exams'        => $admin->exams()->count(),
            'active_exams'       => $admin->exams()->where('status', 'active')->count(),
            'total_participants' => \App\Models\Participant::whereHas('exam', fn($q) => $q->where('admin_id', $admin->id))->count(),
        ];

        return view('superadmin.admins.show', compact('admin', 'exams', 'stats'));
    }

    /**
     * Form edit admin
     */
    public function edit(User $admin)
    {
        $this->authorizeAdmin($admin);
        return view('superadmin.admins.edit', compact('admin'));
    }

    /**
     * Update data admin
     */
    public function update(Request $request, User $admin)
    {
        $this->authorizeAdmin($admin);

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'email', Rule::unique('users')->ignore($admin->id)],
            'institution' => ['nullable', 'string', 'max:255'],
            'password'    => ['nullable', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ], [
            'name.required'      => 'Nama wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.unique'       => 'Email sudah digunakan akun lain.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $oldValues = ['name' => $admin->name, 'email' => $admin->email];

        $admin->update([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'institution' => $validated['institution'] ?? null,
        ]);

        if (!empty($validated['password'])) {
            $admin->update(['password' => Hash::make($validated['password'])]);
        }

        AuditLog::record('update_admin', $admin, $oldValues, [
            'name'  => $admin->name,
            'email' => $admin->email,
        ]);

        return redirect()
            ->route('superadmin.admins.show', $admin)
            ->with('success', 'Data admin berhasil diperbarui.');
    }

    /**
     * Toggle aktif/nonaktif admin
     */
    public function toggleStatus(User $admin)
    {
        $this->authorizeAdmin($admin);

        $oldStatus = $admin->is_active;
        $admin->update(['is_active' => !$admin->is_active]);

        $action = $admin->is_active ? 'activate_admin' : 'deactivate_admin';
        AuditLog::record($action, $admin, ['is_active' => $oldStatus], ['is_active' => $admin->is_active]);

        $status = $admin->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun admin '{$admin->name}' berhasil {$status}.");
    }

    /**
     * Hapus admin (soft delete)
     */
    public function destroy(User $admin)
    {
        $this->authorizeAdmin($admin);

        // Cegah hapus admin yang masih punya ujian aktif
        $activeExams = $admin->exams()->where('status', 'active')->count();
        if ($activeExams > 0) {
            return back()->with('error', "Admin '{$admin->name}' masih memiliki {$activeExams} ujian aktif. Nonaktifkan ujian terlebih dahulu.");
        }

        AuditLog::record('delete_admin', $admin, [
            'name'  => $admin->name,
            'email' => $admin->email,
        ]);

        $name = $admin->name;
        $admin->delete();

        return redirect()
            ->route('superadmin.admins.index')
            ->with('success', "Akun admin '{$name}' berhasil dihapus.");
    }

    /**
     * Reset password admin (generate password acak & kirim email — opsional)
     */
    public function resetPassword(User $admin)
    {
        $this->authorizeAdmin($admin);

        $newPassword = \Illuminate\Support\Str::random(12);
        $admin->update(['password' => Hash::make($newPassword)]);

        AuditLog::record('reset_password_admin', $admin);

        // Di production: kirim email dengan password baru
        // Mail::to($admin->email)->send(new AdminPasswordReset($newPassword));

        return back()->with('success', "Password admin '{$admin->name}' berhasil direset. Password baru: <strong>{$newPassword}</strong>");
    }

    // ── Private helper ────────────────────────────────────────────────────────

    /**
     * Pastikan user yang diakses adalah admin (bukan super_admin)
     */
    private function authorizeAdmin(User $user): void
    {
        if ($user->role !== 'admin') {
            abort(403, 'Target bukan akun admin.');
        }
    }
}