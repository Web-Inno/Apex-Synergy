<?php

namespace App\Services\GrowthHub;

use App\Models\GrowthProposal;
use App\Models\GrowthPublicDisplay;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class GrowthDisplayService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createDisplay(GrowthProposal $proposal, User $admin, array $data, UploadedFile $image): GrowthPublicDisplay
    {
        if ($proposal->status !== GrowthProposal::STATUS_AGREEMENT_SUCCESSFUL) {
            throw new InvalidArgumentException('Public display content can only be created from a proposal with a confirmed successful agreement.');
        }

        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = Carbon::parse($data['ends_at']);
        if ($endsAt->lte($startsAt)) {
            throw new InvalidArgumentException('Display end date must be after start date.');
        }

        $imagePath = $this->storePublicImage($image);

        return DB::transaction(function () use ($proposal, $admin, $data, $imagePath, $startsAt, $endsAt): GrowthPublicDisplay {
            return GrowthPublicDisplay::create([
                'proposal_id' => $proposal->id,
                'display_type' => $data['display_type'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'business_name' => $data['business_name'] ?? $proposal->business_name,
                'image_path' => $imagePath,
                'destination_url' => $data['destination_url'] ?? null,
                'placement' => $data['placement'],
                'priority' => (int) ($data['priority'] ?? 0),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'is_enabled' => array_key_exists('is_enabled', $data) ? (bool) $data['is_enabled'] : true,
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDisplay(GrowthPublicDisplay $display, User $admin, array $data, ?UploadedFile $image = null): GrowthPublicDisplay
    {
        $startsAt = isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : $display->starts_at;
        $endsAt = isset($data['ends_at']) ? Carbon::parse($data['ends_at']) : $display->ends_at;

        if ($endsAt->lte($startsAt)) {
            throw new InvalidArgumentException('Display end date must be after start date.');
        }

        $newImagePath = $image !== null ? $this->storePublicImage($image) : null;

        return DB::transaction(function () use ($display, $admin, $data, $newImagePath, $startsAt, $endsAt): GrowthPublicDisplay {
            $oldImagePath = $display->image_path;

            $display->forceFill([
                'display_type' => $data['display_type'] ?? $display->display_type,
                'title' => $data['title'] ?? $display->title,
                'description' => array_key_exists('description', $data) ? $data['description'] : $display->description,
                'business_name' => $data['business_name'] ?? $display->business_name,
                'image_path' => $newImagePath ?? $display->image_path,
                'destination_url' => array_key_exists('destination_url', $data) ? $data['destination_url'] : $display->destination_url,
                'placement' => $data['placement'] ?? $display->placement,
                'priority' => array_key_exists('priority', $data) ? (int) $data['priority'] : $display->priority,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'is_enabled' => array_key_exists('is_enabled', $data) ? (bool) $data['is_enabled'] : $display->is_enabled,
                'updated_by' => $admin->id,
            ])->save();

            if ($newImagePath !== null && $oldImagePath !== '' && $oldImagePath !== $newImagePath) {
                Storage::disk('public')->delete($oldImagePath);
            }

            return $display->refresh();
        });
    }

    public function toggleDisplay(GrowthPublicDisplay $display, User $admin, bool $isEnabled): GrowthPublicDisplay
    {
        $display->forceFill([
            'is_enabled' => $isEnabled,
            'updated_by' => $admin->id,
        ])->save();

        return $display->refresh();
    }

    private function storePublicImage(UploadedFile $image): string
    {
        $ext = strtolower($image->getClientOriginalExtension() ?: 'png');
        $safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'png';

        return $image->storeAs('growth-displays', Str::uuid()->toString().'.'.$safeExt, 'public');
    }
}
