<?php

namespace Database\Seeders;

use App\Models\EditorialContent;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\Media\RoyalVideoService;
use App\Services\PublicCmsContentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class RoyalVideoQaSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }
        $disk = Storage::disk('local');
        $disk->makeDirectory('qa');
        $path = $disk->path('qa/royal-video.mp4');
        (new Process(['ffmpeg', '-v', 'error', '-y', '-f', 'lavfi', '-i', 'testsrc2=size=640x360:rate=24', '-t', '24', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', $path]))->mustRun();
        $user = User::where('email', 'qa+royal-active@renyrenteria.test')->firstOrFail();
        foreach (['Detrás de Take a bite', 'Un día en el estudio', 'Así vivimos el show'] as $index => $title) {
            $video = MediaAsset::updateOrCreate(['title' => 'QA Royal video '.$index], [
                'type' => 'video', 'disk' => 'local', 'path' => 'qa/royal-video.mp4',
                'original_filename' => 'royal-video.mp4', 'mime_type' => 'video/mp4', 'extension' => 'mp4',
                'size_bytes' => filesize($path), 'checksum' => hash_file('sha256', $path),
                'is_public' => false, 'processing_status' => 'ready', 'metadata' => ['royal_video' => true],
                'uploaded_by_id' => $user->id,
            ]);
            $post = EditorialContent::updateOrCreate(['slug' => 'qa-royal-video-'.$index], [
                'type' => 'post', 'title' => $title, 'body' => '<p>Un momento para compartir contigo, de cerca.</p>',
                'visibility' => 'open', 'status' => 'published', 'published_at' => now()->subDays($index),
                'created_by_id' => $user->id,
                'metadata' => ['comments_enabled' => true, 'image_url' => url('/images/photos/'.['tvVisit.jpg', 'capri.jpg', 'performance.jpg'][$index])],
            ]);
            $post->mediaAssets()->sync([$video->id => ['role' => 'attachment']]);
            app(RoyalVideoService::class)->preparePreview($video);
        }
        PublicCmsContentService::bumpCacheVersion();
    }
}
