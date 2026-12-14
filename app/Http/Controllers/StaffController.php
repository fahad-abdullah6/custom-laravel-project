<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index()
    {
        return DB::table('users')->select('id', 'name', 'email', 'role', 'active')->orderBy('id')->get();
    }
    public function save(Request $request, ?int $id = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:200', Rule::unique('users')->ignore($id)],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:12', 'max:200'],
            'role' => 'required|in:owner,manager,viewer',
            'active' => 'required|boolean',
        ]);
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        DB::transaction(function () use ($id, $data, $request) {
            DB::table('users')->where('role', 'owner')->orderBy('id')->lockForUpdate()->get();
            if ($id) {
                $user = DB::table('users')->where('id', $id)->first();
                abort_unless($user, 404);
                abort_if($request->user()->id === $id && (!$data['active'] || $data['role'] !== 'owner'), 422, 'Keep your own owner access enabled.');
                abort_if($user->role === 'owner' && (!$data['active'] || $data['role'] !== 'owner') &&
                    !DB::table('users')->where('role', 'owner')->where('active', true)->where('id', '!=', $id)->exists(), 422, 'Keep at least one active owner.');
                DB::table('users')->where('id', $id)->update($data + ['updated_at' => now()]);
            } else {
                DB::table('users')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
            }
        });
        return response()->json(['message' => 'Staff account saved.']);
    }
}
