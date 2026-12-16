<?php

namespace App\Extensions\FashionStudio\System\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DemoCloth extends Model
{
    protected $table = 'demo_clothes';

    protected $fillable = [
        'name',
        'category',
        'image_url',
        'rank',
    ];

    // Table is created on first use because migrations cannot be run on the live server.
    public static function ensureTable(): void
    {
        if (Schema::hasTable('demo_clothes')) {
            return;
        }

        Schema::create('demo_clothes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('image_url');
            $table->unsignedInteger('rank')->default(0);
            $table->timestamps();
        });
    }

    // Copies every demo cloth into the new user's wardrobe. Must never throw or create tables
    // (DDL would commit the registration transaction), so failures are only logged.
    public static function seedForUser(int $userId): void
    {
        try {
            if (! Schema::hasTable('demo_clothes')) {
                return;
            }

            foreach (static::orderBy('rank')->get() as $index => $cloth) {
                $item = new Wardrobe([
                    'user_id'          => $userId,
                    'product_name'     => $cloth->name,
                    'product_type'     => strtolower(pathinfo($cloth->image_url, PATHINFO_EXTENSION)) ?: 'jpg',
                    'product_category' => $cloth->category ?: 'other',
                    'description'      => '',
                    'image_url'        => $cloth->image_url,
                    'exist_type'       => 'demo',
                    'status'           => 'completed',
                ]);
                // The wardrobe lists newest first, so earlier ranks get later timestamps.
                $item->created_at = now()->subSeconds($index);
                $item->save();
            }
        } catch (\Throwable $e) {
            Log::warning('Demo clothes seeding failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
        }
    }
}
