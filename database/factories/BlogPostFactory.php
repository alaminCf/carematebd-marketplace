<?php

namespace Database\Factories;

use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BlogPost>
 */
class BlogPostFactory extends Factory
{
    public function definition(): array
    {
        $title = $this->faker->sentence(7);
        $content = "## Overview\n\n".$this->faker->paragraphs(3, true)."\n\n- Key takeaway one\n- Key takeaway two";

        return [
            'author_id' => null,
            'author_name' => 'CareMate Editorial Team',
            'title' => $title,
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(100, 9999),
            'category' => $this->faker->randomElement(BlogPost::categories()),
            'excerpt' => $this->faker->paragraph(2),
            'content' => $content,
            'cover_image' => '/images/services/elderly.jpg',
            'status' => 'published',
            'is_featured' => false,
            'reading_time_minutes' => BlogPost::estimateReadingTime($content),
            'views_count' => $this->faker->numberBetween(5, 250),
            'meta_title' => $title,
            'meta_description' => $this->faker->sentence(18),
            'published_at' => now()->subDays($this->faker->numberBetween(0, 15)),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => 'draft',
            'published_at' => null,
        ]);
    }
}
