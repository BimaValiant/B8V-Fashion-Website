@php
    $isEdit = isset($address);
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="label" class="form-label">Label alamat</label>
        <input id="label" name="label" value="{{ old('label', $address->label ?? '') }}" placeholder="Rumah / Kantor" class="form-input" required>
        @error('label')<p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="recipient_name" class="form-label">Nama penerima</label>
        <input id="recipient_name" name="recipient_name" value="{{ old('recipient_name', $address->recipient_name ?? auth()->user()->name) }}" class="form-input" required>
        @error('recipient_name')<p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="phone" class="form-label">Nomor telepon</label>
        <input id="phone" name="phone" value="{{ old('phone', $address->phone ?? '') }}" inputmode="tel" class="form-input tabular-nums" required>
        @error('phone')<p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="address" class="form-label">Alamat lengkap</label>
        <textarea id="address" name="address" rows="3" class="form-input" required>{{ old('address', $address->address ?? '') }}</textarea>
        @error('address')<p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="city" class="form-label">Kota / kabupaten</label>
        <input id="city" name="city" value="{{ old('city', $address->city ?? '') }}" class="form-input" required>
        @error('city')<p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="postal_code" class="form-label">Kode pos</label>
        <input id="postal_code" name="postal_code" value="{{ old('postal_code', $address->postal_code ?? '') }}" inputmode="numeric" maxlength="10" class="form-input tabular-nums" required>
        @error('postal_code')<p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>@enderror
    </div>
</div>

<label class="mt-4 flex items-center gap-2 text-[13px] font-medium text-ink">
    <input type="checkbox" name="is_default" value="1" class="h-4 w-4 accent-ink" @checked(old('is_default', $address->is_default ?? false))>
    Jadikan alamat utama
</label>
