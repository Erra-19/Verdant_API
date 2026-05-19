<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\PartyMember;
use App\Models\Quest;
use App\Models\QuestAssignment;
use App\Models\QuestNotification;
use App\Models\User;
use Illuminate\Http\Request;

class PartyController extends Controller
{

    public function index(Request $request)
    {
        $membership = $request->user()
            ->partyMemberships()
            ->where("status", "active")
            ->whereHas("party", fn($q) => $q->where("status", "!=", "disbanded"))
            ->with("party.members.user")
            ->latest()
            ->first();

        if (!$membership) {
            return response()->json(["success" => true, "data" => null]);
        }

        return response()->json(["success" => true, "data" => $membership->party->load("activeMembers.user")]);
    }

    public function invites(Request $request)
    {
        $invites = PartyMember::where('user_id', $request->user()->id)
            ->where('status', 'invited')
            ->with(['party.leader:id,username'])
            ->get()
            ->map(fn($m) => [
                'party_id'     => $m->party_id,
                'party_name'   => $m->party->name,
                'leader'       => $m->party->leader?->only(['id', 'username']),
                'member_count' => $m->party->activeMembers()->count(),
            ]);

        return response()->json(['success' => true, 'data' => $invites]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:50']);

        $party = Party::create(['name' => $data['name'], 'leader_id' => $request->user()->id, 'status' => 'forming']);
        PartyMember::create(['party_id' => $party->id, 'user_id' => $request->user()->id, 'status' => 'active', 'joined_at' => now()]);

        return response()->json(['success' => true, 'data' => $party->load('activeMembers.user')], 201);
    }

    public function update(Request $request, Party $party)
    {
        $this->requireLeader($request->user(), $party);
        $data = $request->validate(['name' => 'required|string|max:50']);
        $party->update(['name' => $data['name']]);
        return response()->json(['success' => true, 'data' => $party]);
    }

    public function show(Request $request, Party $party)
    {
        $this->requireMember($request->user(), $party);
        return response()->json(['success' => true, 'data' => $party->load(['activeMembers.user', 'quests.category'])]);
    }

    public function destroy(Request $request, Party $party)
    {
        $this->requireLeader($request->user(), $party);
        if ($party->quests()->where('status', 'active')->exists()) {
            return response()->json(['success' => false, 'message' => 'Cannot disband with active quest'], 422);
        }
        $party->update(['status' => 'disbanded']);
        return response()->json(['success' => true, 'message' => 'Party disbanded']);
    }

    public function invite(Request $request, Party $party)
    {
        $this->requireLeader($request->user(), $party);
        $data = $request->validate(['username' => 'required|string']);

        $target = User::where('username', $data['username'])->first();
        if (!$target) return response()->json(['success' => false, 'message' => 'User not found'], 404);
        if ($party->members()->where('user_id', $target->id)->exists()) {
            return response()->json(['success' => false, 'message' => 'Already in party or invited'], 422);
        }
        if ($party->activeMembers()->count() >= $party->max_members) {
            return response()->json(['success' => false, 'message' => 'Party is full'], 422);
        }

        PartyMember::create(['party_id' => $party->id, 'user_id' => $target->id, 'status' => 'invited']);

        try {
            QuestNotification::create([
                'user_id'    => $target->id,
                'type'       => 'party_invite',
                'party_id'   => $party->id,
                'party_name' => $party->name,
            ]);
        } catch (\Throwable) {}

        return response()->json(['success' => true, 'message' => 'Invite sent']);
    }

    public function acceptInvite(Request $request, Party $party)
    {
        $member = $party->members()->where('user_id', $request->user()->id)->where('status', 'invited')->first();
        if (!$member) return response()->json(['success' => false, 'message' => 'No pending invite'], 404);
        $member->update(['status' => 'active', 'joined_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Joined party']);
    }

    public function declineInvite(Request $request, Party $party)
    {
        $member = $party->members()->where('user_id', $request->user()->id)->where('status', 'invited')->first();
        if (!$member) return response()->json(['success' => false, 'message' => 'No pending invite'], 404);
        $member->delete();
        return response()->json(['success' => true, 'message' => 'Invite declined']);
    }

    public function kick(Request $request, Party $party, User $user)
    {
        $this->requireLeader($request->user(), $party);
        if ($user->id === $request->user()->id) return response()->json(['success' => false, 'message' => 'Cannot kick yourself'], 422);
        $member = $party->members()->where('user_id', $user->id)->first();
        if (!$member) return response()->json(['success' => false, 'message' => 'Not in party'], 404);
        $member->update(['status' => 'kicked']);
        return response()->json(['success' => true, 'message' => 'Member kicked']);
    }

    public function leave(Request $request, Party $party)
    {
        if ($party->leader_id === $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Leader must disband, not leave'], 422);
        }
        $member = $party->members()->where('user_id', $request->user()->id)->where('status', 'active')->first();
        if (!$member) return response()->json(['success' => false, 'message' => 'Not in party'], 404);
        $member->update(['status' => 'left']);
        return response()->json(['success' => true, 'message' => 'Left party']);
    }

    public function transferLeadership(Request $request, Party $party)
    {
        $this->requireLeader($request->user(), $party);
        $data   = $request->validate(['user_id' => 'required|integer']);
        $target = $party->members()->where('user_id', $data['user_id'])->where('status', 'active')->first();
        if (!$target) return response()->json(['success' => false, 'message' => 'Member not found'], 404);
        $party->update(['leader_id' => $data['user_id']]);
        return response()->json(['success' => true, 'message' => 'Leadership transferred']);
    }

    public function assignQuest(Request $request, Party $party)
    {
        $this->requireLeader($request->user(), $party);
        $data  = $request->validate(['quest_id' => 'required|exists:quests,id']);
        $quest = Quest::findOrFail($data['quest_id']);

        if ($quest->creator_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Not your quest'], 403);
        }

        $quest->update(['party_id' => $party->id, 'type' => 'party', 'status' => 'active']);

        foreach ($party->activeMembers as $member) {
            QuestAssignment::firstOrCreate(
                ['quest_id' => $quest->id, 'user_id' => $member->user_id],
                ['role' => 'party_member', 'status' => 'active']
            );
        }

        return response()->json(['success' => true, 'data' => $quest->load('assignments.user')]);
    }

    public function quests(Request $request, Party $party)
    {
        $this->requireMember($request->user(), $party);
        $quests = $party->quests()->with(['assignments.user', 'category'])->get();
        return response()->json(['success' => true, 'data' => $quests]);
    }

    private function requireLeader(User $user, Party $party): void
    {
        abort_if($party->leader_id !== $user->id, 403, 'Only party leader can do this');
    }

    private function requireMember(User $user, Party $party): void
    {
        abort_unless($party->members()->where('user_id', $user->id)->where('status', 'active')->exists(), 403, 'Not a party member');
    }
}
