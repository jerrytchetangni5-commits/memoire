@extends('layouts.etudiant')

@section('title', 'Notifications')
@section('heading', 'Notifications')
@section('subtitle', 'Retrouvez ici les informations concernant votre compte et vos dépôts de mémoires.')

@section('content')
    @if ($nonLues > 0)
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm font-medium text-slate-700">
                {{ $nonLues }} notification{{ $nonLues > 1 ? 's' : '' }} non lue{{ $nonLues > 1 ? 's' : '' }}
            </p>
            <form method="POST" action="{{ route('etudiant.notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg border border-slate-500 bg-white px-4 text-sm font-medium text-slate-800 transition-colors duration-200 hover:bg-slate-50">
                    Tout marquer comme lu
                </button>
            </form>
        </div>
    @endif

    @if ($notifications->isEmpty())
        <div class="rounded-xl border border-slate-300 bg-white p-8 text-center">
            <h2 class="font-heading text-2xl font-semibold">Aucune notification</h2>
            <p class="mx-auto mt-2 max-w-prose text-slate-600">
                Les informations concernant votre compte et vos mémoires apparaîtront ici.
            </p>
        </div>
    @else
        <ul class="divide-y divide-slate-300 rounded-xl border border-slate-300 bg-white">
            @foreach ($notifications as $notification)
                @php $date = $notification->created_at; @endphp
                <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between sm:gap-6 {{ $notification->read_at ? '' : 'bg-blue-50/60' }}">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold text-slate-900">{{ $notification->data['title'] ?? 'Notification' }}</h2>
                            @unless ($notification->read_at)
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-900">Non lue</span>
                            @endunless
                        </div>
                        <p class="mt-1 text-slate-700">{{ $notification->data['message'] ?? 'Vous avez reçu une notification.' }}</p>
                        <time datetime="{{ $date->toIso8601String() }}" class="mt-2 block text-sm text-slate-600">
                            {{ $date->format('d/m/Y à H:i') }}
                        </time>
                    </div>

                    @unless ($notification->read_at)
                        <form method="POST" action="{{ route('etudiant.notifications.read', $notification->id) }}" class="shrink-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg border border-slate-500 bg-white px-4 text-sm font-medium text-slate-800 transition-colors duration-200 hover:bg-slate-50">
                                Marquer comme lue
                            </button>
                        </form>
                    @endunless
                </li>
            @endforeach
        </ul>

        {{ $notifications->links('pagination.etudiant') }}
    @endif
@endsection
