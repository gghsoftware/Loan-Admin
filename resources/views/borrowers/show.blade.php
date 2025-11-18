{{-- resources/views/borrowers/show.blade.php --}}
@extends('layouts.app')

@php
  use App\Models\Borrower;
  $pageTitle = 'Borrower Profile';
  $statuses  = Borrower::STATUSES ?? ['active','inactive','delinquent','closed','blacklisted'];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
  {{-- Back link --}}
  <div class="flex items-center justify-between">
    <a href="{{ route('borrowers.index') }}" class="text-sm text-indigo-600 hover:underline">
      ← Back to Borrowers
    </a>
  </div>

  {{-- Flash --}}
  @if(session('success'))
    <div class="px-4 py-3 rounded-xl bg-emerald-50 text-emerald-800 text-sm border border-emerald-200">
      {{ session('success') }}
    </div>
  @endif

  {{-- Card --}}
  <div class="bg-white rounded-2xl shadow-md border border-slate-100 p-6">
    <div class="flex items-start justify-between gap-4 mb-4">
      <div>
        <h1 class="text-xl font-semibold text-slate-900">
          {{ $borrower->full_name }}
        </h1>
        <p class="text-sm text-slate-500">
          Reference: {{ $borrower->reference_no ?: '—' }}
        </p>
      </div>
      <div class="text-right space-y-1">
        <div>
          <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold
            @if($borrower->is_archived)
              bg-slate-200 text-slate-700
            @else
              bg-emerald-50 text-emerald-700
            @endif">
            {{ $borrower->is_archived ? 'Archived' : 'Active Record' }}
          </span>
        </div>
        <div>
          <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold
            @class([
              'bg-green-100 text-green-700' => $borrower->status === 'active',
              'bg-slate-100 text-slate-700' => $borrower->status === 'inactive',
              'bg-yellow-100 text-yellow-800' => $borrower->status === 'delinquent',
              'bg-sky-100 text-sky-700' => $borrower->status === 'closed',
              'bg-red-100 text-red-700' => $borrower->status === 'blacklisted',
            ])
          ">
            Status: {{ ucfirst($borrower->status ?? 'inactive') }}
          </span>
        </div>
      </div>
    </div>

    <div class="grid md:grid-cols-2 gap-4 text-sm">
      <div>
        <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Contact</h2>
        <p class="text-slate-700">
          Email:
          @if($borrower->email)
            <a href="mailto:{{ $borrower->email }}" class="text-indigo-600 hover:underline">
              {{ $borrower->email }}
            </a>
          @else
            <span class="text-slate-400">—</span>
          @endif
        </p>
        <p class="text-slate-700">
          Phone: {{ $borrower->phone ?: '—' }}
        </p>
        <p class="text-slate-700">
          Address: {{ $borrower->address ?: '—' }}
        </p>
      </div>

      <div>
        <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Profile</h2>
        <p class="text-slate-700">Sex: {{ $borrower->sex ?: '—' }}</p>
        <p class="text-slate-700">Occupation: {{ $borrower->occupation ?: '—' }}</p>
        <p class="text-slate-700">
          Birthday:
          {{ $borrower->birthday?->format('M d, Y') ?? '—' }}
        </p>
        <p class="text-slate-700">
          Monthly Income:
          {{ $borrower->monthly_income !== null ? number_format($borrower->monthly_income, 2) : '—' }}
        </p>
        <p class="text-slate-700">
          Civil Status: {{ $borrower->civil_status ?: '—' }}
        </p>
      </div>
    </div>

    <div class="mt-6 text-xs text-slate-400 flex justify-between">
      <span>Created: {{ $borrower->created_at?->format('M d, Y h:ia') }}</span>
      <span>Updated: {{ $borrower->updated_at?->format('M d, Y h:ia') }}</span>
    </div>
  </div>

  {{-- Actions --}}
  <div class="bg-white rounded-2xl shadow border border-slate-100 p-4 space-y-3">
    <h3 class="text-sm font-semibold text-slate-800 mb-1">Actions</h3>
    <div class="flex flex-wrap gap-2">
      <a href="{{ route('borrowers.edit', $borrower) }}" class="btn btn-quiet bg-slate-100 hover:bg-slate-200">
        Edit
      </a>

      {{-- Status change --}}
      <form action="{{ route('borrowers.status', $borrower) }}" method="POST" class="flex items-center gap-2">
        @csrf
        @method('PATCH')
        <select name="status" class="border rounded-lg text-xs px-2 py-1 h-8">
          @foreach($statuses as $s)
            <option value="{{ $s }}" @selected($borrower->status === $s)>{{ ucfirst($s) }}</option>
          @endforeach
        </select>
        <button class="btn btn-quiet text-xs bg-indigo-50 hover:bg-indigo-100">
          Update Status
        </button>
      </form>

      {{-- Archive --}}
      @if(!$borrower->is_archived)
        <form action="{{ route('borrowers.archive', $borrower) }}" method="POST">
          @csrf
          <button class="btn btn-quiet text-xs bg-slate-100 hover:bg-slate-200"
                  onclick="return confirm('Archive this borrower?')">
            Archive
          </button>
        </form>
      @else
        <form action="{{ route('borrowers.unarchive', $borrower) }}" method="POST">
          @csrf
          <button class="btn btn-quiet text-xs bg-emerald-50 hover:bg-emerald-100">
            Unarchive
          </button>
        </form>
      @endif

      {{-- Soft delete --}}
      <form action="{{ route('borrowers.destroy', $borrower) }}" method="POST">
        @csrf
        @method('DELETE')
        <button class="btn btn-quiet text-xs bg-red-50 hover:bg-red-100 text-red-700"
                onclick="return confirm('Soft delete this borrower?')">
          Delete (Soft)
        </button>
      </form>

      {{-- Force delete --}}
      <form action="{{ route('borrowers.forceDestroy', $borrower) }}" method="POST">
        @csrf
        @method('DELETE')
        <button class="btn btn-quiet text-xs bg-red-600 hover:bg-red-700 text-white"
                onclick="return confirm('Permanently delete this borrower? This cannot be undone.')">
          Force Delete
        </button>
      </form>
    </div>
  </div>
</div>
@endsection