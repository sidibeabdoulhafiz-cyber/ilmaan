<?php

namespace App\Livewire;

use App\Actions\Briefs\SubmitBrief;
use App\Enums\FieldType;
use App\Models\Brief;
use App\Models\BriefAnswer;
use App\Models\BriefQuestion;
use App\Models\Pack;
use App\Support\BriefSummary;
use App\Support\DynamicFields;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * CDC 8.2: one question per screen, visible progress, server autosave on every answer
 * (the browser keeps a local copy too, see the view), resume at the last step.
 */
class BriefWizard extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $briefId;

    public int $step = 0;

    /** @var array<string, mixed> */
    public array $answers = [];

    /** @var TemporaryUploadedFile|null */
    public $upload = null;

    public bool $reviewing = false;

    public function mount(Brief $brief): void
    {
        Gate::authorize('update', $brief);
        $this->briefId = $brief->id;
        $this->answers = $brief->answerMap();
        $this->step = $brief->current_step;
        $this->clampStep();
    }

    public function updatedAnswers(mixed $value, string $key): void
    {
        $name = explode('.', $key)[0];
        $question = $this->questionNamed($name);
        if ($question === null || $question->fieldType() === FieldType::File) {
            return;
        }
        $this->persist($question, DynamicFields::prepare($question, $this->answers[$name] ?? null));
    }

    public function updatedUpload(): void
    {
        $question = $this->current();
        if ($question === null || $question->fieldType() !== FieldType::File) {
            return;
        }
        $this->validate(['upload' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf']], [], ['upload' => $question->label]);
        $path = $this->upload->store('brief-uploads/'.$this->briefId, 'local');
        $this->upload = null;
        $this->answers[$question->name] = $path;
        $this->persist($question, $path);
    }

    /** Called by the browser when it comes back online with answers typed offline. */
    public function restoreLocal(mixed $local): void
    {
        if (! is_array($local)) {
            return;
        }
        foreach ($this->brief()->template->questions as $question) {
            if ($question->fieldType() === FieldType::File || ! array_key_exists($question->name, $local)) {
                continue;
            }
            $value = $local[$question->name];
            if (is_scalar($value) || (is_array($value) && array_filter($value, 'is_string') === $value)) {
                $this->answers[$question->name] = $value;
                $this->persist($question, DynamicFields::prepare($question, $value));
            }
        }
    }

    public function next(): void
    {
        $question = $this->current();
        if ($question !== null && ! $this->validateQuestion($question)) {
            return;
        }
        if ($this->step >= count($this->visible()) - 1) {
            $this->reviewing = true;

            return;
        }
        $this->step++;
        $this->saveStep();
    }

    public function previous(): void
    {
        if ($this->reviewing) {
            $this->reviewing = false;

            return;
        }
        $this->step = max(0, $this->step - 1);
        $this->saveStep();
    }

    public function goTo(int $index): void
    {
        $this->reviewing = false;
        $this->step = $index;
        $this->clampStep();
        $this->saveStep();
    }

    public function submit(SubmitBrief $submit): void
    {
        $brief = $this->brief();
        Gate::authorize('update', $brief);
        $submit($brief);
        session()->flash('status', 'Brief envoyé. Notre équipe revient vers vous très vite.');
        $this->redirectRoute('client.briefs.show', $brief);
    }

    public function render(): View
    {
        $visible = $this->visible();
        $brief = $this->brief();

        return view('livewire.brief-wizard', [
            'brief' => $brief,
            'question' => $this->reviewing ? null : ($visible[$this->step] ?? null),
            'total' => count($visible),
            'summary' => $this->reviewing ? BriefSummary::sections($brief->setRelation('answers', $brief->answers()->with('question')->get())) : [],
            'missing' => $this->reviewing ? BriefSummary::missing($brief, $this->answers) : [],
            'packs' => Pack::query()->published()->where('entity_id', $brief->entity_id)->forBriefTemplate($brief->brief_template_id)->pluck('name', 'id'),
        ]);
    }

    private function validateQuestion(BriefQuestion $question): bool
    {
        $value = $this->answers[$question->name] ?? null;
        $data = [$question->name => $question->fieldType() === FieldType::File ? $value : DynamicFields::prepare($question, $value)];
        $rules = DynamicFields::rules([$question], $this->answers, $this->brief()->entity_id);
        if ($question->fieldType() === FieldType::File) {
            $rules = [$question->name => $question->is_required ? ['required', 'string'] : ['nullable', 'string']];
        }
        $validator = Validator::make($data, $rules, [], [$question->name => $question->label]);
        if ($validator->fails()) {
            foreach ($validator->errors()->messages() as $key => $messages) {
                $this->addError('answers.'.explode('.', $key)[0], $messages[0]);
            }

            return false;
        }

        return true;
    }

    private function persist(BriefQuestion $question, mixed $value): void
    {
        $brief = $this->brief();
        if (! $brief->isEditable()) {
            return;
        }
        BriefAnswer::query()->updateOrCreate(
            ['brief_id' => $brief->id, 'brief_question_id' => $question->id],
            ['value' => $value],
        );
        $brief->touch();
        $this->resetErrorBag('answers.'.$question->name);
    }

    private function saveStep(): void
    {
        $this->brief()->forceFill(['current_step' => $this->step])->save();
    }

    private function clampStep(): void
    {
        $this->step = max(0, min($this->step, count($this->visible()) - 1));
    }

    private function current(): ?BriefQuestion
    {
        return $this->visible()[$this->step] ?? null;
    }

    private function questionNamed(string $name): ?BriefQuestion
    {
        return $this->brief()->template->questions->firstWhere('name', $name);
    }

    /** @return array<int, BriefQuestion> */
    private function visible(): array
    {
        return BriefSummary::visibleQuestions($this->brief(), $this->answers)->all();
    }

    private function brief(): Brief
    {
        /** @var Brief */
        return once(fn () => Brief::query()->with('template.questions')->findOrFail($this->briefId));
    }
}
