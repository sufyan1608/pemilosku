<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use LogicException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UserController extends Controller
{
    /* ============================================================
     |  INDEX
     ============================================================ */
    public function index(Request $request)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        $users = User::query();

        $users->when(!empty($request->search), function ($query) use ($request) {
            $query->where('name', 'LIKE', "%{$request->search}%")
                ->orWhere('username', 'LIKE', "%{$request->search}%")
                ->orWhere('class', 'LIKE', "%{$request->search}%");
        });

        $users = $users->latest('id')->paginate(36);

        $studentCount     = User::where('role_id', User::STUDENT)->count();
        $nonStudentCount  = User::whereIn('role_id', [User::TEACHER, User::STAFF])->count();

        return view('admin.users.index', compact('users', 'studentCount', 'nonStudentCount'));
    }

    /* ============================================================
     |  CREATE
     ============================================================ */
    public function create()
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        $roles = [
            User::STUDENT => 'Murid',
            User::TEACHER => 'Guru',
            User::STAFF   => 'Staff',
            User::ADMIN   => 'Administrator',
        ];

        return view('admin.users.create', compact('roles'));
    }

    /* ============================================================
     |  STORE
     ============================================================ */
    public function store(Request $request)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        $roleMin = User::ADMIN;
        $roleMax = User::STAFF;

        $credentials = $request->validate([
            'name'      => ['required', 'string'],
            'username'  => ['required', 'string', 'unique:users,username'],
            'role_id'   => ['required', 'numeric', "min:{$roleMin}", "max:{$roleMax}"],
            'password'  => ['nullable', 'string', 'min:4'],
            'class'     => ['nullable', 'string'],
        ]);

        if ((int) $credentials['role_id'] === User::STUDENT && empty($credentials['class'])) {
            return back()->withErrors(['class' => 'Kolom kelas wajib diisi untuk murid']);
        }

        $password = !empty($credentials['password'])
            ? $credentials['password']
            : match ((int) $credentials['role_id']) {
                User::ADMIN   => 'ADMIN' . $credentials['username'],
                User::STUDENT => 'MURID' . $credentials['username'],
                User::TEACHER => 'GURU' . $credentials['username'],
                User::STAFF   => 'STAFF' . $credentials['username'],
            };

        $credentials['password'] = bcrypt($password);

        User::create($credentials);

        return redirect(route('admin.users.index'))
            ->with(
                'success',
                "Berhasil menambah user.<br>
                Username: {$credentials['username']} <br>
                Password: {$password}"
            );
    }

    /* ============================================================
     |  EDIT
     ============================================================ */
    public function edit(User $user)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN || $user->role_id === User::SUPER_ADMIN, 404);

        $roles = [
            User::STUDENT => 'Murid',
            User::TEACHER => 'Guru',
            User::STAFF   => 'Staff',
            User::ADMIN   => 'Administrator',
        ];

        return view('admin.users.edit', compact('user', 'roles'));
    }

    /* ============================================================
     |  UPDATE
     ============================================================ */
    public function update(Request $request, User $user)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        $roleMin = User::ADMIN;
        $roleMax = User::STAFF;

        $data = $request->validate([
            'name'      => ['required', 'string'],
            'username'  => ['required', 'string'],
            'role_id'   => ['required', 'numeric', "min:{$roleMin}", "max:{$roleMax}"],
            'password'  => ['nullable', 'string', 'min:4'],
            'class'     => ['nullable', 'string'],
        ]);

        if ((int) $data['role_id'] === User::STUDENT && empty($data['class'])) {
            return back()->withErrors(['class' => 'Kolom kelas wajib diisi untuk murid']);
        }

        $password = !empty($data['password'])
            ? $data['password']
            : match ((int) $data['role_id']) {
                User::ADMIN   => 'ADMIN' . $data['username'],
                User::STUDENT => 'MURID' . $data['username'],
                User::TEACHER => 'GURU' . $data['username'],
                User::STAFF   => 'STAFF' . $data['username'],
            };

        $data['password'] = bcrypt($password);

        try {
            $user->update($data);
        } catch (Exception) {
            throw ValidationException::withMessages([
                'username' => 'Username ini sudah dipakai oleh user lain'
            ]);
        }

        return redirect(route('admin.users.index'))
            ->with(
                'success',
                "Berhasil mengedit user.<br>
                Username: {$data['username']} <br>
                Password: {$password}"
            );
    }

    /* ============================================================
     |  DELETE
     ============================================================ */
    public function destroy(User $user)
    {
        abort_if(
            auth()->user()->role_id !== User::SUPER_ADMIN ||
            $user->role_id === User::SUPER_ADMIN,
            404
        );

        try {
            $user->delete();
        } catch (LogicException) {
            return back()->withErrors('Pengguna tidak dapat dihapus karena sudah melakukan vote.', 'delete');
        }

        return redirect(route('admin.users.index'))->with('success', 'Berhasil menghapus user.');
    }

    /* ============================================================
     |  IMPORT CSV / EXCEL  (FIXED + NOTIF ERROR & SUKSES)
     ============================================================ */
    public function import(Request $request)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        $request->validate([
            'file' => ['required', 'mimes:csv,xlsx,xls']
        ]);

        try {
            $file = $request->file('file');
            $ext  = $file->getClientOriginalExtension();
            $rows = [];

            // === READ FILE ===
            if ($ext === 'csv') {
                $rows = array_map('str_getcsv', file($file));
            } else {
                $spreadsheet = IOFactory::load($file);
                $rows = $spreadsheet->getActiveSheet()->toArray();
            }

            if (empty($rows)) {
                return back()->with('error', 'File kosong atau tidak dapat dibaca.');
            }

            // HAPUS HEADER
            array_shift($rows);

            $count = 0;

            foreach ($rows as $r) {
                if (count($r) < 4) continue;

                [$name, $username, $role_id, $class] = $r;

                if (empty($username)) continue;

                if (User::where('username', $username)->exists()) continue;

                $password = match ((int) $role_id) {
                    User::ADMIN   => 'ADMIN' . $username,
                    User::STUDENT => 'MURID' . $username,
                    User::TEACHER => 'GURU' . $username,
                    User::STAFF   => 'STAFF' . $username,
                    default       => 'USER' . $username,
                };

                User::create([
                    'name'      => $name,
                    'username'  => $username,
                    'role_id'   => $role_id,
                    'class'     => $role_id == User::STUDENT ? $class : null,
                    'password'  => bcrypt($password),
                ]);

                $count++;
            }

            return back()->with('success', "Berhasil mengimport {$count} user.");

        } catch (Exception $e) {
            return back()->with('error', 'Gagal mengimport file: ' . $e->getMessage());
        }
    }
}
