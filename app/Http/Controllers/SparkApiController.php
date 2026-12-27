<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Cluster;
use App\Models\ClusterThread;
use App\Models\CommunityFeedback;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\HumhubTool;
use App\Models\MarketplaceItem;
use App\Models\Milestone;
use App\Models\Pathway;
use App\Models\Region;
use App\Models\ResourceItem;
use App\Models\Sitrep;
use App\Models\SparkNotification;
use App\Models\User;
use App\Models\Webinar;
use App\Models\WebinarRegistration;
use App\Services\AppSite;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SparkApiController extends Controller
{
    public static function currentUser(Request $request): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }
        return $user;
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $user = self::currentUser($request);
        $site = AppSite::current($request);

        $roles = [
            $user->role => [
                'id' => $user->role,
                'accountUsername' => $user->username,
                'label' => $user->roleLabel(),
                'userName' => $user->name,
                'initials' => $user->initials ?? 'SP',
                'org' => $user->organization ?? 'Save the Children Indonesia',
                'email' => $user->email,
                'allowedHubs' => [$site],
                'defaultHub' => $site,
                'canManagePrestasi' => $user->canManagePrestasi(),
                'canManageHumhub' => $user->canManageHumhub(),
                'canPostSitrep' => $user->canPostSitrep(),
                'canApproveMarket' => $user->canApproveMarket(),
                'canViewAudit' => $user->canViewAudit(),
                'canSellVendor' => $user->canSellVendor(),
                'canViewRoadmap' => $user->canViewRoadmap(),
            ],
        ];

        // PRESTASI: Courses merged with current user's enrollment state
        $enrollments = CourseEnrollment::where('user_id', $user->id)->get()->keyBy('course_id');
        $courses = Course::with(['modules', 'quizQuestions'])->orderBy('id')->get()->map(function (Course $c) use ($enrollments) {
            $en = $enrollments->get($c->id);
            $doneIds = $en?->completed_module_ids ?? [];
            return [
                'id' => $c->id,
                'code' => $c->code,
                'title' => $c->title,
                'category' => $c->category,
                'level' => $c->level,
                'duration' => $c->duration,
                'format' => $c->format,
                'certificate' => $c->certificate_enabled,
                'enrolled' => $en !== null,
                'bookmarked' => (bool) ($en?->bookmarked ?? false),
                'progress' => (int) ($en?->progress ?? 0),
                'quizPassed' => (bool) ($en?->quiz_passed ?? false),
                'quizScore' => $en?->quiz_score,
                'certificateNumber' => $en?->certificate_number,
                'gradient' => $c->gradient,
                'summary' => $c->summary,
                'modules' => $c->modules->map(fn ($m) => [
                    'id' => $m->id,
                    'title' => $m->title,
                    'type' => $m->type,
                    'duration' => $m->duration,
                    'done' => in_array($m->id, $doneIds, true),
                    'isQuiz' => (bool) $m->is_quiz,
                    'content' => $m->content,
                ])->values(),
                'quiz' => $c->quizQuestions->map(fn ($q) => [
                    'id' => $q->id,
                    'q' => $q->question,
                    'opts' => $q->options,
                    'ans' => (int) $q->correct_index,
                ])->values(),
            ];
        })->values();

        // Pathways
        $pathways = Pathway::with('steps')->orderBy('id')->get()->map(function (Pathway $pw) {
            $total = max(1, $pw->steps->count());
            $doneWeight = $pw->steps->reduce(fn ($s, $st) => $s + ($st->status === 'done' ? 1 : ($st->status === 'in_progress' ? 0.5 : 0)), 0);
            return [
                'id' => $pw->id,
                'title' => $pw->title,
                'audience' => $pw->audience,
                'duration' => $pw->duration,
                'progress' => (int) round(($doneWeight / $total) * 100),
                'desc' => $pw->description,
                'steps' => $pw->steps->map(fn ($st) => [
                    'title' => $st->title,
                    'status' => $st->status,
                    'duration' => $st->duration,
                    'courseId' => $st->course_id,
                ])->values(),
            ];
        })->values();

        // Webinars
        $regIds = WebinarRegistration::where('user_id', $user->id)->pluck('webinar_id')->all();
        $webinars = Webinar::orderBy('id')->get()->map(fn (Webinar $w) => [
            'id' => $w->id,
            'title' => $w->title,
            'date' => $w->event_date,
            'time' => $w->event_time,
            'speaker' => $w->speaker,
            'type' => $w->type,
            'seats' => $w->type === 'Rekaman Tersedia' ? "{$w->registered_count} tayangan" : "{$w->registered_count} / {$w->capacity} terdaftar",
            'registered' => in_array($w->id, $regIds, true),
            'desc' => $w->description,
        ])->values();

        // Learner Progress (aggregated from MySQL enrollments!)
        $learnerProgress = CourseEnrollment::with(['user', 'course'])
            ->latest('updated_at')
            ->take(12)
            ->get()
            ->map(fn (CourseEnrollment $e) => [
                'id' => $e->id,
                'name' => $e->user?->name ?? 'Peserta Anonim',
                'org' => $e->user?->organization ?? '-',
                'pathway' => $e->course?->category ?? '-',
                'modulesDone' => count($e->completed_module_ids ?? []) . '/' . ($e->course?->modules()->count() ?? 0),
                'score' => $e->quiz_score !== null ? "{$e->quiz_score}%" : '—',
                'certStatus' => $e->quiz_passed ? 'Terbit' : 'Proses',
            ])->values();

        $resources = ResourceItem::orderByDesc('id')->get()->map(fn ($r) => [
            'id' => $r->id,
            'title' => $r->title,
            'type' => $r->type,
            'topic' => $r->topic,
            'year' => $r->year,
            'format' => $r->format,
            'summary' => $r->summary,
        ])->values();

        // HumHub
        $regions = Region::orderBy('id')->get()->map(fn ($r) => [
            'id' => $r->code,
            'name' => $r->name,
            'x' => (int) $r->map_x,
            'y' => (int) $r->map_y,
            'status' => $r->status,
            'alertColor' => $r->alert_color,
            'affected' => $r->affected_label,
            'shelters' => $r->shelters_label,
            'activeActors' => $r->active_actors_label,
            'summary' => $r->summary,
            'needs' => $r->needs,
        ])->values();

        $sitreps = Sitrep::orderByDesc('id')->get()->map(fn ($s) => [
            'id' => $s->id,
            'code' => $s->code,
            'title' => $s->title,
            'region' => $s->region_name,
            'level' => $s->level,
            'date' => $s->created_at?->format('d M Y • H:i') ?? 'Baru saja',
            'author' => $s->author_name,
            'cluster' => $s->cluster,
            'affected' => $s->affected,
            'summary' => $s->summary,
            'actions' => $s->actions,
        ])->values();

        $marketplace = MarketplaceItem::orderByDesc('id')->get()->map(fn ($m) => [
            'id' => $m->id,
            'type' => $m->type,
            'title' => $m->title,
            'category' => $m->category,
            'region' => $m->region_name,
            'qty' => $m->qty,
            'owner' => $m->owner_name,
            'status' => $m->status,
            'urgency' => $m->urgency,
            'date' => $m->created_at?->format('d M Y') ?? 'Hari ini',
            'notes' => $m->notes,
        ])->values();

        $tools = HumhubTool::orderBy('id')->get()->map(fn ($t) => [
            'id' => $t->id,
            'title' => $t->title,
            'standard' => $t->standard,
            'category' => $t->category,
            'version' => $t->version,
            'format' => $t->format,
            'desc' => $t->description,
        ])->values();

        $clusters = Cluster::orderBy('id')->get()->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'lead' => $c->lead,
            'members' => (int) $c->members_count,
            'nextMeeting' => $c->next_meeting,
            'topic' => $c->topic,
        ])->values();

        $threads = ClusterThread::with(['cluster', 'replies'])->orderByDesc('id')->get()->map(fn ($t) => [
            'id' => $t->id,
            'cluster' => $t->cluster?->name ?? 'Klaster Umum',
            'author' => $t->author_name,
            'time' => $t->created_at?->diffForHumans() ?? 'Baru saja',
            'title' => $t->title,
            'body' => $t->body,
            'replies' => $t->replies->map(fn ($rp) => [
                'author' => $rp->author_name,
                'time' => $rp->created_at?->diffForHumans() ?? 'Baru saja',
                'text' => $rp->body,
            ])->values(),
        ])->values();

        $communityFeedback = CommunityFeedback::orderByDesc('id')->get()->map(fn ($f) => [
            'id' => $f->id,
            'region' => $f->region_name,
            'category' => $f->category,
            'date' => $f->created_at?->format('d M Y') ?? 'Hari ini',
            'status' => $f->status,
            'note' => $f->note,
            'source' => $f->source_label,
        ])->values();

        $auditLogs = AuditLog::orderByDesc('id')->take(25)->get()->map(fn ($l) => [
            'time' => $l->created_at?->format('d M Y • H:i') ?? 'Baru saja',
            'user' => $l->user_label,
            'hub' => $l->hub,
            'action' => $l->action,
        ])->values();

        $notifications = SparkNotification::orderByDesc('id')->get()->map(fn ($n) => [
            'id' => $n->id,
            'hub' => $n->hub,
            'title' => $n->title,
            'desc' => $n->description,
            'time' => $n->created_at?->diffForHumans() ?? 'Baru saja',
            'unread' => ! $n->is_read,
        ])->values();

        $milestones = Milestone::orderBy('sort_order')->get()->map(fn ($m) => [
            'hub' => $m->hub,
            'phase' => $m->phase,
            'date' => $m->target_date,
            'status' => $m->status,
        ])->values();

        return response()->json([
            'site' => $site,
            'backend' => [
                'framework' => 'Laravel ' . app()->version(),
                'php' => PHP_VERSION,
                'database' => 'MySQL (' . config('database.connections.mysql.database') . ')',
            ],
            'activeRole' => $user->role,
            'roles' => $roles,
            'milestones' => $milestones->filter(fn ($m) => $site === 'humhub' ? str_contains($m['hub'], 'HumHub') : str_contains($m['hub'], 'PRESTASI'))->values(),
            'notifications' => $notifications->filter(fn ($n) => $n['hub'] === $site || $n['hub'] === 'home')->values(),
            'auditLogs' => $auditLogs->filter(fn ($l) => strtoupper($l['hub']) === strtoupper($site) || $l['hub'] === 'AUTH' || $l['hub'] === 'SPARK')->values(),
            'prestasi' => $site === 'prestasi' ? [
                'courses' => $courses,
                'pathways' => $pathways,
                'webinars' => $webinars,
                'resources' => $resources,
                'learnerProgress' => $learnerProgress,
                'gamification' => GamificationService::payload($user),
            ] : ['courses' => [], 'pathways' => [], 'webinars' => [], 'resources' => [], 'learnerProgress' => []],
            'humhub' => $site === 'humhub' ? [
                'regions' => $regions,
                'sitreps' => $sitreps,
                'marketplace' => $marketplace,
                'tools' => $tools,
                'clusters' => $clusters,
                'threads' => $threads,
                'communityFeedback' => $communityFeedback,
            ] : ['regions' => [], 'sitreps' => [], 'marketplace' => [], 'tools' => [], 'clusters' => [], 'threads' => [], 'communityFeedback' => []],
        ]);
    }

    public function switchRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role' => 'required|in:admin,key_user,partner,learner',
        ]);
        $request->session()->put('spark_role', $validated['role']);
        $user = self::currentUser($request);

        return response()->json([
            'ok' => true,
            'activeRole' => $user->role,
            'label' => $user->roleLabel(),
        ]);
    }

    public function markAllNotificationsRead(): JsonResponse
    {
        SparkNotification::where('is_read', false)->update(['is_read' => true]);
        return response()->json(['ok' => true]);
    }

    public function markNotificationRead(SparkNotification $notification): JsonResponse
    {
        $notification->update(['is_read' => true]);
        return response()->json(['ok' => true]);
    }
}
