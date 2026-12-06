<?php

namespace App\Actions\Forms;

use App\Actions\Partners\RequestPartnership;
use App\Enums\FieldType;
use App\Enums\RequestType;
use App\Enums\SubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\FormAutoReply;
use App\Notifications\FormSubmitted;
use App\Support\DynamicFields;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

/** Validates against the admin definition, stores privately, then routes the request (CDC 8.1). */
class SubmitForm
{
    public function __invoke(Form $form, Request $request): FormSubmission
    {
        $form->loadMissing('fields');

        $answers = [];
        foreach ($form->fields as $field) {
            $raw = $field->fieldType() === FieldType::File ? $request->file('fields.'.$field->name) : $request->input('fields.'.$field->name);
            $answers[$field->name] = $field->fieldType() === FieldType::File ? $raw : DynamicFields::prepare($field, $raw);
        }

        $attributes = $form->fields->mapWithKeys(fn ($f): array => [$f->name => $f->label])->all();
        $validated = Validator::make($answers, DynamicFields::rules($form->fields, $answers, $form->entity_id), [], $attributes)->validate();

        $data = [];
        foreach ($form->fields as $field) {
            $value = DynamicFields::isVisible($field, $answers) ? ($validated[$field->name] ?? null) : null;
            if ($value instanceof UploadedFile) {
                $value = $value->store('form-uploads/'.$form->id, 'local');
            }
            $data[$field->name] = $value;
        }

        $emailField = $form->fields->first(fn ($f): bool => $f->fieldType() === FieldType::Email);
        $email = $emailField !== null && is_string($data[$emailField->name] ?? null) ? mb_strtolower($data[$emailField->name]) : null;

        $submission = FormSubmission::query()->create([
            'form_id' => $form->id,
            'entity_id' => $form->entity_id,
            'user_id' => $request->user()?->id,
            'data' => $data,
            'email' => $email,
            'status' => SubmissionStatus::New,
            'source_path' => $this->sourcePath($request),
            'utm' => $this->utm($request) ?: null,
            'device' => $this->device((string) $request->userAgent()),
        ]);

        // CDC 8.1: a partnership request from a signed-in account opens a pending partner profile.
        if ($form->request_type === RequestType::Partnership && $request->user() instanceof User) {
            app(RequestPartnership::class)($request->user(), ['organization' => $request->user()->name, 'kind' => 'other'], $submission);
        }

        $this->notifyTeam($form, $submission);
        if ($email !== null && filled($form->autoreply_body)) {
            Notification::route('mail', $email)->notify(new FormAutoReply($form));
        }

        return $submission;
    }

    private function notifyTeam(Form $form, FormSubmission $submission): void
    {
        $recipients = array_values(array_filter($form->recipients ?? [], fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) !== false));

        if ($recipients !== []) {
            Notification::route('mail', $recipients)->notify(new FormSubmitted($submission));

            return;
        }

        // No recipient configured: the administrators receive it.
        Notification::send(User::role(Role::ADMIN)->get(), new FormSubmitted($submission));
    }

    private function sourcePath(Request $request): ?string
    {
        $source = $request->input('source');

        return is_string($source) && str_starts_with($source, '/') && ! str_starts_with($source, '//') ? mb_substr($source, 0, 255) : null;
    }

    /** @return array<string, string> */
    private function utm(Request $request): array
    {
        $utm = [];
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $key) {
            $value = $request->input($key);
            if (is_string($value) && $value !== '') {
                $utm[$key] = mb_substr($value, 0, 120);
            }
        }

        return $utm;
    }

    private function device(string $userAgent): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet/i', $userAgent) => 'tablet',
            (bool) preg_match('/Mobile|Android|iPhone/i', $userAgent) => 'mobile',
            default => 'desktop',
        };
    }
}
