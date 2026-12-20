<?php
namespace App\Services;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Course enrolment / progress / quiz / certificate core.
 * Students get an unguessable access-token link (works for guests and
 * logged-in users alike). V6: paid courses enrol as pending_payment and
 * are activated only when the linked Order is confirmed paid through
 * the existing gateway/offline flow (OrderService::syncPurposePayment);
 * free courses and manual admin grants activate immediately.
 */
class CourseService
{
    /**
     * Enrol (free/manual) or start a paid purchase.
     *
     * @return array{enrollment:CourseEnrollment,order:?\App\Models\Order,already_active:bool}
     */
    public static function purchase(Course $course, array $data, ?int $userId = null, string $paymentMethod = 'zibal'): array
    {
        $email = strtolower(trim((string) $data['email']));
        $existing = CourseEnrollment::where('course_id', $course->id)->where('email', $email)->first();
        if ($existing && $existing->isActive()) {
            return ['enrollment' => $existing, 'order' => null, 'already_active' => true];
        }
        $enrollment = $existing ?: self::enroll($course, $data, $userId);
        if ($course->isFree()) {
            if (!$enrollment->isActive()) {
                $enrollment->forceFill(['status' => 'active', 'source' => 'free'])->saveQuietly();
            }
            return ['enrollment' => $enrollment->refresh(), 'order' => null, 'already_active' => false];
        }
        $enrollment->forceFill(['status' => 'pending_payment'])->saveQuietly();
        $order = OrderService::createPurposeOrder(
            'course', $enrollment->id, (int) $course->price,
            'دوره آموزشی: '.$course->title,
            ['name' => $enrollment->name, 'email' => $enrollment->email, 'phone' => $enrollment->phone],
            $paymentMethod === 'offline' ? 'offline' : 'zibal',
            $userId ? \App\Models\User::find($userId) : null,
            $course->site_id,
        );
        if (\Illuminate\Support\Facades\Schema::hasColumn('course_enrollments', 'order_id')) {
            $enrollment->forceFill(['order_id' => $order->id])->saveQuietly();
        }
        if ($order->isPaid()) OrderService::syncPurposePayment($order);
        return ['enrollment' => $enrollment->refresh(), 'order' => $order, 'already_active' => false];
    }

    /** Manual admin grant: active access without payment. */
    public static function grantManual(Course $course, array $data, ?int $adminId = null): CourseEnrollment
    {
        $email = strtolower(trim((string) $data['email']));
        $enrollment = CourseEnrollment::where('course_id', $course->id)->where('email', $email)->first()
            ?: self::enroll($course, $data, $data['user_id'] ?? null);
        $enrollment->forceFill(array_filter([
            'status' => 'active', 'source' => 'manual', 'granted_by' => $adminId,
        ], fn ($v) => $v !== null))->saveQuietly();
        return $enrollment->refresh();
    }

    public static function enroll(Course $course, array $data, ?int $userId = null): CourseEnrollment
    {
        $email = strtolower(trim((string) $data['email']));
        $existing = CourseEnrollment::where('course_id', $course->id)->where('email', $email)->first();
        if ($existing) return $existing; // idempotent: resend the same access link

        $enrollment = CourseEnrollment::create([
            'course_id' => $course->id,
            'user_id' => $userId,
            'name' => $data['name'],
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'access_token' => Str::random(48),
            'completed_lessons' => [],
            'progress_percent' => 0,
            'status' => $course->isFree() ? 'active' : 'pending_payment',
            'source' => $course->isFree() ? 'free' : 'paid',
        ]);

        try {
            LeadService::capture([
                'source' => 'form', 'type' => 'other', 'name' => $data['name'],
                'email' => $email, 'phone' => $data['phone'] ?? null,
                'subject' => 'ثبت‌نام دوره: '.$course->title,
                'site_id' => $course->site_id,
                'source_type' => 'course_enrollments', 'source_id' => $enrollment->id,
                'tags' => ['دوره آموزشی'],
            ]);
        } catch (\Throwable) {}

        return $enrollment;
    }

    /** Mark a lesson complete (quiz lessons require a passing attempt first). */
    public static function completeLesson(CourseEnrollment $enrollment, Lesson $lesson): CourseEnrollment
    {
        if (!$enrollment->isActive()) {
            throw new RuntimeException('دسترسی این دوره فعال نیست؛ ابتدا پرداخت را کامل کنید.');
        }
        if ($lesson->course_id !== $enrollment->course_id) {
            throw new RuntimeException('این درس متعلق به دوره شما نیست.');
        }
        if ($lesson->hasQuiz() && !self::hasPassed($enrollment, $lesson)) {
            throw new RuntimeException('برای تکمیل این درس، ابتدا آزمون آن را با نمره قبولی بگذرانید.');
        }
        $done = array_values(array_unique([...array_map('intval', (array) $enrollment->completed_lessons), $lesson->id]));
        $enrollment->completed_lessons = $done;
        self::refreshProgress($enrollment);
        return $enrollment->refresh();
    }

    /**
     * Grade a quiz attempt. $answers = [questionIndex => optionIndex].
     * Correct answers live in lessons.quiz JSON and never reach the browser
     * (the controller strips them before rendering).
     */
    public static function submitQuiz(CourseEnrollment $enrollment, Lesson $lesson, array $answers): QuizAttempt
    {
        if (!$enrollment->isActive()) {
            throw new RuntimeException('دسترسی این دوره فعال نیست؛ ابتدا پرداخت را کامل کنید.');
        }
        $quiz = (array) $lesson->quiz;
        if (!$quiz) throw new RuntimeException('این درس آزمونی ندارد.');
        $correct = 0;
        foreach ($quiz as $i => $question) {
            if (isset($answers[$i]) && (int) $answers[$i] === (int) ($question['correct'] ?? -1)) $correct++;
        }
        $score = (int) round($correct / max(1, count($quiz)) * 100);
        $passScore = (int) ($enrollment->course?->pass_score ?? 70);
        $attempt = QuizAttempt::create([
            'enrollment_id' => $enrollment->id,
            'lesson_id' => $lesson->id,
            'answers' => $answers,
            'score_percent' => $score,
            'passed' => $score >= $passScore,
        ]);
        if ($attempt->passed) self::completeLesson($enrollment, $lesson);
        return $attempt;
    }

    public static function hasPassed(CourseEnrollment $enrollment, Lesson $lesson): bool
    {
        return QuizAttempt::where('enrollment_id', $enrollment->id)
            ->where('lesson_id', $lesson->id)->where('passed', true)->exists();
    }

    private static function refreshProgress(CourseEnrollment $enrollment): void
    {
        $total = Lesson::where('course_id', $enrollment->course_id)
            ->where('is_published', true)->count();
        $done = count((array) $enrollment->completed_lessons);
        $enrollment->progress_percent = $total > 0 ? (int) round($done / $total * 100) : 0;
        if ($total > 0 && $done >= $total && !$enrollment->completed_at) {
            $enrollment->completed_at = now();
            $enrollment->certificate_code ??= 'CRT-'.strtoupper(Str::random(10));
        }
        $enrollment->save();
    }
}
