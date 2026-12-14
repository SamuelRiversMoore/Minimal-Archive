<?php

class Api
{
    private const ERROR_NO_IMAGE_FOLDER = 'no_image_folder';
    private const ALLOWED_META_KEYS = [
        'title',
        'description',
        'note',
        'bgcolor',
        'textcolor',
        'fontfamily',
        'sortorder',
        'favicon',
        'socialimage',
    ];

    public function __construct(
        private string $imageFolder = DEFAULT_IMAGEFOLDER,
        private string $metaFile = DEFAULT_METAFILE
    ) {}

    /**
     * Read meta as raw stored values. textFileToArray escapes for output;
     * saving must not write those entities back or they accumulate.
     */
    private function readRawMeta(): array
    {
        $meta = textFileToArray($this->metaFile);
        foreach ($meta as $key => $value) {
            $meta[$key] = htmlspecialchars_decode($value, ENT_QUOTES);
        }
        return $meta;
    }

    /**
     * Upload operation handle
     */
    public function upload(array $files = []): void
    {
        try {
            $imagesdir = $this->imageFolder;
            if (!$imagesdir) {
                throw new \Exception(self::ERROR_NO_IMAGE_FOLDER, 1);
            }
            $allowed_extensions = ['gif', 'jpg', 'jpeg', 'png', 'webp', 'avif', 'bmp'];
            $data = [];
            foreach ($files as $file) {
                $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
                if (!in_array($extension, $allowed_extensions, true)) {
                    throw new \Exception('invalid_file_type', 1);
                }
                // Rejects non-images and files above the limit using finfo MIME detection.
                check_uploadedfile($file, 20 * 1024 * 1024);
                $filename = save_file($file, $file['name'], $this->imageFolder);
                $filename = $this->convertUploadedToWebp($filename);
                $savedExtension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                $data[] = [
                    'name' => $filename,
                    'type' => $savedExtension === 'webp' ? 'image/webp' : $file['type'],
                    'extension' => $savedExtension
                ];
            }
            invalidate_image_manifest($this->imageFolder);
            json_response('ok', 200, $data);
        } catch (\Exception $e) {
            json_response($e->getMessage(), 400);
        }
    }

    /**
     * Replace a freshly uploaded raster image with a WebP copy when possible.
     * Original file is kept if conversion is unavailable or fails.
     */
    private function convertUploadedToWebp(string $filename): string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'bmp'], true)) {
            return $filename;
        }

        $base = pathinfo($filename, PATHINFO_FILENAME);
        $webpName = $base . '.webp';
        $source = $this->imageFolder . DS . $filename;
        $destination = $this->imageFolder . DS . $webpName;
        if (file_exists($destination)) {
            $webpName = $base . '_' . bin2hex(random_bytes(4)) . '.webp';
            $destination = $this->imageFolder . DS . $webpName;
        }

        if (convert_image_to_webp($source, $destination)) {
            if (@unlink($source)) {
                return $webpName;
            }
            // Could not remove the original; drop the copy to avoid duplicates.
            @unlink($destination);
        }

        return $filename;
    }

    /**
     * Save data to files
     */
    public function save(?array $data): void
    {
        if (!$data || !count($data)) {
            json_response('Bad query', 400);
            return;
        }
        try {
            $meta = $this->readRawMeta();
            $result = [];
            $requestedSortOrder = isset($data['sortorder']) && is_string($data['sortorder'])
                ? $data['sortorder']
                : null;
            foreach ($data as $key => $value) {
                if ($key === 'images' || is_array($value) || !in_array($key, self::ALLOWED_META_KEYS, true)) {
                    continue;
                }
                $sanitizedValue = match ($key) {
                    'note' => sanitize_html(trim((string) $value)),
                    'title', 'description' => trim(strip_tags((string) $value)),
                    'bgcolor' => sanitize_hex_color($value, '#c0c0c0'),
                    'textcolor' => sanitize_hex_color($value, '#333'),
                    'fontfamily' => sanitize_font_family($value),
                    'sortorder' => in_array($value, ['asc', 'desc', 'custom'], true) ? $value : 'asc',
                    default => trim((string) $value),
                };
                if (array_key_exists($key, $meta)) {
                    $meta[$key] = $sanitizedValue;
                    $result[$key] = $meta[$key];
                } else {
                    $meta[$key] = $sanitizedValue;
                    $result[$key] = $meta[$key];
                }
            }
            array_to_file($meta);
            if (array_key_exists('images', $data)) {
                $images = is_array($data['images']) ? $data['images'] : [];
                if (count($images) > 0) {
                    $result['images'] = $this->delete_all_files_except($images);
                    $result['images'] = $this->update_filenames($images);
                } else {
                    // Never mass-delete the whole archive from an empty list.
                    $result['images'] = [];
                }
            }
            invalidate_image_manifest($this->imageFolder);

            if ($requestedSortOrder === 'custom' && array_key_exists('images', $data)) {
                $order = [];
                foreach ($result['images'] ?? [] as $payload) {
                    if (is_array($payload) && isset($payload['filename'])) {
                        $order[] = htmlspecialchars_decode((string) $payload['filename'], ENT_QUOTES);
                    }
                }
                save_image_order($this->imageFolder, $order);
            } elseif ($requestedSortOrder === 'asc' || $requestedSortOrder === 'desc') {
                delete_image_order($this->imageFolder);
            }

            json_response('ok', 200, $result);
        } catch (\Exception $e) {
            json_response($e->getMessage(), 500);
        }
    }

    /**
     * Delete all files except provided list
     * @param  array|null $data \exceptions
     * @return array deleted images filenames list
     * @throws \Exception
     */
    private function delete_all_files_except(?array $data): array
    {
        try {
            if (!$this->imageFolder) {
                throw new \Exception(self::ERROR_NO_IMAGE_FOLDER, 1);
            }
            $images = getImagesInFolder($this->imageFolder);
            $requested = [];
            foreach ($data as $item) {
                if (is_array($item) && array_key_exists('filename', $item)) {
                    $requested[] = (string) $item['filename'];
                }
            }
            $result = [];
            foreach ($images as $image) {
                $rawImage = htmlspecialchars_decode($image, ENT_QUOTES);
                if (!in_array($rawImage, $requested, true)) {
                    @unlink($this->imageFolder . DS . $rawImage);
                } else {
                    $result[] = image_payload($this->imageFolder, $rawImage);
                }
            }
            return $result;
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage(), $e->getCode());
        }
    }

    /**
     * Update filenames for given images list
     */
    private function update_filenames(?array $images): array
    {
        try {
            $meta = textFileToArray($this->metaFile);
            if (!$images || !count($images)) {
                return array();
            }
            if (!$this->imageFolder) {
                throw new \Exception(self::ERROR_NO_IMAGE_FOLDER, 1);
            }
            $existingImages = getImagesInFolder($this->imageFolder);
            $rawExistingImages = array_map(
                static fn (string $name): string => htmlspecialchars_decode($name, ENT_QUOTES),
                $existingImages
            );
            $result = array();
            foreach ($images as $image) {
                if (array_key_exists('filename', $image) && array_key_exists('newfilename', $image)) {
                    if (in_array($image['filename'], $rawExistingImages, true)) {
                        $filename = update_filename($this->imageFolder . DS . $image['filename'], $image['newfilename']);
                        $result[] = image_payload($this->imageFolder, pathinfo($filename, PATHINFO_BASENAME));
                    }
                }
            }
            return $result;
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
