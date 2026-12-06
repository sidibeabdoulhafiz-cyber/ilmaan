@php use App\Support\Money; @endphp
{{-- CDC 12, plan B: pay by Mobile Money transfer, then send the receipt; a manager checks it. --}}
@if ($transfer !== [])
    <section class="card grid gap-4" aria-labelledby="transfer-title">
        @if ($pendingProof)
            <h2 id="transfer-title" class="text-lg font-semibold">{{ __('client.transfer_title') }}</h2>
            <p class="alert alert-info" role="status"><x-ui.icon name="clock" class="size-5 shrink-0" />{{ __('client.proof_pending', ['reference' => $pendingProof->reference, 'date' => $pendingProof->created_at->format('d/m/Y H:i')]) }}</p>
        @else
            <details class="group grid gap-4" @if ($errors->hasAny(['operator', 'reference', 'screenshot']) || $lastRejectedProof) open @endif>
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3">
                    <h2 id="transfer-title" class="text-lg font-semibold">{{ __('client.transfer_title') }}</h2>
                    <x-ui.icon name="arrow" class="size-5 shrink-0 rotate-90 transition-transform group-open:-rotate-90" />
                </summary>
                <div class="mt-3 grid gap-4">
                    @if ($lastRejectedProof)
                        <p class="alert alert-danger" role="alert"><x-ui.icon name="alert" class="size-5 shrink-0" />{{ __('client.proof_rejected', ['reason' => $lastRejectedProof->rejection_reason]) }}</p>
                    @endif
                    <p class="text-ink-soft">{{ __('client.transfer_intro', ['amount' => Money::fcfa($invoice->amountDue()), 'number' => $invoice->number]) }}</p>
                    <ul class="grid gap-2">
                        @foreach ($transfer as $account)
                            <li class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 rounded-lg border border-line px-4 py-3">
                                <span class="font-medium">{{ $account['operator']->label() }}</span>
                                <span class="font-semibold tabular-nums">{{ $account['number'] }}</span>
                                @if ($account['holder'])<span class="w-full text-sm text-muted">{{ $account['holder'] }}</span>@endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($transferInstructions)<p class="text-sm whitespace-pre-line text-ink-soft">{{ $transferInstructions }}</p>@endif
                    <form method="POST" action="{{ route('client.invoices.proof', $invoice) }}" enctype="multipart/form-data" class="grid gap-4 border-t border-line pt-4" data-busy>
                        @csrf
                        <div class="grid gap-1.5">
                            <label for="operator" class="label">{{ __('client.transfer_operator') }}</label>
                            <select id="operator" name="operator" class="field" required @error('operator') aria-invalid="true" @enderror>
                                @foreach ($transfer as $account)
                                    <option value="{{ $account['operator']->value }}" @selected(old('operator') === $account['operator']->value)>{{ $account['operator']->label() }}</option>
                                @endforeach
                            </select>
                            @error('operator')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <x-field name="reference" :label="__('client.transfer_reference')" autocomplete="off" maxlength="60" required :hint="__('client.transfer_reference_hint')" />
                        <div class="grid gap-1.5">
                            <label for="screenshot" class="label">{{ __('client.transfer_screenshot') }}</label>
                            <input id="screenshot" name="screenshot" type="file" accept="image/jpeg,image/png,image/webp" required class="field py-3" @error('screenshot') aria-invalid="true" @enderror>
                            @error('screenshot')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <button class="btn btn-outline w-full sm:w-auto sm:justify-self-start"><span class="spinner busy-spinner"></span>{{ __('client.transfer_submit') }}</button>
                    </form>
                </div>
            </details>
        @endif
    </section>
@endif
