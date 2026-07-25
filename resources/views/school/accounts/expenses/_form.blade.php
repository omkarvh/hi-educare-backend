@csrf
<div class="tpl-card-body">
    <div class="row">
        <div class="col-md-6 form-group">
            <label for="name">Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name', $expense->name ?? '') }}" placeholder="e.g. Electricity bill" required>
            @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 form-group">
            <label for="expense_head_id">Expense Head <span class="text-danger">*</span></label>
            <select name="expense_head_id" class="form-control @error('expense_head_id') is-invalid @enderror" required>
                <option value="">Select Head</option>
                @foreach($expenseHeads as $head)
                    <option value="{{ $head->id }}" {{ (old('expense_head_id', $expense->expense_head_id ?? '') == $head->id) ? 'selected' : '' }}>
                        {{ $head->name }}
                    </option>
                @endforeach
            </select>
            @error('expense_head_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 form-group">
            <label for="date">Date <span class="text-danger">*</span></label>
            <input type="date" class="form-control @error('date') is-invalid @enderror" name="date" value="{{ old('date', isset($expense) ? \Carbon\Carbon::parse($expense->date)->format('Y-m-d') : now()->format('Y-m-d')) }}" required>
            @error('date') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 form-group">
            <label for="amount">Amount <span class="text-danger">*</span></label>
            <div class="input-group">
                <div class="input-group-prepend">
                    <span class="input-group-text">{{ Auth::user()->school->currency_symbol }}</span>
                </div>
                <input type="number" step="0.01" class="form-control @error('amount') is-invalid @enderror" name="amount" value="{{ old('amount', $expense->amount ?? '') }}" placeholder="0.00" required>
            </div>
            @error('amount') <span class="text-danger small">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 form-group">
            <label for="invoice_number">Invoice Number</label>
            <input type="text" class="form-control" name="invoice_number" value="{{ old('invoice_number', $expense->invoice_number ?? '') }}">
        </div>
        <div class="col-md-6 form-group">
            <label for="school_bank_account_id">Bank Account <span class="text-muted">(Optional)</span></label>
            <select name="school_bank_account_id" class="form-control">
                <option value="">— None (Cash / Other) —</option>
                @foreach($bankAccounts as $account)
                    <option value="{{ $account->id }}" {{ (old('school_bank_account_id', $expense->school_bank_account_id ?? '') == $account->id) ? 'selected' : '' }}>
                        {{ $account->display_name }} ({{ ucfirst($account->account_type) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 form-group">
            <label for="attachment">Attachment <span class="text-muted">(PDF, JPG, PNG)</span></label>
            <input type="file" class="form-control-file" name="attachment">
        </div>
        <div class="col-12 form-group mb-0">
            <label for="description">Description</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Optional notes for your records">{{ old('description', $expense->description ?? '') }}</textarea>
        </div>
    </div>
</div>
<div class="tpl-card-foot">
    <a href="{{ route('school.accounts.expenses.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}</button>
</div>
