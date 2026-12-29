<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

use App\DAO\Contracts\UserAccountDAOInterface;
use App\DAO\Contracts\ProfileDAOInterface;
use App\DAO\Contracts\RoleDAOInterface;
use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\FailedAttemptDAOInterface;
use App\DAO\Contracts\VerificationCodeDAOInterface;
use App\DAO\Contracts\CareerDAOInterface;
use App\DAO\Contracts\SubjectDAOInterface;
use App\DAO\Contracts\AcademicPeriodDAOInterface;
use App\DAO\Contracts\SectionDAOInterface;
use App\DAO\Contracts\SectionEnrollmentDAOInterface;
use App\DAO\Contracts\SectionScheduleDAOInterface;
use App\DAO\Contracts\TeacherSubjectDAOInterface;
use App\DAO\Contracts\ClassSessionDAOInterface;
use App\DAO\Contracts\AttendanceDAOInterface;
use App\DAO\Contracts\CarnetScanDAOInterface;

use App\DAO\UserAccountDAO;
use App\DAO\ProfileDAO;
use App\DAO\RoleDAO;
use App\DAO\AuditLogDAO;
use App\DAO\FailedAttemptDAO;
use App\DAO\VerificationCodeDAO;
use App\DAO\CareerDAO;
use App\DAO\SubjectDAO;
use App\DAO\AcademicPeriodDAO;
use App\DAO\SectionDAO;
use App\DAO\SectionEnrollmentDAO;
use App\DAO\SectionScheduleDAO;
use App\DAO\TeacherSubjectDAO;
use App\DAO\ClassSessionDAO;
use App\DAO\AttendanceDAO;
use App\DAO\CarnetScanDAO;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // daos base //
        $this->app->bind(UserAccountDAOInterface::class, UserAccountDAO::class);
        $this->app->bind(ProfileDAOInterface::class, ProfileDAO::class);
        $this->app->bind(RoleDAOInterface::class, RoleDAO::class);
        $this->app->bind(AuditLogDAOInterface::class, AuditLogDAO::class);
        $this->app->bind(FailedAttemptDAOInterface::class, FailedAttemptDAO::class);
        $this->app->bind(VerificationCodeDAOInterface::class, VerificationCodeDAO::class);

        // daos de dominio //
        $this->app->bind(CareerDAOInterface::class, CareerDAO::class);
        $this->app->bind(SubjectDAOInterface::class, SubjectDAO::class);
        $this->app->bind(AcademicPeriodDAOInterface::class, AcademicPeriodDAO::class);
        $this->app->bind(SectionDAOInterface::class, SectionDAO::class);
        $this->app->bind(SectionEnrollmentDAOInterface::class, SectionEnrollmentDAO::class);
        $this->app->bind(SectionScheduleDAOInterface::class, SectionScheduleDAO::class);
        $this->app->bind(TeacherSubjectDAOInterface::class, TeacherSubjectDAO::class);
        $this->app->bind(ClassSessionDAOInterface::class, ClassSessionDAO::class);
        $this->app->bind(AttendanceDAOInterface::class, AttendanceDAO::class);
        $this->app->bind(CarnetScanDAOInterface::class, CarnetScanDAO::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // ── Directiva Blade @sanitize ──────────────────────────
        // Uso:
        //   @sanitize($variable)
        //   @sanitize($variable, 50)   ← con max length
        //
        // Equivale a: echo e(\App\Support\BladeSanitizer::clean($variable, $maxLength))
        //   → sanitiza (elimina HTML/scripts) + escapa HTML con e()
        Blade::directive('sanitize', function (string $expression) {
            // Detectar si viene 1 o 2 argumentos separados por coma
            $parts = array_map('trim', explode(',', $expression, 2));
            $value = $parts[0] ?? 'null';
            $maxLength = $parts[1] ?? '0';

            return "<?php echo e(\\App\\Support\\BladeSanitizer::clean({$value}, {$maxLength})); ?>";
        });
    }
}