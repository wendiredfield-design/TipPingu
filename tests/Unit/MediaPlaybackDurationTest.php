<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Creator;
use App\Models\User;
use App\Services\Media\MediaPlaybackDuration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MediaPlaybackDurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_duration_threshold_is_not_rounded_up_and_playback_is_capped(): void
    {
        $creator = Creator::create([
            'user_id' => User::factory()->create()->id,
            'username' => 'duration_creator',
            'display_name' => 'Duration Creator',
            'min_amount' => 1000,
            'video_min_amount' => 1500,
        ]);
        $policy = app(MediaPlaybackDuration::class);

        $this->assertSame(2000, $policy->minimumAmount($creator, 'video'));
        $this->assertSame(10, $policy->calculate($creator, 'video', 2000));
        $this->assertSame(100, $policy->calculate($creator, 'video', 20000));
        $this->assertSame(180, $policy->calculate($creator, 'video', 100000));
        $this->expectException(InvalidArgumentException::class);
        $policy->calculate($creator, 'video', 1999);
    }

    public function test_creator_rate_and_duration_bounds_determine_the_effective_minimum(): void
    {
        $creator = Creator::create([
            'user_id' => User::factory()->create()->id,
            'username' => 'custom_duration_creator',
            'display_name' => 'Custom Duration Creator',
            'min_amount' => 1000,
            'music_min_amount' => 5000,
            'media_rate_amount' => 2000,
            'media_rate_seconds' => 5,
            'media_min_seconds' => 20,
            'media_max_seconds' => 90,
        ]);
        $policy = app(MediaPlaybackDuration::class);

        $this->assertSame(8000, $policy->minimumAmount($creator, 'music'));
        $this->assertSame(20, $policy->calculate($creator, 'music', 8000));
        $this->assertSame(90, $policy->calculate($creator, 'music', 100000));
    }
}
