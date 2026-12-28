@php
    use App\Support\HtmlTextFormatter;

    $formattedTime = $result->tookMs >= 1000
        ? number_format($result->tookMs / 1000, 2, '.', ' ').' с ('.number_format($result->tookMs, 0, '.', ' ').' мс)'
        : number_format($result->tookMs, 2, '.', ' ').' мс';
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вопросы — {{ config('app.name', 'Elasticsearch') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#fdfdfc] font-sans text-[#1b1b18] antialiased selection:bg-[#f53003]/15 selection:text-[#f53003]">
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="mb-6 rounded-lg border border-[#e3e3e0] bg-white p-5">
            <form method="GET" action="{{ url('/') }}" class="space-y-4">
                <div class="flex flex-col gap-2.5 sm:flex-row">
                    <div class="flex-1">
                        <label for="q" class="sr-only">Поисковый запрос</label>
                        <input
                            id="q"
                            name="q"
                            type="search"
                            value="{{ old('q', $filter->query) }}"
                            placeholder="Поиск по заголовку и описанию вопроса..."
                            class="w-full rounded-md border border-[#e3e3e0] bg-[#fdfdfc] px-3.5 py-2 text-sm text-[#1b1b18] placeholder:text-[#a1a09a] transition focus:border-[#f53003] focus:bg-white focus:ring-2 focus:ring-[#f53003]/15 focus:outline-none"
                        >
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="inline-flex cursor-pointer items-center justify-center rounded-md bg-[#1b1b18] px-5 py-2 text-sm font-medium text-white transition hover:bg-black focus:ring-2 focus:ring-[#1b1b18]/30 focus:outline-none"
                        >
                            Найти
                        </button>
                        @if ($filter->hasActiveFilters())
                            <a
                                href="{{ url('/') }}"
                                class="inline-flex items-center justify-center rounded-md border border-[#e3e3e0] px-4 py-2 text-sm font-medium text-[#706f6c] transition hover:border-[#f53003]/40 hover:text-[#f53003]"
                            >
                                Сбросить
                            </a>
                        @endif
                    </div>
                </div>

                <label for="in_answers" class="inline-flex cursor-pointer items-center gap-2 text-xs text-[#706f6c] hover:text-[#1b1b18]">
                    <input
                        id="in_answers"
                        name="in_answers"
                        type="checkbox"
                        value="1"
                        @checked($filter->searchInAnswers)
                        class="h-3.5 w-3.5 rounded border-[#d6d6d2] accent-[#f53003]"
                    >
                    <span>Искать также в тексте ответов</span>
                </label>

                <div class="grid grid-cols-1 gap-3 border-t border-[#ecece9] pt-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="tag" class="mb-1 block text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">Тег</label>
                        <input
                            id="tag"
                            name="tag"
                            type="text"
                            list="tags-example"
                            value="{{ old('tag', $filter->tag) }}"
                            placeholder="php, javascript..."
                            class="w-full rounded-md border border-[#e3e3e0] bg-[#fdfdfc] px-3 py-1.5 font-mono text-xs text-[#1b1b18] placeholder:font-sans placeholder:text-[#a1a09a] transition focus:border-[#f53003] focus:bg-white focus:ring-2 focus:ring-[#f53003]/15 focus:outline-none"
                        >
                        <datalist id="tags-example">
                            @foreach ($tegsExample as $tagName)
                                <option value="{{ $tagName }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label for="complexity" class="mb-1 block text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">Сложность</label>
                        <select
                            id="complexity"
                            name="complexity"
                            class="w-full rounded-md border border-[#e3e3e0] bg-[#fdfdfc] px-3 py-1.5 text-sm text-[#1b1b18] transition focus:border-[#f53003] focus:bg-white focus:ring-2 focus:ring-[#f53003]/15 focus:outline-none"
                        >
                            <option value="">Любая</option>
                            @foreach ($complexities as $complexity)
                                <option value="{{ $complexity }}" @selected($filter->complexity === $complexity)>
                                    {{ $complexity }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="author" class="mb-1 block text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">Автор</label>
                        <input
                            id="author"
                            name="author"
                            type="text"
                            value="{{ old('author', $filter->author) }}"
                            placeholder="Ник автора"
                            class="w-full rounded-md border border-[#e3e3e0] bg-[#fdfdfc] px-3 py-1.5 text-sm text-[#1b1b18] placeholder:text-[#a1a09a] transition focus:border-[#f53003] focus:bg-white focus:ring-2 focus:ring-[#f53003]/15 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="answer_author" class="mb-1 block text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">Автор ответа</label>
                        <input
                            id="answer_author"
                            name="answer_author"
                            type="text"
                            value="{{ old('answer_author', $filter->answerAuthor) }}"
                            placeholder="Ник автора ответа"
                            class="w-full rounded-md border border-[#e3e3e0] bg-[#fdfdfc] px-3 py-1.5 text-sm text-[#1b1b18] placeholder:text-[#a1a09a] transition focus:border-[#f53003] focus:bg-white focus:ring-2 focus:ring-[#f53003]/15 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="has_accepted" class="mb-1 block text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">Статус решения</label>
                        <select
                            id="has_accepted"
                            name="has_accepted"
                            class="w-full rounded-md border border-[#e3e3e0] bg-[#fdfdfc] px-3 py-1.5 text-sm text-[#1b1b18] transition focus:border-[#f53003] focus:bg-white focus:ring-2 focus:ring-[#f53003]/15 focus:outline-none"
                        >
                            <option value="">Все вопросы</option>
                            <option value="1" @selected($filter->hasAccepted === true)>С принятым ответом</option>
                            <option value="0" @selected($filter->hasAccepted === false)>Без принятого ответа</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="date_from" class="mb-1 block text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">Дата от</label>
                            <input
                                id="date_from"
                                name="date_from"
                                type="date"
                                value="{{ old('date_from', $filter->dateFrom) }}"
                                class="w-full rounded-md border border-[#e3e3e0] bg-[#fdfdfc] px-2 py-1.5 text-xs text-[#1b1b18] transition focus:border-[#f53003] focus:bg-white focus:ring-2 focus:ring-[#f53003]/15 focus:outline-none"
                            >
                        </div>
                        <div>
                            <label for="date_to" class="mb-1 block text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">Дата до</label>
                            <input
                                id="date_to"
                                name="date_to"
                                type="date"
                                value="{{ old('date_to', $filter->dateTo) }}"
                                class="w-full rounded-md border border-[#e3e3e0] bg-[#fdfdfc] px-2 py-1.5 text-xs text-[#1b1b18] transition focus:border-[#f53003] focus:bg-white focus:ring-2 focus:ring-[#f53003]/15 focus:outline-none"
                            >
                        </div>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="rounded-md border border-[#f53003]/30 bg-[#fff2f2] p-3 text-xs text-[#c81e1e]">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </form>
        </section>

        <main>
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-[#e3e3e0] pb-3.5 text-sm">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[#52524e]">
                        <span>Найдено:</span>
                        <span class="font-mono font-semibold text-[#1b1b18]">{{ number_format($result->total, 0, '.', ' ') }}</span>
                        <span>за</span>
                        <span class="font-mono font-semibold text-[#f53003]">{{ $formattedTime }}</span>
                    </div>

                    <div class="flex items-center gap-3 text-xs text-[#706f6c]">
                        @if ($result->total > 0)
                            <span class="font-mono">
                                {{ $result->questions->currentPage() }} / {{ number_format($result->questions->lastPage(), 0, '.', ' ') }}
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 rounded border border-[#e3e3e0] bg-white px-2 py-0.5 font-mono text-[11px] font-medium text-[#1b1b18]">
                            <span class="h-1.5 w-1.5 rounded-full {{ str_contains($result->engine, 'fallback') ? 'bg-amber-500' : 'bg-[#f53003]' }}"></span>
                            {{ $result->engine }}
                        </span>
                    </div>
                </div>

                @if ($result->aggregations !== null && ! $result->aggregations->isEmpty())
                    <section class="mb-5 grid grid-cols-1 gap-4 rounded-lg border border-[#e3e3e0] bg-white p-4 lg:grid-cols-3">
                        <div>
                            <div class="mb-2 text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">
                                Топ тегов
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($result->aggregations->tags as $bucket)
                                    @php
                                        $isActiveTag = $filter->tag !== null && mb_strtolower($filter->tag) === mb_strtolower($bucket['key']);
                                    @endphp
                                    <a
                                        href="{{ url('/').'?'.http_build_query(array_merge(request()->except('page'), ['tag' => $bucket['key']])) }}"
                                        class="inline-flex items-center gap-1.5 rounded border px-2 py-0.5 font-mono text-[11px] transition {{ $isActiveTag ? 'border-[#f53003] bg-[#fff2f2] text-[#f53003]' : 'border-[#e3e3e0] bg-[#f7f7f5] text-[#52524e] hover:border-[#f53003]/40 hover:bg-[#fff2f2] hover:text-[#f53003]' }}"
                                    >
                                        <span>{{ $bucket['key'] }}</span>
                                        <span class="text-[10px] text-[#706f6c]">{{ number_format($bucket['count'], 0, '.', ' ') }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div class="mb-2 text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">
                                Сложность
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($result->aggregations->complexities as $bucket)
                                    @php
                                        $isActiveComplexity = $filter->complexity === $bucket['key'];
                                    @endphp
                                    <a
                                        href="{{ url('/').'?'.http_build_query(array_merge(request()->except('page'), ['complexity' => $bucket['key']])) }}"
                                        class="inline-flex items-center gap-1.5 rounded border px-2 py-0.5 text-xs transition {{ $isActiveComplexity ? 'border-[#f53003] bg-[#fff2f2] text-[#f53003]' : 'border-[#e3e3e0] bg-[#f7f7f5] text-[#52524e] hover:border-[#f53003]/40 hover:bg-[#fff2f2] hover:text-[#f53003]' }}"
                                    >
                                        <span>{{ $bucket['key'] }}</span>
                                        <span class="font-mono text-[10px] text-[#706f6c]">{{ number_format($bucket['count'], 0, '.', ' ') }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div class="mb-2 text-[11px] font-semibold tracking-wider text-[#706f6c] uppercase">
                                Статус решения
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <a
                                    href="{{ url('/').'?'.http_build_query(array_merge(request()->except('page'), ['has_accepted' => '1'])) }}"
                                    class="inline-flex items-center gap-1.5 rounded border px-2 py-0.5 text-xs transition {{ $filter->hasAccepted === true ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-[#e3e3e0] bg-[#f7f7f5] text-[#52524e] hover:border-emerald-300 hover:bg-emerald-50/70 hover:text-emerald-800' }}"
                                >
                                    <span>С решением</span>
                                    <span class="font-mono text-[10px] text-[#706f6c]">{{ number_format($result->aggregations->withAccepted, 0, '.', ' ') }}</span>
                                </a>
                                <a
                                    href="{{ url('/').'?'.http_build_query(array_merge(request()->except('page'), ['has_accepted' => '0'])) }}"
                                    class="inline-flex items-center gap-1.5 rounded border px-2 py-0.5 text-xs transition {{ $filter->hasAccepted === false ? 'border-[#f53003] bg-[#fff2f2] text-[#f53003]' : 'border-[#e3e3e0] bg-[#f7f7f5] text-[#52524e] hover:border-[#f53003]/40 hover:bg-[#fff2f2] hover:text-[#f53003]' }}"
                                >
                                    <span>Без решения</span>
                                    <span class="font-mono text-[10px] text-[#706f6c]">{{ number_format($result->aggregations->withoutAccepted, 0, '.', ' ') }}</span>
                                </a>
                            </div>
                        </div>
                    </section>
                @endif

                @if ($result->questions->isEmpty())
                    <div class="rounded-lg border border-dashed border-[#d6d6d2] bg-white px-6 py-14 text-center">
                        <p class="text-sm font-semibold text-[#1b1b18]">По заданным условиям вопросы не найдены</p>
                        <p class="mt-1 text-xs text-[#706f6c]">Измените поисковый запрос или сбросьте фильтры.</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($result->questions as $question)
                            @php
                                $hasAcceptedAnswer = $question->answers->contains('accepted', true);
                                $complexityClasses = match ($question->complexity) {
                                    'Простой' => 'border-emerald-200 bg-emerald-50/70 text-emerald-800',
                                    'Средний' => 'border-amber-200 bg-amber-50/70 text-amber-800',
                                    'Сложный' => 'border-[#f53003]/25 bg-[#fff2f2] text-[#c81e1e]',
                                    default => 'border-[#e3e3e0] bg-[#f7f7f5] text-[#706f6c]',
                                };
                            @endphp

                            <article class="rounded-lg border border-[#e3e3e0] bg-white p-5 transition hover:border-[#d0d0cb]">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <h2 class="text-[17px] font-semibold leading-snug tracking-tight text-[#1b1b18]">
                                        {{ $question->title }}
                                    </h2>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        @if ($hasAcceptedAnswer)
                                            <span class="inline-flex items-center rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                                Решён
                                            </span>
                                        @endif
                                        <span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-medium {{ $complexityClasses }}">
                                            {{ $question->complexity }}
                                        </span>
                                    </div>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-x-3.5 gap-y-1 text-xs text-[#706f6c]">
                                    <span class="font-mono text-[11px] text-[#a1a09a]">#{{ $question->id }}</span>
                                    <span>
                                        <a
                                            href="{{ url('/').'?'.http_build_query(array_merge(request()->except('page'), ['author' => $question->author])) }}"
                                            class="font-medium text-[#1b1b18] underline decoration-[#e3e3e0] underline-offset-4 transition hover:text-[#f53003] hover:decoration-[#f53003]"
                                        >{{ $question->author }}</a>
                                    </span>
                                    <span class="font-mono text-[11px]">{{ $question->posted_at->format('d.m.Y H:i') }}</span>
                                    <span>{{ number_format($question->view_count, 0, '.', ' ') }} просм.</span>
                                    <span>{{ number_format($question->subscribers_count, 0, '.', ' ') }} подп.</span>
                                </div>

                                @if ($question->tags->isNotEmpty())
                                    <div class="mt-3 flex flex-wrap gap-1.5">
                                        @foreach ($question->tags as $tag)
                                            <a
                                                href="{{ url('/').'?'.http_build_query(array_merge(request()->except('page'), ['tag' => $tag->name])) }}"
                                                class="rounded border border-[#e3e3e0] bg-[#f7f7f5] px-2 py-0.5 font-mono text-[11px] text-[#52524e] transition hover:border-[#f53003]/40 hover:bg-[#fff2f2] hover:text-[#f53003]"
                                            >
                                                {{ $tag->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($question->description !== '')
                                    <div class="mt-3.5 whitespace-pre-line break-words text-[14px] leading-6 text-[#3f3f3c]">
                                        {{ HtmlTextFormatter::toPlainText($question->description) }}
                                    </div>
                                @endif

                                <div class="mt-4 space-y-2 border-t border-[#ecece9] pt-3.5">
                                    @if ($question->comments->isNotEmpty())
                                        <details class="group rounded-md border border-[#ecece9] bg-[#fafaf8]">
                                            <summary class="flex cursor-pointer list-none items-center justify-between px-3.5 py-2 text-xs font-medium text-[#52524e] transition hover:text-[#f53003]">
                                                <span class="flex items-center gap-2">
                                                    <span>Комментарии к вопросу</span>
                                                    <span class="rounded bg-[#ecece9] px-1.5 py-0.5 font-mono text-[10px] text-[#52524e]">{{ $question->comments->count() }}</span>
                                                </span>
                                                <span class="text-[#a1a09a] transition group-open:rotate-180">▾</span>
                                            </summary>
                                            <div class="divide-y divide-[#ecece9] border-t border-[#ecece9] px-3.5 py-1.5">
                                                @foreach ($question->comments as $comment)
                                                    <div class="py-2 text-xs">
                                                        <div class="mb-1 flex items-center gap-2 text-[#706f6c]">
                                                            <span class="font-semibold text-[#1b1b18]">{{ $comment->author }}</span>
                                                            <span class="font-mono text-[11px] text-[#a1a09a]">{{ $comment->posted_at->format('d.m.Y H:i') }}</span>
                                                        </div>
                                                        <div class="whitespace-pre-line break-words leading-5 text-[#3f3f3c]">
                                                            {{ HtmlTextFormatter::toPlainText($comment->body) }}
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </details>
                                    @else
                                        <div class="text-xs text-[#a1a09a]">Комментариев к вопросу нет</div>
                                    @endif

                                    @if ($question->answers->isNotEmpty())
                                        <details class="group rounded-md border border-[#ecece9] bg-[#fafaf8]">
                                            <summary class="flex cursor-pointer list-none items-center justify-between px-3.5 py-2 text-xs font-medium text-[#52524e] transition hover:text-[#f53003]">
                                                <span class="flex items-center gap-2">
                                                    <span>Ответы</span>
                                                    <span class="rounded bg-[#ecece9] px-1.5 py-0.5 font-mono text-[10px] text-[#52524e]">{{ $question->answers->count() }}</span>
                                                </span>
                                                <span class="text-[#a1a09a] transition group-open:rotate-180">▾</span>
                                            </summary>
                                            <div class="space-y-3 border-t border-[#ecece9] p-3.5">
                                                @foreach ($question->answers as $answer)
                                                    <div class="rounded-md border bg-white p-4 {{ $answer->accepted ? 'border-emerald-300 border-l-2 border-l-emerald-500' : 'border-[#e3e3e0]' }}">
                                                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                                            <div class="flex items-center gap-2 text-[#706f6c]">
                                                                <span class="font-semibold text-[#1b1b18]">{{ $answer->author }}</span>
                                                                <span class="font-mono text-[11px] text-[#a1a09a]">{{ $answer->posted_at->format('d.m.Y H:i') }}</span>
                                                                @if ($answer->accepted)
                                                                    <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                                        Решение
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <span class="font-mono text-[11px] text-[#706f6c]">
                                                                +{{ $answer->upvote_count }}
                                                            </span>
                                                        </div>

                                                        <div class="whitespace-pre-line break-words text-[14px] leading-6 text-[#3f3f3c]">
                                                            {{ HtmlTextFormatter::toPlainText($answer->body) }}
                                                        </div>

                                                        @if ($answer->comments->isNotEmpty())
                                                            <details class="group/comments mt-3 rounded-md border border-[#ecece9] bg-[#fafaf8]">
                                                                <summary class="flex cursor-pointer list-none items-center justify-between px-3 py-1.5 text-xs font-medium text-[#706f6c] transition hover:text-[#f53003]">
                                                                    <span>Комментарии к ответу ({{ $answer->comments->count() }})</span>
                                                                    <span class="text-[#a1a09a] transition group-open/comments:rotate-180">▾</span>
                                                                </summary>
                                                                <div class="divide-y divide-[#ecece9] border-t border-[#ecece9] px-3 py-1.5">
                                                                    @foreach ($answer->comments as $comment)
                                                                        <div class="py-1.5 text-xs">
                                                                            <div class="mb-0.5 flex items-center gap-2 text-[#706f6c]">
                                                                                <span class="font-semibold text-[#1b1b18]">{{ $comment->author }}</span>
                                                                                <span class="font-mono text-[11px] text-[#a1a09a]">{{ $comment->posted_at->format('d.m.Y H:i') }}</span>
                                                                            </div>
                                                                            <div class="whitespace-pre-line break-words leading-5 text-[#3f3f3c]">
                                                                                {{ HtmlTextFormatter::toPlainText($comment->body) }}
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </details>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </details>
                                    @else
                                        <div class="text-xs text-[#a1a09a]">Ответов пока нет</div>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        {{ $result->questions->links() }}
                    </div>
                @endif
            </main>
        </div>
</body>
</html>
