<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\AutoApproveSubmission;
use App\Models\BoardIgnore;
use App\Models\Quest;
use App\Models\QuestAssignment;
use App\Models\QuestNotification;
use App\Services\AliasService;
use App\Services\XpService;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class BoardController extends Controller
{
    public function __construct(
        private AliasService $aliasService,
        private XpService $xpService,
    ) {}

    // Browse tab: News posts (pinned first)
    public function index(Request $request)
    {
        $news = Quest::where('type', 'public')
            ->where('board_type', 'news')
            ->orderByRaw('CASE WHEN pinned_until IS NOT NULL AND pinned_until >= NOW() THEN 0 ELSE 1 END')
            ->orderBy('pinned_until', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $news->getCollection()->transform(fn($q) => $this->anonymize($q));
        return response()->json(['success' => true, 'data' => $news]);
    }

    // Posted tab: All public board quests (own quests included, marked is_own)
    public function guildQuests(Request $request)
    {
        $userId = $request->user()->id;

        $ignored = BoardIgnore::where('user_id', $userId)->pluck('quest_id');

        $quests = QueryBuilder::for(Quest::class)
            ->where('type', 'public')
            ->where('board_type', 'quest')
            ->where('status', 'draft')
            ->whereNotIn('id', $ignored)
            ->allowedFilters([AllowedFilter::exact('rank'), AllowedFilter::exact('category_id')])
            ->allowedSorts(['created_at', 'base_xp', 'rank'])
            ->with(['category'])
            ->paginate(15);

        $quests->getCollection()->transform(fn($q) => $this->anonymize($q, $q->creator_id === $userId));
        return response()->json(['success' => true, 'data' => $quests]);
    }

    // Badge: count of new board posts since a given timestamp
    public function newCount(Request $request)
    {
        $since = $request->query('since');
        $query = Quest::where('type', 'public');
        if ($since) {
            $query->where('created_at', '>', $since);
        }
        return response()->json(['success' => true, 'data' => ['count' => $query->count()]]);
    }

    public function show(Quest $quest)
    {
        if ($quest->type !== 'public' || $quest->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }
        return response()->json(['success' => true, 'data' => $this->anonymize($quest->load('category'))]);
    }

    public function accept(Request $request, Quest $quest)
    {
        $user = $request->user();
        if ($quest->type !== 'public' || $quest->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Quest not available'], 422);
        }
        if ($quest->creator_id === $user->id) {
            return response()->json(['success' => false, 'message' => 'Cannot take your own quest'], 422);
        }
        if ($quest->assignments()->where('user_id', $user->id)->exists()) {
            return response()->json(['success' => false, 'message' => 'Already accepted'], 422);
        }

        $assignment = QuestAssignment::create([
            'quest_id'    => $quest->id,
            'user_id'     => $user->id,
            'role'        => 'taker',
            'status'      => 'active',
            'board_alias' => $this->aliasService->generate(),
        ]);

        $quest->update(['status' => 'active']);

        QuestNotification::create([
            'user_id'     => $quest->creator_id,
            'type'        => 'quest_taken',
            'quest_id'    => $quest->id,
            'quest_title' => $quest->title,
        ]);

        return response()->json(['success' => true, 'data' => ['assignment_id' => $assignment->id, 'alias' => $assignment->board_alias]], 201);
    }

    public function posted(Request $request)
    {
        $quests = Quest::where('creator_id', $request->user()->id)
            ->where('type', 'public')
            ->with(['assignments' => fn($q) => $q->where('role', 'taker')])
            ->latest()
            ->paginate(15);
        return response()->json(['success' => true, 'data' => $quests]);
    }

    public function taken(Request $request)
    {
        $assignments = QuestAssignment::where('user_id', $request->user()->id)
            ->where('role', 'taker')
            ->with(['quest.category'])
            ->latest()
            ->paginate(15);
        return response()->json(['success' => true, 'data' => $assignments]);
    }

    public function review(Request $request, Quest $quest)
    {
        if ($quest->creator_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        $submission = $quest->assignments()
            ->where('role', 'taker')
            ->where('status', 'submitted')
            ->with(['proofs'])
            ->first();

        if (!$submission) return response()->json(['success' => false, 'message' => 'No submission'], 404);

        return response()->json([
            'success' => true,
            'data'    => [
                'alias'  => $submission->board_alias,
                'proofs' => $submission->proofs()->where('visible_to_poster_until', '>=', now())->get(),
            ],
        ]);
    }

    public function approve(Request $request, Quest $quest)
    {
        if ($quest->creator_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        $assignment = $quest->assignments()->where('role', 'taker')->where('status', 'submitted')->first();
        if (!$assignment) return response()->json(['success' => false, 'message' => 'No pending submission'], 404);

        $xp = $this->xpService->calculate($assignment);
        $this->xpService->awardBoardSplit($assignment, $xp);

        $assignment->update(['status' => 'approved', 'approved_at' => now()]);
        $quest->update(['status' => 'completed']);

        return response()->json(['success' => true, 'message' => 'Quest approved, XP distributed']);
    }

    public function reject(Request $request, Quest $quest)
    {
        if ($quest->creator_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        $assignment = $quest->assignments()->where('role', 'taker')->where('status', 'submitted')->first();
        if (!$assignment) return response()->json(['success' => false, 'message' => 'No pending submission'], 404);

        $rejectCount = $quest->assignments()->where('role', 'taker')->where('status', 'rejected')->count();
        if ($rejectCount >= 1) {
            return response()->json(['success' => false, 'message' => 'Already rejected once'], 422);
        }

        $assignment->update(['status' => 'rejected']);
        return response()->json(['success' => true, 'message' => 'Submission rejected, taker may resubmit once']);
    }

    public function completion(Request $request, Quest $quest)
    {
        if ($quest->creator_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if ($quest->type !== 'public' || $quest->status !== 'completed') {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $assignment = $quest->assignments()
            ->where('role', 'taker')
            ->where('status', 'approved')
            ->with(['summary'])
            ->first();

        if (!$assignment) return response()->json(['success' => false, 'message' => 'Not found'], 404);

        $quest->load('category');
        $summary = $assignment->summary;

        return response()->json(['success' => true, 'data' => [
            'alias'            => $assignment->board_alias,
            'category_name'    => $quest->category?->name,
            'total_duration_s' => $summary?->total_duration_s ?? 0,
            'total_distance_m' => $summary?->total_distance_m ?? 0,
            'total_steps'      => $summary?->total_steps ?? 0,
            'elevation_gain_m' => $summary?->elevation_gain_m ?? 0,
            'focus_time_s'     => $summary?->focus_time_s ?? 0,
            'xp_awarded'       => $assignment->xp_awarded,
        ]]);
    }

    public function ignore(Request $request, Quest $quest)
    {
        if ($quest->type !== 'public' || $quest->board_type !== 'quest') {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }
        if ($quest->creator_id === $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Cannot ignore your own quest'], 422);
        }

        BoardIgnore::firstOrCreate([
            'user_id'  => $request->user()->id,
            'quest_id' => $quest->id,
        ]);

        return response()->json(['success' => true]);
    }

    private function anonymize(Quest $quest, bool $isOwn = false): array
    {
        return [
            'id'           => $quest->id,
            'title'        => $quest->title,
            'description'  => $quest->description,
            'rank'         => $quest->rank,
            'base_xp'      => $quest->base_xp,
            'board_type'   => $quest->board_type ?? 'quest',
            'pinned_until' => $quest->pinned_until,
            'category'     => $quest->category,
            'deadline'     => $quest->deadline,
            'created_at'   => $quest->created_at,
            'is_own'       => $isOwn,
        ];
    }
}
