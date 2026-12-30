<?php

namespace Automatio\Krayin;

/**
 * What the panel beside a record needs.
 */
class Panel
{
    /** The texts of the panel that the browser shows. */
    private const LABELS = [
        'research', 'check', 'read', 'researchHint', 'checkHint', 'readHint', 'start', 'starting', 'working', 'reading',
        'lost', 'again', 'copy', 'copied', 'save', 'saving', 'fresh', 'credits', 'note',
    ];

    /**
     * @param  \Webkul\Lead\Models\Lead|\Webkul\Contact\Models\Person  $record
     */
    public static function data(string $type, $record): array
    {
        $labels = [];

        foreach (self::LABELS as $name) {
            $labels[$name] = trans('automatio::app.panel.'.$name);
        }

        return [
            'type' => $type,
            'about' => self::company($type === 'lead' ? $record->person?->organization : $record->organization),
            'canSave' => bouncer()->hasPermission('activities.create'),
            'canSetUp' => bouncer()->hasPermission('settings.other_settings.automatio'),
            'labels' => $labels,
            'ready' => Settings::key() !== '',
            'url' => route('admin.automatio.ask', ['automatio_record' => $type, 'automatio_id' => $record->id]),
        ];
    }

    /**
     * What the button puts into the question: the company and its place. Nothing about the person.
     */
    private static function company($organization): string
    {
        if (! $organization) {
            return '';
        }

        $address = (array) $organization->address;

        return implode(', ', array_filter([
            $organization->name,
            $address['city'] ?? '',
            $address['country'] ?? '',
        ]));
    }
}
