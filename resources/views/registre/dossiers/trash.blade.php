@extends('layouts.registre')

@section('title', 'Corbeille des dossiers')

@section('content')

    <p class="text-sm text-slate-500">
        <a href="{{ route('registre.dossiers') }}" class="hover:text-slate-700">Dossiers</a>
        <span aria-hidden="true">&rsaquo;</span>
        <span class="text-slate-700">Corbeille</span>
    </p>

    <div class="mt-3">
        <h1 class="text-2xl font-bold text-slate-900">Corbeille des dossiers</h1>
        <p class="mt-1.5 text-sm text-slate-600">
            Les dossiers supprimés, avec leurs documents et leur historique. Un dossier restauré reprend sa place dans la liste.
        </p>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="whitespace-nowrap border-b border-slate-100 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th scope="col" class="px-4 py-3">Référence</th>
                        <th scope="col" class="px-4 py-3">Demandeur</th>
                        <th scope="col" class="px-4 py-3">Objet</th>
                        <th scope="col" class="px-4 py-3">Statut</th>
                        <th scope="col" class="px-4 py-3">Supprimé le</th>
                        <th scope="col" class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($dossiers as $dossier)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">{{ $dossier->reference }}</td>
                            <td class="px-4 py-3">
                                <span class="block font-medium text-slate-900">{{ $dossier->applicant?->fullName() }}</span>
                                <span class="block text-xs text-slate-500">{{ $dossier->applicant?->phone }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="block max-w-xs truncate text-slate-700">{{ $dossier->subject }}</span>
                                <span class="block text-xs text-slate-500">{{ $dossier->legal_domain }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block whitespace-nowrap rounded bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                    {{ $dossier->status?->label }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                {{ $dossier->deleted_at?->translatedFormat('j M Y, H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <form method="POST" action="{{ route('registre.dossiers.restore', $dossier) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-primary-700 hover:bg-slate-50">
                                        Restaurer
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                La corbeille est vide.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($dossiers->hasPages())
        <div class="mt-5">{{ $dossiers->links() }}</div>
    @endif

@endsection
