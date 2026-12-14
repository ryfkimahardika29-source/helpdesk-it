@if ($attachments->isNotEmpty())
    <ul class="mt-3 flex flex-wrap gap-2">
        @foreach ($attachments as $attachment)
            <li>
                <a href="{{ route('attachments.show', $attachment) }}" target="_blank" rel="noopener" class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white p-1.5 pr-3 text-xs text-slate-700 hover:border-indigo-300">
                    @if ($attachment->isImage())
                        <img src="{{ route('attachments.show', $attachment) }}" alt="" class="size-10 rounded object-cover" loading="lazy">
                    @else
                        <span class="grid size-10 place-items-center rounded bg-red-50 text-[10px] font-bold text-red-700">PDF</span>
                    @endif
                    <span>
                        <span class="block max-w-40 truncate font-medium">{{ $attachment->original_name }}</span>
                        <span class="text-slate-500">{{ $attachment->humanSize() }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
