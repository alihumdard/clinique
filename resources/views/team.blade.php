@extends('layouts.app')

@section('title', 'Notre équipe - ' . config('app.name'))
@section('meta_description', "La Clinique Juridique FSJP-UAM est portee par une equipe d'enseignants encadrants, d'etudiants en droit et de professionnels partenaires.")

@section('content')

    <x-page-hero
        image="photos/hero-equipe"
        imagePosition="object-right-top"
        :title="__('Notre équipe')"
        subtitle="Coordonnateur, encadrants et étudiants cliniciens — une équipe pluridisciplinaire au service de la justice."
        :breadcrumb="[
            ['label' => __('Accueil'), 'url' => route('home')],
            ['label' => __('La Clinique'), 'url' => route('about')],
            ['label' => __('Équipe')],
        ]"
    />

    {{-- ============ INTRO + STATS PANEL ============ --}}
    <section class="mx-auto max-w-7xl px-4 py-12 sm:py-16 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-2">
            <div>
                <x-eyebrow>Qui sommes-nous ?</x-eyebrow>
                <h2 class="mt-2 text-3xl font-bold leading-tight text-slate-900">
                    Une équipe pluridisciplinaire
                    <span class="block">au service des citoyens</span>
                </h2>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-600">
                    La Clinique Juridique FSJP-UAM est portée par une équipe d'enseignants-chercheurs, de magistrats et d'avocats
                    encadrants et d'étudiants cliniciens en droit. Ensemble, ils
                    travaillent à offrir une assistance juridique gratuite et de qualité à toute personne
                    qui en a besoin.
                </p>
            </div>

            <div class="overflow-hidden rounded-xl border border-primary-100 bg-primary-50/60">
                <div class="grid grid-cols-2 divide-x divide-y divide-primary-100">
                    @php
                        // A tile reading "0" says the Clinic has no staff;
                        // until it lists some, the fourth tile counts the
                        // whole team instead.
                        $tileCounts = $counts->merge(['total' => $counts->sum()]);
                    @endphp
                    @foreach ([
                        ['icon' => 'book',      'key' => 'enseignants',   'title' => 'Encadrants',                'sub' => 'Enseignants et praticiens'],
                        ['icon' => 'users',     'key' => 'etudiants',     'title' => 'Étudiants cliniciens',      'sub' => 'Étudiants engagés'],
                        ['icon' => 'user-plus', 'key' => 'direction',     'title' => 'Coordination',              'sub' => 'Responsable de la Clinique'],
                        ($counts['administratif'] ?? 0) > 0
                            ? ['icon' => 'document', 'key' => 'administratif', 'title' => 'Personnel administratif', 'sub' => 'Membres de soutien']
                            : ['icon' => 'users',    'key' => 'total',         'title' => "Membres de l'équipe",    'sub' => 'Au service des citoyens'],
                    ] as $s)
                    <div class="flex min-w-0 flex-col items-start gap-2.5 p-3.5 sm:p-6 lg:flex-row lg:items-center lg:gap-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-primary-600 sm:h-14 sm:w-14">
                            <x-icon :name="$s['icon']" class="h-5 w-5 sm:h-7 sm:w-7" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-xs text-slate-500">{{ $s['title'] }}</p>
                            <p class="text-lg font-bold text-slate-900 sm:text-2xl">
                                {{ $tileCounts[$s['key']] ?? 0 }}
                            </p>
                            <p class="truncate text-xs text-slate-500">{{ $s['sub'] }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ============ CONSEIL DE LA CLINIQUE ============ --}}
    @if(($groups['conseil'] ?? collect())->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-12 sm:py-16 sm:px-6 lg:px-8">
            <x-eyebrow>Conseil</x-eyebrow>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">Membres du conseil de la clinique</h2>

            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($groups['conseil'] as $member)
                    <x-profile-card
                        size="card"
                        :image-url="$member->hasPhoto() ? $member->photoUrl() : null"
                        :name="$member->name"
                        :role="$member->role"
                        :bio="$member->bio"
                        :email="$member->email"
                        :initials="$member->initials()"
                    />
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============ DIRECTION ============ --}}
    @if(($groups['direction'] ?? collect())->isNotEmpty())
        <section class="bg-slate-50 py-12 sm:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-eyebrow>Coordination</x-eyebrow>
                <h2 class="mt-2 text-2xl font-bold text-slate-900">Coordinateur de la Clinique Juridique</h2>

                <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
                    @foreach ($groups['direction'] as $member)
                        <x-profile-card
                            size="large"
                            :image-url="$member->hasPhoto() ? $member->photoUrl() : null"
                            :name="$member->name"
                            :role="$member->role"
                            :bio="$member->bio"
                            :email="$member->email"
                            :linkedin="$member->linkedin"
                            :initials="$member->initials()"
                        />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ ENSEIGNANTS ENCADRANTS ============ --}}
    @if(($groups['enseignants'] ?? collect())->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-12 sm:py-16 sm:px-6 lg:px-8">
            <x-eyebrow>Encadrement</x-eyebrow>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">Les encadrants</h2>

            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($groups['enseignants'] as $member)
                    <x-profile-card
                        size="card"
                        :image-url="$member->hasPhoto() ? $member->photoUrl() : null"
                        :name="$member->name"
                        :role="$member->role"
                        :bio="$member->bio"
                        :email="$member->email"
                        :initials="$member->initials()"
                    />
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============ ÉTUDIANTS ============ --}}
    @if(($groups['etudiants'] ?? collect())->isNotEmpty())
        <section class="bg-slate-50 py-12 sm:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <x-eyebrow>Étudiants cliniciens</x-eyebrow>
                        <h2 class="mt-2 text-2xl font-bold text-slate-900">Les étudiants cliniciens</h2>
                    </div>
                    <div class="flex items-center gap-3">
                        <x-button :href="route('join')" variant="primary" class="self-start rounded-full! sm:self-auto">{{ __('Rejoindre la Clinique') }}</x-button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($groups['etudiants'] as $member)
                        <x-profile-card
                            size="compact"
                            :image-url="$member->hasPhoto() ? $member->photoUrl() : null"
                            :name="$member->name"
                            :role="$member->role"
                            :bio="$member->bio"
                            :initials="$member->initials()"
                        />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ PERSONNEL ADMINISTRATIF ============ --}}
    @if(($groups['administratif'] ?? collect())->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-12 sm:py-16 sm:px-6 lg:px-8">
            <x-eyebrow>Personnel d'appui</x-eyebrow>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">Personnel d'appui administratif et technique</h2>

            <div class="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-3">
                @foreach ($groups['administratif'] as $member)
                    <x-profile-card
                        size="horizontal"
                        :image-url="$member->hasPhoto() ? $member->photoUrl() : null"
                        :name="$member->name"
                        :role="$member->role"
                        :bio="$member->bio"
                        :email="$member->email"
                        :initials="$member->initials()"
                    />
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============ INLINE CTA ============ --}}
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <x-inline-cta
            icon="users"
            :title="__('Vous souhaitez rejoindre la Clinique ?')"
            button-label="Candidater"
            :button-href="route('join')"
        >
            Vous êtes étudiant en droit à la FSJP ? Rejoignez notre équipe de cliniciens et mettez vos
            connaissances au service des citoyens.
        </x-inline-cta>
    </section>

@endsection
