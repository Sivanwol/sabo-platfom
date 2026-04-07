<?php

namespace App\Actions\Messaging;

use App\Models\MessageCampaign;
use App\Models\MessageMessage;
use App\Models\MessagePoll;
use App\Models\MessageRoom;
use App\Models\SystemSetting;
use App\Support\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PruneMessagingContentAction
{
    /**
     * @return array<string, int>
     */
    public function execute(bool $force = false): array
    {
        return DB::transaction(function () use ($force): array {
            $settings = SystemSetting::query()->first();
            $cutoff = $force
                ? Carbon::now()
                : Carbon::now()->subDays((int) ($settings?->messaging_retention_days?->value ?? 90));

            $pollIds = MessagePoll::query()
                ->whereHas('message', fn ($query) => $query->where('created_at', '<', $cutoff))
                ->pluck('id');

            $deletedPolls = MessagePoll::query()->whereIn('id', $pollIds)->delete();
            $deletedMessages = MessageMessage::query()->where('created_at', '<', $cutoff)->delete();
            $deletedRooms = MessageRoom::query()
                ->where(function ($query) use ($cutoff): void {
                    $query
                        ->where('latest_message_at', '<', $cutoff)
                        ->orWhere(function ($inner) use ($cutoff): void {
                            $inner
                                ->whereNull('latest_message_at')
                                ->where('created_at', '<', $cutoff);
                        });
                })
                ->delete();

            MessageCampaign::query()
                ->where(function ($query) use ($cutoff): void {
                    $query
                        ->where('launched_at', '<', $cutoff)
                        ->orWhere('created_at', '<', $cutoff);
                })
                ->update([
                    'message_body' => null,
                    'message_metadata' => null,
                    'segment_snapshot' => null,
                ]);

            Audit::systemActivity($force ? 'system' : 'cron')
                ->useLogName('messaging')
                ->withProperties([
                    'force' => $force,
                    'cutoff' => $cutoff->toIso8601String(),
                    'deleted_messages' => $deletedMessages,
                    'deleted_rooms' => $deletedRooms,
                    'deleted_polls' => $deletedPolls,
                ])
                ->event($force ? 'force_flushed' : 'pruned')
                ->log('messaging.pruned');

            return [
                'deleted_messages' => $deletedMessages,
                'deleted_rooms' => $deletedRooms,
                'deleted_polls' => $deletedPolls,
            ];
        });
    }
}
