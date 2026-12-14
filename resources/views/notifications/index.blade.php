<x-layouts.app title="Notifikasi">
    <div class="mx-auto max-w-3xl">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h1 class="text-2xl font-bold text-slate-900">Notifikasi</h1>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Tandai semua sudah dibaca</button>
                </form>
            @endif
        </div>

        <ul class="card mt-6 divide-y divide-slate-100">
            @forelse ($notifications as $notification)
                <li>
                    <a href="{{ route('notifications.open', $notification->id) }}" @class(['flex gap-3 px-5 py-4 hover:bg-slate-50', 'bg-indigo-50/50' => $notification->unread()])>
                        <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-indigo-600' => $notification->unread(), 'bg-transparent' => $notification->read()])></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs text-slate-500">{{ $notification->data['code'] ?? '' }} · {{ $notification->created_at->diffForHumans() }}</span>
                            <span @class(['block text-sm', 'font-semibold text-slate-900' => $notification->unread(), 'text-slate-700' => $notification->read()])>{{ $notification->data['message'] ?? '' }}</span>
                        </span>
                    </a>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-slate-500">Belum ada notifikasi.</li>
            @endforelse
        </ul>

        @if ($notifications->hasPages())
            <div class="mt-4">{{ $notifications->links() }}</div>
        @endif
    </div>
</x-layouts.app>
