<?php

namespace App\Services;

use App\Exceptions\BusinessRule;
use App\Models\QualificationAnswer;
use App\Models\QualificationQuestion;
use App\Models\Supplier;
use App\Models\SupplierQualification;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notifier;
use App\Support\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** The supplier qualification form: its questions, a supplier's answers and the buyer's review. */
class QualificationService
{
    public const REQUIRED = 'suppliers.require_qualification';

    /** True when a pending supplier can only become active through an approved qualification. */
    public function required(): bool
    {
        return Setting::get(self::REQUIRED) === '1' && QualificationQuestion::where('is_active', true)->exists();
    }

    private function designer(User $user): void
    {
        if (! $user->isSourcing() || ! $user->allowed('suppliers', 'A')) {
            throw new BusinessRule('Your role cannot change the qualification form.');
        }
    }

    public function setRequired(User $user, bool $on): void
    {
        $this->designer($user);
        Setting::set(self::REQUIRED, $on ? '1' : '0');
        Audit::log('Supplier', $on ? 'Qualification is now required before approval' : 'Qualification is no longer required', null, 'Qualification');
    }

    /* ---------- the form ---------- */

    /** @param array{section?:string,text?:string,help?:string,type?:string,options?:string,is_required?:bool,weight?:string|int} $data */
    public function saveQuestion(User $user, array $data, ?QualificationQuestion $question = null): QualificationQuestion
    {
        $this->designer($user);
        $text = trim((string) ($data['text'] ?? ''));
        if (mb_strlen($text) < 5 || mb_strlen($text) > 300) {
            throw new BusinessRule('Write the question in 5 to 300 characters.');
        }
        $type = (string) ($data['type'] ?? 'text');
        if (! isset(QualificationQuestion::TYPES[$type])) {
            throw new BusinessRule('Choose the kind of answer.');
        }
        $options = null;
        if ($type === 'choice') {
            $options = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', (string) ($data['options'] ?? ''))))));
            if (count($options) < 2) {
                throw new BusinessRule('Give at least two choices, one per line.');
            }
        }
        $weight = (int) ($data['weight'] ?? 1);
        if ($weight < 0 || $weight > 10) {
            throw new BusinessRule('The weight is a number from 0 to 10. Zero means the answer is not scored.');
        }
        $fields = ['section' => mb_substr(trim((string) ($data['section'] ?? '')) ?: 'General', 0, 80), 'text' => $text, 'help' => mb_substr(trim((string) ($data['help'] ?? '')), 0, 300) ?: null, 'type' => $type, 'options' => $options,
            'is_required' => (bool) ($data['is_required'] ?? true), 'weight' => $weight];
        $question ? $question->update($fields) : $question = QualificationQuestion::create($fields + ['position' => (int) QualificationQuestion::max('position') + 1]);
        Audit::log('Supplier', 'Saved a qualification question', null, mb_substr($text, 0, 60));

        return $question->fresh();
    }

    public function toggleQuestion(User $user, QualificationQuestion $question): QualificationQuestion
    {
        $this->designer($user);
        $question->update(['is_active' => ! $question->is_active]);

        return $question;
    }

    public function deleteQuestion(User $user, QualificationQuestion $question): void
    {
        $this->designer($user);
        $question->delete(); // answers already given keep their copy of the question
    }

    public function moveQuestion(User $user, QualificationQuestion $question, int $by): void
    {
        $this->designer($user);
        $ids = QualificationQuestion::orderBy('position')->orderBy('id')->pluck('id')->all();
        $i = array_search($question->id, $ids, true);
        $j = $i + ($by < 0 ? -1 : 1);
        if ($i === false || ! isset($ids[$j])) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        foreach ($ids as $pos => $id) {
            QualificationQuestion::whereKey($id)->update(['position' => $pos + 1]);
        }
    }

