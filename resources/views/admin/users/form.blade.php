@php($controlClasses = 'mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600')

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <label for="user-name" class="block text-sm font-medium">Nama</label>
        <input id="user-name" name="name" value="{{ old('name', $user->name) }}" required @if($errors->has('name')) aria-invalid="true" aria-describedby="user-name-error" @endif class="{{ $controlClasses }} {{ $errors->has('name') ? 'border-danger focus:border-danger focus:ring-danger' : '' }}">
        @error('name')<p id="user-name-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="user-email" class="block text-sm font-medium">Email</label>
        <input id="user-email" name="email" type="email" value="{{ old('email', $user->email) }}" required @if($errors->has('email')) aria-invalid="true" aria-describedby="user-email-error" @endif class="{{ $controlClasses }} {{ $errors->has('email') ? 'border-danger focus:border-danger focus:ring-danger' : '' }}">
        @error('email')<p id="user-email-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="user-employee-number" class="block text-sm font-medium">Nomor pegawai</label>
        <input id="user-employee-number" name="employee_number" value="{{ old('employee_number', $user->employee_number) }}" @if($errors->has('employee_number')) aria-invalid="true" aria-describedby="user-employee-number-error" @endif class="{{ $controlClasses }} {{ $errors->has('employee_number') ? 'border-danger focus:border-danger focus:ring-danger' : '' }}">
        @error('employee_number')<p id="user-employee-number-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="user-phone" class="block text-sm font-medium">Nomor telepon</label>
        <input id="user-phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" @if($errors->has('phone')) aria-invalid="true" aria-describedby="user-phone-error" @endif class="{{ $controlClasses }} {{ $errors->has('phone') ? 'border-danger focus:border-danger focus:ring-danger' : '' }}">
        @error('phone')<p id="user-phone-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="user-department" class="block text-sm font-medium">Unit kerja</label>
        <select id="user-department" name="department_id" @if($errors->has('department_id')) aria-invalid="true" aria-describedby="user-department-error" @endif class="{{ $controlClasses }} {{ $errors->has('department_id') ? 'border-danger focus:border-danger focus:ring-danger' : '' }}">
            <option value="">Tanpa unit</option>
            @foreach($departments as $department)
                <option value="{{ $department->id }}" @selected(old('department_id', $user->department_id) == $department->id)>{{ $department->name }}</option>
            @endforeach
        </select>
        @error('department_id')<p id="user-department-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
    </div>
</div>
