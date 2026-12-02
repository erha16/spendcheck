@extends('layouts.app')

@section('title', $claim ? 'Perbaiki reimburse' : 'Ajukan reimburse')
@section('breadcrumb', 'Reimburse / '.($claim?->number ?? 'Pengajuan'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ $claim ? route('reimbursements.show', $claim) : route('reimbursements.index') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-success-text underline">Kembali</a>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ $claim ? 'Perbaiki pengajuan' : 'Ajukan reimburse' }}</h1>
        @if($claim)<p class="mt-1 text-sm font-medium text-slate-700">{{ $claim->number }}</p>@endif
        @if($claim?->latestSubmission?->review_reason)<p class="mt-4 rounded-xl border border-warning-border-subtle bg-warning-soft p-3 text-sm text-warning-text">{{ $claim->latestSubmission->review_reason }}</p>@endif

        @include('reimbursements.form')
    </div>
@endsection
