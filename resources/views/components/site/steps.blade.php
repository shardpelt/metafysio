<x-site.section id="steps" :title="__('How it works')">
    <ol class="mt-6 grid gap-3 md:grid-cols-3">
        @foreach ([
            [$texts['steps.first'], $texts['steps.first_text']],
            [$texts['steps.second'], $texts['steps.second_text']],
            [$texts['steps.third'], $texts['steps.third_text']],
        ] as [$title, $text])
            <li class="flex gap-4 rounded-2xl border bg-card p-6">
                <span aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-teal to-mint font-black">{{ $loop->iteration }}</span>
                <div>
                    <h3 class="text-xl font-semibold tracking-tight">{{ $title }}</h3>
                    <p class="mt-1 text-muted-foreground">{{ $text }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</x-site.section>
