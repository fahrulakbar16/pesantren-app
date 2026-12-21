<?php

namespace App\Models;

use App\Enums\RecitationGrade;
use App\Support\Surah;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Setoran Al-Qur'an (bin nadzor) satu santri.
 *
 * @property int $id
 * @property int $student_id
 * @property int|null $study_circle_id
 * @property int|null $recorded_by
 * @property Carbon $date
 * @property int $surah
 * @property int $from_page
 * @property int $to_page
 * @property RecitationGrade $grade
 * @property list<string>|null $notes
 */
#[Fillable(['student_id', 'study_circle_id', 'recorded_by', 'date', 'surah', 'from_page', 'to_page', 'grade', 'notes'])]
class Recitation extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'surah' => 'integer',
            'from_page' => 'integer',
            'to_page' => 'integer',
            'grade' => RecitationGrade::class,
            'notes' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Ringkasan seperti "Al-Baqarah hal. 45" atau "Al-Baqarah hal. 45–46".
     */
    public function summary(): string
    {
        $pages = $this->from_page === $this->to_page
            ? (string) $this->from_page
            : "{$this->from_page}–{$this->to_page}";

        return Surah::name($this->surah)." hal. {$pages}";
    }
}
