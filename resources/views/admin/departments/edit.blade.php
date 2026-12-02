@extends('layouts.app')
@section('title', 'Edit unit kerja')
@section('breadcrumb', 'Unit kerja / Edit')
@section('content')
<h1 class="text-3xl font-semibold">Edit unit kerja</h1><form method="POST" action="{{ route('admin.departments.update', $department) }}" class="mt-6 max-w-2xl space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">@csrf @method('PUT')@include('admin.departments.form')<div class="flex flex-wrap gap-3 border-t border-slate-100 pt-4"><button type="submit" class="app-quick-action">Simpan perubahan</button><a href="{{ route('admin.departments.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a></div></form>
@endsection
