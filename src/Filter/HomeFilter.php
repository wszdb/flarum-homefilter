<?php

namespace Wszdb\HomeFilter\Filter;

use Flarum\Discussion\Discussion;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\Filter\RefineFilterInterface;
use Flarum\Search\SearchCriteria;
use Flarum\Search\SearchState;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\Tags\Tag;
use Illuminate\Database\Eloquent\Builder;

/** @implements RefineFilterInterface<DatabaseSearchState> */
class HomeFilter implements RefineFilterInterface
{
    public function __construct(protected SettingsRepositoryInterface $settings)
    {
    }

    public function getFilterKey(): string
    {
        return 'homefilter';
    }

    public function __invoke(DatabaseSearchState $state, SearchCriteria $criteria): void
    {
        $this->apply($state);
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        if ($negate || !$value || !$state instanceof DatabaseSearchState) {
            return;
        }

        $this->apply($state);
    }

    protected function apply(DatabaseSearchState $state): void
    {
        // Only the unfiltered All Discussions list, not tag/user/search pages.
        if ($state->isFulltextSearch() || count($state->getListFilters()) > 0) {
            return;
        }

        $keywords = array_values(array_filter(array_map('trim', explode(',', (string) $this->settings->get('wszdb-homefilter.keywords', '')))));
        if ($keywords === []) {
            return;
        }

        $limit = (int) $this->settings->get('wszdb-homefilter.limit', 5);
        $mode = (string) $this->settings->get('wszdb-homefilter.filter_mode', 'title');
        $actor = $state->getActor();

        $allowedIds = [];
        if ($limit > 0) {
            $allowedQuery = Discussion::query()->whereVisibleTo($actor);
            $this->excludeHiddenTags($allowedQuery);
            $this->applyKeywordMatch($allowedQuery, $keywords, $mode);
            $allowedIds = (clone $allowedQuery)
                ->orderByDesc('discussions.last_posted_at')
                ->limit($limit)
                ->pluck('discussions.id')
                ->all();
        }

        $state->getQuery()->where(function (Builder $query) use ($keywords, $mode, $allowedIds) {
            // Non-keyword discussions always stay.
            if ($mode === 'tags') {
                $query->whereNotExists(function ($sub) use ($keywords) {
                    $sub->selectRaw('1')
                        ->from('discussion_tag')
                        ->join('tags', 'tags.id', '=', 'discussion_tag.tag_id')
                        ->whereColumn('discussion_tag.discussion_id', 'discussions.id')
                        ->where(function ($tagQuery) use ($keywords) {
                            foreach ($keywords as $keyword) {
                                $tagQuery->orWhere('tags.name', 'like', '%'.$this->escapeLike($keyword).'%');
                            }
                        });
                });
            } else {
                $query->where(function ($titleQuery) use ($keywords) {
                    foreach ($keywords as $keyword) {
                        $titleQuery->where('discussions.title', 'not like', '%'.$this->escapeLike($keyword).'%');
                    }
                });
            }

            if ($allowedIds !== []) {
                $query->orWhereIn('discussions.id', $allowedIds);
            }
        });
    }

    protected function applyKeywordMatch(Builder $query, array $keywords, string $mode): void
    {
        if ($mode === 'tags') {
            $query->whereExists(function ($sub) use ($keywords) {
                $sub->selectRaw('1')
                    ->from('discussion_tag')
                    ->join('tags', 'tags.id', '=', 'discussion_tag.tag_id')
                    ->whereColumn('discussion_tag.discussion_id', 'discussions.id')
                    ->where(function ($tagQuery) use ($keywords) {
                        foreach ($keywords as $keyword) {
                            $tagQuery->orWhere('tags.name', 'like', '%'.$this->escapeLike($keyword).'%');
                        }
                    });
            });
        } else {
            $query->where(function ($titleQuery) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $titleQuery->orWhere('discussions.title', 'like', '%'.$this->escapeLike($keyword).'%');
                }
            });
        }
    }

    protected function excludeHiddenTags(Builder $query): void
    {
        $hiddenTagIds = Tag::query()->where('is_hidden', true)->pluck('id')->all();

        if ($hiddenTagIds !== []) {
            $query->whereNotIn('discussions.id', function ($sub) use ($hiddenTagIds) {
                $sub->select('discussion_id')
                    ->from('discussion_tag')
                    ->whereIn('tag_id', $hiddenTagIds);
            });
        }
    }

    protected function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
