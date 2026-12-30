<?php

namespace Automatio\Krayin\Http;

use Automatio\Krayin\Agent\AutomatioException;
use Automatio\Krayin\Agent\Client;
use Automatio\Krayin\Agent\Desk;
use Automatio\Krayin\Note;
use Automatio\Krayin\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Admin\Http\Resources\ActivityResource;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;

/**
 * Answers the panel. It asks again every few seconds, so no call waits for a task.
 */
class PanelController extends Controller
{
    private const RECORDS = ['lead' => Lead::class, 'person' => Person::class];

    public function ask(Request $request, Client $client): JsonResponse
    {
        $type = (string) $request->route('automatio_record');
        $id = (int) $request->route('automatio_id');
        $record = self::RECORDS[$type]::query()->findOrFail($id);
        $user = auth()->guard('user')->user();
        $this->allow('automatio', $record);

        $activity = null;
        $desk = new Desk($client, Settings::key(), "{$user->id}|{$type}|{$id}", function (string $title, string $html, string $markdown) use ($type, $id, $record, &$activity) {
            $this->allow('activities.create', $record);
            $activity = $this->saveNote($type, $id, $title, $markdown);

            return ['message' => trans('automatio::app.panel.saved')];
        });

        $answer = $desk->handle($request->only(['do', 'kind', 'text', 'intent', 'ref']));

        return new JsonResponse($activity ? $answer + ['activity' => new ActivityResource($activity)] : $answer);
    }

    /** The same rule as Krayin's own pages: the right, and a record of a person this user may see. */
    private function allow(string $permission, $record): void
    {
        $owners = bouncer()->getAuthorizedUserIds();

        abort_unless(bouncer()->hasPermission($permission), 403);
        abort_if($owners && ! in_array($record->user_id, $owners), 403);
    }

    /** A note as the button "Note" makes it: Krayin's own listener ties it to the record. */
    private function saveNote(string $type, int $id, string $title, string $markdown)
    {
        request()->merge([$type.'_id' => $id]);

        return DB::transaction(function () use ($title, $markdown) {
            Event::dispatch('activity.create.before');

            $activity = app(ActivityRepository::class)->create([
                'type' => 'note',
                'title' => mb_strimwidth($title, 0, 190, '…'),
                'comment' => Note::text($markdown),
                'is_done' => 1,
                'user_id' => auth()->guard('user')->id(),
            ]);

            if (! $activity) {
                throw new AutomatioException(trans('automatio::app.panel.not-saved'), 400);
            }

            Event::dispatch('activity.create.after', $activity);

            return $activity;
        });
    }
}
