<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuildTreasury;
use App\Models\Quest;
use App\Models\User;
use App\Models\XpTransaction;
use App\Services\XpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function showLogin()
    {
        return auth()->check() && auth()->user()->hasRole('admin')
            ? redirect()->route('admin.dashboard')
            : view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($data)) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->withInput();
        }

        if (!auth()->user()->hasRole('admin')) {
            Auth::logout();
            return back()->withErrors(['email' => 'You do not have admin access.']);
        }

        $request->session()->regenerate();
        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }

    public function dashboard()
    {
        $stats = [
            'total_users'       => User::count(),
            'active_quests'     => Quest::where('status', 'active')->count(),
            'board_quests'      => Quest::where('type', 'board')->where('status', 'active')->count(),
            'xp_today'          => XpTransaction::whereDate('created_at', today())->sum('amount'),
            'banned_users'      => User::where('email', 'like', 'banned_%@banned.verdant')->count(),
            'treasury_total'    => GuildTreasury::sum('xp_amount'),
        ];

        $recentUsers = User::latest()->limit(5)->get();
        $recentXp    = XpTransaction::with('user')->latest()->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'recentUsers', 'recentXp'));
    }

    public function users(Request $request)
    {
        $query = User::with('stats');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(20)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    public function showUser(User $user)
    {
        $user->load('stats', 'characterClass');
        $xpHistory = XpTransaction::where('user_id', $user->id)->latest()->limit(20)->get();
        return view('admin.users.show', compact('user', 'xpHistory'));
    }

    public function adjustXp(Request $request, User $user, XpService $xpService)
    {
        $data = $request->validate([
            'amount' => 'required|integer|between:-100000,100000',
            'note'   => 'nullable|string|max:200',
        ]);

        $xpService->award($user, $data['amount'], 'admin_grant', null, $data['note'] ?? 'Admin adjustment');
        return back()->with('success', "XP adjusted by {$data['amount']} for {$user->username}.");
    }

    public function banUser(User $user)
    {
        if ($user->hasRole('admin')) {
            return back()->with('error', 'Cannot ban another admin.');
        }
        $user->tokens()->delete();
        $user->update(['email' => 'banned_' . $user->id . '@banned.verdant']);
        return redirect()->route('admin.users')->with('success', "User #{$user->id} has been banned.");
    }

    public function quests(Request $request)
    {
        $query = Quest::with('creator', 'category')
            ->where('type', 'board');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        } else {
            $query->where('status', 'active');
        }

        $quests = $query->latest()->paginate(20)->withQueryString();
        return view('admin.quests', compact('quests'));
    }

    public function removeQuest(Quest $quest)
    {
        $quest->update(['status' => 'abandoned', 'type' => 'solo']);
        return back()->with('success', "Quest \"{$quest->title}\" removed from board.");
    }

    public function treasury(Request $request)
    {
        $entries = GuildTreasury::with('questAssignment.quest')
            ->latest()
            ->paginate(25);
        $total = GuildTreasury::sum('xp_amount');
        return view('admin.treasury', compact('entries', 'total'));
    }
}
