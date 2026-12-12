<?php

namespace App\Services\Creator;

use App\Models\Frame;
use App\Models\User;
use App\Services\Payment\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FrameService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Simpan frame baru beserta file overlay-nya.
     *
     * @param  array{title: string, description?: ?string, aspect_ratio: string, layout_config: string, price_points?: int|string|null}  $data
     */
    public function create(User $creator, array $data, UploadedFile $overlay): Frame
    {
        $path = $this->storeOverlay($overlay);
        $layoutConfig = $this->parseLayoutConfig($data['layout_config']);

        $frame = Frame::create([
            'creator_id' => $creator->id,
            'updated_by' => $creator->id,
            'title' => $data['title'],
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(6)),
            'description' => $data['description'] ?? null,
            'aspect_ratio' => $data['aspect_ratio'],
            'overlay_path' => $path,
            'preview_path' => $path,
            'layout_config' => $layoutConfig,
            'slot_count' => max(1, count($layoutConfig['slots'] ?? [])),
            'price_points' => (int) ($data['price_points'] ?? 0),
            'is_active' => true,
        ]);

        $this->audit->log(
            $creator,
            'frame.created',
            $frame,
            null,
            $frame->only(['id', 'title', 'slug', 'aspect_ratio', 'slot_count', 'price_points', 'is_active'])
        );

        return $frame;
    }

    /**
     * Perbarui frame; overlay lama dihapus jika file baru diunggah.
     *
     * @param  array{title: string, description?: ?string, aspect_ratio: string, layout_config: string, price_points?: int|string|null, is_active?: mixed}  $data
     */
    public function update(Frame $frame, array $data, ?UploadedFile $overlay = null, ?User $editor = null): Frame
    {
        $before = $frame->only(['title', 'aspect_ratio', 'slot_count', 'price_points', 'is_active', 'overlay_path']);

        if ($overlay) {
            $this->deleteOverlay($frame);
            $path = $this->storeOverlay($overlay);
            $frame->overlay_path = $path;
            $frame->preview_path = $path;
        }

        $layoutConfig = $this->parseLayoutConfig($data['layout_config']);

        $frame->title = $data['title'];
        $frame->description = $data['description'] ?? null;
        $frame->aspect_ratio = $data['aspect_ratio'];
        $frame->layout_config = $layoutConfig;
        $frame->slot_count = max(1, count($layoutConfig['slots'] ?? []));
        $frame->price_points = (int) ($data['price_points'] ?? 0);

        if (array_key_exists('is_active', $data)) {
            $frame->is_active = (bool) $data['is_active'];
        }

        if ($editor) {
            $frame->updated_by = $editor->id;
        }

        $frame->save();

        $this->audit->log(
            $editor,
            'frame.updated',
            $frame,
            $before,
            $frame->only(['title', 'aspect_ratio', 'slot_count', 'price_points', 'is_active', 'overlay_path'])
        );

        return $frame;
    }

    /**
     * Hapus frame beserta file fisiknya.
     */
    public function delete(Frame $frame, ?User $actor = null): void
    {
        $before = $frame->only(['id', 'title', 'slug', 'creator_id', 'price_points']);

        $this->deleteOverlay($frame);
        $frame->delete();

        $this->audit->log($actor, 'frame.deleted', null, $before, null);
    }

    private function framesDisk(): string
    {
        return (string) config('filesystems.frames_disk', 'public');
    }

    private function storeOverlay(UploadedFile $file): string
    {
        $name = Str::uuid().'.'.$file->getClientOriginalExtension();
        $file->storeAs('frames', $name, $this->framesDisk());

        return 'frames/'.$name;
    }

    private function deleteOverlay(Frame $frame): void
    {
        if (! $frame->overlay_path) {
            return;
        }

        $disk = $this->framesDisk();
        try {
            if (Storage::disk($disk)->exists($frame->overlay_path)) {
                Storage::disk($disk)->delete($frame->overlay_path);
            }
        } catch (\Throwable) {
        }

        try {
            if ($disk !== 'public' && Storage::disk('public')->exists($frame->overlay_path)) {
                Storage::disk('public')->delete($frame->overlay_path);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function parseLayoutConfig(string $json): array
    {
        return json_decode($json, true) ?? [];
    }
}
