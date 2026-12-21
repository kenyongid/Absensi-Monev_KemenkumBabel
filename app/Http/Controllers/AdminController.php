<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Employee;
use App\Models\Role;
use App\Models\OutsourcingCompany;
use App\Support\EmployeeAccountDeletion;
use App\Support\OutsourcingHistory;
use App\Support\SupervisorApproval;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            if (auth()->check() && auth()->user()->role === 'admin') {
                return $next($request);
            }

            abort(403, 'Akses ditolak: Menu manajemen SDM hanya dapat diakses oleh Administrator Utama.');
        });
    }

    // AWAL Daftar dan pembuatan akun pegawai
    // Peran sistem, divisi, dan perusahaan disimpan sebagai pengaturan terpisah.
    public function index(Request $request)
    {
        // // Periksa apakah pengguna adalah admin
        // $user = auth()->user(); // Mendapatkan pengguna yang sedang login
        // if ($user->role !== 'admin') {
        //   abort(403, 'Anda tidak memiliki akses ke halaman ini.'); // Forbidden
        // }

        // Ambil query untuk search dan filter
        $search = $request->input('search');
        $roleFilter = $request->input('role');
        $searchAccount = fn ($query) => $query->where('name', 'LIKE', '%' . $search . '%')
            ->orWhere('email', 'LIKE', '%' . $search . '%')
            ->orWhere('username', 'LIKE', '%' . $search . '%');

        // Query employees melalui relasi
        $query = Employee::with(['user', 'role', 'outsourcingCompany']);

        // Filter berdasarkan search
        if (!empty($search)) {
            $query->whereHas('user', $searchAccount);
        }

        // Filter berdasarkan role (opsional)
        if (!empty($roleFilter)) {
            $query->where('role_id', $roleFilter);
        }

        $employees = $query->paginate(15);
        $accountsWithoutProfile = empty($roleFilter) ? User::whereDoesntHave('employee')
            ->when($search, fn ($query) => $query->where($searchAccount))
            ->orderBy('name')->paginate(15, ['id', 'name', 'username', 'email', 'role', 'disabled_at'], 'accounts_page')
            ->withQueryString() : null;

        // Ambil semua role
        $roles = Role::whereIn('name', Role::DIVISIONS)->orderBy('name')->get();
        return view('admin.index', [
          "title" => "Admin",
          "active" => "admin",
          "roles" => $roles,
          "employees" => $employees,
          "accountsWithoutProfile" => $accountsWithoutProfile,
          "search" => $search,
          "roleFilter" => $roleFilter,
        ]);
    }

    public function create()
    {
        // // Periksa apakah pengguna adalah admin
        // $user = auth()->user(); // Mendapatkan pengguna yang sedang login
        // if ($user->role !== 'admin') {
        //   abort(403, 'Anda tidak memiliki akses ke halaman ini.'); // Forbidden
        // }

        $roles = Role::whereIn('name', Role::DIVISIONS)->orderBy('name')->get();
        return view('admin.create', [
          "title" => "Create User",
          "active" => "admin",
          "roles" => $roles,
          "outsourcingCompanies" => OutsourcingCompany::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request)
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
        try {
            $validated = $request->validate([
              'name' => 'required|string|max:255',
              'username' => ['required', 'string', User::USERNAME_RULE, 'unique:users,username'],
              'email' => 'required|email|unique:users,email',
              'password' => 'required|min:8|confirmed',
              'role_id' => ['nullable', Rule::requiredIf($request->input('system_role') !== 'outsourcing'), Rule::exists('roles', 'id')->whereIn('name', Role::DIVISIONS)],
              'system_role' => 'nullable|in:admin,supervisor,outsourcing,user',
              'status' => ['nullable', Rule::in(Employee::getStatuses())],
              'outsourcing_company' => [
                  Rule::requiredIf($request->input('status') === Employee::OUTSOURCING_STATUS || $request->input('system_role') === 'outsourcing'),
                  'nullable', 'string', 'max:120',
              ],
            ], [
              'outsourcing_company.required' => 'Perusahaan Outsourcing wajib diisi untuk pegawai atau pemantau Outsourcing.',
            ]);

            DB::transaction(function () use ($validated) {
                $role = $validated['system_role'] ?? 'user';
                $status = $validated['status'] ?? null;
                $company = $role === 'outsourcing' || $status === Employee::OUTSOURCING_STATUS || !array_key_exists('status', $validated)
                    ? ($validated['outsourcing_company'] ?? null)
                    : null;
                $user = User::create([
                    'name' => $validated['name'],
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => $role,
                ]);

                $profile = Employee::create([
                    'user_id' => $user->id,
                    'role_id' => $validated['role_id'] ?? null,
                    'work_email' => $validated['email'],
                    'status' => $status === Employee::OUTSOURCING_STATUS ? null : $status,
                    'outsourcing_company_id' => $this->outsourcingCompanyId($company),
                ]);
                if ($profile->outsourcing_company_id && $user->role === 'user') {
                    OutsourcingHistory::change($user, $profile->outsourcing_company_id);
                }
            });

            return redirect()->route('admin.index')->with('success', 'Akun SDM berhasil dibuat!');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->withInput($request->except(['password', 'password_confirmation']))->withErrors($e->validator);
        } catch (\Exception $e) {
            report($e);
            return redirect()->back()->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Akun pegawai gagal dibuat.');
        }
    }
    // AKHIR Daftar dan pembuatan akun pegawai

    // AWAL Edit akun, profil, dan perusahaan
    // Cabut akses lama dalam transaksi bila hak atau kredensial berubah.
    public function edit($id)
    {
        $employee = Employee::with(['user', 'role', 'outsourcingCompany'])->findOrFail($id);
        $roles = Role::whereIn('name', Role::DIVISIONS)->orderBy('name')->get();
        $statuses = Employee::getStatuses();

        return view('admin.edit', [
          'title' => 'Edit Employee',
          'active' => 'admin',
          'employee' => $employee,
          'roles' => $roles,
          'statuses' => $statuses,
          'signatureImage' => $employee->user?->role === 'supervisor'
              ? SupervisorApproval::signatureImage($employee->user->supervisor_signature_path)
              : null,
          'outsourcingCompanies' => OutsourcingCompany::orderBy('name')->pluck('name'),
        ]);
    }

    public function update(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
        $role = $request->input('system_role') ?? $employee->user?->role;
        $needsCompany = $request->input('status') === Employee::OUTSOURCING_STATUS || $role === 'outsourcing';

        $validated = $request->validate([
          'name' => 'nullable|string|max:255',
          'username' => ['sometimes', 'required', 'string', User::USERNAME_RULE, Rule::unique('users')->ignore($employee->user_id)],
          'system_role' => 'nullable|in:admin,supervisor,outsourcing,user',
          'reactivate' => 'sometimes|accepted',
          'role_id' => ['nullable', Rule::exists('roles', 'id')->whereIn('name', Role::DIVISIONS)],
          'password' => 'nullable|min:8|confirmed',
          'work_email' => [
              'sometimes', $employee->user_id ? 'required' : 'nullable', 'email', 'max:255',
              Rule::unique('employees', 'work_email')->ignore($employee->id),
              Rule::unique('users', 'email')->ignore($employee->user_id),
          ],
          'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
          'signature' => [
              Rule::prohibitedIf($role !== 'supervisor' || !$employee->user_id),
              'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:max_width=2400,max_height=1600',
          ],
          'nik' => 'nullable|string|max:255|unique:employees,nik,' . $employee->id,
          'status' => ['nullable', Rule::in(Employee::getStatuses())],
          'outsourcing_company' => [
              Rule::requiredIf($needsCompany && ($request->has('outsourcing_company') || !$employee->outsourcing_company_id)),
              'nullable', 'string', 'max:120',
          ],
          'birth_date' => 'nullable|date',
          'phone_number' => 'nullable|string|max:15',
          'telegram_link' => 'nullable|string|max:1000',
          'address' => 'nullable|string|max:255',
          'join_date' => 'nullable|date',
          'education' => 'nullable|string|max:255',
        ], [
          'work_email.required' => 'Email akun wajib diisi.',
          'outsourcing_company.required' => 'Perusahaan Outsourcing wajib diisi untuk pegawai atau pemantau Outsourcing.',
          'username.regex' => 'Gunakan 3–40 karakter dengan huruf, angka, titik, garis bawah, atau tanda hubung.',
          'username.unique' => 'Username sudah digunakan.',
          'work_email.unique' => 'Email ini sudah digunakan oleh akun atau profil pegawai lain.',
          'photo.uploaded' => 'Foto gagal diunggah. Pilih file JPG, PNG, atau WebP hingga 5 MB.',
          'photo.image' => 'Pilih file foto yang valid.',
          'photo.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
          'photo.max' => 'Ukuran foto maksimal 5 MB.',
          'signature.prohibited' => 'Tanda tangan hanya dapat diunggah untuk akun Supervisor.',
          'signature.max' => 'Gambar tanda tangan maksimal 1 MB.',
          'signature.dimensions' => 'Dimensi maksimal tanda tangan adalah 2400 × 1600 piksel.',
        ]);

        $userUpdates = array_filter([
            'name' => $validated['name'] ?? null,
            'username' => $validated['username'] ?? null,
            'email' => $validated['work_email'] ?? null,
            'role' => $validated['system_role'] ?? null,
            'password' => isset($validated['password']) ? Hash::make($validated['password']) : null,
        ], fn ($value) => $value !== null);

        $newPhoto = null;
        $newSignature = null;
        unset($validated['signature']);

        // AWAL Simpan unggahan dan perubahan profil dalam satu alur
        try {
            if ($request->hasFile('photo')) {
                $newPhoto = $request->file('photo')->store('users-image', 'employee-files');
                if (!$newPhoto) {
                    throw ValidationException::withMessages(['photo' => 'Foto gagal ditulis ke penyimpanan.']);
                }
                $validated['photo'] = $newPhoto;
            }
            if ($request->hasFile('signature')) {
                $newSignature = $request->file('signature')->store('supervisor-signatures', 'employee-files');
                if (!$newSignature) {
                    throw ValidationException::withMessages(['signature' => 'Tanda tangan gagal disimpan. Silakan coba lagi.']);
                }
            }

            $previousPhoto = DB::transaction(function () use ($employee, $validated, $userUpdates, $role, $newSignature) {
                $account = $employee->user()->lockForUpdate()->first();
                $current = Employee::lockForUpdate()->findOrFail($employee->id);
                $previousPhoto = $current->photo;
                if (($validated['status'] ?? null) === Employee::OUTSOURCING_STATUS) {
                    unset($validated['status']);
                } elseif ($role !== 'outsourcing' && array_key_exists('status', $validated)) {
                    $validated['outsourcing_company'] = null;
                }
                if (array_key_exists('outsourcing_company', $validated)) {
                    $validated['outsourcing_company_id'] = $this->outsourcingCompanyId($validated['outsourcing_company']);
                    unset($validated['outsourcing_company']);
                }
                if ($newSignature && (!$account || ($userUpdates['role'] ?? $account->role) !== 'supervisor')) {
                    throw ValidationException::withMessages(['signature' => 'Tanda tangan hanya dapat diunggah untuk akun Supervisor.']);
                }
                $current->update($validated);
                if ($account) {
                    $account->fill($userUpdates);
                    if ($newSignature) {
                        // Dokumen yang sudah disetujui tetap menggunakan versi sebelumnya.
                        $account->forceFill(['supervisor_signature_path' => $newSignature]);
                    }
                    $accessChanged = $account->isDirty(['role', 'email', 'password'])
                        || $current->wasChanged('outsourcing_company_id');
                    if ($account->isDirty('email')) {
                        $account->email_verified_at = null;
                    }
                    if (!empty($validated['reactivate']) && $account->disabled_at) {
                        $account->disabled_at = null;
                        $accessChanged = true;
                        \Illuminate\Support\Facades\Log::notice('account.reactivated', ['actor_id' => auth()->id(), 'user_id' => $account->id]);
                    }
                    if ($accessChanged) {
                        $account->forceFill([
                            'access_version' => \Illuminate\Support\Str::random(40),
                            'remember_token' => \Illuminate\Support\Str::random(60),
                        ]);
                        $account->tokens()->delete();
                    }
                    $account->save();
                    if ($current->wasChanged('outsourcing_company_id') || $account->wasChanged('role')) {
                        OutsourcingHistory::change($account, $current->outsourcing_company_id);
                    }
                }

                return $previousPhoto;
            });
        } catch (\Throwable $e) {
            $newFiles = array_filter([$newPhoto, $newSignature]);
            if ($newFiles) {
                Storage::disk('employee-files')->delete($newFiles);
            }
            throw $e;
        }

        if ($newPhoto && $previousPhoto && $previousPhoto !== $newPhoto) {
            Storage::disk('employee-files')->delete($previousPhoto);
        }
        if ($newSignature) {
            \Illuminate\Support\Facades\Log::notice('supervisor.signature_updated', [
                'actor_id' => $request->user()->id, 'supervisor_id' => $employee->user_id,
            ]);
        }
        // AKHIR Simpan unggahan dan perubahan profil dalam satu alur

        return redirect()->route('admin.index')->with('success', 'Data pegawai berhasil diperbarui.');
    }

    private function outsourcingCompanyId(?string $name): ?int
    {
        $name = preg_replace('/\s+/u', ' ', trim($name ?? ''));
        return $name ? OutsourcingCompany::firstOrCreate(['name' => $name])->id : null;
    }
    // AKHIR Edit akun, profil, dan perusahaan

    // AWAL Nonaktifkan akun
    // Pertahankan arsip dan cabut token lama.
    public function destroy($id)
    {
        try {
            $account = Employee::findOrFail($id)->user;
            abort_unless($account && $account->role !== 'admin', 403);
            DB::transaction(function () use ($account) {
                $current = User::lockForUpdate()->findOrFail($account->id);
                abort_if($current->role === 'admin', 403);
                $current->forceFill([
                    'disabled_at' => now(),
                    'access_version' => \Illuminate\Support\Str::random(40),
                    'remember_token' => \Illuminate\Support\Str::random(60),
                ])->save();
                $current->tokens()->delete();
            });
            \Illuminate\Support\Facades\Log::notice('account.disabled', ['actor_id' => auth()->id(), 'user_id' => $account->id]);

            return response()->json(['success' => true]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Exception $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'Akun pegawai gagal dinonaktifkan.'], 500);
        }
    }
    // AKHIR Nonaktifkan akun

    // AWAL Hapus permanen akun dengan atau tanpa profil pegawai
    public function destroyPermanently(Request $request, Employee $employee, EmployeeAccountDeletion $deletion)
    {
        abort_unless($employee->user_id, 404);

        return $this->deleteAccount($request, (int) $employee->user_id, $deletion);
    }

    public function destroyAccountPermanently(Request $request, User $account, EmployeeAccountDeletion $deletion)
    {
        return $this->deleteAccount($request, $account->id, $deletion);
    }

    private function deleteAccount(Request $request, int $accountId, EmployeeAccountDeletion $deletion)
    {
        $validated = $request->validate([
            'username_confirmation' => ['required', 'string', 'max:40'],
        ], ['username_confirmation.required' => 'Ketik username akun untuk mengonfirmasi penghapusan.']);

        try {
            $filesRemoved = $deletion->delete($accountId, $validated['username_confirmation'], $request->user()->id);
        } catch (QueryException $exception) {
            report($exception);
            notify()->error('Akun gagal dihapus. Periksa apakah masih ada arsip terkait atau coba lagi.');

            return back();
        }

        if ($filesRemoved) {
            notify()->success('Akun dan data miliknya berhasil dihapus permanen.');
        } else {
            notify()->warning('Akun sudah dihapus. Sebagian berkas privat masih perlu dibersihkan dari penyimpanan.');
        }

        return redirect()->route('admin.index');
    }
    // AKHIR Hapus permanen akun dengan atau tanpa profil pegawai
}
