<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ListingImage extends Model
{
    use HasFactory;

    /** Mirror the database defaults so new models are consistent before refresh. */
    protected $attributes = ['focus_x' => 50, 'focus_y' => 50, 'zoom' => 100];

    protected $fillable = ['path', 'position', 'focus_x', 'focus_y', 'zoom'];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function url(): string
    {
        // A path starting with "/" is a built-in picture in public/ (the landing page's sample item).
        return str_starts_with($this->path, '/') ? $this->path : Storage::disk('public')->url($this->path);
    }

    /**
     * F1 framing, as inline CSS for an object-cover image inside an overflow-hidden frame:
     * the chosen point stays put and the zoom scales around it (resources/js/components/listing-form.js mirrors this).
     */
    public function cropStyle(): string
    {
        $position = "{$this->focus_x}% {$this->focus_y}%";

        return $this->zoom > 100
            ? "object-position: $position; transform: scale(".($this->zoom / 100)."); transform-origin: $position"
            : "object-position: $position";
    }
}
