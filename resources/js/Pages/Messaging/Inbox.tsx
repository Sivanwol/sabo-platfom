import { Head, usePage } from '@inertiajs/react';
import { startTransition, useEffect, useEffectEvent, useState } from 'react';

import PlatformChrome from '@/Layouts/PlatformChrome';
import type { SharedPageProps } from '@/types/shared';

interface MessagingRoutes {
    markRead: string;
    rooms: string;
    sendMessage: string;
}

interface InboxProps extends SharedPageProps {
    currentRoomId?: string | null;
    notifications: Array<{
        body: string;
        created_at: string | null;
        id: string;
        room_id: string | null;
        title: string;
    }>;
    routes: MessagingRoutes;
}

interface RoomListItem {
    id: string;
    type: string;
    subject: string | null;
    opening_message_excerpt: string | null;
    latest_message_at: string | null;
    unread_count: number;
    initiator: Participant | null;
    participants: Participant[];
}

interface Participant {
    id: string;
    name: string | null;
    email: string | null;
    role?: string | null;
}

interface PollOption {
    id: string;
    label: string;
    sort_order: number;
    votes_count: number;
}

interface MessageItem {
    id: string;
    sender: Participant | null;
    kind: string;
    source: string;
    body: string | null;
    is_redacted: boolean;
    metadata: Record<string, unknown> | null;
    moderation_summary: Record<string, unknown> | null;
    created_at: string | null;
    poll: {
        id: string;
        type: string;
        question: string;
        closes_at: string | null;
        options: PollOption[];
    } | null;
}

interface RoomDetail {
    id: string;
    type: string;
    subject: string | null;
    source: string;
    participants: Participant[];
    messages: MessageItem[];
}

interface ApiResponse<T> {
    data?: T;
}