    /** The questions most buyers start with. Only when the form is empty. */
    public function addUsualQuestions(User $user): int
    {
        $this->designer($user);
        if (QualificationQuestion::exists()) {
            throw new BusinessRule('The form already has questions. Change them one by one.');
        }
        $rows = [
            ['Company', 'State registration certificate', 'A scan of the certificate.', 'file', null, true, 3],
            ['Company', 'Tax number (VOEN)', null, 'text', null, true, 1],
            ['Company', 'How many years has the company been trading?', null, 'number', null, true, 1],
            ['Finance', 'Certificate of no tax debt, not older than 3 months', null, 'file', null, true, 3],
            ['Finance', 'Bank and account the payments go to', 'Bank name and account in the name of the company.', 'text', null, true, 1],
            ['Quality and safety', 'Do you hold a quality certificate such as ISO 9001?', null, 'yes_no', null, true, 2],
            ['Quality and safety', 'Do you have a written health and safety policy?', null, 'yes_no', null, false, 1],
            ['Experience', 'What do you mainly supply?', null, 'text', null, true, 0],
            ['Experience', 'Two customers we may ask about you', 'Company, contact person and phone.', 'text', null, false, 2],
            ['Experience', 'How do you deliver?', null, 'choice', ['Own transport', 'Carrier', 'Customer collects'], true, 0],
        ];
        foreach ($rows as [$section, $text, $help, $type, $options, $required, $weight]) {
            $this->saveQuestion($user, ['section' => $section, 'text' => $text, 'help' => $help, 'type' => $type, 'options' => $options ? implode("\n", $options) : '', 'is_required' => $required, 'weight' => $weight]);
        }

        return count($rows);
    }

    /* ---------- the supplier's side ---------- */

    /** The supplier's sheet with one answer row per active question. Rows for questions added later are created here. */
    public function sheet(Supplier $supplier): SupplierQualification
    {
        $q = SupplierQualification::firstOrCreate(['supplier_id' => $supplier->id]);
        if ($q->editable()) {
            $have = $q->answers()->pluck('qualification_question_id')->filter()->all();
            foreach (QualificationQuestion::where('is_active', true)->whereNotIn('id', $have)->get() as $question) {
                $q->answers()->create(['qualification_question_id' => $question->id, 'section' => $question->section, 'question' => $question->text, 'type' => $question->type, 'weight' => $question->weight]);
            }
        }

        return $q->fresh();
    }

    /** Answer rows in form order, with the live question when it still exists. @return Collection<int, QualificationAnswer> */
    public function answers(SupplierQualification $q): Collection
    {
        $live = QualificationQuestion::get()->keyBy('id');

        return $q->answers()->get()->each(fn (QualificationAnswer $a) => $a->setRelation('live', $live[$a->qualification_question_id] ?? null))
            ->sortBy(fn (QualificationAnswer $a) => [$a->getRelation('live')?->position ?? 9999, $a->id])->values();
    }

    private function mine(SupplierQualification $q, User $user): void
    {
        if ($user->role !== 'supplier' || $user->supplier_id !== $q->supplier_id) {
            throw new BusinessRule('This is the form of another company.');
        }
        if (! $q->editable()) {
            throw new BusinessRule('The form was sent and can no longer be changed. You are told if something is missing.');
        }
    }

