@use('App\Enums\TicketPriority')
@use('App\Enums\TicketStatus')
@php
    $user = auth()->user();
    $isRequester = $ticket->requester_id === $user->id;
    $staffTransitions = $user->isStaff() ? $transitions : [];
    $requesterCanConfirm = $isRequester && $ticket->status === TicketStatus::Selesai && in_array(TicketStatus::Ditutup, $transitions, true);
    $statusVerbs = [
        'diproses' => 'Mulai kerjakan / proses lagi',
        'menunggu_pengguna' => 'Tunggu jawaban pelapor',
        'selesai' => 'Tandai selesai',
        'ditutup' => 'Tutup tiket',
    ];
@endphp
<x-layouts.app :title="$ticket->code">
    <a href="{{ route('tickets.index') }}" class="text-sm text-slate-500 hover:text-slate-800">&larr; Daftar tiket</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="font-mono text-slate-500">{{ $ticket->code }}</span>
                <x-status-badge :status="$ticket->status" />
                <x-priority-badge :priority="$ticket->priority" />
                @if ($ticket->isOverdue())
                    <span class="badge bg-red-600 text-white">Melewati SLA</span>
                @endif
            </div>
            <h1 class="mt-1 text-2xl font-bold break-words text-slate-900">{{ $ticket->title }}</h1>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($requesterCanConfirm)
                <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">
                    <h2 class="font-semibold text-emerald-900">Apakah masalahnya sudah beres?</h2>
                    <p class="text-sm text-emerald-800">{{ $ticket->assignee?->name ?? 'Teknisi' }} menandai tiket ini selesai {{ $ticket->resolved_at?->diffForHumans() }}. Tutup tiket jika sudah beres, atau buka kembali jika masih bermasalah.</p>
                    <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="mt-3 space-y-3">
                        @csrf
                        @method('PATCH')
                        <textarea name="note" rows="2" maxlength="2000" class="input" placeholder="Catatan (wajib diisi jika masih bermasalah, misalnya apa yang masih terjadi)">{{ old('note') }}</textarea>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" name="status" value="{{ TicketStatus::Ditutup->value }}" class="btn btn-success">Sudah beres, tutup tiket</button>
                            <button type="submit" name="status" value="{{ TicketStatus::Diproses->value }}" class="btn btn-secondary">Masih bermasalah, buka kembali</button>
                        </div>
                    </form>
                </section>
            @endif

            <section class="card p-5">
                <div class="flex items-center gap-3">
                    <x-avatar :user="$ticket->requester" size="size-9 text-xs" />
                    <div class="text-sm">
                        <div class="font-semibold text-slate-900">{{ $ticket->requester->name }}</div>
                        <div class="text-slate-500">{{ $ticket->requester->department ?? 'Tanpa divisi' }} · {{ $ticket->created_at->translatedFormat('d M Y, H:i') }}</div>
                    </div>
                </div>
                <div class="mt-4 text-sm leading-relaxed break-words whitespace-pre-line text-slate-800">{{ $ticket->description }}</div>
                @include('tickets.partials.attachments', ['attachments' => $ticket->attachments])
            </section>

            <section>
                <h2 class="font-semibold text-slate-900">Percakapan <span class="font-normal text-slate-500">({{ $ticket->comments->count() }})</span></h2>
                <ol class="mt-3 space-y-3">
                    @forelse ($ticket->comments as $comment)
                        <li id="komentar-{{ $comment->id }}" @class([
                            'rounded-xl border p-4',
                            'border-amber-200 bg-amber-50' => $comment->is_internal,
                            'border-slate-200 bg-white' => ! $comment->is_internal,
                        ])>
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <x-avatar :user="$comment->author" size="size-7 text-[10px]" />
                                <span class="font-semibold text-slate-900">{{ $comment->author->name }}</span>
                                @if ($comment->author->isStaff())
                                    <span class="badge {{ $comment->author->role->badgeClasses() }}">{{ $comment->author->role->label() }}</span>
                                @endif
                                @if ($comment->is_internal)
                                    <span class="badge bg-amber-200 text-amber-900">Catatan internal</span>
                                @endif
                                <span class="text-slate-500" title="{{ $comment->created_at->translatedFormat('d M Y, H:i') }}">· {{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="mt-2 text-sm leading-relaxed break-words whitespace-pre-line text-slate-800">{{ $comment->body }}</div>
                            @include('tickets.partials.attachments', ['attachments' => $comment->attachments])
                        </li>
                    @empty
                        <li class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">Belum ada komentar.</li>
                    @endforelse
                </ol>

                @if ($ticket->status !== TicketStatus::Ditutup)
                    <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" enctype="multipart/form-data" class="card mt-4 space-y-3 p-4">
                        @csrf
                        <label for="body" class="label">Tulis komentar</label>
                        <textarea id="body" name="body" rows="3" required maxlength="5000" class="input" placeholder="{{ $user->isStaff() ? 'Beri kabar ke pelapor atau minta info tambahan…' : 'Tambahkan info atau jawab pertanyaan teknisi…' }}">{{ old('body') }}</textarea>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-4">
                                <input name="attachments[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" aria-label="Lampiran komentar"
                                    class="max-w-56 text-xs text-slate-600 file:mr-2 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700">
                                @can('addInternalNote', $ticket)
                                    <label class="flex items-center gap-2 text-sm text-amber-800">
                                        <input type="checkbox" name="is_internal" value="1" class="size-4 rounded border-amber-400 text-amber-600">
                                        Catatan internal (tidak terlihat pelapor)
                                    </label>
                                @endcan
                            </div>
                            <button type="submit" class="btn btn-primary">Kirim</button>
                        </div>
                    </form>
                @else
                    <p class="mt-4 rounded-xl bg-slate-100 px-4 py-3 text-sm text-slate-600">Tiket sudah ditutup. Buat tiket baru jika masalah muncul lagi.</p>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <h2 class="font-semibold text-slate-900">Detail</h2>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Kategori</dt><dd class="text-right font-medium text-slate-900">{{ $ticket->category->name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Lokasi</dt><dd class="text-right text-slate-900">{{ $ticket->location ?? '–' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Teknisi</dt><dd class="text-right font-medium text-slate-900">{{ $ticket->assignee?->name ?? 'Belum ditugaskan' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Batas waktu</dt><dd class="text-right"><x-due :ticket="$ticket" /></dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Dibuat</dt><dd class="text-right text-slate-900">{{ $ticket->created_at->translatedFormat('d M Y, H:i') }}</dd></div>
                    @if ($ticket->first_response_at)
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Respons pertama</dt><dd class="text-right text-slate-900">{{ $ticket->first_response_at->translatedFormat('d M Y, H:i') }}</dd></div>
                    @endif
                    @if ($ticket->resolved_at)
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Diselesaikan</dt><dd class="text-right text-slate-900">{{ $ticket->resolved_at->translatedFormat('d M Y, H:i') }}</dd></div>
                    @endif
                    @if ($ticket->closed_at)
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Ditutup</dt><dd class="text-right text-slate-900">{{ $ticket->closed_at->translatedFormat('d M Y, H:i') }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($technicians->isNotEmpty() || $staffTransitions || $user->can('changePriority', $ticket))
                <section class="card space-y-5 p-5">
                    <h2 class="font-semibold text-slate-900">Tindakan</h2>

                    @can('assign', $ticket)
                        <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <label for="assignee_id" class="label">{{ $ticket->assignee ? 'Pindahkan ke teknisi' : 'Tugaskan ke teknisi' }}</label>
                            <div class="flex gap-2">
                                <select id="assignee_id" name="assignee_id" class="input" required>
                                    @foreach ($technicians as $technician)
                                        <option value="{{ $technician->id }}" @selected($ticket->assignee_id === $technician->id)>{{ $technician->name }} · {{ $technician->open_tickets_count }} aktif</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary shrink-0">Simpan</button>
                            </div>
                            <p class="text-xs text-slate-500">Diurutkan dari teknisi dengan tiket aktif paling sedikit.</p>
                        </form>
                    @endcan

                    @if ($staffTransitions)
                        <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <label for="status" class="label">Ubah status</label>
                            <select id="status" name="status" class="input" required>
                                <option value="" disabled selected>Pilih status baru…</option>
                                @foreach ($staffTransitions as $to)
                                    <option value="{{ $to->value }}">{{ $statusVerbs[$to->value] ?? $to->label() }}</option>
                                @endforeach
                            </select>
                            <textarea name="note" rows="2" maxlength="2000" class="input" placeholder="Catatan untuk pelapor (opsional), misalnya apa yang sudah diperbaiki"></textarea>
                            <button type="submit" class="btn btn-primary w-full">Perbarui status</button>
                        </form>
                    @endif

                    @can('changePriority', $ticket)
                        <form method="POST" action="{{ route('tickets.priority', $ticket) }}" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <label for="priority" class="label">Prioritas</label>
                            <div class="flex gap-2">
                                <select id="priority" name="priority" class="input">
                                    @foreach (TicketPriority::cases() as $priority)
                                        <option value="{{ $priority->value }}" @selected($ticket->priority === $priority)>{{ $priority->label() }} ({{ $priority->slaHours() }} jam)</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-secondary shrink-0">Ubah</button>
                            </div>
                            <p class="text-xs text-slate-500">Batas waktu dihitung ulang dari waktu tiket dibuat.</p>
                        </form>
                    @endcan
                </section>
            @endif

            <section class="card p-5">
                <h2 class="font-semibold text-slate-900">Riwayat</h2>
                <ol class="relative mt-4 space-y-4 border-l border-slate-200 pl-5 text-sm">
                    @foreach ($ticket->activities as $activity)
                        @continue($activity->type === \App\Models\TicketActivity::COMMENTED && $activity->note === 'internal' && ! $canSeeInternal)
                        <li class="relative">
                            <span class="absolute top-1.5 -left-[25px] size-2.5 rounded-full border-2 border-white {{ $activity->type === \App\Models\TicketActivity::SLA_BREACHED ? 'bg-red-500' : 'bg-indigo-400' }}"></span>
                            <div class="text-slate-800">{{ $activity->description() }}</div>
                            <div class="text-xs text-slate-500" title="{{ $activity->created_at->translatedFormat('d M Y, H:i') }}">{{ $activity->created_at->diffForHumans() }}</div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
</x-layouts.app>
