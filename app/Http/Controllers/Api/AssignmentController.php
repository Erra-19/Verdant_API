<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\AutoApproveSubmission;
use App\Models\QuestAssignment;
use App\Models\QuestLog;
use App\Models\QuestNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    public function show(Request $request, QuestAssignment $assignment)
    {
        if ($assignment->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }
        return response()->json(['success' => true, 'data' => $assignment->load(['quest', 'summary', 'proofs'])]);
    }

    public function storeLogs(Request $request, QuestAssignment $assignment)
    {
        if ($assignment->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if ($assignment->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'Assignment is not active'], 422);
        }

        $data = $request->validate([
            'logs'              => 'required|array|max:100',
            'logs.*.log_type'   => 'required|in:gps_point,step,note,photo,voice,elevation,focus',
            'logs.*.payload'    => 'required|array',
            'logs.*.recorded_at'=> 'required|date',
        ]);

        $logs = collect($data['logs'])->map(fn($l) => [
            'quest_assignment_id' => $assignment->id,
            'log_type'            => $l['log_type'],
            'payload'             => json_encode($l['payload']),
            'recorded_at'         => $l['recorded_at'],
        ])->toArray();

        QuestLog::insert($logs);

        return response()->json(['success' => true, 'message' => count($logs) . ' logs saved']);
    }

    public function getLogs(Request $request, QuestAssignment $assignment)
    {
        if ($assignment->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        $logs = $assignment->logs()->orderBy('recorded_at')->get();
        return response()->json(['success' => true, 'data' => $logs]);
    }

    public function getSummary(Request $request, QuestAssignment $assignment)
    {
        if ($assignment->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        return response()->json(['success' => true, 'data' => $assignment->summary]);
    }

    public function storeProof(Request $request, QuestAssignment $assignment)
    {
        if ($assignment->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if (!in_array($assignment->status, ['active', 'rejected'])) {
            return response()->json(['success' => false, 'message' => 'Assignment is not in a submittable state'], 422);
        }

        // Taker can only resubmit once after rejection
        if ($assignment->status === 'rejected') {
            $prevRejects = $assignment->quest->assignments()
                ->where('user_id', $assignment->user_id)
                ->where('status', 'rejected')
                ->count();
            if ($prevRejects >= 1) {
                return response()->json(['success' => false, 'message' => 'Resubmission limit reached'], 422);
            }
        }

        $data = $request->validate([
            'proof_type'     => 'required|in:photo,text,stats',
            'text_content'   => 'required_if:proof_type,text|nullable|string',
            'stats_snapshot' => 'required_if:proof_type,stats|nullable|array',
            'photo'          => 'required_if:proof_type,photo|nullable|file|image|max:5120',
        ]);

        $fileUrl = null;
        if ($request->hasFile('photo')) {
            $path    = $request->file('photo')->store('proofs', 'public');
            $fileUrl = Storage::url($path);
        }

        $proof = $assignment->proofs()->create([
            'proof_type'             => $data['proof_type'],
            'file_url'               => $fileUrl,
            'text_content'           => $data['text_content'] ?? null,
            'stats_snapshot'         => $data['stats_snapshot'] ?? null,
            'visible_to_poster_until'=> now()->addHours(48),
        ]);

        // Mark as submitted and dispatch 48h auto-approve
        $assignment->update(['status' => 'submitted', 'submitted_at' => now()]);
        AutoApproveSubmission::dispatch($assignment)->delay(now()->addHours(48));

        // Notify the quest poster
        try {
            $quest = $assignment->quest;
            QuestNotification::create([
                'user_id'     => $quest->creator_id,
                'type'        => 'proof_submitted',
                'quest_id'    => $quest->id,
                'quest_title' => $quest->title,
            ]);
        } catch (\Throwable) {}

        return response()->json(['success' => true, 'data' => $proof], 201);
    }
}