    /**
     * @param  array<int|string, string|null>  $values  answer id => typed value
     * @param  array<int|string, UploadedFile|null>  $files  answer id => uploaded document
     */
    public function save(SupplierQualification $q, User $user, array $values, array $files = []): SupplierQualification
    {
        $this->mine($q, $user);
        foreach ($this->answers($q) as $a) {
            $live = $a->getRelation('live');
            if ($a->type === 'file') {
                $file = $files[$a->id] ?? null;
                if ($file instanceof UploadedFile) {
                    $ext = strtolower($file->getClientOriginalExtension());
                    if (! in_array($ext, explode(',', config('procurement.document_mimes')), true) || $file->getSize() > config('procurement.document_max_kb') * 1024) {
                        throw new BusinessRule("\"{$a->question}\": upload a PDF, JPG or PNG file of up to ".intdiv((int) config('procurement.document_max_kb'), 1024).' MB.');
                    }
                    if ($a->path) {
                        Storage::disk('local')->delete($a->path);
                    }
                    $a->update(['path' => $file->store("qualification/{$q->supplier_id}", 'local'), 'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'verdict' => null]);
                }

                continue;
            }
            if (! array_key_exists($a->id, $values)) {
                continue;
            }
            $value = trim((string) $values[$a->id]);
            if ($value !== '') {
                if ($a->type === 'number' && ! preg_match('/^\d{1,9}([.,]\d{1,3})?$/', $value)) {
                    throw new BusinessRule("\"{$a->question}\" needs a number.");
                }
                if ($a->type === 'yes_no' && ! in_array($value, ['yes', 'no'], true)) {
                    throw new BusinessRule("\"{$a->question}\" needs yes or no.");
                }
                if ($a->type === 'choice' && $live && ! in_array($value, (array) $live->options, true)) {
                    throw new BusinessRule("\"{$a->question}\": choose one of the listed answers.");
                }
            }
            $new = $value === '' ? null : mb_substr($value, 0, 2000);
            if ($new !== $a->value) {
                $a->update(['value' => $new, 'verdict' => null]);
            }
        }

        return $q->fresh();
    }

    public function submit(SupplierQualification $q, User $user): SupplierQualification
    {
        $this->mine($q, $user);
        $missing = $this->answers($q)->filter(fn (QualificationAnswer $a) => ($a->getRelation('live')?->is_required ?? false) && ! $a->filled());
        if ($missing->isNotEmpty()) {
            throw new BusinessRule('Still missing: '.$missing->take(3)->pluck('question')->implode('; ').($missing->count() > 3 ? ' and '.($missing->count() - 3).' more' : '').'.');
        }
        if ($q->answers()->count() === 0) {
            throw new BusinessRule('There is nothing to send yet.');
        }
        $q->update(['status' => 'submitted', 'submitted_at' => now(), 'submitted_by' => $user->id, 'review_note' => null]);
        $supplier = $q->supplier;
        Notifier::send(User::whereIn('role', ['admin', 'buyer'])->where('status', 'active')->get()->filter(fn (User $u) => $u->allowed('suppliers', 'A')), "{$supplier->name} sent the qualification form for review.", route('supreg.index'), 'Supplier');
        Audit::log('Supplier', 'Sent the qualification form', $supplier, supplierId: $supplier->id);

        return $q->fresh();
    }

    /* ---------- the review ---------- */

    private function reviewer(User $user): void
    {
        if (! $user->isSourcing() || ! $user->allowed('suppliers', 'A')) {
            throw new BusinessRule('Your role cannot review supplier qualifications.');
        }
    }

    /** Share of the scored weight that was marked as fine, 0 to 100; null while nothing is scored. */
    public function score(SupplierQualification $q): ?int
    {
        $scored = $q->answers()->where('weight', '>', 0)->get();
        $total = (int) $scored->sum('weight');

        return $total ? intdiv((int) $scored->where('verdict', 'ok')->sum('weight') * 100 + intdiv($total, 2), $total) : null;
    }

    public function mark(SupplierQualification $q, User $user, int $answerId, ?string $verdict, ?string $note = null): QualificationAnswer
    {
        $this->reviewer($user);
        if ($q->status !== 'submitted') {
            throw new BusinessRule('Only a form that waits for review can be marked.');
        }
        $a = $q->answers()->findOrFail($answerId);
        $a->update(['verdict' => in_array($verdict, ['ok', 'flag'], true) ? $verdict : null, 'reviewer_note' => $note === null ? $a->reviewer_note : (mb_substr(trim($note), 0, 300) ?: null)]);
        $q->update(['score' => $this->score($q)]);

        return $a;
    }

    /** approved: the supplier is qualified and becomes active. returned: the supplier may change and send again. rejected: the supplier is blocked. */
    public function decide(SupplierQualification $q, User $user, string $to, ?string $note = null): SupplierQualification
    {
        $this->reviewer($user);
        if (! in_array($to, ['approved', 'returned', 'rejected'], true)) {
            throw new BusinessRule('Choose approve, return or reject.');
        }
        if ($q->status !== 'submitted') {
            throw new BusinessRule('Only a form that waits for review can be decided.');
        }
        $note = trim((string) $note);
        if ($to !== 'approved' && mb_strlen($note) < 10) {
            throw new BusinessRule('Tell the supplier what is missing or why, in at least 10 characters.');
        }
        $supplier = $q->supplier;

        return DB::transaction(function () use ($q, $user, $to, $note, $supplier) {
            $q->update(['status' => $to, 'score' => $this->score($q), 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_note' => mb_substr($note, 0, 500) ?: null]);
            if ($to === 'approved' && in_array($supplier->status, ['pending', 'inactive'], true)) {
                app(SupplierLifecycleService::class)->change($supplier, 'active', $user, 'Qualification approved', qualified: true);
            } elseif ($to === 'rejected' && $supplier->status === 'pending') {
                app(SupplierLifecycleService::class)->change($supplier, 'blocked', $user, 'Qualification rejected: '.$note);
            } else {
                Notifier::supplier($supplier, $to === 'returned' ? "Your qualification form was returned: {$note}" : ($to === 'approved' ? 'Your qualification is approved.' : "Your qualification was rejected: {$note}"), route('qualification.form'), 'Supplier');
            }
            Audit::log('Supplier', 'Qualification '.$to.($note ? ": {$note}" : ''), $supplier, supplierId: $supplier->id);

            return $q->fresh();
        });
    }
}
