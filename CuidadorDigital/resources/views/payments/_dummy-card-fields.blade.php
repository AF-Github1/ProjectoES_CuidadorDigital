@php
    $holderValue = old('card_holder', $defaultHolder ?? auth('client')->user()?->name ?? '');
    $numberValue = old('card_number', '4242 4242 4242 4242');
    $expiryValue = old('card_expiry', $defaultExpiry ?? now()->addYears(2)->format('m/y'));
    $cvcValue = old('card_cvc', '123');
@endphp

<div class="space-y-4">
    <div>
        <label for="card-holder" class="form-label">Titular do cartão <span class="text-status-overdue" aria-hidden="true">*</span></label>
        <input
            id="card-holder"
            name="card_holder"
            type="text"
            value="{{ $holderValue }}"
            required
            autocomplete="cc-name"
            class="input mt-1.5 @error('card_holder') input-error @enderror"
        >
        @error('card_holder')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="card-number" class="form-label">Número do cartão (fictício) <span class="text-status-overdue" aria-hidden="true">*</span></label>
        <input
            id="card-number"
            name="card_number"
            type="text"
            inputmode="numeric"
            value="{{ $numberValue }}"
            placeholder="4242 4242 4242 4242"
            required
            class="input mt-1.5 font-mono @error('card_number') input-error @enderror"
        >
        @error('card_number')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="card-expiry" class="form-label">Validade (MM/AA) <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input
                id="card-expiry"
                name="card_expiry"
                type="text"
                value="{{ $expiryValue }}"
                placeholder="11/28"
                required
                class="input mt-1.5 font-mono @error('card_expiry') input-error @enderror"
            >
            @error('card_expiry')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="card-cvc" class="form-label">CVC (3 dígitos) <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input
                id="card-cvc"
                name="card_cvc"
                type="text"
                inputmode="numeric"
                value="{{ $cvcValue }}"
                placeholder="123"
                required
                class="input mt-1.5 font-mono @error('card_cvc') input-error @enderror"
            >
            @error('card_cvc')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>
</div>
