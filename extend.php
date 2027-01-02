<?php

namespace Wszdb\HomeFilter;

use Flarum\Discussion\Search\DiscussionSearcher;
use Flarum\Extend;
use Flarum\Search\Database\DatabaseSearchDriver;
use Wszdb\HomeFilter\Filter\HomeFilter as HomeFilterFilter;
use Wszdb\HomeFilter\Middleware\EnsureListTotal;

return [
    (new Extend\Frontend('forum'))->js(__DIR__.'/js/dist/forum.js'),
    (new Extend\Frontend('admin'))->js(__DIR__.'/js/dist/admin.js'),
    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\SearchDriver(DatabaseSearchDriver::class))
        ->addMutator(DiscussionSearcher::class, HomeFilterFilter::class),

    (new Extend\Middleware('api'))
        ->add(EnsureListTotal::class),

    (new Extend\Settings())
        ->serializeToForum('homefilter.keywords', 'wszdb-homefilter.keywords', function ($value) {
            return $value ? explode(',', $value) : [];
        })
        ->serializeToForum('homefilter.limit', 'wszdb-homefilter.limit', function ($value) {
            return (int)($value ?: 5);
        })
        ->serializeToForum('homefilter.filterMode', 'wszdb-homefilter.filter_mode', function ($value) {
            return $value ?: 'title';
        })
        ->serializeToForum('homefilter.supplementMode', 'wszdb-homefilter.supplement_mode', function ($value) {
            return $value ?: 'default';
        })
        ->serializeToForum('homefilter.unreadCount', 'wszdb-homefilter.unread_count', function ($value) {
            return (int)($value ?: 50);
        })
        ->serializeToForum('homefilter.sortMode', 'wszdb-homefilter.sort_mode', function ($value) {
            return $value ?: 'time_desc';
        }),
];
