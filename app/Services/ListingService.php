<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Exceptions\ListingChanged;
use App\Exceptions\ListingRefusal;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use App\Notifications\ListingExpiringSoon;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * F1: posting and managing listings. Every change locks the listing row (the same lock
 * checkout takes) and re-checks the policy on the locked row, so a buyer who starts
 * paying at the same moment wins cleanly and the seller gets a friendly message.
 * Photo files are written inside the transaction and removed if it fails; files of
 * removed photos are deleted only after it commits.
 */
class ListingService
{
    private const DISK = 'public';

    public function __construct(private readonly WantedRequestService $wanted, private readonly LiveUpdates $live) {}

    /**
     * @param  list<UploadedFile>  $photos  in upload order; without a layout the first one becomes the cover
     * @param  list<array{ref: string, x: int, y: int, z?: int}>  $layout  chosen order and framing ("n{i}" = i-th upload)
     */
    public function create(User $seller, array $data, array $photos, array $layout = []): Listing
    {
        $stored = [];

        try {
            $listing = DB::transaction(function () use ($seller, $data, $photos, $layout, &$stored) {
                $listing = $seller->listings()->make($this->details($data, ListingType::from($data['type'])));
                $listing->type = $data['type'];
                $listing->expires_at = now()->addDays((int) config('campustrade.listing_lifetime_days'));
                $listing->save();

                $this->storeFiles($listing, $photos, $stored);
                $this->arrangePhotos($listing, collect(), $stored, $layout);

                return $listing->fresh('images');
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($stored);

            throw $e;
        }

        // F3: tell students waiting for something like this, once the listing is saved for good.
        $this->wanted->notifyMatches($listing);
        $this->live->posted();

        return $listing;
    }

    /**
     * Change the details and photos. The type is fixed once posted.
     *
     * @param  list<int>  $removeImageIds  photos to drop (ids of other listings' photos are ignored)
     * @param  list<UploadedFile>  $newPhotos  without a layout they go after the kept photos
     * @param  list<array{ref: string, x: int, y: int, z?: int}>  $layout  chosen order and framing ("e{id}" kept, "n{i}" new)
     */
    public function update(Listing $listing, User $seller, array $data, array $removeImageIds = [], array $newPhotos = [], array $layout = []): Listing
    {
        $removed = [];
        $stored = [];

        try {
            $updated = $this->act($listing, $seller, 'update', function (Listing $locked) use ($data, $removeImageIds, $newPhotos, $layout, &$removed, &$stored) {
                $locked->fill($this->details($data, $locked->type))->save();

                [$drop, $kept] = $locked->images()->get()->partition(fn (ListingImage $image) => in_array($image->id, $removeImageIds, true));
                $removed = $drop->pluck('path')->all();

                $this->storeFiles($locked, $newPhotos, $stored);
                $this->arrangePhotos($locked, $kept->values(), $stored, $layout);
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($stored);

            throw $e;
        }

        Storage::disk(self::DISK)->delete($removed);

        return $updated->fresh('images');
    }

    public function withdraw(Listing $listing, User $seller): Listing
    {
        return $this->setStatus($listing, $seller, 'withdraw', ListingStatus::Withdrawn);
    }

    /** Back on sale for a full lifetime again. */
    public function republish(Listing $listing, User $seller): Listing
    {
        return $this->setStatus($listing, $seller, 'republish', ListingStatus::Active, $this->freshLifetime());
    }

    /** F4: another full lifetime, for an expired listing or one about to expire. */
    public function renew(Listing $listing, User $seller): Listing
    {
        return $this->setStatus($listing, $seller, 'renew', ListingStatus::Active, $this->freshLifetime());
    }

    /** F4: active listings past their lifetime leave the board. Reserved ones are not active, so they never expire. */
    public function expireOld(): int
    {
        return DB::transaction(function () {
            // Lock in id order, like checkout does, so the two can't deadlock.
            $ids = Listing::active()->where('expires_at', '<=', now())->orderBy('id')->lockForUpdate()->pluck('id');

            $this->live->listings($ids); // sent after the commit

            return Listing::whereIn('id', $ids)->update(['status' => ListingStatus::Expired]);
        });
    }

    /** F4: tell each seller once, a few days before their listing expires. */
    public function remindExpiring(): int
    {
        return Listing::active()->with('seller')
            ->whereNull('expiry_reminded_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays((int) config('campustrade.listing_expiry_reminder_days')))
            ->get()
            ->each(function (Listing $listing) {
                $listing->seller->notify(new ListingExpiringSoon($listing));
                $listing->forceFill(['expiry_reminded_at' => now()])->save();
            })
            ->count();
    }

    /** Sold outside CampusTrade (e.g. to a friend), so it leaves the board. */
    public function markSold(Listing $listing, User $seller): Listing
    {
        return $this->setStatus($listing, $seller, 'markSold', ListingStatus::Sold);
    }

    public function delete(Listing $listing, User $seller): void
    {
        $paths = [];

        try {
            $this->act($listing, $seller, 'delete', function (Listing $locked) use (&$paths) {
                if ($locked->hasActiveOrder()) {
                    throw ListingRefusal::activeOrder();
                }
                // Orders and rentals keep their listing (restrictOnDelete), finished or not.
                if ($locked->orderItems()->exists() || $locked->rentals()->exists()) {
                    throw ListingRefusal::hasHistory();
                }

                $paths = $locked->images()->pluck('path')->all();
                $locked->delete();
            });
        } catch (QueryException $e) {
            // A foreign key still points at it (SQLSTATE 23503): history appeared after the check.
            if ($e->getCode() === '23503') {
                throw ListingRefusal::hasHistory();
            }

            throw $e;
        }

        Storage::disk(self::DISK)->delete($paths);
        Storage::disk(self::DISK)->deleteDirectory("listings/{$listing->id}");
    }

    /** The columns a listing of this type uses; the others are cleared. */
    private function details(array $data, ListingType $type): array
    {
        return [
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'description' => $data['description'],
            'pickup_location' => $data['pickup_location'] ?? null,
            'condition' => $type === ListingType::Service ? null : $data['condition'],
            'price' => $type === ListingType::Rent ? null : $data['price'],
            'daily_rate' => $type === ListingType::Rent ? $data['daily_rate'] : null,
            'deposit_amount' => $type === ListingType::Rent ? $data['deposit_amount'] : null,
        ];
    }

    /**
     * Save the uploaded files. Paths are appended to $stored as they are written, so a failure
     * part-way still lets the caller remove every file that made it to disk.
     *
     * @param  list<UploadedFile>  $photos
     * @param  list<string>  $stored
     */
    private function storeFiles(Listing $listing, array $photos, array &$stored): void
    {
        foreach (array_values($photos) as $photo) {
            $path = $photo->store("listings/{$listing->id}", self::DISK);
            if ($path === false) {
                throw new RuntimeException('A photo could not be saved.');
            }
            $stored[] = $path;
        }
    }

    /**
     * Write the listing's photo rows in the chosen order (position 0 = cover) with their framing.
     * Layout entries that don't match a kept or new photo are ignored; photos the layout leaves
     * out keep their default place after the chosen ones (kept first, then new, centred).
     * The rows are rewritten because swapping positions in place would clash with the
     * unique (listing_id, position) constraint.
     *
     * @param  Collection<int, ListingImage>  $kept
     * @param  list<string>  $newPaths  in upload order
     * @param  list<array{ref: string, x: int, y: int, z?: int}>  $layout
     */
    private function arrangePhotos(Listing $listing, Collection $kept, array $newPaths, array $layout): void
    {
        $pool = [];
        foreach ($kept as $image) {
            $pool['e'.$image->id] = ['path' => $image->path, 'focus_x' => $image->focus_x, 'focus_y' => $image->focus_y, 'zoom' => $image->zoom];
        }
        foreach (array_values($newPaths) as $i => $path) {
            $pool['n'.$i] = ['path' => $path, 'focus_x' => 50, 'focus_y' => 50, 'zoom' => 100];
        }

        $ordered = [];
        foreach ($layout as $slot) {
            if (isset($pool[$slot['ref']])) {
                $ordered[] = [...$pool[$slot['ref']], 'focus_x' => $slot['x'], 'focus_y' => $slot['y'], 'zoom' => $slot['z'] ?? 100];
                unset($pool[$slot['ref']]);
            }
        }

        $listing->images()->delete();
        foreach ([...$ordered, ...array_values($pool)] as $position => $photo) {
            $listing->images()->create([...$photo, 'position' => $position]);
        }
    }

    /** @return array<string, mixed> */
    private function freshLifetime(): array
    {
        return ['expires_at' => now()->addDays((int) config('campustrade.listing_lifetime_days')), 'expiry_reminded_at' => null];
    }

    private function setStatus(Listing $listing, User $seller, string $ability, ListingStatus $status, array $extra = []): Listing
    {
        return $this->act($listing, $seller, $ability, fn (Listing $locked) => $locked->forceFill(['status' => $status, ...$extra])->save());
    }

    /** Lock the listing, re-check the policy on the locked row, then apply the change. */
    private function act(Listing $listing, User $actor, string $ability, callable $change): Listing
    {
        return DB::transaction(function () use ($listing, $actor, $ability, $change) {
            $locked = Listing::lockForCheckout([$listing->id])->first();

            if ($locked === null || Gate::forUser($actor)->denies($ability, $locked)) {
                throw ListingChanged::stale();
            }

            $change($locked);
            $this->live->listings([$locked->id]); // anyone viewing it sees the change (after the commit)

            return $locked;
        });
    }
}
