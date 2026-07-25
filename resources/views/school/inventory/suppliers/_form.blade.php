@csrf
@php $taxIdName = auth()->user()->school->inventory_tax_id_name ?? 'GSTIN'; @endphp

<div class="tpl-card-body">
    <div class="row">
        <div class="col-md-6 form-group">
            <label for="name">Supplier Name <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name', $supplier->name ?? '') }}" required>
            @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
        <div class="col-md-6 form-group">
            <label for="contact_person">Contact Person</label>
            <input type="text" name="contact_person" id="contact_person" class="form-control"
                   value="{{ old('contact_person', $supplier->contact_person ?? '') }}">
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 form-group">
            <label for="phone">Mobile Number</label>
            <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror"
                   value="{{ old('phone', $supplier->phone ?? '') }}">
            @error('phone')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
        <div class="col-md-6 form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email', $supplier->email ?? '') }}">
            @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 form-group">
            <label for="supplier_type">Supplier Type <span class="text-danger">*</span></label>
            <select name="supplier_type" id="supplier_type" class="form-control @error('supplier_type') is-invalid @enderror" required>
                @foreach(['general' => 'General', 'book_vendor' => 'Book Vendor', 'uniform_vendor' => 'Uniform Vendor', 'medical' => 'Medical', 'other' => 'Other'] as $val => $label)
                    <option value="{{ $val }}" {{ old('supplier_type', $supplier->supplier_type ?? 'general') == $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            @error('supplier_type')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
        <div class="col-md-4 form-group">
            <label for="gstin">{{ $taxIdName }}</label>
            <input type="text" name="gstin" id="gstin" class="form-control @error('gstin') is-invalid @enderror"
                   value="{{ old('gstin', $supplier->gstin ?? '') }}" maxlength="20">
            @error('gstin')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
        <div class="col-md-4 form-group">
            <label for="pan">PAN</label>
            <input type="text" name="pan" id="pan" class="form-control @error('pan') is-invalid @enderror"
                   value="{{ old('pan', $supplier->pan ?? '') }}" maxlength="15">
            @error('pan')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
    </div>

    <div class="form-group">
        <label for="address">Address</label>
        <textarea name="address" id="address" class="form-control" rows="3">{{ old('address', $supplier->address ?? '') }}</textarea>
    </div>

    <div class="form-group mb-0">
        <label>Status</label>
        <div class="d-flex align-items-center" style="gap:10px;">
            <input type="hidden" name="is_active" value="0">
            {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
            <label class="tpl-switch mb-0">
                <input type="checkbox" id="supplier_is_active" name="is_active" value="1"
                       {{ old('is_active', $supplier->is_active ?? true) ? 'checked' : '' }}>
                <span class="slider"></span>
            </label>
            <label for="supplier_is_active" class="mb-0 font-weight-normal" style="cursor:pointer;">
                Active &mdash; available when raising purchase orders and payments
            </label>
        </div>
    </div>
</div>

<div class="tpl-card-foot">
    <a href="{{ route('school.inventory.suppliers.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary">
        <i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}
    </button>
</div>
