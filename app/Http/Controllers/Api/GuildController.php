<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GuildTreasury;
use App\Models\Quest;
use App\Models\User;
use App\Services\XpService;
use Illuminate\Http\Request;

class GuildController extends Controller
{
    public function __construct(private XpService $xpService) {}

    public function users(Request $request)
    {
        $users = User::with('stats')->paginate(20);
        return response()->json(['success' => true, 'data' => $users]);
    }

    public function updateXp(Request $request, User $user)
    {
        $data = $request->validate([
            'amount' => 'required|integer',
            'note'   => 'nullable|string',
        ]);
        $this->xpService->award($user, $data['amount'], 'admin_grant', null, $data['note'] ?? 'Admin adjustment');
        return response()->json(['success' => true, 'data' => $user->fresh(['stats'])]);
    }

    public function ban(Request $request, User $user)
    {
        $data = $request->validate(['reason' => 'nullable|string']);
        $user->tokens()->delete();
        $user->update(['email' => 'banned_' . $user->id . '@banned.verdant']);
        return response()->json(['success' => true, 'message' => 'User banned']);
    }

    public function removeQuest(Quest $quest)
    {
        $quest->update(['status' => 'abandoned', 'type' => 'solo']);
        return response()->json(['success' => true, 'message' => 'Quest removed from board']);
    }

    public function treasury(Request $request)
    {
        $treasury = GuildTreasury::latest('created_at')->paginate(20);
        return response()->json(['success' => true, 'data' => $treasury]);
    }

    public function config()
    {
        return response()->json(['success' => true, 'data' => ['base_xp' => XpService::BASE_XP, 'xp_per_level' => XpService::XP_PER_LEVEL]]);
    }
}
