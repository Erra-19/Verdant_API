<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quest;
use App\Models\QuestAssignment;
use App\Models\QuestNotification;
use App\Models\QuestSummary;
use App\Models\Subtask;
use App\Services\GpsJitterService;
use App\Services\StreakService;
use App\Services\XpService;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class QuestController extends Controller
{
    public function __construct(
        private XpService $xpService,
        private StreakService $streakService,
        private GpsJitterService $gpsJitter,
    ) {}

    public function index(Request $request)
    {
        $quests = QueryBuilder::for(Quest::class)
            ->where('creator_id', $request->user()->id)
            ->allowedFilters([AllowedFilter::exact('status'), AllowedFilter::exact('type'), AllowedFilter::exact('rank'), AllowedFilter::exact('category_id')])
            ->allowedSorts(['created_at', 'deadline', 'rank'])
            ->with(['category', 'subtasks'])
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $quests]);
    }

    public function store(Request $request)
    {
        $isNews = $request->input('board_type') === 'news';

        $data = $request->validate([
            'category_id'      => ($isNews ? 'nullable' : 'required') . '|exists:quest_categories,id',
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'rank'             => ($isNews ? 'nullable' : 'required') . '|in:E,D,C,B,A,S',
            'type'             => 'required|in:solo,party,public',
            'board_type'       => 'sometimes|in:quest,news',
            'pinned_days'      => 'nullable|integer|between:1,30',
            'requires_proof'   => 'boolean',
            'deadline'         => 'nullable|date|after:now',
            'latitude'         => 'nullable|numeric|between:-90,90',
            'longitude'        => 'nullable|numeric|between:-180,180',
            'subtasks'         => 'nullable|array|max:20',
            'subtasks.*.title' => 'required|string|max:255',
        ]);

        // News posts: fill defaults and compute pin expiry
        if ($isNews) {
            $data['rank']        = 'E';
            $data['category_id'] = $data['category_id'] ?? 1;
            if (!empty($data['pinned_days'])) {
                $data['pinned_until'] = now()->addDays($data['pinned_days']);
            }
        }
        $pinnedDays = $data['pinned_days'] ?? null;
        unset($data['pinned_days']);

        if (!empty($data['latitude']) && !empty($data['longitude'])) {
            $jittered          = $this->gpsJitter->jitter($data['latitude'], $data['longitude']);
            $data['latitude']  = $jittered['latitude'];
            $data['longitude'] = $jittered['longitude'];
        }

        $rank  = $data['rank'] ?? 'E';
        $quest = Quest::create([...$data, 'creator_id' => $request->user()->id, 'base_xp' => XpService::BASE_XP[$rank]]);

        foreach ($data['subtasks'] ?? [] as $i => $sub) {
            Subtask::create(['quest_id' => $quest->id, 'title' => $sub['title'], 'order' => $i]);
        }

        return response()->json(['success' => true, 'data' => $quest->load(['category', 'subtasks'])], 201);
    }

    public function show(Request $request, Quest $quest)
    {
        if ($quest->creator_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }
        return response()->json(['success' => true, 'data' => $quest->load(['category', 'subtasks', 'party'])]);
    }

    public function update(Request $request, Quest $quest)
    {
        if ($quest->creator_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }
        if ($quest->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Cannot edit an active quest'], 422);
        }

        $data = $request->validate([
            'title'          => 'sometimes|string|max:255',
            'description'    => 'nullable|string',
            'rank'           => 'sometimes|in:E,D,C,B,A,S',
            'requires_proof' => 'sometimes|boolean',
            'deadline'       => 'nullable|date|after:now',
        ]);

        if (isset($data['rank'])) $data['base_xp'] = XpService::BASE_XP[$data['rank']];
        $quest->update($data);

        return response()->json(['success' => true, 'data' => $quest->load(['category', 'subtasks'])]);
    }

    public function destroy(Request $request, Quest $quest)
    {
        if ($quest->creator_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }
        if ($quest->status === 'active') {
            return response()->json(['success' => false, 'message' => 'Cannot delete an active quest'], 422);
        }
        $quest->delete();
        return response()->json(['success' => true, 'message' => 'Quest deleted']);
    }

    public function start(Request $request, Quest $quest)
    {
        $user = $request->user();
        if ($quest->creator_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }
        if ($quest->assignments()->where('user_id', $user->id)->whereIn('status', ['active','submitted'])->exists()) {
            return response()->json(['success' => false, 'message' => 'Already in progress'], 422);
        }

        $assignment = QuestAssignment::create(['quest_id' => $quest->id, 'user_id' => $user->id, 'role' => 'creator', 'status' => 'active']);
        $quest->update(['status' => 'active']);

        return response()->json(['success' => true, 'data' => $assignment], 201);
    }

    public function abandon(Request $request, Quest $quest)
    {
        $assignment = $quest->activeAssignment($request->user()->id);
        if (!$assignment) return response()->json(['success' => false, 'message' => 'No active assignment'], 404);

        $assignment->update(['status' => 'abandoned']);
        $quest->update(['status' => 'abandoned']);

        return response()->json(['success' => true, 'message' => 'Quest abandoned']);
    }

    public function complete(Request $request, Quest $quest)
    {
        $user       = $request->user();
        $assignment = $quest->activeAssignment($user->id);
        if (!$assignment) return response()->json(['success' => false, 'message' => 'No active assignment'], 404);

        $summaryData = $request->validate([
            'total_steps'      => 'nullable|integer|min:0',
            'total_distance_m' => 'nullable|integer|min:0',
            'total_duration_s' => 'nullable|integer|min:0',
            'elevation_gain_m' => 'nullable|integer|min:0',
            'focus_time_s'     => 'nullable|integer|min:0',
        ]);

        $summary = QuestSummary::create(['quest_assignment_id' => $assignment->id, ...$summaryData]);
        $xp      = $this->xpService->calculate($assignment, $summary);
        $stat    = $quest->category?->stat_rewarded ?? 'VIT';

        $this->xpService->award($user, $xp, "quest_{$stat}", $assignment->id, "Completed: {$quest->title}");
        $this->streakService->update($user);

        $summary->update(['xp_earned' => $xp]);
        $assignment->update(['status' => 'approved', 'xp_awarded' => $xp, 'approved_at' => now()]);
        $quest->update(['status' => 'completed']);

        if ($quest->type === 'public' && $quest->creator_id !== $user->id) {
            QuestNotification::create([
                'user_id'     => $quest->creator_id,
                'type'        => 'quest_done',
                'quest_id'    => $quest->id,
                'quest_title' => $quest->title,
            ]);
        }

        return response()->json(['success' => true, 'data' => ['xp_earned' => $xp, 'summary' => $summary, 'user' => $user->fresh(['stats'])]]);
    }

    public function toggleSubtask(Request $request, Quest $quest, Subtask $subtask)
    {
        if ($quest->creator_id !== $request->user()->id || $subtask->quest_id !== $quest->id) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }
        $subtask->update(['is_completed' => !$subtask->is_completed, 'completed_at' => !$subtask->is_completed ? now() : null]);
        return response()->json(['success' => true, 'data' => $subtask]);
    }

    public function myAssignment(Request $request, Quest $quest)
    {
        $assignment = $quest->assignments()
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->first();

        if (!$assignment) {
            return response()->json(['success' => false, 'message' => 'No active assignment'], 404);
        }

        return response()->json(['success' => true, 'data' => $assignment]);
    }

    public function history(Request $request)
    {
        $user = $request->user();

        // Personal quests the user ran (solo/party, creator assignment)
        $personal = QuestAssignment::where('user_id', $user->id)
            ->where('role', 'creator')
            ->whereHas('quest', fn($q) => $q->whereIn('type', ['solo', 'party'])
                                            ->whereIn('status', ['completed', 'abandoned']))
            ->with(['quest.category', 'summary'])
            ->latest()
            ->get()
            ->map(fn($a) => [
                'id'           => $a->quest->id,
                'title'        => $a->quest->title,
                'rank'         => $a->quest->rank,
                'status'       => $a->status === 'approved' ? 'completed' : $a->status,
                'source'       => 'personal',
                'category'     => $a->quest->category,
                'xp_awarded'   => $a->xp_awarded,
                'completed_at' => ($a->approved_at ?? $a->updated_at)?->toIso8601String(),
                'summary'      => $a->summary,
            ]);

        // Board quests taken by the user (taker assignment, approved or abandoned)
        $taken = QuestAssignment::where('user_id', $user->id)
            ->where('role', 'taker')
            ->whereIn('status', ['approved', 'abandoned'])
            ->with(['quest.category', 'summary'])
            ->latest()
            ->get()
            ->map(fn($a) => [
                'id'           => $a->quest->id,
                'title'        => $a->quest->title,
                'rank'         => $a->quest->rank,
                'status'       => $a->status === 'approved' ? 'completed' : $a->status,
                'source'       => 'taken',
                'category'     => $a->quest->category,
                'xp_awarded'   => $a->xp_awarded,
                'completed_at' => ($a->approved_at ?? $a->updated_at)?->toIso8601String(),
                'summary'      => $a->summary,
            ]);

        $history = $personal->concat($taken)
            ->sortByDesc('completed_at')
            ->values()
            ->take(50);

        return response()->json(['success' => true, 'data' => $history]);
    }
}
