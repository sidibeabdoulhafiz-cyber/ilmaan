<?php

namespace App\Notifications;

use App\Models\FormSubmission;
use App\Support\DynamicFields;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FormSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly FormSubmission $submission) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $form = $this->submission->form;
        $mail = (new MailMessage)
            ->subject(__('emails.form_subject', ['form' => $form->name]))
            ->line($form->request_type->label().' — '.$form->entity->name);

        foreach ($form->fields as $field) {
            if ($field->type->value !== 'file') {
                $mail->line($field->label.' : '.DynamicFields::display($field, $this->submission->answer($field->name)));
            }
        }
        if ($form->sla_hours) {
            $mail->line(__('emails.form_sla', ['hours' => $form->sla_hours]));
        }

        return $mail->action(__('emails.form_action'), url('/admin/form-submissions/'.$this->submission->id));
    }
}
