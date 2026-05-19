<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserStat;
use App\Services\StreakService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(private StreakService $streakService) {}

    public function register(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|min:3|max:30|unique:users|alpha_dash',
            'email'    => 'required|email|unique:users',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'username' => $data['username'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        UserStat::create(['user_id' => $user->id]);
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['success' => true, 'data' => ['user' => $user, 'token' => $token]], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['success' => false, 'message' => 'Invalid credentials'], 401);
        }

        $this->streakService->update($user);
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['success' => true, 'data' => ['user' => $user->load(['characterClass', 'stats']), 'token' => $token]]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['success' => true, 'message' => 'Logged out']);
    }

    public function me(Request $request)
    {
        return response()->json(['success' => true, 'data' => $request->user()->load(['characterClass', 'stats'])]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'username'           => "sometimes|string|min:3|max:30|unique:users,username,{$user->id}|alpha_dash",
            'avatar'             => 'sometimes|image|mimes:jpeg,png,jpg,webp|max:2048',
            'class_id'           => 'sometimes|nullable|exists:classes,id',
            'profile_visibility' => 'sometimes|in:private,public',
            'store_gps_server'   => 'sometimes|boolean',
        ]);

        if ($request->hasFile('avatar')) {
            // Delete old avatar file if exists
            if ($user->avatar_url) {
                $oldPath = str_replace('/storage/', '', parse_url($user->avatar_url, PHP_URL_PATH));
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('avatar')->store('avatars', 'public');
            $data['avatar_url'] = Storage::url($path);
        }

        unset($data['avatar']);
        $user->update($data);
        return response()->json(['success' => true, 'data' => $user->load(['characterClass', 'stats'])]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password'  => 'required|string',
            'password'          => ['required', 'confirmed', Password::min(8)],
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['success' => false, 'message' => 'Incorrect current password.'], 422);
        }

        $user->update(['password' => Hash::make($request->password)]);
        return response()->json(['success' => true, 'message' => 'Password updated.']);
    }

    public function deleteAccount(Request $request)
    {
        $request->validate(['password' => 'required|string']);
        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['success' => false, 'message' => 'Incorrect password'], 403);
        }

        $user->update([
            'username'   => 'deleted_' . $user->id,
            'email'      => 'deleted_' . $user->id . '@deleted.verdant',
            'avatar_url' => null,
        ]);
        $user->tokens()->delete();

        return response()->json(['success' => true, 'message' => 'Account deleted']);
    }

    public function dataExport(Request $request)
    {
        $user = $request->user()->load(['stats', 'characterClass', 'xpTransactions', 'questAssignments.quest']);
        return response()->json(['success' => true, 'data' => $user]);
    }

    public function searchUsers(Request $request)
    {
        $q = trim($request->query('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['success' => true, 'data' => []]);
        }
        $users = User::where('username', 'like', "%{$q}%")
            ->where('id', '!=', $request->user()->id)
            ->select(['id', 'username', 'level'])
            ->orderBy('username')
            ->limit(10)
            ->get();
        return response()->json(['success' => true, 'data' => $users]);
    }
}
