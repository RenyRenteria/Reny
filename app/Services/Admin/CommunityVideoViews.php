<?php

namespace App\Services\Admin;

use App\Models\CommunityVideoView;
use App\Models\EditorialContent;
use App\Services\PublicCms\CommunityPayloadBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CommunityVideoViews
{
    public function __construct(private readonly CommunityPayloadBuilder $community) {}

    /**
     * @param  Collection<int, EditorialContent>  $posts
     * @return array<int, array<int, array{label: string, count: int}>>
     */
    public function forPosts(Collection $posts): array
    {
        $videos = [];
        foreach ($posts as $post) {
            foreach ($this->community->postMediaItems($post) as $item) {
                if ($item['type'] !== 'video') {
                    continue;
                }

                $key = CommunityVideoView::keyFor('cms-post-'.$post->id, $item['url']);
                $videos[$key] = ['post_id' => $post->id, 'label' => $item['label']];
            }
        }

        if ($videos === [] || ! Schema::hasTable('community_video_views')) {
            return [];
        }

        $counts = CommunityVideoView::query()
            ->whereIn('video_key', array_keys($videos))
            ->select('video_key')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('video_key')
            ->pluck('aggregate', 'video_key');

        $byPost = [];
        foreach ($videos as $key => $video) {
            $byPost[$video['post_id']][] = [
                'label' => $video['label'],
                'count' => (int) ($counts[$key] ?? 0),
            ];
        }

        return $byPost;
    }
}
