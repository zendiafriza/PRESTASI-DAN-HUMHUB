<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseModule;
use App\Models\QuizQuestion;
use App\Models\Webinar;
use App\Models\WebinarRegistration;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrestasiController extends Controller
{
    public function storeCourse(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if (! $user->canManagePrestasi()) {
            return response()->json(['message' => 'Hanya Admin SCIDN yang dapat menambahkan kursus.'], 403);
        }

        $data = $request->validate([
            'title' => 'required|string|max:190',
            'code' => 'required|string|max:60|unique:courses,code',
            'category' => 'required|string|max:100',
            'duration' => 'nullable|string|max:60',
            'level' => 'nullable|string|max:100',
            'summary' => 'required|string',
        ]);

        $course = Course::create([
            'code' => $data['code'],
            'title' => $data['title'],
            'category' => $data['category'],
            'level' => ($data['level'] ?? null) ?: 'Pemula',
            'duration' => ($data['duration'] ?? null) ?: '2 Jam',
            'format' => 'Mandiri + Kuis',
            'gradient' => 'linear-gradient(135deg, #0F5FA6 0%, #0D7A66 100%)',
            'summary' => $data['summary'],
            'certificate_enabled' => true,
        ]);

        CourseModule::create([
            'course_id' => $course->id,
            'sort_order' => 1,
            'title' => '1. Pengantar Modul',
            'type' => 'Video & Slide',
            'duration' => '30 mnt',
            'content' => $data['summary'],
            'is_quiz' => false,
        ]);
        CourseModule::create([
            'course_id' => $course->id,
            'sort_order' => 2,
            'title' => '2. Evaluasi Pemahaman',
            'type' => 'Kuis Penilaian',
            'duration' => '15 mnt',
            'content' => 'Evaluasi ringkas kelulusan modul.',
            'is_quiz' => true,
        ]);
        QuizQuestion::create([
            'course_id' => $course->id,
            'sort_order' => 1,
            'question' => 'Semua data uji dalam platform SPARK wajib berupa?',
            'options' => ['Data pribadi asli', 'Data dummy atau anonim', 'Data mentah tanpa izin'],
            'correct_index' => 1,
        ]);

        AuditLog::record($user, 'PRESTASI', "Menambahkan kursus baru ke MySQL: {$course->code} — {$course->title}.");

        return response()->json(['ok' => true, 'id' => $course->id], 201);
    }

    public function enroll(Request $request, Course $course): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $en = CourseEnrollment::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['completed_module_ids' => [], 'progress' => 0, 'quiz_passed' => false, 'bookmarked' => false]
        );
        $award = null;
        if ($en->wasRecentlyCreated) {
            AuditLog::record($user, 'PRESTASI', "Mendaftar pada kursus {$course->code} — {$course->title}.");
            $award = GamificationService::award($user, 20, 5, 'enroll', "Mendaftar kursus {$course->code}");
        }
        return response()->json(['ok' => true, 'enrollment' => $en, 'award' => $award]);
    }

    public function toggleBookmark(Request $request, Course $course): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $en = CourseEnrollment::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['completed_module_ids' => [], 'progress' => 0, 'quiz_passed' => false, 'bookmarked' => false]
        );
        $en->bookmarked = ! $en->bookmarked;
        $en->save();

        $award = $en->bookmarked
            ? GamificationService::award($user, 5, 2, 'bookmark', "Menyimpan kursus {$course->code}", 'bookmark')
            : null;

        return response()->json(['ok' => true, 'bookmarked' => $en->bookmarked, 'award' => $award]);
    }

    public function toggleModule(Request $request, Course $course, CourseModule $module): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $en = CourseEnrollment::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['completed_module_ids' => [], 'progress' => 0, 'quiz_passed' => false]
        );

        $done = $en->completed_module_ids ?? [];
        $added = false;
        if (in_array($module->id, $done, true)) {
            $done = array_values(array_filter($done, fn ($id) => (int) $id !== $module->id));
        } else {
            $done[] = $module->id;
            $added = true;
        }
        $totalModules = max(1, $course->modules()->count());
        $en->completed_module_ids = $done;
        $en->progress = (int) round((count($done) / $totalModules) * 100);
        $en->save();

        $award = $added
            ? GamificationService::award($user, 40, 15, 'module', "Menyelesaikan modul: {$module->title}", 'module')
            : null;

        return response()->json(['ok' => true, 'progress' => $en->progress, 'completed' => $done, 'award' => $award]);
    }

    public function submitQuiz(Request $request, Course $course): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $answers = $request->input('answers', []);
        $questions = $course->quizQuestions()->orderBy('sort_order')->get();

        $correct = 0;
        foreach ($questions as $idx => $q) {
            if (isset($answers[$idx]) && (int) $answers[$idx] === (int) $q->correct_index) {
                $correct++;
            }
        }
        $score = $questions->count() > 0 ? (int) round(($correct / $questions->count()) * 100) : 0;

        $en = CourseEnrollment::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['completed_module_ids' => [], 'progress' => 0, 'quiz_passed' => false]
        );
        $en->quiz_score = $score;

        $award = null;
        if ($score >= 70) {
            $en->quiz_passed = true;
            $en->certificate_number = $en->certificate_number ?: "PRS/2027/{$course->code}/" . str_pad((string) $en->id, 5, '0', STR_PAD_LEFT);
            $done = $en->completed_module_ids ?? [];
            $quizMod = $course->modules()->where('is_quiz', true)->first();
            if ($quizMod && ! in_array($quizMod->id, $done, true)) {
                $done[] = $quizMod->id;
            }
            $en->completed_module_ids = $done;
            $en->progress = (int) round((count($done) / max(1, $course->modules()->count())) * 100);
            AuditLog::record($user, 'PRESTASI', "Lulus kuis {$course->code} dengan skor {$score}% — sertifikat {$en->certificate_number}.");
            $bonus = $score === 100 ? 50 : 0;
            $award = GamificationService::award($user, 120 + $bonus, 40 + ($bonus ? 15 : 0), 'quiz', "Lulus kuis {$course->code} (skor {$score}%)", 'quiz');
        }
        $en->save();

        return response()->json([
            'ok' => true,
            'score' => $score,
            'passed' => $score >= 70,
            'certificateNumber' => $en->certificate_number,
            'award' => $award,
        ]);
    }

    public function toggleWebinar(Request $request, Webinar $webinar): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $existing = WebinarRegistration::where('webinar_id', $webinar->id)->where('user_id', $user->id)->first();

        $award = null;
        if ($existing) {
            $existing->delete();
            $webinar->decrement('registered_count');
            $registered = false;
            AuditLog::record($user, 'PRESTASI', "Membatalkan RSVP webinar: {$webinar->title}.");
        } else {
            WebinarRegistration::create(['webinar_id' => $webinar->id, 'user_id' => $user->id]);
            $webinar->increment('registered_count');
            $registered = true;
            AuditLog::record($user, 'PRESTASI', "Mendaftar webinar: {$webinar->title}.");
            $award = GamificationService::award($user, 30, 10, 'webinar', "Daftar webinar: {$webinar->title}", 'webinar');
        }

        return response()->json(['ok' => true, 'registered' => $registered, 'award' => $award]);
    }
}
