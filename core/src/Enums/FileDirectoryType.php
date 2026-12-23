<?php

namespace Core\Enums;

enum FileDirectoryType 
{
    /**
     * @return string
     */
    public static function getTempDirectory(): string
    {
        return "tmp";
    }

    /**
     * @param  string  $type
     * @param  int  $contactId
     * @param  int  $instanceId
     * @return string
     */
    public static function getStorageDirectory(string $type, int $contactId, int $instanceId = 0): string
    {
        if (!$instanceId) {
            return "$type/$contactId";
        }

        return "$type/$contactId/$instanceId";
    }
}
