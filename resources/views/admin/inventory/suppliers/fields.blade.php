{{-- Supplier form fields. $s = Supplier (may be new) --}}
<div class="grid gap-3 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="label">Supplier name <span class="text-rose-600">*</span></label>
        <input name="name" value="{{ old('name', $s->name) }}" class="input @error('name') input-error @enderror" required maxlength="255" placeholder="e.g. Kisumu Pharma Distributors">
        @error('name') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div><label class="label">Contact person</label><input name="contact_person" value="{{ old('contact_person', $s->contact_person) }}" class="input"></div>
    <div><label class="label">Phone</label><input name="phone" value="{{ old('phone', $s->phone) }}" class="input" placeholder="07XX XXX XXX"></div>
    <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $s->email) }}" class="input @error('email') input-error @enderror">@error('email') <p class="field-error">{{ $message }}</p> @enderror</div>
    <div><label class="label">KRA PIN</label><input name="kra_pin" value="{{ old('kra_pin', $s->kra_pin) }}" class="input uppercase" placeholder="P0XXXXXXXXX"></div>
    <div><label class="label">Address / location</label><input name="address" value="{{ old('address', $s->address) }}" class="input"></div>
    <div><label class="label">Payment terms</label><input name="payment_terms" value="{{ old('payment_terms', $s->payment_terms) }}" list="payment-terms" class="input" placeholder="e.g. 30 days"><datalist id="payment-terms"><option value="Cash on delivery"><option value="7 days"><option value="30 days"><option value="60 days"></datalist></div>
    <div class="sm:col-span-2"><label class="label">Notes</label><textarea name="notes" rows="2" class="input">{{ old('notes', $s->notes) }}</textarea></div>
</div>
