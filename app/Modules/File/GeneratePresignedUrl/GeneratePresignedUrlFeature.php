<?php

namespace App\Modules\File\GeneratePresignedUrl;

use Core\Models\ForestAreaImage;
use Core\Models\ForestEventImage;
use Core\Models\PatrolReportImage;
use Core\Models\SpeciesImage;
use Core\Models\UserImage;
use Core\Services\BaseFeatures;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Ramsey\Uuid\Uuid;

/**
 * @property $keys
 */
class GeneratePresignedUrlFeature extends BaseFeatures
{
    public function handle(GeneratePresignedUrlRequest $request): Collection
    {
        $filenames = collect((array) $request->input('files'));

        $keys = $filenames->map(function ($filename) {
            $uuid = (string) Uuid::uuid4();

            $fileExplode = explode('.', $filename);
            $extension = array_pop($fileExplode);

            return ['name' => $filename, 'uuid' => $uuid, 'extension' => $extension];
        });

        return $this->getPresignedUrls($keys, $request->input('for'));
    }

    protected function getPresignedUrls(Collection $keys, $for = 'species'): Collection
    {
        /** @var AwsS3V3Adapter $disk */
        $disk = Storage::disk('s3');
        $client = $disk->getClient();

        return $keys->map(function ($item) use ($client, $for) {
            $key = "tmp/{$item['uuid']}.{$item['extension']}";

            if ($for == 'species') {
                $file = SpeciesImage::create([
                    'name' => $item['name'],
                    'path' => 'tmp',
                    'key' => $key,
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'forestArea') {
                $file = ForestAreaImage::create([
                    'name' => $item['name'],
                    'path' => 'tmp',
                    'key' => $key,
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'user') {
                $file = UserImage::create([
                    'name' => $item['name'],
                    'path' => 'tmp',
                    'key' => $key,
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'patrol-report') {
                $file = PatrolReportImage::create([
                    'name' => $item['name'],
                    'path' => 'tmp',
                    'key' => $key,
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'forest-event') {
                $file = ForestEventImage::create([
                    'name' => $item['name'],
                    'path' => 'tmp',
                    'key' => $key,
                    'uuid' => $item['uuid'],
                ]);
            }

            $command = $client->getCommand('PutObject', [
                'Bucket' => config('filesystems.disks.s3.bucket'),
                'Key' => $key,
            ]);

            $request = $client->createPresignedRequest($command, '+20 minutes');

            return [
                'filename' => $file->name,
                'key' => $key,
                'uuid' => $file->uuid,
                'presigned_url' => (string) $request->getUri(),
            ];
        });
    }
}