export default function Inbox() {
    const { auth, currentRoomId, notifications, routes } = usePage<InboxProps>().props;
    const [rooms, setRooms] = useState<RoomListItem[]>([]);
    const [activeRoomId, setActiveRoomId] = useState<string | null>(currentRoomId ?? null);
    const [activeRoom, setActiveRoom] = useState<RoomDetail | null>(null);
    const [draft, setDraft] = useState('');
    const [isLoading, setIsLoading] = useState(false);
    const [isSending, setIsSending] = useState(false);

    const activeRoomEndpoints = activeRoomId === null
        ? null
        : {
              markRead: routes.markRead.replace('__ROOM__', activeRoomId),
              sendMessage: routes.sendMessage.replace('__ROOM__', activeRoomId),
              show: `${routes.rooms}/${activeRoomId}`,
          };

    const loadRooms = useEffectEvent(async () => {
        const response = await window.axios.get<ApiResponse<{ rooms: RoomListItem[] }>>(routes.rooms);

        startTransition(() => {
            const nextRooms = response.data.data?.rooms ?? [];
            setRooms(nextRooms);

            if (activeRoomId === null && nextRooms.length > 0) {
                setActiveRoomId(nextRooms[0].id);
            }
        });
    });

    const loadRoom = useEffectEvent(async (roomId: string) => {
        setIsLoading(true);

        try {
            const response = await window.axios.get<ApiResponse<{ room: RoomDetail }>>(`${routes.rooms}/${roomId}`);
            const room = response.data.data?.room ?? null;

            startTransition(() => {
                setActiveRoom(room);
            });

            await window.axios.post(routes.markRead.replace('__ROOM__', roomId), {});
        } finally {
            setIsLoading(false);
        }
    });

    useEffect(() => {
        void loadRooms();
    }, [loadRooms]);

    useEffect(() => {
        if (activeRoomId === null) {
            setActiveRoom(null);

            return;
        }

        void loadRoom(activeRoomId);
    }, [activeRoomId, loadRoom]);

    useEffect(() => {
        const intervalId = window.setInterval(() => {
            void loadRooms();

            if (activeRoomId !== null) {
                void loadRoom(activeRoomId);
            }
        }, 60_000);

        return () => window.clearInterval(intervalId);
    }, [activeRoomId, loadRoom, loadRooms]);

    useEffect(() => {
        const echo = (window as Window & { Echo?: { private: (channel: string) => { listen: (event: string, callback: () => void) => void; stopListening: (event: string) => void; }; leaveChannel?: (channel: string) => void } }).Echo;

        if (echo === undefined || activeRoomId === null) {
            return;
        }

        const roomChannelName = `messaging.room.${activeRoomId}`;
        const roomChannel = echo.private(roomChannelName);
        const unreadChannelName = auth.user === null ? null : `messaging.user.${auth.user.id}.unread`;
        const unreadChannel = unreadChannelName === null ? null : echo.private(unreadChannelName);

        const refreshRoom = () => {
            void loadRoom(activeRoomId);
            void loadRooms();
        };

        roomChannel.listen('.messaging.message.created', refreshRoom);
        roomChannel.listen('.messaging.poll.updated', refreshRoom);
        roomChannel.listen('.messaging.room.read_state.updated', refreshRoom);
        unreadChannel?.listen('.messaging.unread.updated', () => {
            void loadRooms();
        });

        return () => {
            roomChannel.stopListening('.messaging.message.created');
            roomChannel.stopListening('.messaging.poll.updated');
            roomChannel.stopListening('.messaging.room.read_state.updated');
            unreadChannel?.stopListening('.messaging.unread.updated');
            echo.leaveChannel?.(roomChannelName);

            if (unreadChannelName !== null) {
                echo.leaveChannel?.(unreadChannelName);
            }
        };
    }, [activeRoomId, auth.user, loadRoom, loadRooms]);

    const submitMessage = async () => {
        if (activeRoomEndpoints === null || draft.trim() === '') {
            return;
        }

        setIsSending(true);

        try {
            await window.axios.post(activeRoomEndpoints.sendMessage, {
                body: draft,
                kind: 'plain',
                source: 'platform',
            });

            setDraft('');
            await loadRoom(activeRoomId as string);
            await loadRooms();
        } finally {
            setIsSending(false);
        }
    };

    const vote = async (pollId: string, optionId: string) => {
        await window.axios.post(`/messages/api/polls/${pollId}/votes`, {
            option_ids: [optionId],
        });

        if (activeRoomId !== null) {
            await loadRoom(activeRoomId);
        }
    };

    return (
        <PlatformChrome>
            <Head title="הודעות" />

            <main className="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(251,191,36,0.16),_transparent_34%),linear-gradient(180deg,_#fffaf4_0%,_#f5f5f4_48%,_#fafaf9_100%)] px-4 py-6 sm:px-6 lg:px-8">
                <div className="mx-auto grid max-w-7xl gap-6 lg:grid-cols-[340px_minmax(0,1fr)]">
                    <section className="rounded-[2rem] border border-stone-200/80 bg-white/85 p-4 shadow-[0_30px_80px_-48px_rgba(41,37,36,0.45)] backdrop-blur">
                        <div className="mb-4 flex items-center justify-between">
                            <div>
                                <p className="text-xs font-semibold uppercase tracking-[0.28em] text-amber-700">
                                    תיבת כניסה
                                </p>
                                <h1 className="mt-2 text-2xl font-semibold tracking-tight text-stone-950">
                                    הודעות
                                </h1>
                            </div>
                            <div className="rounded-full bg-stone-100 px-3 py-1 text-sm font-medium text-stone-600">
                                {rooms.length}
                            </div>
                        </div>

                        <div className="space-y-3">
                            {notifications.length > 0 ? (
                                <div className="rounded-[1.5rem] border border-amber-200 bg-amber-50/80 p-4">
                                    <div className="text-sm font-semibold text-amber-900">התראות חדשות</div>
                                    <div className="mt-3 space-y-3">
                                        {notifications.map((notification) => (
                                            <button
                                                key={notification.id}
                                                type="button"
                                                onClick={() => notification.room_id !== null ? setActiveRoomId(notification.room_id) : undefined}
                                                className="block w-full rounded-[1.25rem] border border-white/80 bg-white/90 px-4 py-3 text-left shadow-sm transition hover:border-amber-300"
                                            >
                                                <div className="text-sm font-semibold text-stone-950">{notification.title}</div>
                                                <div className="mt-1 line-clamp-2 text-sm text-stone-600">{notification.body}</div>
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            ) : null}

                            {rooms.map((room) => (
                                <button
                                    key={room.id}
                                    type="button"
                                    onClick={() => setActiveRoomId(room.id)}
                                    className={`block w-full rounded-[1.5rem] border px-4 py-4 text-left transition ${
                                        activeRoomId === room.id
                                            ? 'border-amber-300 bg-amber-50/90 shadow-[0_18px_40px_-30px_rgba(217,119,6,0.65)]'
                                            : 'border-stone-200/80 bg-stone-50/70 hover:border-stone-300 hover:bg-white'
                                    }`}
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <div className="truncate text-sm font-semibold text-stone-950">
                                                {room.subject ?? room.participants.map((participant) => participant.name ?? participant.email ?? participant.id).join(', ')}
                                            </div>
                                            <div className="mt-1 line-clamp-2 text-sm leading-6 text-stone-600">
                                                {room.opening_message_excerpt ?? 'עדיין אין תקציר לחדר הזה.'}
                                            </div>
                                        </div>
                                        {room.unread_count > 0 ? (
                                            <span className="inline-flex min-w-8 items-center justify-center rounded-full bg-stone-950 px-2 py-1 text-xs font-semibold text-white">
                                                {room.unread_count}
                                            </span>
                                        ) : null}
                                    </div>
                                </button>
                            ))}

                            {rooms.length === 0 ? (
                                <div className="rounded-[1.5rem] border border-dashed border-stone-300 bg-stone-50/80 px-5 py-10 text-center text-sm text-stone-500">
                                    עדיין אין שיחות להצגה.
                                </div>
                            ) : null}
                        </div>
                    </section>

                    <section className="rounded-[2rem] border border-stone-200/80 bg-white/92 shadow-[0_30px_80px_-48px_rgba(41,37,36,0.45)] backdrop-blur">
                        {activeRoom === null ? (
                            <div className="flex min-h-[70vh] items-center justify-center px-6 text-center text-stone-500">
                                {isLoading ? 'טוענים את השיחה...' : 'בחרו שיחה כדי לראות את ציר ההודעות.'}
                            </div>
                        ) : (
                            <div className="flex min-h-[70vh] flex-col">
                                <header className="border-b border-stone-200/80 px-6 py-5">
                                    <p className="text-xs font-semibold uppercase tracking-[0.28em] text-amber-700">
                                        {activeRoom.type.replaceAll('_', ' ')}
                                    </p>
                                    <h2 className="mt-2 text-2xl font-semibold tracking-tight text-stone-950">
                                        {activeRoom.subject ?? activeRoom.participants.map((participant) => participant.name ?? participant.email ?? participant.id).join(', ')}
                                    </h2>
                                </header>

                                <div className="flex-1 space-y-4 overflow-y-auto px-6 py-6">
                                    {activeRoom.messages.map((message) => {
                                        const isOwnMessage = message.sender?.id === auth.user?.id;

                                        return (
                                            <article
                                                key={message.id}
                                                className={`max-w-3xl rounded-[1.5rem] px-5 py-4 shadow-[0_20px_45px_-36px_rgba(41,37,36,0.55)] ${
                                                    isOwnMessage
                                                        ? 'ml-auto bg-stone-950 text-white'
                                                        : 'bg-stone-100 text-stone-900'
                                                }`}
                                            >
                                                <div className="mb-2 flex items-center justify-between gap-4 text-xs uppercase tracking-[0.2em] opacity-70">
                                                    <span>{message.sender?.name ?? 'מערכת'}</span>
                                                    <span>{message.created_at ? new Date(message.created_at).toLocaleString() : ''}</span>
                                                </div>

                                                {message.body ? (
                                                    <p className="whitespace-pre-wrap text-sm leading-7">{message.body}</p>
                                                ) : null}

                                                {message.poll ? (
                                                    <div className="mt-4 rounded-[1.25rem] border border-black/10 bg-white/85 p-4 text-stone-950">
                                                        <div className="text-sm font-semibold">{message.poll.question}</div>
                                                        <div className="mt-3 space-y-2">
                                                            {message.poll.options.map((option) => (
                                                                <button
                                                                    key={option.id}
                                                                    type="button"
                                                                    onClick={() => vote(message.poll!.id, option.id)}
                                                                    className="flex w-full items-center justify-between rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3 text-left text-sm transition hover:border-amber-300 hover:bg-amber-50"
                                                                >
                                                                    <span>{option.label}</span>
                                                                    <span className="text-xs font-semibold text-stone-500">
                                                                        {option.votes_count} הצבעות
                                                                    </span>
                                                                </button>
                                                            ))}
                                                        </div>
                                                    </div>
                                                ) : null}
                                            </article>
                                        );
                                    })}
                                </div>

                                <footer className="border-t border-stone-200/80 px-6 py-5">
                                    <div className="flex gap-3">
                                        <textarea
                                            value={draft}
                                            onChange={(event) => setDraft(event.target.value)}
                                            rows={3}
                                            className="min-h-24 flex-1 rounded-[1.5rem] border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-950 outline-none transition focus:border-amber-400 focus:bg-white"
                                            placeholder="כתבו תגובה..."
                                        />
                                        <button
                                            type="button"
                                            onClick={submitMessage}
                                            disabled={isSending}
                                            className="self-end rounded-full bg-stone-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-stone-800 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            {isSending ? 'שולחים...' : 'שליחה'}
                                        </button>
                                    </div>
                                </footer>
                            </div>
                        )}
                    </section>
                </div>
            </main>
        </PlatformChrome>
    );
}
